<?php

namespace App\Console\Commands;

use App\Jobs\KirimBroadcastWhatsapp;
use App\Models\BroadcastLog;
use App\Models\JadwalReminder;
use App\Services\IntegrationConfigService;
use Illuminate\Console\Command;

/**
 * Kirim jadwal reminder yang sudah jatuh tempo (revisi 2026-09-16).
 *
 * Sebelumnya tabel `jadwal_reminders` tidak dibaca proses apa pun, sehingga
 * toggle Aktif/Nonaktif dan kolom `waktu_kirim` tidak berdampak ke sistem.
 * Command ini:
 *  - hanya mengambil reminder `status_aktif = true`
 *  - hanya yang `waktu_kirim <= sekarang`
 *  - melewati reminder yang sudah pernah diantrekan (ada broadcast_log dengan
 *    `jadwal_reminder_id` yang sama) → anti dobel dengan pengiriman saat create.
 */
class KirimJadwalReminderCommand extends Command
{
    protected $signature = 'reminder:dispatch {--force : Kirim ulang walau sudah pernah diantrekan}';

    protected $description = 'Kirim jadwal reminder (halaman Reminder) yang sudah jatuh tempo ke grup WhatsApp';

    public function handle(IntegrationConfigService $cfg): int
    {
        $raw = $cfg->get(IntegrationConfigService::KEY_WA_GRUP_REMINDER, []);
        $grups = is_string($raw) ? (json_decode($raw, true) ?: []) : $raw;
        $grups = is_array($grups) ? array_values(array_filter(array_map('strval', $grups))) : [];

        $jatuhTempo = JadwalReminder::where('status_aktif', true)
            ->whereNotNull('waktu_kirim')
            ->where('waktu_kirim', '<=', now())
            ->orderBy('waktu_kirim')
            ->get();

        if ($jatuhTempo->isEmpty()) {
            $this->info('Tidak ada jadwal reminder yang jatuh tempo.');

            return self::SUCCESS;
        }

        if ($grups === []) {
            $this->warn('Belum ada grup WhatsApp reminder — atur dulu di halaman Broadcast WhatsApp.');

            return self::SUCCESS;
        }

        $total = 0;

        foreach ($jatuhTempo as $reminder) {
            $sudahDiantrekan = BroadcastLog::where('jadwal_reminder_id', $reminder->id)->exists();

            if ($sudahDiantrekan && ! $this->option('force')) {
                continue;
            }

            $target = 0;

            foreach ($grups as $grupJid) {
                $log = BroadcastLog::create([
                    'jadwal_reminder_id' => $reminder->id,
                    'nomor_tujuan'       => $grupJid,
                    'pesan'              => (string) $reminder->isi_pesan,
                    'status'             => 'queued',
                    'sumber'             => 'reminder',
                    'tipe_target'        => 'grup',
                    'grup_jid'           => $grupJid,
                ]);

                KirimBroadcastWhatsapp::dispatch($log->id);
                $target++;
            }

            $total += $target;
            $this->line("• {$reminder->jenis} ({$reminder->waktu_kirim}) → {$target} pesan");
        }

        $this->info("Selesai. {$total} pesan reminder diantrekan.");

        return self::SUCCESS;
    }
}
