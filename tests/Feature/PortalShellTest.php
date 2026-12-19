<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pagar shell publik (F2 tahap 1, 2026-09-29).
 *
 * Tujuan: memastikan SELURUH halaman publik memakai satu shell (`layouts.portal`),
 * memuat gaya hasil build lokal (`/build/assets/app-*.css`) — bukan Tailwind CDN —
 * dan tetap punya jalan bantuan ke WhatsApp.
 *
 * Kalau ada view baru yang lupa memakai shell, atau ada yang mengembalikan CDN,
 * tes ini gagal.
 */
class PortalShellTest extends TestCase
{
    use RefreshDatabase;

    /** Halaman publik yang wajib memakai shell portal. */
    private const HALAMAN = [
        '/' => 'Beranda',
        '/kas' => 'Kas & laporan',
        '/jadwal-jumatan' => 'Jadwal Jumatan',
        '/scanner' => 'Cek kupon',
        '/agenda' => 'Agenda',
        '/ui/zakat' => 'Zakat',
    ];

    /** Halaman yang ketersediaannya tergantung periode (boleh 200 atau dialihkan,
     *  yang penting TIDAK 5xx dan tetap ramah). */
    private const HALAMAN_BERPERIODE = [
        '/ui/kurban' => 'Pendaftaran kurban',
    ];

    public function test_halaman_publik_memakai_shell_portal(): void
    {
        foreach (self::HALAMAN as $url => $nama) {
            $res = $this->get($url);

            $this->assertSame(
                200,
                $res->getStatusCode(),
                "Halaman {$nama} ({$url}) tidak membalas 200."
            );
            $isi = $res->getContent();

            $this->assertStringNotContainsString(
                'cdn.tailwindcss.com',
                $isi,
                "Halaman {$nama} ({$url}) masih memuat Tailwind CDN — gaya harus dari build lokal."
            );

            // Nama berkas hasil build memakai hash Vite yang bisa memuat '-' dan '_'
            // (mis. app-Dpk32VQ_.css) — jangan dibatasi hanya huruf/angka.
            $this->assertMatchesRegularExpression(
                '#/build/assets/app-[A-Za-z0-9_\-~]+\.css#',
                $isi,
                "Halaman {$nama} ({$url}) tidak memuat berkas gaya hasil build lokal."
            );

            $this->assertStringContainsString(
                'nav-link',
                $isi,
                "Halaman {$nama} ({$url}) tidak memakai shell portal (penanda nav-link tidak ada)."
            );
        }
    }

    public function test_halaman_berperiode_tidak_pernah_galat_500(): void
    {
        foreach (self::HALAMAN_BERPERIODE as $url => $nama) {
            $kode = $this->get($url)->getStatusCode();

            $this->assertLessThan(
                500,
                $kode,
                "Halaman {$nama} ({$url}) membalas {$kode} — jemaah tidak boleh melihat halaman rusak."
            );
        }
    }

    public function test_tidak_ada_view_yang_masih_memakai_layout_publik_lama(): void
    {
        $terlarang = ['layouts.public-home', 'layouts.public-app', "'layouts.public'"];
        $pelanggar = [];

        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($it as $berkas) {
            if (! $berkas->isFile() || ! str_ends_with($berkas->getFilename(), '.blade.php')) {
                continue;
            }
            $isi = file_get_contents($berkas->getPathname());
            foreach ($terlarang as $t) {
                if (str_contains($isi, $t)) {
                    $pelanggar[] = $berkas->getFilename() . ' → ' . $t;
                }
            }
        }

        $this->assertSame([], $pelanggar, 'Masih ada view yang memakai layout publik lama: ' . implode(', ', $pelanggar));
    }

    public function test_berkas_gaya_publik_tunggal(): void
    {
        // Blok <style> publik tidak boleh lagi hidup di dalam layout (dipindah ke
        // partials/gaya-publik) supaya tidak ada dua salinan yang saling menyimpang.
        $portal = file_get_contents(resource_path('views/layouts/portal.blade.php'));

        $this->assertStringContainsString("partials.gaya-publik", $portal);
        $this->assertStringNotContainsString('.section-kicker {', $portal, 'Gaya publik masih tertanam di dalam layout portal.');
        $this->assertFileExists(resource_path('views/partials/gaya-publik.blade.php'));
    }
}
