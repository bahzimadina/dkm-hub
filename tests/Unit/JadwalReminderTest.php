<?php

namespace Tests\Unit;

use App\Models\JadwalReminder;
use App\Jobs\BroadcastMargoJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use Carbon\Carbon;

class JadwalReminderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that the \"waktu_kirim\" attribute is correctly cast to a Carbon instance.
     */
    public function test_waktu_kirim_is_cast_to_datetime()
    {
        Queue::fake();

        $reminder = JadwalReminder::create([
            'jenis' => 'Pengingat Umum',
            'waktu_kirim' => '2026-12-01 10:00:00',
            'status_aktif' => true,
            'isi_pesan' => 'Selamat Hari Raya',
        ]);

        $this->assertInstanceOf(Carbon::class, $reminder->waktu_kirim);
        $this->assertEquals('2026-12-01 10:00:00', $reminder->waktu_kirim->format('Y-m-d H:i:s'));

        // Ensure the job was dispatched when the model is created (if any listeners). Here we only assert that no unexpected jobs are queued.
        Queue::assertNothingPushed();
    }
}
