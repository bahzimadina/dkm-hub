<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * F0 — Pagar "tidak ada rute yang diam-diam mati" (2026-09-28).
 *
 * Cara kerja: setiap rute yang terdaftar dicari rujukannya di kode aplikasi
 * (`app/`, `resources/`, `public/*.js`, `bootstrap/`, `config/`) — lewat NAMA
 * rute, lewat URI-nya, atau lewat basis path yang dipanggil tool MCP
 * (`app/Mcp/**` membentuk path secara dinamis, mis. 'v1/masjid/admin/jumatan'
 * + '/infak').
 *
 * Definisi rute di `routes/**` sengaja TIDAK dianggap rujukan (URI di dalam
 * definisi dikosongkan lebih dulu) supaya sebuah rute tidak dianggap "hidup"
 * hanya karena dirinya sendiri.
 *
 * Kalau ada rute baru tanpa rujukan, tes ini GAGAL dan menampilkan daftarnya →
 * pilih: pakai di UI, pindahkan ke `routes/testing.php` (kalau hanya untuk
 * tes), atau hapus. Kalau sebuah rute di daftar bawah memang sudah dibuang,
 * perbarui daftarnya juga — daftar ini harus sama persis (bukan sekadar
 * "paling banyak").
 */
class TidakAdaRuteMatiTest extends TestCase
{
    /** Rute bawaan framework — tidak perlu dirujuk kode aplikasi. */
    private const DIKECUALIKAN = [
        'up' => 'health check bawaan Laravel',
        'storage/{path}' => 'penyaji berkas publik (framework)',
    ];

    /** Rute hanya-tes di routes/testing.php — TIDAK diekspos di produksi. */
    private const PENGUJIAN = [
        'api/test-success',
        'api/test-error',
        'api/admin-only',
        'api/shared-access',
        'api/v1/hermes/kas',
        'api/v1/hermes/kas/{id}',
        'api/v1/hermes/kas/auto-entry',
        'api/v1/hermes/check-link-access',
    ];

    /**
     * Rute tanpa rujukan yang SUDAH DIKETAHUI beserta alasannya.
     * Harus sama PERSIS dengan hasil pemindaian (urutannya diabaikan).
     */
    private const TANPA_RUJUKAN_DIKETAHUI = [
        'api/v1/hermes/islamic-reminder' => 'dipakai cron pengingat hari besar Hermes (konsumen di luar repo — JANGAN dihapus)',
        'api/v1/masjid/kurban/coupons' => 'API kupon kurban: dirujuk tes, belum ada pemakai di UI (keputusan owner)',
        'api/v1/masjid/kurban/distribute-coupons' => 'API kupon kurban: dirujuk tes, belum ada pemakai di UI (keputusan owner)',
        'api/v1/masjid/bridge/request-login' => 'dipanggil LANGSUNG oleh proses bridge WhatsApp eksternal (konsumen di luar repo, bukan dari UI — middleware bridge.secret)',
        'api/v1/masjid/kode-unik-aktif' => 'dipoll oleh proses bridge WhatsApp eksternal (konsumen di luar repo, bukan dari UI)',
        // Ditemukan 2026-10-18 saat perbaikan bentrok nama rute buat route:cache
        // produksi (lihat komentar di routes/api.php): rute ini SEBELUMNYA
        // "lolos" tes ini cuma karena nama bawaannya (events.index dkk) KEBETULAN
        // sama teks dengan rujukan rute WEB /admin/*, bukan rujukan sungguhan ke
        // API ini. Begitu nama diganti 'api.events.*' (wajib, supaya tidak bentrok
        // dgn web.php), ketahuan API ini memang belum ada pemakai nyata -- sesuai
        // komentar FR-EVT-01 di routes/api.php ("kalau nanti perlu dikonsumsi
        // AI/eksternal, tambahkan auth berbasis key"), disiapkan utk masa depan.
        'api/v1/events' => 'CRUD Event via API (FR-EVT-01): disiapkan utk konsumen AI/eksternal di masa depan, belum ada pemakai nyata',
        'api/v1/events/{event}' => 'CRUD Event via API (FR-EVT-01): disiapkan utk konsumen AI/eksternal di masa depan, belum ada pemakai nyata',
    ];

    public function test_tidak_ada_rute_tanpa_rujukan(): void
    {
        $teks = $this->teksRujukan();
        $dasarMcp = $this->basisPathMcp();

        $takDirujuk = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();

            if (isset(self::DIKECUALIKAN[$uri]) || in_array($uri, self::PENGUJIAN, true)) {
                continue;
            }

            // Rute ALIAS (Route::redirect → RedirectController) memang sengaja
            // tidak dirujuk kode: tugasnya menjaga tautan/QR lama tetap hidup.
            // NB: nama aksi bawaan Laravel berawalan garis miring
            // ("\Illuminate\Routing\RedirectController") → bandingkan potongannya.
            if (str_contains($route->getActionName(), 'RedirectController')) {
                continue;
            }

            if ($this->dirujuk($uri, $route->getName(), $teks, $dasarMcp)) {
                continue;
            }

            $takDirujuk[$uri] = true;
        }

        $takDirujuk = array_keys($takDirujuk);
        sort($takDirujuk);

        $diketahui = array_keys(self::TANPA_RUJUKAN_DIKETAHUI);
        sort($diketahui);

        $this->assertSame($diketahui, $takDirujuk, $this->pesan($takDirujuk, $diketahui));
    }

    /**
     * Bersih-bersih F0: berkas rute PRODUKSI tidak boleh lagi memuat rute
     * pengujian/jalur lama & alias tanpa konsumen (mereka pindah ke
     * routes/testing.php atau dihapus).
     */
    public function test_berkas_rute_produksi_tidak_memuat_rute_pengujian(): void
    {
        $terlarang = [
            "'v1/hermes'" => 'blok jalur bot lama pra-MCP',
            "'/test-success'" => 'scaffolding respons',
            "'/test-error'" => 'scaffolding respons',
            "'/admin-only'" => 'scaffolding RBAC',
            "'/shared-access'" => 'scaffolding RBAC',
            "'/v1/kurban/" => 'alias pintasan kurban',
            'kurban/register' => 'pendaftaran kurban versi lama',
            'kurban/rekap' => 'duplikat rekap kurban',
            "Route::get('ui'" => 'halaman contoh /ui',
            "'/web/admin-only'" => 'halaman contoh web admin',
        ];

        foreach (['routes/api.php', 'routes/web.php'] as $berkas) {
            $isi = $this->tanpaKomentar(File::get(base_path($berkas)));

            foreach ($terlarang as $potongan => $keterangan) {
                $this->assertStringNotContainsString(
                    $potongan,
                    $isi,
                    "{$berkas} masih memuat rute yang sudah dibersihkan ({$keterangan}): {$potongan}"
                );
            }
        }
    }

    // ------------------------------------------------------------------
    // Pembantu
    // ------------------------------------------------------------------

    private function pesan(array $takDirujuk, array $diketahui): string
    {
        $baru = array_values(array_diff($takDirujuk, $diketahui));
        $beres = array_values(array_diff($diketahui, $takDirujuk));

        $pesan = "Ada rute tanpa rujukan di kode aplikasi.\n";
        $pesan .= "\nSeluruh rute tanpa rujukan sekarang:\n  - " . implode("\n  - ", $takDirujuk) . "\n";

        if ($baru !== []) {
            $pesan .= "\nRUTE BARU tanpa rujukan (pakai di UI / pindahkan ke routes/testing.php / hapus):\n  - "
                . implode("\n  - ", $baru) . "\n";
        }

        if ($beres !== []) {
            $pesan .= "\nSudah tidak ada lagi (hapus dari daftar TANPA_RUJUKAN_DIKETAHUI):\n  - "
                . implode("\n  - ", $beres) . "\n";
        }

        return $pesan;
    }

    /** Semua teks rujukan dari kode aplikasi (tanpa komentar). */
    private function teksRujukan(): string
    {
        $bagian = [];

        // 1. Kode aplikasi & tampilan.
        foreach (['app', 'resources', 'bootstrap', 'config'] as $direktori) {
            foreach (File::allFiles(base_path($direktori)) as $berkas) {
                if (! $this->pantasDibaca($berkas->getPathname())) {
                    continue;
                }

                $bagian[] = $this->tanpaKomentar(File::get($berkas->getPathname()));
            }
        }

        // 2. Skrip publik (tanpa pustaka pihak ketiga ber-min.js).
        foreach (File::allFiles(base_path('public')) as $berkas) {
            $path = $berkas->getPathname();

            if (! str_ends_with($path, '.js') || str_ends_with($path, '.min.js')) {
                continue;
            }

            $bagian[] = $this->tanpaKomentar(File::get($path));
        }

        // 3. Berkas rute — URI di dalam definisi dikosongkan supaya definisi
        //    tidak dianggap sebagai rujukan dirinya sendiri.
        foreach (File::allFiles(base_path('routes')) as $berkas) {
            $isi = $this->tanpaKomentar(File::get($berkas->getPathname()));
            $bagian[] = preg_replace(
                "/Route::(?:get|post|put|patch|delete|options|any|match|view|redirect|resource|apiResource|fallback)\s*\(\s*['\"][^'\"]*['\"]/",
                'Route::DEF',
                $isi
            );
        }

        return implode("\n", $bagian);
    }

    /** Basis path yang dipanggil tool MCP (mis. 'v1/masjid/admin/jumatan'). */
    private function basisPathMcp(): array
    {
        $basis = [];

        foreach (File::allFiles(base_path('app/Mcp')) as $berkas) {
            preg_match_all(
                "/['\"]((?:api\/)?v1\/[a-z0-9\/_\-]*)['\"]/",
                File::get($berkas->getPathname()),
                $cocok
            );

            foreach ($cocok[1] as $path) {
                $basis[trim($path, '/')] = true;
            }
        }

        return array_keys($basis);
    }

    private function dirujuk(string $uri, ?string $nama, string $teks, array $dasarMcp): bool
    {
        if ($nama !== null && $nama !== '') {
            if (str_contains($teks, "'{$nama}'") || str_contains($teks, "\"{$nama}\"")) {
                return true;
            }
        }

        foreach ($this->varianUri($uri) as $varian) {
            if (str_contains($teks, $varian)) {
                return true;
            }
        }

        $kandidat = [trim($uri, '/')];

        if (str_starts_with($kandidat[0], 'api/')) {
            $kandidat[] = substr($kandidat[0], 4);
        }

        foreach ($dasarMcp as $basis) {
            foreach ($kandidat as $c) {
                if ($c === $basis || str_starts_with($c, $basis . '/')) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Variasi penulisan URI yang lazim dipakai di kode/tampilan. */
    private function varianUri(string $uri): array
    {
        $u = trim($uri, '/');

        $varian = [$u, '/' . $u];

        // Produksi API memakai prefix otomatis 'api/' → rujukan sering tanpa itu.
        if (str_starts_with($u, 'api/')) {
            $tanpa = substr($u, 4);
            $varian[] = $tanpa;
            $varian[] = '/' . $tanpa;
        }

        // Rute berparameter: bagian statis di depan juga dicari.
        $kepala = rtrim(explode('{', $u)[0], '/');

        if ($kepala !== $u && strlen($kepala) >= 5) {
            $varian[] = $kepala;
            $varian[] = '/' . $kepala;

            if (str_starts_with($kepala, 'api/')) {
                $tanpa = substr($kepala, 4);
                $varian[] = $tanpa;
                $varian[] = '/' . $tanpa;
            }
        }

        return array_values(array_unique(array_filter(
            $varian,
            fn (string $v): bool => strlen($v) >= 4
        )));
    }

    private function pantasDibaca(string $path): bool
    {
        return ! str_contains($path, '/vendor/')
            && ! str_contains($path, '/node_modules/')
            && (str_ends_with($path, '.php') || str_ends_with($path, '.js') || str_ends_with($path, '.json'));
    }

    /** Buang baris komentar supaya docblock/pesan tidak dihitung sebagai rujukan. */
    private function tanpaKomentar(string $isi): string
    {
        $baris = [];

        foreach (preg_split("/\r\n|\n|\r/", $isi) ?: [] as $satu) {
            $rapi = ltrim($satu);

            if (str_starts_with($rapi, '*') || str_starts_with($rapi, '//')
                || str_starts_with($rapi, '/*') || str_starts_with($rapi, '#')) {
                continue;
            }

            $baris[] = $satu;
        }

        return implode("\n", $baris);
    }
}
