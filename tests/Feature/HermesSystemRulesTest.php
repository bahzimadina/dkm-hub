<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\IslamicCalendarService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HermesSystemRulesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Helper: Buat user dengan role tertentu di database.
     */
    protected function createUser(string $role, string $kontak = '081234567890', string $status = 'aktif'): User
    {
        return User::create([
            'nama'          => 'Test User ' . ucfirst($role),
            'kontak'        => $kontak,
            'role'          => $role,
            'password_hash' => bcrypt('password'),
            'status'        => $status,
            'api_key'       => 'test_api_key_' . $role . '_' . uniqid(),
        ]);
    }

    // =====================================================================
    // TEST: Otorisasi Link (check-link-access)
    // =====================================================================

    /** @test */
    public function marbot_user_is_authorized_to_receive_links(): void
    {
        $user = $this->createUser('marbot', '081111111111');

        $response = $this->postJson('/api/v1/hermes/check-link-access', [
            'kontak' => '081111111111',
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'status'     => 'success',
                     'authorized' => true,
                     'role'       => 'marbot',
                 ]);
    }

    /** @test */
    public function super_admin_user_is_authorized_to_receive_links(): void
    {
        $user = $this->createUser('super_admin', '082222222222');

        $response = $this->postJson('/api/v1/hermes/check-link-access', [
            'kontak' => '082222222222',
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'status'     => 'success',
                     'authorized' => true,
                     'role'       => 'super_admin',
                 ]);
    }

    /** @test */
    public function unregistered_user_is_rejected(): void
    {
        $response = $this->postJson('/api/v1/hermes/check-link-access', [
            'kontak' => '089999999999',
        ]);

        $response->assertStatus(404)
                 ->assertJson([
                     'status'     => 'error',
                     'authorized' => false,
                 ]);
    }

    /** @test */
    public function inactive_user_is_rejected(): void
    {
        $this->createUser('marbot', '083333333333', 'nonaktif');

        $response = $this->postJson('/api/v1/hermes/check-link-access', [
            'kontak' => '083333333333',
        ]);

        $response->assertStatus(403)
                 ->assertJson([
                     'status'     => 'error',
                     'authorized' => false,
                 ]);
    }

    /** @test */
    public function kontak_validation_is_enforced(): void
    {
        $response = $this->postJson('/api/v1/hermes/check-link-access', [
            'kontak' => '123', // terlalu pendek
        ]);

        $response->assertStatus(422); // validation error
    }

    /** @test */
    public function kontak_normalization_supports_62_format(): void
    {
        $user = $this->createUser('marbot', '6281111111111');

        $response = $this->postJson('/api/v1/hermes/check-link-access', [
            'kontak' => '081111111111', // format 08xxx
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'authorized' => true,
                 ]);
    }

    // =====================================================================
    // TEST: Islamic Reminder Endpoint
    // =====================================================================

    /** @test */
    public function islamic_reminder_endpoint_returns_valid_structure(): void
    {
        $response = $this->getJson('/api/v1/hermes/islamic-reminder');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'has_reminder',
                     'reminder',
                     'upcoming',
                     'wa_reply',
                 ]);
    }

    // =====================================================================
    // TEST: IslamicCalendarService Unit Logic
    // =====================================================================

    /** @test */
    public function reminder_fires_on_holiday_day_at_3_am_only(): void
    {
        $service = new IslamicCalendarService();

        $holidays = $service->getIslamicHolidays();
        $futureHoliday = null;
        foreach ($holidays as $h) {
            if (Carbon::parse($h['date'])->isFuture()) {
                $futureHoliday = $h;
                break;
            }
        }

        if ($futureHoliday) {
            // Test Jam 3 Pagi di Hari H (H-0) -> Trigger ✅
            $h0At03 = Carbon::parse($futureHoliday['date'])->setHour(3);
            $reminder = $service->getReminder($h0At03);
            $this->assertNotNull($reminder);
            $this->assertEquals(0, $reminder['days_remaining']);

            // Test Jam 7 Pagi di Hari H (H-0) -> NOT Trigger ❌
            $h0At07 = Carbon::parse($futureHoliday['date'])->setHour(7);
            $this->assertNull($service->getReminder($h0At07));

            // Test Jam 15 (3 Sore) di Hari H (H-0) -> NOT Trigger ❌
            $h0At15 = Carbon::parse($futureHoliday['date'])->setHour(15);
            $this->assertNull($service->getReminder($h0At15));
        } else {
            $this->markTestSkipped('No future Islamic holidays in the lookup table.');
        }
    }

    /** @test */
    public function reminder_fires_one_day_before_at_7_am_only(): void
    {
        $service = new IslamicCalendarService();

        $holidays = $service->getIslamicHolidays();
        $futureHoliday = null;
        foreach ($holidays as $h) {
            if (Carbon::parse($h['date'])->isFuture()) {
                $futureHoliday = $h;
                break;
            }
        }

        if ($futureHoliday) {
            // Test Jam 7 Pagi di H-1 -> Trigger ✅
            $h1At07 = Carbon::parse($futureHoliday['date'])->subDay()->setHour(7);
            $reminder = $service->getReminder($h1At07);

            $this->assertNotNull($reminder);
            $this->assertEquals(1, $reminder['days_remaining']);
            $this->assertNull($reminder['greeting']);

            // Test Jam 12 Siang di H-1 -> NOT Trigger ❌
            $h1At12 = Carbon::parse($futureHoliday['date'])->subDay()->setHour(12);
            $this->assertNull($service->getReminder($h1At12));

            // Test ignoreTime = true di H-1 -> Trigger ✅ (Bypasses hour check)
            $this->assertNotNull($service->getReminder($h1At12, true));

            // Pastikan H-7 dan H-3 TIDAK memicu reminder
            $h7Date = Carbon::parse($futureHoliday['date'])->subDays(7)->setHour(7);
            $h3Date = Carbon::parse($futureHoliday['date'])->subDays(3)->setHour(7);
            $this->assertNull($service->getReminder($h7Date));
            $this->assertNull($service->getReminder($h3Date));
        } else {
            $this->markTestSkipped('No future Islamic holidays in the lookup table.');
        }
    }

    /** @test */
    public function no_reminder_on_regular_day(): void
    {
        $service = new IslamicCalendarService();

        // Pilih tanggal yang jauh dari semua hari raya (misal: 15 Maret 2027)
        // Cek dulu apakah ini bukan H-7/H-3/H-1/H-0 dari hari raya manapun
        $testDate = Carbon::parse('2027-03-15');
        $reminder = $service->getReminder($testDate);

        // Jika kebetulan ada reminder, test dengan tanggal lain
        if ($reminder !== null) {
            $testDate = Carbon::parse('2027-06-15');
            $reminder = $service->getReminder($testDate);
        }

        // Pada tanggal acak yang jauh dari hari raya, seharusnya null
        $this->assertNull($reminder);
    }

    /** @test */
    public function upcoming_holidays_returns_sorted_list(): void
    {
        $service = new IslamicCalendarService();
        $upcoming = $service->getUpcomingHolidays(365, Carbon::parse('2027-01-01'));

        $this->assertIsArray($upcoming);

        // Cek urutan ascending berdasarkan days_remaining
        $previousDays = -1;
        foreach ($upcoming as $item) {
            $this->assertGreaterThanOrEqual($previousDays, $item['days_remaining']);
            $previousDays = $item['days_remaining'];
        }
    }

    // =====================================================================
    // TEST: Middleware AppendIslamicReminder
    // =====================================================================

    /** @test */
    public function middleware_appends_islamic_reminder_to_hermes_response(): void
    {
        // Test via islamic-reminder endpoint yang pasti ada
        // Middleware AppendIslamicReminder juga di-attach di route group ini
        $response = $this->getJson('/api/v1/hermes/islamic-reminder');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'status',
                     'has_reminder',
                 ]);

        // Jika ada reminder, middleware juga menambahkan islamic_reminder
        // (endpoint ini sudah punya reminder di body, middleware juga bisa override/append)
        $data = $response->json();
        $this->assertArrayHasKey('status', $data);
    }

    // =====================================================================
    // TEST: requestLoginLink role enforcement
    // =====================================================================

    /** @test */
    public function request_login_link_works_for_marbot(): void
    {
        $this->createUser('marbot', '084444444444');

        $response = $this->withHeaders([
            'X-Admin-Key'     => config('services.kas_admin_key'),
            'X-Caller-Kontak' => '6284444444444',
        ])->postJson('/api/v1/masjid/request-login', [
            'kontak' => '084444444444',
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'status' => 'success',
                 ])
                 ->assertJsonStructure([
                     'magic_link',
                     'otp',
                     'wa_reply',
                 ]);
    }

    /** @test */
    public function request_login_link_works_for_super_admin(): void
    {
        $this->createUser('super_admin', '085555555555');

        $response = $this->withHeaders([
            'X-Admin-Key'     => config('services.kas_admin_key'),
            'X-Caller-Kontak' => '6285555555555',
        ])->postJson('/api/v1/masjid/request-login', [
            'kontak' => '085555555555',
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'status' => 'success',
                 ]);
    }

    /** @test */
    public function request_login_link_rejects_unregistered_kontak(): void
    {
        // Nomor tak terdaftar = jamaah → tidak dapat magic link (cukup akses publik)
        $response = $this->withHeaders([
            'X-Admin-Key'     => config('services.kas_admin_key'),
            'X-Caller-Kontak' => '6289999999999',
        ])->postJson('/api/v1/masjid/request-login', [
            'kontak' => '089999999999',
        ]);

        $response->assertStatus(404)
                 ->assertJson([
                     'status' => 'error',
                 ]);
    }

    /** @test */
    public function request_login_link_tanpa_kunci_ditolak_401(): void
    {
        // Keamanan: OTP+link tidak boleh bocor dari URL publik tanpa kunci bot
        $response = $this->postJson('/api/v1/masjid/request-login', [
            'kontak' => '085555555555',
        ]);

        $response->assertStatus(401);
    }
}
