<?php

namespace App\Console\Commands;

use App\Events\RamadhanReminderSent;
use App\Models\JadwalReminder;
use App\Services\IslamicCalendarService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SendRamadhanReminderCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ramadhan:send-reminder 
                            {--date= : Evaluasi tanggal tertentu (YYYY-MM-DD), default hari ini} 
                            {--hijri-day= : Override hari Ramadhan (1-30) untuk pengujian manual/otomatis} 
                            {--force : Paksa eksekusi pengiriman reminder}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim pengingat terjadwal Ramadhan (Awal Ramadhan & 7 Hari Terakhir) berdasarkan kalender Hijriah';

    /**
     * Service kalender Islam (opsional untuk lookup tanggal hari raya).
     */
    protected ?IslamicCalendarService $calendarService;

    /**
     * Create a new command instance.
     */
    public function __construct(?IslamicCalendarService $calendarService = null)
    {
        parent::__construct();
        $this->calendarService = $calendarService ?? app(IslamicCalendarService::class);
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // 1. Tentukan tanggal evaluasi (default: hari ini)
        $date = $this->option('date')
            ? Carbon::parse($this->option('date'))->startOfDay()
            : Carbon::now()->startOfDay();

        $this->info("Menjalankan Pengingat Ramadhan untuk tanggal: {$date->format('Y-m-d')}");

        // 2. Tentukan status hari Hijriah dan Ramadhan
        $hijriInfo = $this->resolveHijriDate($date);

        $isRamadhan = $hijriInfo['is_ramadhan'];
        $hijriDay   = $hijriInfo['day'];
        $hijriYear  = $hijriInfo['year'];
        $source     = $hijriInfo['source'];

        $this->line("Status Kalender Hijriah: " . ($isRamadhan ? "Bulan Ramadhan (Hari ke-{$hijriDay})" : "Bukan Ramadhan (Bulan {$hijriInfo['month']})") . " [Metode: {$source}]");

        // 3. Evaluasi Kondisi Ramadhan
        if ($this->option('force')) {
            $this->warn("Mode --force aktif: Menjalankan trigger pengingat Ramadhan...");
            return $this->triggerAwalRamadhan($date, $hijriYear, 1);
        }

        if (!$isRamadhan) {
            $this->comment("ℹHari ini bukan bulan Ramadhan. Tidak ada pengingat yang perlu dikirim.");
            return Command::SUCCESS;
        }

        // Kondisi 1: Awal Ramadhan (1 Ramadhan) -> Tarawih & Awal Ramadhan
        if ($hijriDay === 1) {
            return $this->triggerAwalRamadhan($date, $hijriYear, $hijriDay);
        }

        // Kondisi 2: 7 Hari Terakhir Ramadhan (Rentang 23 - 30 Ramadhan) -> Iktikaf, Zakat Fitrah, Lailatul Qadar
        if ($hijriDay >= 23 && $hijriDay <= 30) {
            return $this->triggerAkhirRamadhan($date, $hijriYear, $hijriDay);
        }

        $this->comment("ℹHari ke-{$hijriDay} Ramadhan bukan merupakan 1 Ramadhan maupun rentang 7 hari terakhir (23–30). Tidak ada pengingat khusus.");
        return Command::SUCCESS;
    }

    /**
     * Trigger pengiriman pesan pengingat: Awal Ramadhan & Shalat Tarawih.
     */
    protected function triggerAwalRamadhan(Carbon $date, int $hijriYear, int $hijriDay): int
    {
        $judul = "Tarawih & Awal Ramadhan";
        $pesan = $this->buildAwalRamadhanMessage($hijriYear);

        $this->info("[TRIGGER] Memasuki 1 Ramadhan: Mengirim Pengingat '{$judul}'...");

        // Log pengiriman
        Log::info("[Ramadhan Reminder] Triggered: {$judul} (1 Ramadhan {$hijriYear} H)", [
            'date'      => $date->toDateString(),
            'hijri_day' => $hijriDay,
            'message'   => $pesan,
        ]);

        // Simpan ke database jika tabel jadwal_reminders tersedia
        $this->simpanKeDatabase('ramadhan_awal', $pesan, $date);

        // Dispatch Laravel Event
        event(new RamadhanReminderSent('ramadhan_awal', $judul, $pesan, $date, $hijriDay, $hijriYear));

        // Tampilkan ringkasan pada console output
        $this->output->success("Pengingat '{$judul}' berhasil diproses dan dikirim!");
        $this->line("--------------------------------------------------");
        $this->line($pesan);
        $this->line("--------------------------------------------------");

        return Command::SUCCESS;
    }

    /**
     * Trigger pengiriman pesan pengingat: 7 Hari Terakhir Ramadhan (Iktikaf, Zakat Fitrah, Lailatul Qadar).
     */
    protected function triggerAkhirRamadhan(Carbon $date, int $hijriYear, int $hijriDay): int
    {
        $judul = "Iktikaf, Zakat Fitrah, dan Lailatul Qadar";
        $pesan = $this->buildAkhirRamadhanMessage($hijriYear, $hijriDay);

        $this->info("[TRIGGER] Rentang 7 Hari Terakhir Ramadhan (Hari ke-{$hijriDay}): Mengirim Pengingat '{$judul}'...");

        // Log pengiriman
        Log::info("[Ramadhan Reminder] Triggered: {$judul} ({$hijriDay} Ramadhan {$hijriYear} H)", [
            'date'      => $date->toDateString(),
            'hijri_day' => $hijriDay,
            'message'   => $pesan,
        ]);

        // Simpan ke database jika tabel jadwal_reminders tersedia
        $this->simpanKeDatabase('ramadhan_akhir', $pesan, $date);

        // Dispatch Laravel Event
        event(new RamadhanReminderSent('ramadhan_akhir', $judul, $pesan, $date, $hijriDay, $hijriYear));

        // Tampilkan ringkasan pada console output
        $this->output->success("Pengingat '{$judul}' berhasil diproses dan dikirim!");
        $this->line("--------------------------------------------------");
        $this->line($pesan);
        $this->line("--------------------------------------------------");

        return Command::SUCCESS;
    }

    /**
     * Simpan rekaman pengingat ke database (jika tabel jadwal_reminders ada).
     */
    protected function simpanKeDatabase(string $jenis, string $pesan, Carbon $date): void
    {
        try {
            if (Schema::hasTable('jadwal_reminders')) {
                JadwalReminder::create([
                    'jenis'        => $jenis,
                    'waktu_kirim'  => Carbon::now(),
                    'status_aktif' => true,
                    'isi_pesan'    => $pesan,
                ]);
                $this->line("Data pengingat berhasil dicatat ke tabel `jadwal_reminders`.");
            }
        } catch (\Throwable $e) {
            Log::warning("Gagal menyimpan JadwalReminder ke database: " . $e->getMessage());
        }
    }

    /**
     * Resolusi penentuan tanggal Hijriah & status bulan Ramadhan.
     *
     * @return array{is_ramadhan: bool, day: int, month: int, year: int, source: string}
     */
    public function resolveHijriDate(Carbon $date): array
    {
        // 1. Jika ada override dari opsi CLI (--hijri-day)
        if ($this->option('hijri-day') !== null) {
            $day = (int) $this->option('hijri-day');
            return [
                'is_ramadhan' => $day >= 1 && $day <= 30,
                'day'         => $day,
                'month'       => 9, // Ramadhan adalah bulan ke-9
                'year'        => 1448,
                'source'      => 'cli_override',
            ];
        }

        // 2. Cek lookup hari raya dari IslamicCalendarService (jika ada perkiraan tanggal Ramadhan terdaftar)
        if ($this->calendarService) {
            $holidays = $this->calendarService->getIslamicHolidays();
            $awalRamadhan = null;
            $idulFitri    = null;

            foreach ($holidays as $h) {
                if (str_contains($h['event'], 'Awal Ramadhan')) {
                    $awalRamadhan = Carbon::parse($h['date'])->startOfDay();
                }
                if (str_contains($h['event'], 'Idul Fitri')) {
                    $idulFitri = Carbon::parse($h['date'])->startOfDay();
                }
            }

            if ($awalRamadhan) {
                if ($date->equalTo($awalRamadhan)) {
                    return [
                        'is_ramadhan' => true,
                        'day'         => 1,
                        'month'       => 9,
                        'year'        => 1448,
                        'source'      => 'islamic_calendar_service_lookup',
                    ];
                }

                // Jika tanggal berada di antara 1 Ramadhan dan Idul Fitri
                if ($idulFitri && $date->greaterThanOrEqualTo($awalRamadhan) && $date->lessThan($idulFitri)) {
                    $diffDays = (int) $awalRamadhan->diffInDays($date) + 1;
                    if ($diffDays >= 1 && $diffDays <= 30) {
                        return [
                            'is_ramadhan' => true,
                            'day'         => $diffDays,
                            'month'       => 9,
                            'year'        => 1448,
                            'source'      => 'islamic_calendar_service_range',
                        ];
                    }
                }
            }
        }

        // 3. Cek via PHP IntlDateFormatter (Kalender Islam Umalqura / Islamic)
        if (extension_loaded('intl')) {
            try {
                $formatter = new \IntlDateFormatter(
                    'en_US@calendar=islamic-umalqura',
                    \IntlDateFormatter::FULL,
                    \IntlDateFormatter::NONE,
                    'UTC',
                    \IntlDateFormatter::TRADITIONAL,
                    'd-M-y'
                );

                $formatted = $formatter->format($date->getTimestamp());
                if ($formatted && str_contains($formatted, '-')) {
                    [$d, $m, $y] = explode('-', $formatted);
                    $month = (int) $m;
                    $day   = (int) $d;
                    $year  = (int) $y;

                    return [
                        'is_ramadhan' => $month === 9,
                        'day'         => $day,
                        'month'       => $month,
                        'year'        => $year,
                        'source'      => 'intl_umalqura',
                    ];
                }
            } catch (\Throwable $e) {
                // Fallback ke algoritma jika intl gagal
            }
        }

        // 4. Fallback kalkulasi algoritmik konversi Gregorian ke Hijriah
        $hijri = $this->gregorianToHijri((int) $date->format('Y'), (int) $date->format('n'), (int) $date->format('j'));

        return [
            'is_ramadhan' => $hijri['month'] === 9,
            'day'         => $hijri['day'],
            'month'       => $hijri['month'],
            'year'        => $hijri['year'],
            'source'      => 'algorithmic_conversion',
        ];
    }

    /**
     * Algoritma konversi penanggalan Gregorian ke Hijriah (Kuwaiti / Astronomical Algorithm).
     *
     * @return array{day: int, month: int, year: int}
     */
    protected function gregorianToHijri(int $year, int $month, int $day): array
    {
        if (function_exists('gregoriantojd')) {
            $jd = gregoriantojd($month, $day, $year);
        } else {
            // Manual Julian Day Calculation
            if ($month <= 2) {
                $year -= 1;
                $month += 12;
            }
            $a = (int) ($year / 100);
            $b = 2 - $a + (int) ($a / 4);
            $jd = (int) (365.25 * ($year + 4716)) + (int) (30.6001 * ($month + 1)) + $day + $b - 1524.5;
        }

        $l = $jd - 1948440 + 10632;
        $n = (int) (($l - 1) / 10631);
        $l = $l - 10631 * $n + 354;
        $j = ((int) ((10985 - $l) / 5316)) * ((int) ((50 * $l) / 17719)) + ((int) ($l / 5670)) * ((int) ((43 * $l) / 15238));
        $l = $l - ((int) ((30 - $j) / 15)) * ((int) ((17719 * $j) / 50)) - ((int) ($j / 16)) * ((int) ((15238 * $j) / 43)) + 29;
        $m = (int) ((24 * $l) / 709);
        $d = $l - (int) ((709 * $m) / 24);
        $y = 30 * $n + $j - 30;

        return [
            'day'   => (int) $d,
            'month' => (int) $m,
            'year'  => (int) $y,
        ];
    }

    /**
     * Template pesan teks pengingat Awal Ramadhan & Shalat Tarawih.
     */
    protected function buildAwalRamadhanMessage(int $hijriYear): string
    {
        return "*[PENGINGAT AWAL RAMADHAN & SHALAT TARAWIH]*\n\n"
             . "Marhaban Ya Ramadhan!\n"
             . "Alhamdulillah, hilal telah tampak dan malam ini kita resmi memasuki *1 Ramadhan {$hijriYear} H*.\n\n"
             . "*Agenda Utama Malam Ini:*\n"
             . "1. Menunaikan Shalat Isya berjamaah dilanjutkan Shalat Tarawih & Witir perdana di masjid.\n"
             . "2. Meluruskan niat puasa Ramadhan sebulan penuh semata-mata mengharapkan ridha Allah SWT.\n"
             . "3. Menyiapkan santap sahur bersama keluarga.\n\n"
             . "\"Barangsiapa yang berpuasa di bulan Ramadhan karena iman dan mengharapkan pahala, diampuni dosa-dosanya yang telah lalu.\" (HR. Bukhari & Muslim)\n\n"
             . "*DKM Hub — Bersama Memakmurkan Masjid*";
    }

    /**
     * Template pesan teks pengingat 7 Hari Terakhir Ramadhan.
     */
    protected function buildAkhirRamadhanMessage(int $hijriYear, int $hijriDay): string
    {
        return "*[PENGINGAT 7 HARI TERAKHIR RAMADHAN — HARI KE-{$hijriDay}]*\n\n"
             . "Bulan suci Ramadhan {$hijriYear} H kini memasuki rentang *7 hari terakhir* (malam-malam ganjil & sepuluh hari penutup).\n\n"
             . "*Fokus Amalan Utama:*\n"
             . "1. *Iktikaf di Masjid*: Menghidupkan malam-malam penutup dengan qiyamul lail, tilawah Al-Quran, dan zikir.\n"
             . "2. *Memburu Keutamaan Lailatul Qadar*: Perbanyak doa: _\"Allahumma innaka 'afuwwun tuhibbul 'afwa fa'fu 'anni\"_.\n"
             . "3. *Tunaikan Zakat Fitrah*: Salurkan Zakat Fitrah Anda dan keluarga lebih awal melalui Panitia Amil Zakat DKM Hub agar dapat didistribusikan kepada Mustahik tepat waktu sebelum shalat Idul Fitri.\n\n"
             . "Mari manfaatkan detik-detik berharga ini sebelum Ramadhan berlalu.\n\n"
             . "*DKM Hub — Bersama Memakmurkan Masjid*";
    }
}
