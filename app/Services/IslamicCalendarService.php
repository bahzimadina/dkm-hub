<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Service untuk kalender Hijriyah & reminder hari raya Islam.
 *
 * Menggunakan tabel lookup tanggal Gregorian (pre-calculated) karena
 * konversi kalender Hijriyah via algoritma tidak selalu akurat —
 * penanggalan resmi tergantung rukyatul hilal.
 *
 * Update data di method getIslamicHolidays() saat pemerintah mengumumkan
 * tanggal resmi hari raya.
 */
class IslamicCalendarService
{
    /**
     * Jarak hari (dari hari raya) yang memicu reminder.
     * Hanya H-1 dan H-0 (hari H).
     */
    protected const REMINDER_THRESHOLDS = [1, 0];

    /**
     * Jam yang diizinkan untuk memicu reminder:
     * - H-1: Jam 7 Pagi (hour 7 / 07:00 WIB)
     * - H-0: Jam 3 Pagi (hour 3 / 03:00 WIB saja)
     */
    public const ALLOWED_HOURS_H1 = [7];
    public const ALLOWED_HOURS_H0 = [3];

    /**
     * Daftar hari raya Islam beserta tanggal Gregorian (pre-calculated).
     *
     * Format: [
     *     [
     *         'event'      => 'Nama Hari Raya',
     *         'hijri_date' => 'Tanggal Hijriyah',
     *         'date'       => 'YYYY-MM-DD (Gregorian)',
     *         'emoji'      => '',
     *         'greeting'   => 'Ucapan selamat saat H-0',
     *     ],
     * ]
     *
     * Sumber perkiraan: Kemenag RI / kalender Hijriyah astronomis.
     * Tanggal bisa bergeser ±1 hari tergantung pengumuman resmi.
     *
     * @return array<int, array>
     */
    public function getIslamicHolidays(): array
    {
        $items = config('hari_besar.items', []);

        if (! is_array($items)) {
            return [];
        }

        $overrides = $this->dateOverrides();

        foreach ($items as $i => $item) {
            $key = $item['key'] ?? null;

            if ($key !== null && ! empty($overrides[$key])) {
                $items[$i]['date'] = $overrides[$key];
                $items[$i]['date_diubah_manual'] = true;
            }
        }

        return $items;
    }

    /**
     * Tanggal yang diedit pemilik lewat Pengaturan Sistem > Hari Besar Islam.
     * Disimpan di tabel `settings` (key `hari_besar.overrides`, JSON: key => Y-m-d).
     * Data bawaan tetap di `config/hari_besar.php` sehingga pembaruan bawaan
     * tidak menimpa editan pemilik. (Revisi 2026-09-17.)
     */
    public function dateOverrides(): array
    {
        try {
            $raw = \App\Models\Setting::get('hari_besar.overrides');
        } catch (\Throwable $e) {
            return [];
        }

        if (is_array($raw)) {
            $isi = $raw;
        } elseif (is_string($raw) && $raw !== '') {
            $isi = json_decode($raw, true) ?: [];
        } else {
            return [];
        }

        return array_filter($isi, fn ($v) => is_string($v) && $v !== '');
    }

    /**
     * Dapatkan reminder hari raya Islam berdasarkan tanggal dan waktu saat ini.
     *
     * Aturan Waktu Trigger:
     * - H-1: Hanya aktif pada jam 7 pagi (07:00 - 07:59 WIB)
     * - H-0 (Hari H): Aktif pada jam 7 pagi (07:00) dan jam 3 (15:00 / 03:00 WIB)
     *
     * @param  Carbon|null  $date  Waktu yang dicek (default: Carbon::now())
     * @param  bool  $ignoreTime  Jika true, abaikan cek jam (selalu return jika tanggal sesuai)
     * @return array|null  Data reminder, atau null jika tidak ada
     */
    public function getReminder(?Carbon $date = null, bool $ignoreTime = false): ?array
    {
        $now = $date ?? Carbon::now();
        $today = $now->copy()->startOfDay();
        $currentHour = (int) $now->format('G'); // 0-23
        $holidays = $this->getIslamicHolidays();

        $closestReminder = null;
        $closestDays = PHP_INT_MAX;

        foreach ($holidays as $holiday) {
            $holidayDate = Carbon::parse($holiday['date'])->startOfDay();
            $daysRemaining = (int) $today->diffInDays($holidayDate, false);

            // Hanya cek hari raya yang akan datang atau hari ini (H-0)
            if ($daysRemaining < 0) {
                continue;
            }

            // Cek apakah masuk threshold reminder (H-1 atau H-0)
            if (!in_array($daysRemaining, self::REMINDER_THRESHOLDS, true)) {
                continue;
            }

            // Validasi Jam (jika $ignoreTime = false)
            if (!$ignoreTime) {
                if ($daysRemaining === 1 && !in_array($currentHour, self::ALLOWED_HOURS_H1, true)) {
                    continue; // H-1 hanya pada jam 7 pagi
                }
                if ($daysRemaining === 0 && !in_array($currentHour, self::ALLOWED_HOURS_H0, true)) {
                    continue; // H-0 pada jam 7 pagi dan jam 3
                }
            }

            // Ambil yang paling dekat
            if ($daysRemaining < $closestDays) {
                $closestDays = $daysRemaining;
                $closestReminder = $this->buildReminder($holiday, $daysRemaining);
            }
        }

        return $closestReminder;
    }

    /**
     * Dapatkan semua hari raya yang akan datang (dalam N hari ke depan).
     *
     * @param  int  $withinDays  Jangka waktu hari ke depan (default: 30)
     * @param  Carbon|null  $date  Tanggal acuan (default: hari ini)
     * @return array  Daftar hari raya yang akan datang
     */
    public function getUpcomingHolidays(int $withinDays = 30, ?Carbon $date = null): array
    {
        $today = ($date ?? Carbon::today())->startOfDay();
        $holidays = $this->getIslamicHolidays();
        $upcoming = [];

        foreach ($holidays as $holiday) {
            $holidayDate = Carbon::parse($holiday['date'])->startOfDay();
            $daysRemaining = $today->diffInDays($holidayDate, false);

            if ($daysRemaining >= 0 && $daysRemaining <= $withinDays) {
                $upcoming[] = [
                    'event'          => $holiday['event'],
                    'hijri_date'     => $holiday['hijri_date'],
                    'gregorian_date' => $holiday['date'],
                    'days_remaining' => (int) $daysRemaining,
                    'emoji'          => $holiday['emoji'],
                ];
            }
        }

        // Urutkan berdasarkan hari terdekat
        usort($upcoming, fn($a, $b) => $a['days_remaining'] <=> $b['days_remaining']);

        return $upcoming;
    }

    /**
     * Bangun data reminder untuk satu hari raya.
     *
     * @param  array  $holiday  Data hari raya dari getIslamicHolidays()
     * @param  int    $daysRemaining  Jumlah hari tersisa
     * @return array  Data reminder lengkap
     */
    protected function buildReminder(array $holiday, int $daysRemaining): array
    {
        $emoji = $holiday['emoji'];
        $event = $holiday['event'];

        if ($daysRemaining === 0) {
            $message = "{$emoji} *Hari ini adalah {$event}!*\n\n{$holiday['greeting']}";
        } elseif ($daysRemaining === 1) {
            $message = "{$emoji} *Reminder:* Besok adalah *{$event}*!\n\nMari persiapkan diri untuk menyambut hari mulia ini.";
        } else {
            $message = "{$emoji} *Reminder:* {$daysRemaining} hari lagi menuju *{$event}*!\n\nMari persiapkan diri untuk menyambut hari mulia ini.";
        }

        return [
            'event'          => $event,
            'hijri_date'     => $holiday['hijri_date'],
            'gregorian_date' => $holiday['date'],
            'days_remaining' => $daysRemaining,
            'emoji'          => $emoji,
            'message'        => $message,
            'greeting'       => $daysRemaining === 0 ? $holiday['greeting'] : null,
        ];
    }
}
