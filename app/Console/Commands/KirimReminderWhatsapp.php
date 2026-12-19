<?php

namespace App\Console\Commands;

use App\Jobs\KirimBroadcastWhatsapp;
use App\Models\BroadcastLog;
use App\Services\IntegrationConfigService;
use App\Services\IslamicCalendarService;
use Illuminate\Console\Command;

/**
 * Kirim reminder WhatsApp H-1 hari besar ke grup terdaftar.
 *
 * Dedupe: event yang sama (tanggal gregorian + hari-H) hanya dikirim
 * SEKALI per hari via penanda di integration_configs ('reminder.state').
 *
 * Pemakaian:
 *   php artisan whatsapp:reminder              # H-1 hari ini (jadwal 07:05)
 *   php artisan whatsapp:reminder --force      # kirim ulang walau sudah terkirim
 */
class KirimReminderWhatsapp extends Command
{
    protected $signature = 'whatsapp:reminder {--force : Kirim ulang walau penanda sudah ada}';

    protected $description = 'Kirim reminder H-1 hari besar Islam ke grup WhatsApp terdaftar';

    public function handle(IslamicCalendarService $kalender, IntegrationConfigService $cfg): int
    {
        $reminder = $kalender->getReminder(ignoreTime: true);

        if (! $reminder) {
            $this->info('Tidak ada hari besar dalam ambang reminder.');

            return self::SUCCESS;
        }
        if ((int) $reminder['days_remaining'] !== 1) {
            $this->info('Reminder WA hanya dikirim saat H-1. (Terdekat: ' . $reminder['event'] . ' H-' . $reminder['days_remaining'] . ')');

            return self::SUCCESS;
        }

        // Dedupe per (tanggal acara, H-1).
        $marker = $reminder['gregorian_date'] . '|H-1';
        $stateKey = 'reminder.state';
        $sudah = (string) $cfg->get($stateKey, '');
        if ($sudah === $marker && ! $this->option('force')) {
            $this->info('Reminder "' . $reminder['event'] . '" sudah dikirim hari ini — dilewati.');

            return self::SUCCESS;
        }

        // Daftar grup tujuan (disimpan via halaman Broadcast).
        $raw = $cfg->get(IntegrationConfigService::KEY_WA_GRUP_REMINDER, []);
        $grups = is_string($raw) ? (json_decode($raw, true) ?: []) : $raw;
        $grups = is_array($grups) ? array_values(array_filter(array_map('strval', $grups))) : [];

        if ($grups === []) {
            $this->warn('Belum ada grup reminder. Atur dulu di halaman Broadcast WhatsApp.');

            return self::SUCCESS;
        }

        $pesan = (string) $reminder['message'];
        $ok = 0;
        $gagal = 0;
        $jeda = max(0, (int) config('masjid.whatsapp.broadcast_jeda', 9));
        $logIds = [];

        foreach ($grups as $grupJid) {
            $log = BroadcastLog::create([
                'jadwal_reminder_id' => null,
                'nomor_tujuan'       => $grupJid,
                'pesan'              => $pesan,
                'status'             => 'queued',
                'sumber'             => 'reminder',
                'tipe_target'        => 'grup',
                'grup_jid'           => $grupJid,
            ]);
            $logIds[] = $log->id;
        }

        // FR-WA-03 (anti-ban): kirim LANGSUNG berjeda — tanpa worker queue.
        // Command ini berjalan di CLI (scheduler/button), jadi proses inline aman.
        $total = count($logIds);
        foreach ($logIds as $idx => $logId) {
            if (KirimBroadcastWhatsapp::kirimSatu($logId)) {
                $ok++;
            } else {
                $gagal++;
            }

            if ($jeda > 0 && $idx < $total - 1) {
                sleep($jeda);
            }
        }

        if ($gagal === 0) {
            $cfg->set($stateKey, $marker, false, 'Penanda reminder WA terakhir (dedupe)');
            $this->info('Reminder "' . $reminder['event'] . '" terkirim ke ' . $ok . ' grup (jeda ±' . $jeda . ' dtk).');
        } else {
            $this->error('Reminder: ' . $ok . ' grup terkirim, ' . $gagal . ' gagal. Penanda belum disimpan (coba lagi berikutnya).');
        }

        return $gagal === 0 ? self::SUCCESS : self::FAILURE;
    }
}
