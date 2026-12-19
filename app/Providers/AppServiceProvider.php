<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Services\IslamicCalendarService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Semua teks tanggal untuk jemaah memakai Bahasa Indonesia
        // (mis. "22 Januari 2027"), termasuk balasan bot WhatsApp.
        \Carbon\Carbon::setLocale(config('app.locale', 'id'));
        \Illuminate\Pagination\Paginator::useTailwind();

        // Share Islamic Reminder & Upcoming Holidays dengan seluruh Blade views.
        //
        // F-PERF-2 (audit UI, 2026-10-13): composer '*' ini kepanggil untuk
        // SETIAP view/komponen Blade yang dirender, bukan cuma halaman utama —
        // tiap <x-m3.kartu>, <x-m3.tombol>, input, dsb ikut memicu ulang.
        // Sebelum fix ini, satu halaman dengan banyak komponen (mis. Kegiatan
        // Publik dengan puluhan kartu) bisa memicu lookup Setting berkali-kali
        // sampai ribuan query per request (~1.800 query, ~9-10 detik cuma buat
        // ambil nama masjid & pengingat hari besar yang nilainya sama terus).
        // Fix: hitung sekali per request (memoisasi statis), bukan sekali per
        // komponen — nilai yang dibagi ke semua view tetap persis sama.
        View::composer('*', function ($view) {
            static $cached = null;

            if ($cached === null) {
                $cached = [];

                try {
                    $calendar = app(IslamicCalendarService::class);
                    // Parameter true agar tampilan web selalu menampilkan pengingat aktif pada H-1/H-0
                    $cached['islamicReminder'] = $calendar->getReminder(null, true);
                    $cached['upcomingHolidays'] = $calendar->getUpcomingHolidays(30);
                } catch (\Throwable $e) {
                    $cached['islamicReminder'] = null;
                    $cached['upcomingHolidays'] = [];
                }

                try {
                    $masjidService = app(\App\Services\PublicMasjidService::class);
                    $profile = $masjidService->profile();
                    $cached['masjidProfile'] = $profile;
                    $cached['namaMasjid'] = $profile['nama_masjid'] ?? config('masjid.nama_masjid', 'DKM HUB');
                    $cached['alamatMasjid'] = $profile['alamat_masjid'] ?? config('masjid.alamat_masjid', 'Kota Bandung, Jawa Barat');
                    $cached['logoMasjidUrl'] = $profile['logo_url'] ?? null;
                    $cached['kontakMasjid'] = $profile['kontak_masjid'] ?? null;
                    $cached['emailMasjid'] = $profile['email_masjid'] ?? null;
                    $cached['rekeningMasjid'] = [
                        'bank' => $profile['rekening_bank'] ?? null,
                        'no'   => $profile['rekening_no'] ?? null,
                        'an'   => $profile['rekening_an'] ?? null,
                    ];
                } catch (\Throwable $e) {
                    $cached['masjidProfile'] = [];
                    $cached['namaMasjid'] = config('masjid.nama_masjid', 'DKM HUB');
                    $cached['alamatMasjid'] = config('masjid.alamat_masjid', 'Kota Bandung, Jawa Barat');
                    $cached['logoMasjidUrl'] = null;
                    $cached['kontakMasjid'] = null;
                    $cached['emailMasjid'] = null;
                    $cached['rekeningMasjid'] = null;
                }
            }

            $view->with($cached);
        });
    }
}
