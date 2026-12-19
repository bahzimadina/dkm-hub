<?php

namespace Tests\Feature;

use App\Events\RamadhanReminderSent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SendRamadhanReminderCommandTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function command_triggers_tarawih_reminder_on_1_ramadhan(): void
    {
        Event::fake();

        $this->artisan('ramadhan:send-reminder', ['--hijri-day' => 1])
            ->expectsOutputToContain("Status Kalender Hijriah: Bulan Ramadhan (Hari ke-1)")
            ->expectsOutputToContain("Tarawih & Awal Ramadhan")
            ->expectsOutputToContain("PENGINGAT AWAL RAMADHAN & SHALAT TARAWIH")
            ->assertSuccessful();

        // Verifikasi database record
        $this->assertDatabaseHas('jadwal_reminders', [
            'jenis' => 'ramadhan_awal',
        ]);

        // Verifikasi event berhasil di-dispatch
        Event::assertDispatched(RamadhanReminderSent::class, function ($event) {
            return $event->jenis === 'ramadhan_awal'
                && $event->hijriDay === 1
                && str_contains($event->judul, 'Tarawih & Awal Ramadhan')
                && str_contains($event->pesan, 'PENGINGAT AWAL RAMADHAN');
        });
    }

    /** @test */
    public function command_triggers_iktikaf_zakat_reminder_on_last_7_days(): void
    {
        Event::fake();

        // Uji hari ke-23 Ramadhan (awal rentang 7 hari terakhir)
        $this->artisan('ramadhan:send-reminder', ['--hijri-day' => 23])
            ->expectsOutputToContain("Status Kalender Hijriah: Bulan Ramadhan (Hari ke-23)")
            ->expectsOutputToContain("Iktikaf, Zakat Fitrah, dan Lailatul Qadar")
            ->expectsOutputToContain("PENGINGAT 7 HARI TERAKHIR RAMADHAN")
            ->assertSuccessful();

        $this->assertDatabaseHas('jadwal_reminders', [
            'jenis' => 'ramadhan_akhir',
        ]);

        // Verifikasi event di-dispatch untuk hari ke-23
        Event::assertDispatched(RamadhanReminderSent::class, function ($event) {
            return $event->jenis === 'ramadhan_akhir'
                && $event->hijriDay === 23
                && str_contains($event->judul, 'Iktikaf, Zakat Fitrah')
                && str_contains($event->pesan, '7 HARI TERAKHIR');
        });

        // Uji hari ke-27 Ramadhan (malam Lailatul Qadar)
        $this->artisan('ramadhan:send-reminder', ['--hijri-day' => 27])
            ->expectsOutputToContain("Status Kalender Hijriah: Bulan Ramadhan (Hari ke-27)")
            ->expectsOutputToContain("Iktikaf, Zakat Fitrah, dan Lailatul Qadar")
            ->assertSuccessful();

        Event::assertDispatched(RamadhanReminderSent::class, function ($event) {
            return $event->hijriDay === 27;
        });
    }

    /** @test */
    public function command_does_not_trigger_outside_specified_days(): void
    {
        Event::fake();

        // Uji hari ke-15 Ramadhan (pertengahan Ramadhan)
        $this->artisan('ramadhan:send-reminder', ['--hijri-day' => 15])
            ->expectsOutputToContain("Hari ke-15 Ramadhan bukan merupakan 1 Ramadhan maupun rentang 7 hari terakhir")
            ->assertSuccessful();

        $this->assertDatabaseMissing('jadwal_reminders', [
            'jenis' => 'ramadhan_pertengahan',
        ]);

        // Verifikasi tidak ada event yang di-dispatch
        Event::assertNotDispatched(RamadhanReminderSent::class);
    }
}
