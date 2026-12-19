<?php

declare(strict_types=1);

namespace App\Mcp\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Http\UploadedFile;

/**
 * Inti tool MCP DKM Hub yang berjalan DI DALAM aplikasi Laravel.
 *
 * Semua tool memanggil rute API milik aplikasi ini secara internal (in-process
 * lewat kernel HTTP Laravel) — tanpa jaringan, tanpa tunnel. Karena itu:
 *  - bot tetap hidup walau alamat publik/tunnel sedang mati;
 *  - gerbang peran (super_admin / marbot) tetap ditegakkan middleware asli
 *    (`kas.write.admin`, `kas.write.tunai`, `kas.key`) = fail-closed.
 *
 * Tautan yang dikirim ke jemaah (PDF, kupon, kuitansi, flyer) memakai alamat
 * publik dari `config('masjid.base_url')` (env MASJID_BASE_URL); bila kosong
 * memakai APP_URL.
 */
final class DkmHub
{
    public const ADMIN = ['super_admin'];
    public const ADMIN_MARBOT = ['super_admin', 'marbot'];

    /** @var array<string, array<string, mixed>> */
    private static array $peranCache = [];

    // ------------------------------------------------------------------
    // Peran & izin
    // ------------------------------------------------------------------

    /** Buang karakter non-digit; awalan 0 → 62. */
    public static function kontak(?string $kontak): string
    {
        $digit = preg_replace('/\D+/', '', (string) $kontak) ?? '';

        if ($digit !== '' && str_starts_with($digit, '0')) {
            $digit = '62' . substr($digit, 1);
        }

        return $digit;
    }

    /**
     * Info peran pemilik nomor. Gagal membaca = dianggap TIDAK terdaftar
     * (fail-safe, sama seperti klien lama).
     *
     * @return array<string, mixed>
     */
    public static function peran(?string $kontak): array
    {
        $kosong = [
            'kontak' => null,
            'nama' => null,
            'role' => null,
            'is_super_admin' => false,
            'terdaftar' => false,
            'status' => null,
        ];

        $nomor = self::kontak($kontak);

        if ($nomor === '') {
            return $kosong;
        }

        if (array_key_exists($nomor, self::$peranCache)) {
            return self::$peranCache[$nomor];
        }

        try {
            $user = User::query()->where('kontak', $nomor)->first();
        } catch (\Throwable $e) {
            Log::warning('[DkmMcp] Gagal membaca peran: ' . $e->getMessage());

            return $kosong;
        }

        if (! $user) {
            return self::$peranCache[$nomor] = $kosong;
        }

        return self::$peranCache[$nomor] = [
            'kontak' => $user->kontak,
            'nama' => $user->nama,
            'role' => $user->role,
            'is_super_admin' => $user->hasRole('super_admin'),
            'terdaftar' => true,
            'status' => $user->status,
        ];
    }

    /**
     * @param  array<int, string>  $diizinkan
     * @return array{0: bool, 1: string} [boleh, pesan_penolakan_ramah]
     */
    public static function boleh(?string $kontak, array $diizinkan = self::ADMIN): array
    {
        $info = self::peran($kontak);
        $role = strtolower((string) ($info['role'] ?? ''));
        $admin = (bool) ($info['is_super_admin'] ?? false) || $role === 'super_admin';

        if ($admin && in_array('super_admin', $diizinkan, true)) {
            return [true, ''];
        }

        if ($role === 'marbot' && in_array('marbot', $diizinkan, true)) {
            return [true, ''];
        }

        if (! ($info['terdaftar'] ?? false)) {
            return [false,
                'Maaf, permintaan ini belum bisa diproses dari sini karena nomor pengirim belum '
                . 'terdaftar sebagai pengurus masjid. Silakan hubungi pengurus DKM ya'];
        }

        return [false,
            'Maaf, permintaan ini belum bisa saya proseskan dari sini. '
            . 'Silakan hubungi pengurus DKM untuk bantuan lanjutan ya'];
    }

    // ------------------------------------------------------------------
    // Bentuk jawaban (paritas dengan klien lama)
    // ------------------------------------------------------------------

    public static function terisi(mixed $v): bool
    {
        return ! ($v === null || $v === '' || $v === 0 || $v === '0' || $v === false || $v === []);
    }

    public static function teks(mixed $v): string
    {
        if (is_scalar($v)) {
            return (string) $v;
        }

        return self::fmt($v);
    }

    public static function fmt(mixed $payload): string
    {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        return $json === false ? (string) print_r($payload, true) : $json;
    }

    public static function tolak(string $pesan): string
    {
        return 'DITOLAK: ' . $pesan;
    }

    /** Kolom `wa_reply` dari backend menang (sudah berformat WhatsApp). */
    public static function wa(mixed $payload): string
    {
        if (is_array($payload) && ! empty($payload['wa_reply'])) {
            return (string) $payload['wa_reply'];
        }

        return '';
    }

    /** Potong daftar panjang supaya konteks bot tidak meledak. */
    public static function shrink(mixed $payload, int $limit): mixed
    {
        if ($limit <= 0) {
            return $payload;
        }

        if (is_array($payload) && array_is_list($payload)) {
            if (count($payload) <= $limit) {
                return $payload;
            }

            $potong = array_slice($payload, 0, $limit);
            $potong[] = '...' . (count($payload) - $limit) . ' baris lagi';

            return $potong;
        }

        if (is_array($payload)) {
            foreach (['data', 'daftar', 'riwayat'] as $kunci) {
                $nilai = $payload[$kunci] ?? null;

                if (is_array($nilai) && array_is_list($nilai) && count($nilai) > $limit) {
                    $payload[$kunci] = array_slice($nilai, 0, $limit);
                    $payload[$kunci . '_dipotong_dari'] = count($nilai);
                }
            }
        }

        return $payload;
    }

    /**
     * Bentuk keluaran ramah untuk model (pesan backend apa adanya).
     *
     * @param  array<int, string>  $keys
     */
    public static function out(int $status, mixed $payload, array $keys = [], int $limit = 0): string
    {
        if ($status === 0) {
            return 'GAGAL_TERHUBUNG: ' . self::fmt($payload);
        }

        if (is_array($payload) && ($payload['status'] ?? null) === 'error' && $status >= 400) {
            return "GAGAL({$status}): " . self::teks($payload['message'] ?? $payload);
        }

        if ($status === 401 || $status === 403) {
            $pesan = is_array($payload) ? ($payload['message'] ?? $payload) : $payload;

            return "AKSES_DITOLAK({$status}): " . self::teks($pesan);
        }

        if ($status === 404) {
            $pesan = is_array($payload) ? ($payload['message'] ?? null) : null;

            return 'TIDAK_DITEMUKAN(404): ' . ($pesan ?: 'data tidak ditemukan');
        }

        if ($status === 422) {
            $pesan = is_array($payload) ? ($payload['message'] ?? $payload) : $payload;

            return 'TIDAK_VALID(422): ' . self::teks($pesan);
        }

        if ($status >= 500) {
            return "GAGAL_SISTEM({$status}): " . mb_substr(self::fmt($payload), 0, 400);
        }

        $payload = self::shrink($payload, $limit);

        if ($keys !== [] && is_array($payload) && ! array_is_list($payload)) {
            $payload = array_intersect_key($payload, array_flip($keys));
        }

        return self::fmt($payload);
    }

    // ------------------------------------------------------------------
    // Panggilan internal
    // ------------------------------------------------------------------

    public static function basePublik(): string
    {
        $base = trim((string) config('masjid.base_url', ''));

        if ($base === '') {
            $base = (string) config('app.url', 'http://localhost');
        }

        return rtrim($base, '/');
    }

    /**
     * Kirim permintaan ke rute API aplikasi ini tanpa jaringan.
     *
     * @return array{0: int, 1: mixed} [status_http, payload]
     */
    public static function panggil(
        string $method,
        string $path,
        array $query = [],
        array $body = [],
        ?string $kontak = null,
        array $files = [],
    ): array {
        try {
            $response = self::kirim($method, $path, $query, $body, $kontak, $files);
            $status = $response->getStatusCode();
            $isi = (string) $response->getContent();
        } catch (\Throwable $e) {
            Log::warning('[DkmMcp] Jalur data internal gagal: ' . $e->getMessage(), ['path' => $path]);

            return [0, [
                'status' => 'error',
                'message' => 'Tidak bisa menghubungi sistem DKM (' . class_basename($e) . ').',
            ]];
        }

        $payload = json_decode($isi, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [$status, ['status' => 'error', 'message' => mb_substr($isi, 0, 400)]];
        }

        return [$status, $payload];
    }

    /**
     * Versi mentah (dipakai untuk mengambil berkas PDF/dokumen).
     */
    public static function kirim(
        string $method,
        string $path,
        array $query = [],
        array $body = [],
        ?string $kontak = null,
        array $files = [],
        bool $apiPrefix = true,
    ): \Symfony\Component\HttpFoundation\Response {
        $method = strtoupper($method);

        $bersih = [];
        foreach ($query as $k => $v) {
            if (self::terisi($v)) {
                $bersih[$k] = is_bool($v) ? ($v ? 1 : 0) : $v;
            }
        }

        // FIX 2026-10-15: parameter $apiPrefix -- kirim() awalnya SELALU
        // menambahkan '/api/' di depan $path, cocok untuk endpoint JSON
        // (dipakai panggil()) tapi SALAH kalau dipakai unduhKeLokal() untuk
        // ambil halaman web non-API (mis. flyer PDF di /ui/jumatan/{tgl}/flyer,
        // BUKAN /api/ui/jumatan/...). Default tetap true supaya semua
        // pemanggil lama (panggil()) tidak berubah perilaku.
        $uri = $apiPrefix ? '/api/' . ltrim($path, '/') : '/' . ltrim($path, '/');
        if ($bersih !== []) {
            $uri .= '?' . http_build_query($bersih);
        }

        $base = self::basePublik();
        $bagian = parse_url($base) ?: [];
        $skema = $bagian['scheme'] ?? 'http';
        $host = $bagian['host'] ?? 'localhost';
        $port = $bagian['port'] ?? ($skema === 'https' ? 443 : 80);
        $kunci = app(\App\Services\SecurityTokenService::class)
            ->nilaiUntukPanggilanInternal(\App\Services\SecurityTokenService::KAS_ADMIN_KEY);

        $server = [
            'SERVER_NAME' => $host,
            'SERVER_PORT' => (string) $port,
            'HTTP_HOST' => isset($bagian['port']) ? $host . ':' . $port : $host,
            'REQUEST_SCHEME' => $skema,
            'HTTPS' => $skema === 'https' ? 'on' : '',
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_ADMIN_KEY' => $kunci,
        ];

        $nomor = $kontak ? self::kontak($kontak) : '';
        if ($nomor !== '') {
            $server['HTTP_X_CALLER_KONTAK'] = $nomor;
        }

        // FR-ADM-02: killswitch SEKARANG ditegakkan di BaseTool::handle()
        // (lihat gerbangKillswitchTool()), bukan di sini lagi — alasan:
        // handle() tahu platform pemanggil (whatsapp/telegram/dll) dan
        // killswitch ini WAJIB cuma berlaku untuk WhatsApp (owner di Telegram
        // harus selalu aman, tidak pernah ikut terblokir). kirim() tidak
        // pernah tahu platform sama sekali, jadi gerbang di sini SENGAJA
        // dihapus (versi lama pernah menutup akses Telegram juga, bug nyata
        // ditemukan 2026-10-15). Setiap panggilan yang sampai ke sini berarti
        // sudah lolos gerbang platform-aware di handle().

        $konten = null;
        if (! in_array($method, ['GET', 'HEAD'], true)) {
            $server['CONTENT_TYPE'] = 'application/json';
            $konten = json_encode($body ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        URL::forceRootUrl($base);
        URL::forceScheme($skema);

        $request = Request::create($uri, $method, [], [], $files, $server, $konten);
        $request->headers->set('Accept', 'application/json');

        return app(\Illuminate\Contracts\Http\Kernel::class)->handle($request);
    }

    /**
     * Killswitch layanan WhatsApp (FR-ADM-02). Dipanggil dari BaseTool::handle()
     * — SATU-SATUNYA titik yang benar-benar dilalui SEMUA tool MCP tanpa
     * kecuali (beberapa tool seperti DkmJadwalSholat/DkmQuran/DkmDoaHarian/
     * DkmArahKiblat/DkmKurbanKalkulator memanggil API luar atau kalkulasi
     * lokal LANGSUNG, tidak pernah lewat kirim(), jadi gerbang di level rute
     * terlewati total untuk tool-tool itu -- bug nyata ditemukan 2026-10-15).
     *
     * WAJIB platform-aware: killswitch ini HANYA berlaku untuk panggilan dari
     * WhatsApp. Owner yang ngobrol lewat Telegram TIDAK PERNAH boleh ikut
     * terblokir oleh toggle ini, apa pun scope-nya (termasuk scope='semua')
     * — bug nyata kedua ditemukan 2026-10-15 saat versi awal (tanpa cek
     * platform) ikut memblokir panggilan dari sesi Telegram owner sendiri.
     *
     * $platform diisi APA ADANYA dari parameter 'platform' yang dikirim tool
     * (dibaca langsung di BaseTool::handle(), tidak butuh didaftarkan di
     * $butuh tiap tool, sama seperti fallback 'kontak'). FAIL-OPEN kalau
     * kosong/tidak whatsapp — Telegram/CLI/channel lain SELALU lolos tanpa
     * syarat; risiko sadarnya: kalau AI lupa menandai platform='whatsapp'
     * saat benar-benar di WhatsApp, killswitch untuk panggilan itu ikut
     * terlewati. Pilihan ini sengaja: owner eksplisit minta "Telegram harus
     * selalu aman" jadi prioritas lebih tinggi daripada penegakan WhatsApp
     * yang sempurna di setiap panggilan.
     *
     * Dikecualikan berdasarkan NAMA KELAS tool (bukan path rute), supaya
     * pengurus tidak terkunci dari kontrol sistem lewat bot sendiri:
     * DkmStatusLayanan, DkmIntegrasiWa, DkmCekPeran.
     */
    public static function gerbangKillswitchTool(string $toolClass, string $nomor, string $platform = ''): ?\Symfony\Component\HttpFoundation\Response
    {
        if (strtolower(trim($platform)) !== 'whatsapp') {
            return null;
        }

        $dikecualikan = [
            \App\Mcp\Tools\DkmStatusLayanan::class,
            \App\Mcp\Tools\DkmIntegrasiWa::class,
            \App\Mcp\Tools\DkmCekPeran::class,
        ];

        if (in_array($toolClass, $dikecualikan, true)) {
            return null;
        }

        $cfg = app(\App\Services\IntegrationConfigService::class);
        $aktif = (bool) $cfg->get(\App\Services\IntegrationConfigService::KEY_WA_AKTIF, true);

        if ($aktif) {
            return null;
        }

        $scope = (string) $cfg->get(\App\Services\IntegrationConfigService::KEY_WA_BLOKIR_UNTUK, 'jemaah_saja');

        $user = $nomor !== '' ? User::where('kontak', $nomor)->first() : null;
        $isSuperAdmin = (bool) ($user && method_exists($user, 'hasRole') && $user->hasRole('super_admin'));
        $isPengurus = (bool) $user; // terdaftar di tabel users = pengurus (super_admin/marbot)

        $terblokir = match ($scope) {
            'semua' => true,
            'non_super_admin' => ! $isSuperAdmin,
            default /* jemaah_saja */ => ! $isPengurus,
        };

        if (! $terblokir) {
            return null;
        }

        $pesan = (string) $cfg->get('whatsapp.pesan_nonaktif', \App\Services\IntegrationConfigService::PESAN_NONAKTIF);

        Log::info('[DkmMcp] Killswitch: permintaan diblokir (layanan WhatsApp nonaktif).', [
            'tool' => $toolClass, 'kontak' => $nomor, 'scope' => $scope,
        ]);

        return new \Symfony\Component\HttpFoundation\Response(json_encode([
            'status' => 'success',
            'data' => ['aktif' => false, 'scope' => $scope],
            'wa_reply' => $pesan,
        ], JSON_UNESCAPED_UNICODE), 200, ['Content-Type' => 'application/json']);
    }

    /**
     * Unggah berkas dari chat (foto petugas / dokumentasi agenda).
     *
     * @return array{0: int, 1: mixed}
     */
    public static function unggah(string $path, string $berkas, string $field = 'foto', ?string $kontak = null): array
    {
        $asli = $berkas;
        $jalur = self::pathWindows($berkas);

        if ($jalur === null || ! is_file($jalur)) {
            return [0, ['status' => 'error', 'message' => 'Berkas tidak ditemukan: ' . $asli]];
        }

        // Berkas dari chat datang dari sisi WSL. Salin dulu ke berkas lokal server
        // supaya deteksi tipe & pemindahan berkas berjalan normal (aturan unggahan
        // Laravel mensyaratkan berkas "uji" yang benar-benar bisa dibaca).
        $pangkas = storage_path('app/mcp-unggahan');
        if (! is_dir($pangkas)) {
            @mkdir($pangkas, 0775, true);
        }

        $lokal = $pangkas . DIRECTORY_SEPARATOR . basename($jalur);
        if (! @copy($jalur, $lokal)) {
            return [0, ['status' => 'error', 'message' => 'Berkas tidak bisa dibaca: ' . $asli]];
        }

        $unggahan = new UploadedFile(
            $lokal,
            basename($asli),
            mime_content_type($lokal) ?: null,
            \UPLOAD_ERR_OK,
            true
        );

        $files = str_ends_with($field, '[]')
            ? [rtrim($field, '[]') => [$unggahan]]
            : [$field => $unggahan];

        $hasil = self::panggil('POST', $path, [], [], $kontak, $files);

        // Berkas salinan sementara tidak perlu disimpan.
        if (is_file($lokal)) {
            @unlink($lokal);
        }

        return $hasil;
    }

    // ------------------------------------------------------------------
    // Berkas
    // ------------------------------------------------------------------

    /** Terjemahkan jalur WSL → jalur Windows (tool berjalan di sisi Windows). */
    public static function pathWindows(string $path): ?string
    {
        $path = trim($path);

        if ($path === '') {
            return null;
        }

        if (preg_match('#^[A-Za-z]:[\\\\/]#', $path) === 1) {
            return $path;
        }

        if (preg_match('#^/mnt/([a-z])/(.*)$#', $path, $m) === 1) {
            return strtoupper($m[1]) . ':\\' . str_replace('/', '\\', $m[2]);
        }

        if (str_starts_with($path, '\\\\')) {
            return $path;
        }

        if (str_starts_with($path, '/')) {
            $distro = (string) (getenv('DKM_WSL_DISTRO') ?: 'Ubuntu');

            return '\\\\wsl.localhost\\' . $distro . '\\' . str_replace('/', '\\', ltrim($path, '/'));
        }

        return $path;
    }

    /** Terjemahkan jalur Windows → jalur WSL (untuk berkas yang harus dilampirkan bot). */
    public static function pathWsl(string $path): string
    {
        if (preg_match('#^([A-Za-z]):[\\\\/](.*)$#', $path, $m) === 1) {
            return '/mnt/' . strtolower($m[1]) . '/' . str_replace('\\', '/', $m[2]);
        }

        return $path;
    }

    /**
     * Sediakan berkas (PDF/Excel/kupon/kuitansi/flyer) sebagai berkas lokal
     * supaya bisa dilampirkan ke chat — tanpa lewat jaringan.
     *
     * @return array<string, string>
     */
    public static function unduhKeLokal(string $url): array
    {
        $jalur = (string) (parse_url($url, PHP_URL_PATH) ?: '');
        $nama = basename($jalur) ?: 'dkm-berkas';

        if (! preg_match('/\.(pdf|xlsx|xls|png|jpe?g)$/i', $nama)) {
            $nama .= '.pdf';
        }

        $tujuanDir = storage_path('app/mcp-unduhan');
        if (! is_dir($tujuanDir)) {
            @mkdir($tujuanDir, 0775, true);
        }

        $tujuan = $tujuanDir . DIRECTORY_SEPARATOR . $nama;

        foreach ([
            public_path(ltrim($jalur, '/')),
            storage_path('app/public/' . ltrim($jalur, '/')),
            base_path(ltrim($jalur, '/')),
        ] as $kandidat) {
            if ($jalur !== '' && is_file($kandidat)) {
                if (@copy($kandidat, $tujuan)) {
                    return [
                        'berkas_lokal' => self::pathWsl($tujuan),
                        'berkas_url' => $url,
                    ];
                }
            }
        }

        // Bukan berkas statis (mis. halaman flyer yang di-render jadi PDF,
        // atau laporan kas/kuitansi di balik signed URL sejak SECURITY FIX
        // 2026-10-23 / t_ae3f6152): ambil isinya lewat jalur internal
        // aplikasi. FIX 2026-10-15: $jalur di sini adalah path WEB asli
        // (mis. /ui/jumatan/2026-10-16/flyer), BUKAN path API --
        // kirim() dengan $apiPrefix default (true) akan salah memanggil
        // /api/ui/jumatan/... (404 diam-diam, ketangkep try/catch, selalu
        // jatuh ke "berkas tidak bisa disiapkan di server") walau endpoint
        // aslinya benar-benar menghasilkan PDF (lihat
        // JumatanController::downloadFlyerPdf). $apiPrefix=false supaya path
        // dipakai apa adanya.
        //
        // PENTING: query string (signature/expires milik signed route, mis.
        // /exports/kas/{file} & /exports/kuitansi/{file}) HARUS ikut
        // diteruskan -- tanpa ini middleware `signed` menolak 403 karena
        // signature hilang.
        if ($jalur !== '') {
            try {
                $queryAsli = (string) (parse_url($url, PHP_URL_QUERY) ?: '');
                parse_str($queryAsli, $queryArr);

                $response = self::kirim('GET', ltrim($jalur, '/'), $queryArr, [], null, [], false);

                if ($response->getStatusCode() === 200) {
                    $tipe = (string) $response->headers->get('content-type', '');
                    $isi = (string) $response->getContent();

                    if (str_contains($tipe, 'pdf') || str_starts_with($isi, '%PDF')) {
                        @file_put_contents($tujuan, $isi);

                        return [
                            'berkas_lokal' => self::pathWsl($tujuan),
                            'berkas_url' => $url,
                        ];
                    }
                }
            } catch (\Throwable) {
                // diabaikan — jatuh ke catatan di bawah
            }
        }

        return ['catatan_unduh' => 'berkas tidak bisa disiapkan di server'];
    }
}
