<?php

namespace App\Jobs;

use App\Models\BroadcastLog;
use App\Services\WhatsAppBridgeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * FR-WA-03 / TECH §5.6, §11.5 — pengiriman satu pesan broadcast WhatsApp.
 *
 * TIDAK lagi wajib worker: pemanggil utama memakai KirimBroadcastWhatsapp::kirimSatu()
 * (inline/CLI latar dengan jeda anti-ban — lihat command whatsapp:proses-broadcast).
 * Kelas ini tetap ShouldQueue utk kompatibilitas job lama yang masih ada di tabel
 * jobs; handle() memakai kirimSatu() & melempar ulang agar retry queue bekerja.
 *
 * Alur: broadcast_log.status 'queued' → POST {bridge}/send (Baileys) →
 * 'sent' (+ dikirim_pada, pesan_id) bila sukses; bila gagal → 'failed'
 * (+ error_msg). Idempotent: kalau sudah 'sent' → abaikan.
 * Alamat bridge otomatis dari config (default http://127.0.0.1:3000).
 */
class KirimBroadcastWhatsapp implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public $tries = 3;

    public $backoff = [10, 30];

    public function __construct(public int $broadcastLogId)
    {
        $this->onQueue('whatsapp');
    }

    /**
     * Kirim SATU pesan seketika (tanpa queue), lalu perbarui broadcast_log.
     * Dipakai oleh: command whatsapp:proses-broadcast (CLI/latar), fallback
     * inline controller, dan handle() job queue.
     *
     * @return bool true = terkirim; false = gagal (status log 'failed').
     */
    public static function kirimSatu(int $broadcastLogId): bool
    {
        $log = BroadcastLog::query()->find($broadcastLogId);

        if (! $log) {
            return true; // baris sudah terhapus — anggap selesai
        }

        if ($log->status === 'sent') {
            return true; // sudah terkirim (idempotent)
        }

        $log->update(['status' => 'queued', 'attempts' => $log->attempts + 1]);

        try {
            $hasil = app(WhatsAppBridgeService::class)->sendText($log->nomor_tujuan, (string) $log->pesan);

            $log->update([
                'status'       => 'sent',
                'dikirim_pada' => now(),
                'pesan_id'     => $hasil['messageId'] !== '' ? $hasil['messageId'] : null,
                'error_msg'    => null,
            ]);

            return true;
        } catch (\Throwable $e) {
            $log->update([
                'status'    => 'failed',
                'error_msg' => substr($e->getMessage(), 0, 500),
            ]);

            return false;
        }
    }

    public function handle(): void
    {
        $ok = self::kirimSatu($this->broadcastLogId);

        if (! $ok) {
            // Biarkan queue me-retry (sampai $tries) → status akhir 'failed'.
            $log = BroadcastLog::query()->find($this->broadcastLogId);
            $error = $log->error_msg ?? 'Gagal kirim pesan WhatsApp.';
            throw new \RuntimeException($error);
        }
    }
}
