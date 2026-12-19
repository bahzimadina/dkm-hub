<?php

namespace Tests\Feature;

use App\Models\KasTransaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pagar regresi HALAMAN PUBLIK (paling sering berubah, paling penting untuk
 * pengunjung/jemaah). Tujuan: kalau shell landing atau satu halaman rusak,
 * tes ini gagal dengan daftar halaman yang bermasalah — bukan cuma 1 error.
 */
class PublicPagesSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Halaman /ui/kurban hanya terbuka bila periode kurban sedang aktif
        // (KurbanController::create). Di produksi periode itu ada di Setting/DB,
        // jadi di tes pun harus ada supaya perilakunya sama.
        \App\Models\Event::create([
            'nama' => 'Periode Kurban (uji)',
            'jenis' => 'kurban',
            'tanggal_mulai' => now()->subDays(2),
            'tanggal_selesai' => now()->addDays(30),
            'status' => 'aktif',
        ]);
    }

    /**
     * Halaman yang WAJIB terbuka tanpa login.
     *
     * @return array<string, string>
     */
    protected function halamanPublik(): array
    {
        return [
            'beranda' => '/',
            'portal app' => '/app',
            'agenda' => '/agenda',
            'kas publik' => '/kas',
            'jadwal jumatan' => '/jadwal-jumatan',
            'zakat' => '/ui/zakat',
            'kurban' => '/ui/kurban',
            'kurban tracking' => '/ui/kurban/tracking',
            'kurban kalkulator' => '/ui/kurban/kalkulator',
            'ramadhan' => '/ramadhan',
            'idul fitri' => '/idul-fitri',
            'scanner publik kurban' => '/scanner',
        ];
    }

    /**
     * F1 (2026-09-29): satu alamat kanonik per halaman. Alamat LAMA harus tetap
     * hidup sebagai 301 supaya tautan/QR/stiker yang sudah beredar tidak mati.
     *
     * @return array<string, string> alamat lama => alamat kanonik
     */
    protected function alamatLama(): array
    {
        return [
            '/beranda' => '/',
            '/jumatan/jadwal' => '/jadwal-jumatan',
            '/ui/jadwal-jumatan' => '/jadwal-jumatan',
            '/ui/kas' => '/kas',
            '/kurban/scanner-publik' => '/scanner',
        ];
    }

    public function test_semua_halaman_publik_terbuka_dan_tidak_error(): void
    {
        $rusak = [];

        foreach ($this->halamanPublik() as $nama => $jalan) {
            $kode = $this->get($jalan)->getStatusCode();

            if ($kode !== 200) {
                $rusak[] = "{$nama} ({$jalan}) → {$kode}";
            }
        }

        $this->assertSame(
            [],
            $rusak,
            "Halaman publik bermasalah: " . implode(' | ', $rusak)
        );
    }

    public function test_beranda_memuat_elemen_inti_landing(): void
    {
        $html = $this->get('/')->getContent();

        // identitas masjid
        $this->assertStringContainsString('Masjid', $html);

        // navigasi layanan + aksi cepat mobile (shell publik terpasang)
        $this->assertStringContainsString('/ui/zakat', $html);
        $this->assertStringContainsString('/ui/kurban', $html);
        $this->assertStringContainsString('pg-quickbar', $html);
    }

    public function test_halaman_publik_tidak_memuat_font_dari_cdn(): void
    {
        // Font & ikon sudah di-vendor lokal; kalau ada yang balik ke CDN,
        // halaman jadi "tanpa gaya" saat CDN lambat/diblokir.
        foreach (['/', '/agenda', '/kas'] as $jalan) {
            $html = $this->get($jalan)->getContent();

            $this->assertStringNotContainsString('fonts.googleapis.com', $html, "Google Fonts CDN di {$jalan}");
            $this->assertStringNotContainsString('fonts.gstatic.com', $html, "Google Fonts CDN di {$jalan}");
        }
    }

    public function test_alamat_lama_diarahkan_ke_alamat_kanonik(): void
    {
        $salah = [];

        foreach ($this->alamatLama() as $lama => $kanonik) {
            $jawab = $this->get($lama);

            if ($jawab->getStatusCode() !== 301) {
                $salah[] = "{$lama} → {$jawab->getStatusCode()} (harus 301)";
                continue;
            }

            // Location bisa absolut (http://host/x) atau relatif (/x) — bandingkan jalurnya.
            $location = (string) $jawab->headers->get('Location');
            $tujuan = parse_url($location, PHP_URL_PATH) ?: '/';

            if (rtrim($tujuan, '/') !== rtrim($kanonik, '/')) {
                $salah[] = "{$lama} → {$location} (harus {$kanonik})";
            }
        }

        $this->assertSame([], $salah, 'Alias lama bermasalah: ' . implode(' | ', $salah));
    }

    public function test_halaman_galat_memakai_tampilan_ramah(): void
    {
        $halaman = $this->get('/alamat-yang-tidak-ada-sama-sekali');

        $halaman->assertStatus(404);
        $halaman->assertSee('Halaman tidak ditemukan', false);
        $halaman->assertSee('Kembali ke beranda', false);
        // Jangan pernah tampilkan halaman galat bawaan framework ke jemaah.
        $halaman->assertDontSee('Symfony', false);
        $halaman->assertDontSee('Whoops', false);
    }

    public function test_halaman_galat_khusus_pengurus_memakai_tampilan_ramah(): void
    {
        // /posko/kurban/manajemen hanya untuk pengurus → anonim ditolak dengan
        // halaman 403 yang ramah (bukan halaman bawaan).
        $halaman = $this->get('/posko/kurban/manajemen');

        $halaman->assertStatus(403);
        $halaman->assertSee('khusus pengurus', false);
        $halaman->assertSee('Kembali ke beranda', false);
    }

    public function test_halaman_kas_publik_menampilkan_transaksi_tanpa_login(): void
    {
        KasTransaksi::create([
            'tanggal' => now()->toDateString(),
            'tipe' => 'pemasukan',
            'kategori' => 'pemasukan',
            'nominal' => 123456,
            'keterangan' => 'Uji tampil kas publik',
            'sumber' => 'manual',
            'dompet_id' => 1,
            'created_by' => 1,
        ]);

        $this->get('/kas')
            ->assertOk()
            ->assertSee('Uji tampil kas publik', false);
    }

    public function test_halaman_agenda_publik_menampilkan_agenda_nyata(): void
    {
        \App\Models\Event::create([
            'nama' => 'Kajian Uji Publik',
            'jenis' => 'Pengajian',
            'tanggal_mulai' => now()->addDays(3),
            'status' => 'aktif',
            'tampil_di_publik' => true,
            'deskripsi' => 'Kegiatan uji tampil di halaman agenda publik.',
        ]);

        \App\Models\Event::create([
            'nama' => 'Rapat Uji Internal',
            'jenis' => 'Rapat',
            'tanggal_mulai' => now()->addDays(4),
            'status' => 'aktif',
            'tampil_di_publik' => false,
            'deskripsi' => 'Tidak boleh muncul di halaman publik.',
        ]);

        $this->get('/agenda')
            ->assertOk()
            ->assertSee('Kajian Uji Publik', false)
            ->assertDontSee('Rapat Uji Internal', false);
    }
}
