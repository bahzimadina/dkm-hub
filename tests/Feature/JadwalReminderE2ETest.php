<?php

namespace Tests\Feature;

use App\Jobs\KirimBroadcastWhatsapp;
use App\Models\JadwalReminder;
use App\Models\User;
use App\Services\IntegrationConfigService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JadwalReminderE2ETest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test the full request cycle for creating a JadwalReminder.
     *
     * F5: rute dikunci role:super_admin (FR-RMD-04) dan pengiriman memakai
     * jalur antrean resmi KirimBroadcastWhatsapp (dulu BroadcastMargoJob yang
     * tidak ada di repo → 500).
     */
    public function test_store_jadwal_reminder_endpoint()
    {
        Queue::fake();

        Role::findOrCreate('super_admin');

        $superAdmin = User::factory()->create([
            'nama'   => 'Super Admin Reminder Test',
            'kontak' => '628110000501',
            'role'   => 'super_admin',
        ]);
        $superAdmin->assignRole('super_admin');

        // Grup tujuan reminder wajib terdaftar agar antrean berjalan.
        app(IntegrationConfigService::class)->set(
            IntegrationConfigService::KEY_WA_GRUP_REMINDER,
            ['120363430663023529@g.us'],
        );

        $payload = [
            'jenis' => 'Pengingat Umum',
            'waktu_kirim' => '2026-12-01 10:00:00',
            'status_aktif' => true,
            'isi_pesan' => 'Selamat Hari Raya',
        ];

        $response = $this->actingAs($superAdmin)
            ->postJson(route('jadwal.reminder.store'), $payload);

        $response->assertStatus(201)
                 ->assertJsonFragment(['message' => 'Jadwal reminder created successfully.']);

        // Verify the data exists in the database
        $this->assertDatabaseHas('jadwal_reminders', [
            'jenis' => $payload['jenis'],
            'isi_pesan' => $payload['isi_pesan'],
            // The datetime is stored as a timestamp; we compare via Carbon parsing
            'waktu_kirim' => Carbon::parse($payload['waktu_kirim'])->toDateTimeString(),
            'status_aktif' => $payload['status_aktif'],
        ]);

        // Broadcast masuk ke antrean resmi (broadcast_log + job KirimBroadcastWhatsapp).
        $this->assertDatabaseHas('broadcast_log', [
            'nomor_tujuan' => '120363430663023529@g.us',
            'pesan'        => $payload['isi_pesan'],
            'sumber'       => 'reminder',
        ]);

        Queue::assertPushed(KirimBroadcastWhatsapp::class);
    }

    /**
     * NEGATIF: guest & marbot tidak boleh membuat jadwal reminder.
     */
    public function test_guest_dan_marbot_tidak_boleh_buat_jadwal_reminder()
    {
        Queue::fake();

        Role::findOrCreate('marbot');

        $marbot = User::factory()->create([
            'nama'   => 'Marbot Reminder Test',
            'kontak' => '628110000502',
            'role'   => 'marbot',
        ]);
        $marbot->assignRole('marbot');

        $payload = [
            'jenis' => 'Pengingat Umum',
            'waktu_kirim' => '2026-12-01 10:00:00',
            'status_aktif' => true,
            'isi_pesan' => 'Selamat Hari Raya',
        ];

        $this->postJson(route('jadwal.reminder.store'), $payload)->assertForbidden();

        $this->actingAs($marbot)
            ->postJson(route('jadwal.reminder.store'), $payload)
            ->assertForbidden();

        $this->assertDatabaseCount('jadwal_reminders', 0);
    }

    /**
     * POSITIF: jadwal non-aktif tetap tersimpan tapi tidak mengantre pesan.
     */
    public function test_jadwal_tidak_aktif_tidak_mengantre_pesan()
    {
        Queue::fake();

        Role::findOrCreate('super_admin');

        $superAdmin = User::factory()->create([
            'nama'   => 'Super Admin Reminder Test 2',
            'kontak' => '628110000503',
            'role'   => 'super_admin',
        ]);
        $superAdmin->assignRole('super_admin');

        $response = $this->actingAs($superAdmin)->postJson(route('jadwal.reminder.store'), [
            'jenis' => 'Draft Pengingat',
            'waktu_kirim' => '2026-12-02 10:00:00',
            'status_aktif' => false,
            'isi_pesan' => 'Draft',
        ]);

        $response->assertStatus(201)->assertJsonPath('broadcast.status', 'tanpa_target');

        $this->assertDatabaseCount('jadwal_reminders', 1);
        $this->assertDatabaseCount('broadcast_log', 0);
        Queue::assertNothingPushed();
    }
}
