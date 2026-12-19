<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\IslamicCalendarService;
use Illuminate\Support\Facades\Log;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Reminder WhatsApp H-1 hari besar — kirim ke grup terdaftar (dedupe harian).
Schedule::command('whatsapp:reminder')->dailyAt('07:05')->withoutOverlapping();

// Jaring pengaman broadcast: proses ulang broadcast_log 'queued' yang tertua
// (>2 mnt — sisa batch yang prosesnya mati) setiap menit. Broadcast normal
// sudah diproses otomatis oleh controller (tanpa butuh schedule ini).
Schedule::command('whatsapp:proses-broadcast')->everyMinute()->withoutOverlapping();

// Revisi 2026-09-16: jadwal reminder yang dibuat di halaman Reminder
// (tabel jadwal_reminders) baru benar-benar dikirim saat jatuh tempo —
// status_aktif + waktu_kirim sekarang dipakai (dulu tidak dibaca siapa pun).
Schedule::command('reminder:dispatch')->everyMinute()->withoutOverlapping();

/**
 * Task Terjadwal: Trigger Reminder Hari Raya Islam
 * 
 * 1. H-1: Jam 07.00 Pagi (07:00 WIB)
 * 2. Hari H (H-0): Jam 03.00 Pagi Saja (03:00 WIB)
 */

Schedule::call(function (IslamicCalendarService $calendar) {
    $reminder = $calendar->getReminder(now());
    if ($reminder && $reminder['days_remaining'] === 1) {
        Log::info("🕌 [Islamic Reminder H-1 07:00 AM] " . $reminder['event'] . " - " . $reminder['message']);
    }
})->dailyAt('07:00')->name('islamic-reminder-h1-07am');

Schedule::call(function (IslamicCalendarService $calendar) {
    $reminder = $calendar->getReminder(now());
    if ($reminder && $reminder['days_remaining'] === 0) {
        Log::info("🕌 [Islamic Reminder H-0 03:00 AM] " . $reminder['event'] . " - " . $reminder['message']);
    }
})->dailyAt('03:00')->name('islamic-reminder-h0-03am');

/**
 * FR-RMD-03: Pengingat Ramadhan
 * Menjalankan evaluasi dan pengiriman pengingat Ramadhan harian via Scheduler:
 * - Kondisi Awal Ramadhan (1 Ramadhan): "Tarawih & Awal Ramadhan"
 * - Kondisi 7 Hari Terakhir (23–30 Ramadhan): "Iktikaf, Zakat Fitrah, dan Lailatul Qadar"
 */
Schedule::command('ramadhan:send-reminder')->daily()->name('ramadhan-daily-reminder');

// Poin 2 audit bot (2026-09-17): rekap infak Jumat otomatis dari kas tunai.
// Idempoten (nilai ditimpa), jadi aman jalan tiap hari; tombol "Hitung ulang
// dari kas" di halaman Jumatan memanggil service yang sama.
Schedule::command('infak:hitung-rekap --minggu=5')->dailyAt('21:00')->withoutOverlapping();

