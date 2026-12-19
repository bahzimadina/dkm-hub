<?php

namespace App\Http\Controllers;

use App\Services\IntegrationConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/**
 * Halaman Integrasi Sistem (FR-ADM-02).
 *
 * Semua angka/status di halaman ini BERSIFAT DINAMIS:
 * dibaca dari database & config/masjid.php — bukan hardcode.
 * Endpoint webhook di-self-check lewat HTTP publik (cache 60 dtk)
 * supaya halaman tahu apakah tunnel ngrok benar-benar hidup.
 */
class AdminIntegrasiController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.integrasi.index', [
            'tab'       => $request->route('tab') ?? $request->query('tab', ''),
            'whatsapp'  => $this->whatsappData(),
            'verifikasi'=> $this->verifikasiData(),
            'services'  => $this->serviceStatuses(),
            'diproses'  => now()->format('d M Y H:i:s'),
        ]);
    }

    /**
     * Simpan pengaturan & kredensial integrasi dari form (FR-ADM-02).
     * Kredensial disimpan TERENKRIPSI (IntegrationConfigService).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'aktif'            => 'nullable|boolean',
            'nomor_terhubung'  => 'nullable|string|max:20|regex:/^[0-9]*$/',
            'mode_grup'        => 'required|in:open,allowlist,pairing',
            'require_mention'  => 'nullable|boolean',
            'obrolan_santai'   => 'nullable|boolean',
            'blokir_untuk'     => 'required|in:jemaah_saja,non_super_admin,semua',
            'group_allow_from' => 'nullable|string|max:2000',
        ]);

        // Parse textarea JID grup → array, normalisasi "<id>@g.us".
        $allowFrom = $this->parseGroupJids((string) ($validated['group_allow_from'] ?? ''));

        // Mode allowlist WAJIB punya minimal satu JID grup.
        if ($validated['mode_grup'] === 'allowlist' && count($allowFrom) === 0) {
            return redirect()->back()->withInput()
                ->withErrors(['group_allow_from' => 'Saat mode allowlist, isi minimal satu JID grup (format: 120363430663023529@g.us).']);
        }

        $svc = app(IntegrationConfigService::class);

        // Setting operasional (non-rahasia, plaintext di DB).
        $svc->set(IntegrationConfigService::KEY_WA_AKTIF, $request->boolean('aktif'), false, 'Master switch layanan WhatsApp');
        $svc->set(IntegrationConfigService::KEY_WA_NOMOR, (string) ($validated['nomor_terhubung'] ?? ''), false, 'Nomor gateway WhatsApp');
        $svc->set(IntegrationConfigService::KEY_WA_MODE_GRUP, (string) $validated['mode_grup'], false, 'Mode grup gateway');
        $svc->set(IntegrationConfigService::KEY_WA_REQUIRE_MENTION, $request->boolean('require_mention'), false, 'Bot hanya menjawab saat @mention');
        $svc->set(IntegrationConfigService::KEY_WA_OBROLAN_SANTAI, $request->boolean('obrolan_santai'), false, 'FR-WA-06: balas pesan di luar topik dengan obrolan santai');
        $svc->set(IntegrationConfigService::KEY_WA_BLOKIR_UNTUK, (string) $validated['blokir_untuk'], false, 'FR-ADM-02: siapa yang diblokir saat layanan WhatsApp nonaktif');
        $svc->set(IntegrationConfigService::KEY_WA_GROUP_ALLOW_FROM, $allowFrom, false, 'Daftar JID grup yang dilayani (mode allowlist)');

        return redirect()->route('admin.integrasi.whatsapp')
            ->with('success', 'Pengaturan WhatsApp tersimpan dan langsung berlaku.');
    }

    /**
     * Parse textarea JID: pisah baris/koma, normalisasi bare id → "<id>@g.us".
     *
     * @return array<int, string>
     */
    protected function parseGroupJids(string $raw): array
    {
        $parts = preg_split('/[\r\n,;]+/', $raw) ?: [];
        $out = [];

        foreach ($parts as $p) {
            $p = trim((string) $p);
            if ($p === '') {
                continue;
            }
            $p = ltrim(rtrim($p, '/'), '/');
            if (preg_match('/^\d+$/', $p)) {
                $p = $p . '@g.us';
            }
            if (str_ends_with($p, '@g.us')) {
                $out[] = $p;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * Terapkan pengaturan ke gateway (tulis ~/.hermes/config.yaml + restart).
     * Menulis payload JSON lalu memanggil script WSL dkm-wa-sync.sh.
     */
    public function applyToGateway()
    {
        $svc = app(IntegrationConfigService::class);

        $payload = [
            'group_policy'     => (string) $svc->get(IntegrationConfigService::KEY_WA_MODE_GRUP, 'open'),
            'require_mention'  => (bool) $svc->get(IntegrationConfigService::KEY_WA_REQUIRE_MENTION, true),
        ];
        $allowFrom = $svc->get(IntegrationConfigService::KEY_WA_GROUP_ALLOW_FROM, []);
        if (is_string($allowFrom) && $allowFrom !== '') {
            $allowFrom = json_decode($allowFrom, true) ?: [];
        }
        $payload['group_allow_from'] = is_array($allowFrom) ? array_values(array_filter($allowFrom, 'is_string')) : [];

        if ($payload['group_policy'] === 'allowlist' && count($payload['group_allow_from']) === 0) {
            return redirect()->route('admin.integrasi.whatsapp')
                ->with('error', 'Tidak dapat diterapkan: mode allowlist tanpa daftar JID grup.');
        }

        try {
            // File sync/result ditaruh di TEMP (tanpa spasi) — argumen wsl.exe
            // tidak tahan path ber-spasi ("System Masjid", "Project 1").
            $tmp = rtrim(sys_get_temp_dir(), '\\/');
            $syncFile = $tmp . DIRECTORY_SEPARATOR . 'dkm-wa-sync.json';
            $resultFile = $tmp . DIRECTORY_SEPARATOR . 'dkm-wa-sync-result.json';

            file_put_contents($syncFile, json_encode($payload, JSON_UNESCAPED_SLASHES));
            @unlink($resultFile);

            $syncWsl = $this->wslPath($syncFile);
            $resWsl = $this->wslPath($resultFile);
            $cfgWsl = '/home/zenith/.hermes/config.yaml';
            $script = '/home/zenith/.hermes/dkm-wa-sync.sh';

            if (! function_exists('shell_exec')) {
                throw new \RuntimeException('Fungsi shell_exec nonaktif di PHP — tidak bisa memanggil wsl.exe.');
            }

            @set_time_limit(120);
            $out = shell_exec(
                'wsl.exe -d Ubuntu bash ' . escapeshellarg($script) . ' '
                . escapeshellarg($syncWsl) . ' ' . escapeshellarg($resWsl) . ' ' . escapeshellarg($cfgWsl) . ' 2>&1'
            );

            $result = null;
            if (is_file($resultFile)) {
                $result = json_decode((string) file_get_contents($resultFile), true);
            }
            @unlink($syncFile);

            if ($result && ! empty($result['ok'])) {
                return redirect()->route('admin.integrasi.whatsapp')
                    ->with('success', 'Gateway disinkronkan: ' . ($result['message'] ?? 'OK'));
            }

            $detail = $result['message'] ?? trim((string) $out) ?: 'tanpa detail';

            return redirect()->route('admin.integrasi.whatsapp')
                ->with('error', 'Sinkronisasi ke gateway gagal: ' . $detail);
        } catch (\Throwable $e) {
            return redirect()->route('admin.integrasi.whatsapp')
                ->with('error', 'Sinkronisasi ke gateway gagal: ' . $e->getMessage());
        }
    }

    /** Ubah path Windows (C:\...) → path WSL (/mnt/c/...). */
    protected function wslPath(string $win): string
    {
        $p = str_replace('\\', '/', $win);
        if (preg_match('#^([A-Za-z]):/?(.*)$#', $p, $m)) {
            return '/mnt/' . strtolower($m[1]) . '/' . $m[2];
        }

        return $p;
    }

    /**
     * Data integrasi WhatsApp: konfigurasi + aktivitas nyata dari DB.
     */
    protected function whatsappData(): array
    {
        $cfg = app(IntegrationConfigService::class);

        $transaksiBotHariIni = null;
        $transaksiBotTotal   = null;
        if (Schema::hasTable('kas_transaksi')) {
            $q = fn ($base) => $base->whereIn('sumber', ['whatsapp_ai', 'auto_transfer']);
            $transaksiBotHariIni = (clone $q(DB::table('kas_transaksi')))
                ->whereDate('tanggal', now()->toDateString())->count();
            $transaksiBotTotal = $q(DB::table('kas_transaksi'))->count();
        }

        // group_allow_from disimpan sebagai JSON string di DB → decode.
        $allowFrom = $cfg->get(IntegrationConfigService::KEY_WA_GROUP_ALLOW_FROM, []);
        if (is_string($allowFrom) && $allowFrom !== '') {
            $allowFrom = json_decode($allowFrom, true) ?: [];
        }
        $allowFrom = is_array($allowFrom) ? array_values(array_filter($allowFrom, 'is_string')) : [];

        return [
            'aktif'              => (bool) $cfg->get(IntegrationConfigService::KEY_WA_AKTIF, true),
            'nomor_terhubung'    => (string) $cfg->get(IntegrationConfigService::KEY_WA_NOMOR, ''),
            'mode_grup'          => (string) $cfg->get(IntegrationConfigService::KEY_WA_MODE_GRUP, 'open'),
            'require_mention'    => (bool) $cfg->get(IntegrationConfigService::KEY_WA_REQUIRE_MENTION, true),
            'obrolan_santai'     => (bool) $cfg->get(IntegrationConfigService::KEY_WA_OBROLAN_SANTAI, true),
            'blokir_untuk'       => (string) $cfg->get(IntegrationConfigService::KEY_WA_BLOKIR_UNTUK, 'jemaah_saja'),
            'bridge_url'         => (string) config('masjid.whatsapp.bridge_url', 'http://127.0.0.1:3000'),
            'group_allow_from'   => $allowFrom,
            'endpoint_inbound'   => '/whatsapp/inbound',
            'endpoint_faq'       => '/whatsapp/faq',
            'bridge'             => $this->bridgeStatus(),
            'transaksi_hari_ini' => $transaksiBotHariIni,
            'transaksi_total'    => $transaksiBotTotal,
            // 24 jam terakhir (fallback bila 'hari ini' server beda zona).
            'transaksi_24jam'    => $this->transaksiBotWindow(24),
            'webhook'            => $this->webhookStatus(),
        ];
    }

    protected function transaksiBotWindow(int $jam): ?int
    {
        if (! Schema::hasTable('kas_transaksi')) {
            return null;
        }

        return DB::table('kas_transaksi')
            ->whereIn('sumber', ['whatsapp_ai', 'auto_transfer'])
            ->where('tanggal', '>=', now()->subHours($jam)->toDateString())
            ->count();
    }

    /**
     * Antrian & statistik verifikasi bukti transfer (OCR).
     */
    protected function verifikasiData(): array
    {
        if (! Schema::hasTable('transaksi_transfer')) {
            return [
                'tersedia'   => false,
                'total'      => null,
                'pending'    => null,
                'terverifikasi' => null,
                'antrian'    => [],
            ];
        }

        $t = DB::table('transaksi_transfer');

        return [
            'tersedia'   => true,
            'total'      => (clone $t)->count(),
            // F-BUG (crosscheck owner 2026-10-16): badge "Menunggu Verifikasi"
            // di dashboard HARUS cuma hitung transfer yg SUDAH ada bukti
            // upload-nya -- konsisten dgn AdminZakatController::verifikasi()
            // yg cuma nampilkan whereNotNull('bukti_transfer_url'). Tanpa
            // filter ini, badge bisa bilang "2 menunggu" padahal keduanya
            // belum ada buktinya sama sekali (jemaah belum upload), jadi
            // pas diklik halaman verifikasi kosong -- membingungkan admin.
            'pending'    => (clone $t)->where('status_verifikasi', 'pending')->whereNotNull('bukti_transfer_url')->count(),
            'terverifikasi' => (clone $t)->where('status_verifikasi', 'terverifikasi')->count(),
            'antrian'    => (clone $t)
                ->where('status_verifikasi', 'pending')
                ->whereNotNull('bukti_transfer_url')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(['id', 'jenis_pembayaran', 'nominal', 'kode_unik', 'rekening_tujuan', 'nomor_referensi', 'waktu_transaksi', 'created_at']),
        ];
    }

    /**
     * Status layanan nyata: DB, queue, webhook publik, konfigurasi.
     */
    protected function serviceStatuses(): array
    {
        $services = [];

        // 1. Database — ping sungguhan.
        $t0 = microtime(true);
        try {
            DB::connection()->getPdo()->query('SELECT 1');
            $services[] = $this->svc('Database Masjid', '', 'online', round((microtime(true) - $t0) * 1000, 1) . ' ms', 'Aman terkoneksi', 'database');
        } catch (\Throwable $e) {
            $services[] = $this->svc('Database Masjid', '', 'offline', '—', 'Gagal koneksi', 'database');
        }

        // 2. Antrian pekerjaan (broadcast & reminder).
        if (Schema::hasTable('jobs')) {
            $pending = DB::table('jobs')->count();
            $services[] = $this->svc(
                'Antrian Pekerjaan (Broadcast/Reminder)',
                '',
                $pending > 0 ? 'warning' : 'online',
                '—',
                $pending > 0 ? $pending . ' pesan menunggu dikirim' : 'Kosong — siap memproses broadcast & reminder',
                'sync'
            );
        } else {
            $services[] = $this->svc('Antrian Pekerjaan (Broadcast/Reminder)', '', 'warning', '—', 'Tabel antrian belum ada', 'sync');
        }

        // 3. Akses publik (tunnel) — self-check via alamat publik.
        $wh = $this->webhookStatus();
        $services[] = $this->svc(
            'Akses Website dari Luar',
            (string) parse_url($wh['base'], PHP_URL_HOST),
            $wh['online'] ? 'online' : 'offline',
            $wh['latency'],
            $wh['online']
                ? 'Website bisa diakses jemaah — bot siap melayani'
                : 'Alamat publik tidak terjangkau (periksa tunnel/ngrok)',
            'public'
        );

        // 4. Koneksi aplikasi bot WhatsApp — cek live ke bridge.
        $bridge = $this->bridgeStatus();
        $services[] = $this->svc(
            'Koneksi Aplikasi Bot WhatsApp',
            '',
            $bridge['online'] ? 'online' : 'offline',
            $bridge['latency'],
            $bridge['online']
                ? 'Bot hidup — siap kirim & terima pesan'
                : 'Aplikasi bot (Hermes) tidak terhubung — cek apakah sedang berjalan',
            'chat'
        );

        // 5. Rekening resmi (sumber tunggal website).
        $rek = config('masjid.rekening', []);
        $services[] = $this->svc(
            'Rekening Resmi Zakat/Infak',
            ($rek['bank'] ?? '') . ' - ' . ($rek['nomor'] ?? ''),
            'online',
            '—',
            'Sumber: rekening resmi masjid (dipakai bot & form donasi)',
            'account_balance'
        );

        return $services;
    }

    protected function svc(string $name, string $endpoint, string $status, string $latency, string $desc, string $icon): array
    {
        return compact('name', 'endpoint', 'status', 'latency', 'desc', 'icon');
    }

    /**
     * Status koneksi Bridge WhatsApp (Baileys): GET /health ke port
     * bridge (default 127.0.0.1:3000). Cache 30 dtk — bukan data tempelan.
     *
     * F-UI-6 (audit): sebelumnya selalu tampil "offline" padahal bot
     * sungguhan online. Dua akar masalah:
     * 1. Endpoint yang dicek (/messages) bukan endpoint status — endpoint
     *    status yang benar adalah /health (balas {"status":"connected",...}).
     * 2. Laravel jalan DI DALAM container Docker, sedangkan bridge WhatsApp
     *    jalan di HOST (WSL). "127.0.0.1" di dalam container menunjuk ke
     *    container itu sendiri, bukan host — jadi dari dalam container
     *    127.0.0.1:3000 selalu connection-refused walau bridge di host hidup.
     *    Butuh host.docker.internal untuk menjangkau host, TAPI bridge
     *    menolak Host header selain loopback ("Invalid Host header. Bridge
     *    accepts loopback hosts only.") — jadi request ke host.docker.internal
     *    harus kirim header Host: 127.0.0.1 supaya lolos pengecekan itu.
     */
    protected function bridgeStatus(): array
    {
        return Cache::remember('integrasi_bridge_status', 30, function () {
            $base = (string) config('masjid.whatsapp.bridge_url', 'http://127.0.0.1:3000');

            // Coba apa adanya dulu (benar kalau app TIDAK jalan di Docker).
            $result = $this->pingBridgeHealth($base);

            // Kalau gagal dan base memang loopback, kemungkinan kita di
            // dalam container — coba lewat host.docker.internal dengan
            // header Host dipalsukan jadi loopback (satu-satunya cara
            // bridge mau menjawab, lihat komentar di atas method ini).
            if (! $result['online'] && in_array(parse_url($base, PHP_URL_HOST), ['127.0.0.1', 'localhost'], true)) {
                $viaHost = preg_replace('#//(127\.0\.0\.1|localhost)#', '//host.docker.internal', $base, 1);
                if ($viaHost && $viaHost !== $base) {
                    $resultDocker = $this->pingBridgeHealth($viaHost, hostHeaderOverride: '127.0.0.1');
                    if ($resultDocker['online']) {
                        $result = $resultDocker;
                    }
                }
            }

            $result['base'] = $base;

            return $result;
        });
    }

    /** @return array{online: bool, latency: string, status?: string} */
    protected function pingBridgeHealth(string $base, ?string $hostHeaderOverride = null): array
    {
        $t0 = microtime(true);
        try {
            $req = Http::timeout(4);
            if ($hostHeaderOverride) {
                $req = $req->withHeaders(['Host' => $hostHeaderOverride]);
            }
            $res = $req->get(rtrim($base, '/') . '/health');
            $latency = round((microtime(true) - $t0) * 1000, 0);
            $body = $res->json();
            $online = $res->successful() && (($body['status'] ?? null) === 'connected');

            return [
                'online'  => $online,
                'latency' => $res->successful() ? $latency . ' ms' : '—',
                'status'  => $body['status'] ?? null,
            ];
        } catch (\Throwable $e) {
            return ['online' => false, 'latency' => '—'];
        }
    }

    /**
     * JSON ringkas status koneksi — dipakai polling otomatis halaman
     * (tanpa render ulang penuh). Data identik dgn serviceStatuses().
     */
    public function statusJson(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'services'  => $this->serviceStatuses(),
            'diproses'  => now()->format('d M Y H:i:s'),
            'bridge'    => $this->bridgeStatus(),
        ]);
    }

    /**
     * Self-check endpoint /up lewat URL publik (cache 60 dtk).
     */
    protected function webhookStatus(): array
    {
        return Cache::remember('integrasi_webhook_status', 60, function () {
            $base = $this->publicBase();
            $t0 = microtime(true);
            try {
                $res = Http::timeout(6)->get(rtrim($base, '/') . '/up');
                $latency = round((microtime(true) - $t0) * 1000, 0);

                return [
                    'online'  => $res->successful(),
                    'latency' => $res->successful() ? $latency . ' ms' : '—',
                    'base'    => $base,
                ];
            } catch (\Throwable $e) {
                return ['online' => false, 'latency' => '—', 'base' => $base];
            }
        });
    }

    protected function publicBase(): string
    {
        $env = (string) config('masjid.base_url', '');

        return $env !== '' ? $env : request()->getSchemeAndHttpHost();
    }
}
