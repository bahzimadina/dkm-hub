<?php

namespace Tests\Feature;

use App\Jobs\KirimBroadcastWhatsapp;
use App\Models\BroadcastLog;
use App\Models\JadwalReminder;
use App\Services\IntegrationConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * Revisi 2026-09-16 — `reminder:dispatch`.
 *
 * Sebelumnya tabel `jadwal_reminders` tidak dibaca proses apa pun: toggle
 * Aktif/Nonaktif dan `waktu_kirim` tidak berdampak ke pengiriman. Command ini
 * mengirim HANYA reminder aktif yang sudah jatuh tempo & belum pernah diantrekan.
 */
class JadwalReminderDispatchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(IntegrationConfigService::class)->set(
            IntegrationConfigService::KEY_WA_GRUP_REMINDER,
            ['120363430663023529@g.us'],
        );
    }

    private function reminder(array $override = []): JadwalReminder
    {
        return JadwalReminder::create(array_merge([
            'jenis' => 'Pengingat Umum',
            'waktu_kirim' => now()->subMinute(),
            'status_aktif' => true,
            'isi_pesan' => 'Pesan pengingat uji',
        ], $override));
    }

    public function test_reminder_aktif_yang_jatuh_tempo_diantrekan(): void
    {
        Queue::fake();
        $this->reminder();

        $this->artisan('reminder:dispatch')->assertSuccessful();

        $this->assertDatabaseHas('broadcast_log', [
            'nomor_tujuan' => '120363430663023529@g.us',
            'pesan' => 'Pesan pengingat uji',
            'sumber' => 'reminder',
            'status' => 'queued',
        ]);
        Queue::assertPushed(KirimBroadcastWhatsapp::class);
    }

    public function test_reminder_nonaktif_tidak_dikirim(): void
    {
        Queue::fake();
        $this->reminder(['status_aktif' => false]);

        $this->artisan('reminder:dispatch')->assertSuccessful();

        $this->assertDatabaseCount('broadcast_log', 0);
        Queue::assertNothingPushed();
    }

    public function test_reminder_belum_jatuh_tempo_tidak_dikirim(): void
    {
        Queue::fake();
        $this->reminder(['waktu_kirim' => now()->addDay()]);

        $this->artisan('reminder:dispatch')->assertSuccessful();

        $this->assertDatabaseCount('broadcast_log', 0);
        Queue::assertNothingPushed();
    }

    public function test_reminder_tidak_dikirim_dua_kali(): void
    {
        Queue::fake();
        $this->reminder();

        $this->artisan('reminder:dispatch')->assertSuccessful();
        $this->artisan('reminder:dispatch')->assertSuccessful();

        $this->assertDatabaseCount('broadcast_log', 1);
        Queue::assertPushed(KirimBroadcastWhatsapp::class, 1);
    }

    public function test_toggle_nonaktif_menghentikan_pengiriman_jadwal(): void
    {
        Queue::fake();
        $reminder = $this->reminder();

        $this->artisan('reminder:dispatch')->assertSuccessful();
        $this->assertDatabaseCount('broadcast_log', 1);

        // Setelah di-nonaktifkan lewat halaman Reminder, jadwal berikutnya
        // (--force) tidak ikut terkirim.
        $reminder->update(['status_aktif' => false]);

        $this->artisan('reminder:dispatch --force')->assertSuccessful();
        $this->assertDatabaseCount('broadcast_log', 1);
    }
}
