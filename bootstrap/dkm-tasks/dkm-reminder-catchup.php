<?php

/**
 * DKM Hub — sumber data jadwal reminder (halaman Reminder /admin/modul/reminder)
 * untuk cron "catch-up" milik Hermes.
 *
 * Dipakai oleh ~/.hermes/scripts/dkm_reminder_catchup.py (cron Hermes tiap 5 menit).
 * Ketika penjadwal Laravel mati / MySQL sempat putus, skrip ini yang memastikan
 * pengingat hari itu tetap terkirim setelah sistem kembali online.
 *
 * Mode:
 *   php dkm-reminder-catchup.php due [--max-age-hours=24]
 *       -> JSON satu baris: {ok, now, targets[], due[], stale[]}
 *   php dkm-reminder-catchup.php mark <id> <jid> <sent|failed> [pesan_error]
 *       -> catat riwayat pengiriman ke broadcast_log (sumber=hermes_catchup)
 *
 * Hanya membaca/menulis tabel yang sama dengan halaman Reminder + Riwayat Broadcast,
 * jadi tidak ada data kembar dan pengingat tidak mungkin terkirim dua kali dari sisi
 * Laravel (reminder:dispatch melewati reminder yang sudah punya baris broadcast_log).
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');

$root = dirname(__DIR__, 2);

try {
    require $root . '/vendor/autoload.php';
    $app = require_once $root . '/bootstrap/app.php';
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
} catch (\Throwable $e) {
    echo json_encode(['ok' => false, 'stage' => 'bootstrap', 'error' => $e->getMessage()]) . "\n";
    exit(2);
}

use App\Models\BroadcastLog;
use App\Models\JadwalReminder;
use App\Services\IntegrationConfigService;

$mode = $argv[1] ?? 'due';

try {
    $cfg = app(IntegrationConfigService::class);
    $raw = $cfg->get(IntegrationConfigService::KEY_WA_GRUP_REMINDER, []);
    $targets = is_string($raw) ? (json_decode($raw, true) ?: []) : $raw;
    $targets = is_array($targets) ? array_values(array_filter(array_map('strval', $targets))) : [];

    if ($mode === 'due') {
        $maxAge = 24;
        $includeId = 0;
        foreach ($argv as $a) {
            if (str_starts_with($a, '--max-age-hours=')) {
                $maxAge = (int) substr($a, 16);
            }
            // QA saja: ikutkan satu reminder NONAKTIF (supaya penjadwal Laravel
            // tidak mengantrekannya ke grup saat diuji).
            if (str_starts_with($a, '--include-id=')) {
                $includeId = (int) substr($a, 13);
            }
        }

        $now = now();
        $cutoff = $now->copy()->subHours($maxAge);
        $queuedFresh = $now->copy()->subMinutes(20);

        $rows = JadwalReminder::where('status_aktif', true)
            ->whereNotNull('waktu_kirim')
            ->where('waktu_kirim', '<=', $now)
            ->orderBy('waktu_kirim')
            ->get();

        if ($includeId > 0) {
            $extra = JadwalReminder::where('id', $includeId)
                ->whereNotNull('waktu_kirim')
                ->where('waktu_kirim', '<=', $now)
                ->first();

            if ($extra && ! $rows->contains('id', $extra->id)) {
                $rows->push($extra);
            }
        }

        $due = [];
        $stale = [];

        foreach ($rows as $r) {
            $logs = BroadcastLog::where('jadwal_reminder_id', $r->id)
                ->orderByDesc('id')
                ->get(['status', 'sumber', 'created_at', 'dikirim_pada', 'error_msg']);

            $item = [
                'id'          => (int) $r->id,
                'jenis'       => (string) $r->jenis,
                'waktu_kirim' => optional($r->waktu_kirim)->format('Y-m-d H:i:s'),
                'pesan'       => (string) $r->isi_pesan,
                'rows'        => $logs->count(),
                'sent_rows'   => $logs->where('status', 'sent')->count(),
                'fresh_queue' => $logs->contains(fn ($l) => $l->status === 'queued' && $l->created_at && $l->created_at->gte($queuedFresh)),
                'last_status' => optional($logs->first())->status,
                'last_sumber' => optional($logs->first())->sumber,
                'last_error'  => (string) optional($logs->first())->error_msg,
            ];

            if ($r->waktu_kirim->lt($cutoff)) {
                $item['keterangan'] = "jatuh tempo > {$maxAge} jam lalu";
                $stale[] = $item;
            } else {
                $due[] = $item;
            }
        }

        echo json_encode([
            'ok'      => true,
            'now'     => $now->format('Y-m-d H:i:s'),
            'targets' => $targets,
            'due'     => $due,
            'stale'   => $stale,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        exit(0);
    }

    if ($mode === 'mark') {
        $id = (int) ($argv[2] ?? 0);
        $jid = (string) ($argv[3] ?? '');
        $status = (string) ($argv[4] ?? 'sent');
        $err = (string) ($argv[5] ?? '');

        if ($id <= 0 || $jid === '' || ! in_array($status, ['sent', 'failed'], true)) {
            echo json_encode(['ok' => false, 'error' => 'argumen mark tidak lengkap']) . "\n";
            exit(2);
        }

        $reminder = JadwalReminder::find($id);

        if (! $reminder) {
            echo json_encode(['ok' => false, 'error' => 'reminder tidak ditemukan']) . "\n";
            exit(2);
        }

        $log = BroadcastLog::create([
            'jadwal_reminder_id' => $reminder->id,
            'nomor_tujuan'       => $jid,
            'pesan'              => (string) $reminder->isi_pesan,
            'status'             => $status,
            'sumber'             => 'hermes_catchup',
            'tipe_target'        => 'grup',
            'grup_jid'           => $jid,
            'attempts'           => 1,
            'error_msg'          => $status === 'failed' ? $err : null,
            'dikirim_pada'       => $status === 'sent' ? now() : null,
        ]);

        echo json_encode(['ok' => true, 'log_id' => (int) $log->id, 'status' => $status]) . "\n";
        exit(0);
    }

    if ($mode === 'marker') {
        // Baca (tanpa argumen) / tulis (dengan argumen) penanda reminder WA
        // `reminder.state` yang dipakai command Laravel whatsapp:reminder —
        // supaya pengingat H-1 hari besar tidak terkirim dua kali.
        $val = $argv[2] ?? null;

        if (is_string($val) && $val !== '') {
            $cfg->set('reminder.state', $val, false, 'Penanda reminder WA terakhir (dedupe)');
        }

        echo json_encode([
            'ok'             => true,
            'reminder_state' => (string) $cfg->get('reminder.state', ''),
            'targets'        => $targets,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        exit(0);
    }

    echo json_encode(['ok' => false, 'error' => "mode tidak dikenal: {$mode}"]) . "\n";
    exit(2);
} catch (\Throwable $e) {
    echo json_encode(['ok' => false, 'stage' => $mode, 'error' => $e->getMessage()]) . "\n";
    exit(2);
}
