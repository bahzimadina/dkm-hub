<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Services\IslamicCalendarService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Revisi 2026-09-17 — tanggal Hari Besar Islam:
 *  - dulu diketik manual di kode dan meleset ~9–17 hari (mis. Awal Ramadhan 1448
 *    tertulis 22 Jan 2027, seharusnya 8 Feb 2027)
 *  - sekarang: data bawaan di config/hari_besar.php (Umm al-Qura) + bisa diedit
 *    pemilik lewat Pengaturan Sistem (setting `hari_besar.overrides`).
 */
class HariBesarCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected ?User $adminUser = null;

    protected function admin(): User
    {
        if ($this->adminUser) {
            return $this->adminUser;
        }

        Role::findOrCreate('super_admin');

        return $this->adminUser = User::firstOrCreate(
            ['kontak' => '628110003333'],
            [
                'nama' => 'Admin Hari Besar', 'role' => 'super_admin',
                'password_hash' => bcrypt('x'), 'status' => 'aktif',
            ]
        )->assignRole('super_admin');
    }

    protected function tanggal(string $key): ?string
    {
        foreach (app(IslamicCalendarService::class)->getIslamicHolidays() as $item) {
            if (($item['key'] ?? null) === $key) {
                return $item['date'];
            }
        }

        return null;
    }

    public function test_tanggal_bawaan_sesuai_kalender_ummalqura(): void
    {
        // Tiga tanggal acuan dari hasil audit bot WhatsApp
        $this->assertSame('2027-02-08', $this->tanggal('awal_ramadhan_1448'));
        $this->assertSame('2027-03-09', $this->tanggal('idul_fitri_1448'));
        $this->assertSame('2027-05-16', $this->tanggal('idul_adha_1448'));

        // Tanggal lama yang salah tidak boleh muncul lagi
        foreach (app(IslamicCalendarService::class)->getIslamicHolidays() as $item) {
            $this->assertNotSame('2027-01-22', $item['date'], 'Awal Ramadhan masih pakai tanggal lama.');
        }
    }

    public function test_pengingat_h1_memakai_tanggal_yang_sudah_dikoreksi(): void
    {
        // H-1 Idul Fitri 1448 = 8 Maret 2027 (Idul Fitri 9 Maret 2027)
        $reminder = app(IslamicCalendarService::class)->getReminder(Carbon::parse('2027-03-08'), true);

        $this->assertNotNull($reminder);
        $this->assertSame('Idul Fitri 1448 H', $reminder['event']);
        $this->assertSame('2027-03-09', $reminder['gregorian_date']);
    }

    public function test_daftar_hari_besar_terdekat_dari_acuan_tanggal(): void
    {
        $upcoming = app(IslamicCalendarService::class)->getUpcomingHolidays(200, Carbon::parse('2027-01-01'));

        $ramadhan = collect($upcoming)->firstWhere('event', 'Awal Ramadhan 1448 H');

        $this->assertNotNull($ramadhan);
        $this->assertSame('2027-02-08', $ramadhan['gregorian_date']);
    }

    public function test_halaman_pengaturan_menampilkan_daftar_hari_besar(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/pengaturan/sistem')
            ->assertOk()
            ->assertSee('Hari Besar Islam')
            ->assertSee('Awal Ramadhan 1448 H')
            ->assertSee('2027-02-08');
    }

    public function test_edit_tanggal_dari_pengaturan_menimpa_bawaan(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/pengaturan/hari-besar', [
                'tanggal' => [
                    'idul_fitri_1448' => '2027-03-10', // penetapan pemerintah +1 hari
                ],
            ])
            ->assertRedirect();

        $this->assertSame('2027-03-10', $this->tanggal('idul_fitri_1448'));

        // Penanda "diedit manual" ikut dikirim ke halaman pengaturan
        $items = collect(app(IslamicCalendarService::class)->getIslamicHolidays());
        $this->assertTrue((bool) $items->firstWhere('key', 'idul_fitri_1448')['date_diubah_manual']);

        // Tanggal lain tetap bawaan
        $this->assertSame('2027-05-16', $this->tanggal('idul_adha_1448'));

        // Nilai yang sama dengan bawaan tidak disimpan sebagai override
        $this->assertStringContainsString('2027-03-10', (string) Setting::get('hari_besar.overrides'));
    }

    public function test_reset_kembali_ke_data_bawaan(): void
    {
        $this->actingAs($this->admin())->post('/admin/pengaturan/hari-besar', [
            'tanggal' => ['idul_adha_1448' => '2027-05-17'],
        ]);
        $this->assertSame('2027-05-17', $this->tanggal('idul_adha_1448'));

        $this->actingAs($this->admin())
            ->post('/admin/pengaturan/hari-besar/reset')
            ->assertRedirect();

        $this->assertSame('2027-05-16', $this->tanggal('idul_adha_1448'));
        $this->assertNull(Setting::get('hari_besar.overrides'));
    }
}
