<?php

namespace App\Http\Controllers;

use App\Jobs\KirimBroadcastWhatsapp;
use App\Models\BroadcastLog;
use App\Services\IntegrationConfigService;
use App\Services\WhatsAppBridgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * FR-WA-03 (manual) — Broadcast WhatsApp "ke Grup + Anggota".
 *
 * Admin memasukkan JID grup + pesan → sistem ambil daftar peserta
 * dari bridge (GET /chat/:id) → buat broadcast_log: 1 baris ke grup
 * (opsional) + 1 baris per anggota (opsional) → kirim langsung
 * (dispatchSync, tanpa butuh worker) → riwayat tampil di halaman.
 */
class AdminBroadcastController extends Controller
{
    /** Normalisasi JID grup: angka polos / nama tanpa domain → <id>@g.us. */
    protected function normalizeGroupJid(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }

        return str_ends_with($raw, '@g.us') || str_contains($raw, '@') ? $raw : $raw . '@g.us';
    }

    public function index(IntegrationConfigService $cfg): View
    {
        $raw = $cfg->get(IntegrationConfigService::KEY_WA_GRUP_REMINDER, []);
        $grupReminder = is_string($raw) ? (json_decode($raw, true) ?: []) : $raw;
        $grupReminder = is_array($grupReminder) ? array_values(array_filter(array_map('strval', $grupReminder))) : [];

        $logs = BroadcastLog::query()
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $statistik = [
            'total'   => BroadcastLog::count(),
            'sent'    => BroadcastLog::where('status', 'sent')->count(),
            'failed'  => BroadcastLog::where('status', 'failed')->count(),
            'antre'   => BroadcastLog::where('status', 'queued')->count(),
        ];

        return view('admin.broadcast.index', compact('grupReminder', 'logs', 'statistik'));
    }

    /** Pratinjau grup: ambil metadata + jumlah anggota dari bridge (AJAX). */
    public function preview(Request $request, WhatsAppBridgeService $bridge): JsonResponse
    {
        $request->validate(['grup_jid' => 'required|string|max:60']);

        try {
            $grup = $bridge->fetchGroup($this->normalizeGroupJid((string) $request->input('grup_jid')));
        } catch (Throwable $e) {
            return response()->json([
                'ok'    => false,
                'error' => 'Bridge tidak terjangkau atau grup tidak ditemukan. Pastikan ID grup benar & gateway Hermes hidup.',
            ], 422);
        }

        return response()->json([
            'ok'           => true,
            'nama_grup'    => $grup['name'],
            'jumlah'       => count($grup['participants']),
            'peserta'      => array_slice($grup['participants'], 0, 10),
            'total_peserta'=> count($grup['participants']),
        ]);
    }

    /** Kirim broadcast ke grup + semua anggotanya. */
    public function send(Request $request, WhatsAppBridgeService $bridge): RedirectResponse
    {
        $validated = $request->validate([
            'grup_jid'         => ['required', 'string', 'max:60'],
            'pesan'            => ['required', 'string', 'min:3', 'max:4000'],
            'sertakan_grup'    => 'nullable|boolean',
            'sertakan_anggota' => 'nullable|boolean',
        ]);

        $grupJid = $this->normalizeGroupJid((string) $validated['grup_jid']);
        $pesan = trim((string) $validated['pesan']);
        $keGrup = (bool) $request->boolean('sertakan_grup');
        $keAnggota = (bool) $request->boolean('sertakan_anggota');

        if (! $keGrup && ! $keAnggota) {
            return redirect()->route('admin.broadcast.index')
                ->withErrors(['sasaran' => 'Pilih minimal satu sasaran: grup dan/atau anggota.']);
        }

        try {
            $grup = $bridge->fetchGroup($grupJid);
        } catch (Throwable $e) {
            return redirect()->route('admin.broadcast.index')
                ->withErrors(['grup_jid' => 'Grup tidak bisa dijangkau dari bridge. Cek ID grup & pastikan gateway Hermes hidup.']);
        }

        $targets = [];
        if ($keGrup) {
            $targets[] = ['chat' => $grupJid, 'tipe' => 'grup'];
        }
        if ($keAnggota) {
            foreach ($grup['participants'] as $lid) {
                $targets[] = ['chat' => $lid, 'tipe' => 'pribadi'];
            }
        }

        if ($targets === []) {
            return redirect()->route('admin.broadcast.index')
                ->withErrors(['sasaran' => 'Grup tidak memiliki anggota yang bisa dikirimi pesan.']);
        }

        // FR-WA-03 (anti-ban): kirim berjeda otomatis — TANPA perlu menjalankan
        // queue worker manual. Mode:
        //  - broadcast_otomatis=true  (default): proses latar (CLI terpisah)
        //    atau fallback inline bila proses latar tak bisa dibuat.
        //  - broadcast_otomatis=false : pertahankan antrean Laravel queue lama
        //    (butuh `php artisan queue:work --queue=whatsapp`).
        $otomatis = (bool) config('masjid.whatsapp.broadcast_otomatis', true);
        $jeda = max(0, (int) config('masjid.whatsapp.broadcast_jeda', 9));

        $logIds = [];
        DB::beginTransaction();
        try {
            foreach ($targets as $t) {
                $log = BroadcastLog::create([
                    'nomor_tujuan' => $t['chat'],
                    'pesan'        => $pesan,
                    'status'       => 'queued',
                    'attempts'     => 0,
                    'sumber'       => 'manual',
                    'tipe_target'  => $t['tipe'],
                    'grup_jid'     => $grupJid,
                ]);
                $logIds[] = $log->id;
            }
            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();

            return redirect()->route('admin.broadcast.index')
                ->withErrors(['error' => 'Gagal menyiapkan antrean broadcast: ' . substr($e->getMessage(), 0, 200)]);
        }

        $total = count($logIds);

        // Mode 1 — proses otomatis (default).
        if ($otomatis) {
            if ($this->jalankanLatar($logIds, $jeda)) {
                $estimasiMenit = $jeda > 0 ? (int) ceil((($total - 1) * $jeda) / 60) : 0;
                $msg = "Broadcast otomatis: {$total} pesan sedang dikirim berjeda ±{$jeda} dtk (anti-ban)."
                    . ($estimasiMenit > 0 ? " Estimasi selesai ±{$estimasiMenit} menit. Pantau status di riwayat." : '');

                return redirect()->route('admin.broadcast.index')->with('success', $msg);
            }

            // Fallback: proses inline di request ini (tetap otomatis, berjeda).
            [$ok, $gagal, $detail] = $this->prosesInline($logIds, $jeda);
            $msg = "Broadcast selesai otomatis: {$ok}/{$total} terkirim, {$gagal} gagal.";

            return $this->redirectHasil($msg, $gagal, $detail);
        }

        // Mode 2 — antrean Laravel queue (untuk yang sengaja memakai worker).
        $ok = 0;
        $gagal = 0;
        $detailGagal = [];
        foreach ($logIds as $i => $logId) {
            try {
                KirimBroadcastWhatsapp::dispatch($logId)
                    ->onQueue('whatsapp')
                    ->delay(now()->addSeconds($i * max(1, $jeda)));
                $ok++;
            } catch (Throwable $e) {
                $gagal++;
                $detailGagal[] = $logId . ': ' . substr($e->getMessage(), 0, 120);
            }
        }
        $msg = "Broadcast diantrekan (mode worker): {$ok}/{$total} masuk antrean, jeda ±{$jeda} dtk."
            . ' Jalankan: php artisan queue:work --queue=whatsapp';

        return $this->redirectHasil($msg, $gagal, $detailGagal);
    }

    /**
     * Jalankan batch di proses PHP CLI terpisah (latar) supaya request tidak
     * menggantung selama berjam-jam. Sukses = proses berhasil di-spawn.
     */
    protected function jalankanLatar(array $logIds, int $jeda): bool
    {
        if ($logIds === [] || app()->runningUnitTests()) {
            return false; // unit test → selalu jalur inline (hermetic, tanpa sleep)
        }

        if (! config('masjid.whatsapp.broadcast_spawn_latar', true)) {
            return false;
        }

        try {
            $ids = implode(',', $logIds);
            $args = 'whatsapp:proses-broadcast --ids=' . $ids . ($jeda > 0 ? ' --jeda=' . $jeda : '');
            $php = (string) (PHP_BINARY ?: 'php');
            $artisan = base_path('artisan');

            // Windows: start /B — proses independen, output dibuang ke NUL.
            if (PHP_OS_FAMILY === 'Windows') {
                $cmd = 'start "" /B "' . $php . '" "' . $artisan . '" ' . $args . ' > NUL 2>&1';
            } else {
                $cmd = 'nohup "' . $php . '" "' . $artisan . '" ' . $args . ' > /dev/null 2>&1 &';
            }

            $handle = @popen($cmd, 'r');
            if (is_resource($handle)) {
                pclose($handle);

                return true;
            }
        } catch (Throwable $e) {
            // jatuh ke fallback inline
        }

        return false;
    }

    /** Proses inline (request/CLI sama): kirim berurutan dengan jeda. */
    protected function prosesInline(array $logIds, int $jeda): array
    {
        $ok = 0;
        $gagal = 0;
        $detail = [];
        $total = count($logIds);

        foreach ($logIds as $idx => $logId) {
            if (KirimBroadcastWhatsapp::kirimSatu($logId)) {
                $ok++;
            } else {
                $gagal++;
                $detail[] = $logId . ': ' . $this->pesanGagal($logId);
            }

            if ($jeda > 0 && $idx < $total - 1) {
                sleep($jeda);
            }
        }

        return [$ok, $gagal, $detail];
    }

    protected function pesanGagal(int $logId): string
    {
        $log = BroadcastLog::query()->find($logId);

        return $log && $log->error_msg ? substr($log->error_msg, 0, 120) : 'gagal kirim';
    }

    protected function redirectHasil(string $msg, int $gagal, array $detail): RedirectResponse
    {
        if ($gagal > 0) {
            return redirect()->route('admin.broadcast.index')
                ->with('warning', $msg)
                ->with('gagal_detail', array_slice($detail, 0, 5));
        }

        return redirect()->route('admin.broadcast.index')->with('success', $msg);
    }

    /** Simpan daftar grup penerima reminder otomatis. */
    public function storeSettings(Request $request, IntegrationConfigService $cfg): RedirectResponse
    {
        $raw = trim((string) $request->input('grup_reminder', ''));
        $jids = $raw === ''
            ? []
            : array_values(array_filter(array_map(
                fn ($baris) => $this->normalizeGroupJid(trim((string) $baris)),
                preg_split('/[\r\n,]+/', $raw) ?: []
            )));

        $cfg->set(IntegrationConfigService::KEY_WA_GRUP_REMINDER, $jids, false, 'Grup penerima reminder WhatsApp otomatis');

        return redirect()->route('admin.broadcast.index')
            ->with('success', count($jids) . ' grup reminder disimpan.');
    }

    /** Jalankan reminder H-1 sekarang (untuk uji manual). */
    public function runReminder(): RedirectResponse
    {
        $exit = Artisan::call('whatsapp:reminder');

        $keluar = trim(Artisan::output());

        return redirect()->route('admin.broadcast.index')
            ->with($exit === 0 ? 'success' : 'warning', 'Reminder: ' . ($keluar !== '' ? $keluar : 'selesai.'));
    }
}
