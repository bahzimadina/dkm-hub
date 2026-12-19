<?php

namespace App\Console\Commands;

use App\Jobs\KirimBroadcastWhatsapp;
use App\Models\BroadcastLog;
use Illuminate\Console\Command;

/**
 * FR-WA-03 — pemroses antrean broadcast TANPA worker eksternal.
 *
 * Mengambil broadcast_log berstatus 'queued' (id tertentu via --ids, atau
 * semua sisa antrean bila tanpa argumen) lalu mengirimnya SATU PER SATU
 * dengan jeda antar pesan (config masjid.whatsapp.broadcast_jeda, default
 * 9 dtk) supaya nomor WhatsApp tidak kena ban.
 *
 * Pemakaian:
 *   php artisan whatsapp:proses-broadcast --ids=12,13,14   # batch tertentu
 *   php artisan whatsapp:proses-broadcast                  # jaring pengaman: proses semua 'queued' tertua
 *
 * Dipicu otomatis oleh controller broadcast (proses latar) & scheduler
 * (routes/console.php) — admin TIDAK perlu menjalankan queue:work manual.
 */
class ProsesBroadcastWhatsapp extends Command
{
    protected $signature = 'whatsapp:proses-broadcast
                           {--ids= : Daftar id broadcast_log yang diproses, pisahkan koma}
                           {--jeda= : Jeda antar pesan dalam detik (override config)}';

    protected $description = 'Kirim broadcast_log antrean WhatsApp satu per satu dengan jeda (anti-ban), tanpa worker';

    public function handle(): int
    {
        $ids = $this->targetIds();
        if ($ids === []) {
            $this->info('Tidak ada pesan antrean yang perlu dikirim.');

            return self::SUCCESS;
        }

        $jeda = $this->option('jeda') !== null
            ? max(0, (int) $this->option('jeda'))
            : max(0, (int) config('masjid.whatsapp.broadcast_jeda', 9));

        $ok = 0;
        $gagal = 0;
        $total = count($ids);

        foreach ($ids as $idx => $id) {
            if (KirimBroadcastWhatsapp::kirimSatu($id)) {
                $ok++;
            } else {
                $gagal++;
            }

            // Jeda antar pesan (anti-ban) — dilewati utk pesan terakhir.
            if ($jeda > 0 && $idx < $total - 1) {
                sleep($jeda);
            }
        }

        $this->info("Proses broadcast selesai: {$ok}/{$total} terkirim, {$gagal} gagal (jeda ±{$jeda} dtk).");

        return $gagal === 0 ? self::SUCCESS : self::FAILURE;
    }

    protected function targetIds(): array
    {
        $raw = (string) $this->option('ids');

        if ($raw !== '') {
            $ids = array_values(array_filter(array_map('intval', explode(',', $raw))));

            return array_unique($ids);
        }

        // Tanpa --ids: jaring pengaman — proses 'queued' yang tertua & belum
        // sempat dikirim (>2 mnt, sisa batch yang prosesnya mati/crash).
        return BroadcastLog::query()
            ->where('status', 'queued')
            ->where('created_at', '<', now()->subMinutes(2))
            ->orderBy('id')
            ->limit(200)
            ->pluck('id')
            ->all();
    }
}
