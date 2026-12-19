<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Setting;
use App\Models\Zakat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaAndKiblatTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_is_accessible_and_valid(): void
    {
        $response = $this->get('/manifest.json');
        $response->assertOk();
        $response->assertJson([
            'theme_color' => '#003626',
            'background_color' => '#FCF9F2',
            'display' => 'standalone',
        ]);

        $content = $response->getContent();
        $this->assertStringNotContainsString('—', $content, 'Manifest must not contain em dash');
    }

    public function test_service_worker_is_accessible(): void
    {
        $response = $this->get('/sw.js');
        $response->assertOk();
        $response->assertSee('v4');
        $response->assertSee('/offline');
    }

    public function test_offline_page_is_accessible(): void
    {
        $response = $this->get('/offline');
        $response->assertOk();
        $response->assertSee('Koneksi Internet Terputus');
        $response->assertDontSee('fonts.googleapis.com');
    }

    public function test_app_kiblat_page_renders_cleanly_with_m3_compass(): void
    {
        $response = $this->get('/app/kiblat');
        $response->assertOk();
        $response->assertSee('Kompas Arah Kiblat');
        $response->assertSee('Sudut Arah Kiblat');
        $response->assertSee('compassDial');
        $response->assertSee('kaabaMarkerGroup');
        $response->assertDontSee('fonts.googleapis.com');

        $content = $response->getContent();
        $this->assertStringNotContainsString('—', $content, 'Halaman kiblat tidak boleh memuat em dash');
    }

    public function test_app_home_page_is_accessible(): void
    {
        $response = $this->get('/app');
        $response->assertOk();
        $response->assertDontSee('fonts.googleapis.com');
    }

    public function test_pwa_laporan_kas_reflects_dynamic_database_records(): void
    {
        $user = \App\Models\User::create([
            'nama' => 'Admin Test',
            'kontak' => '08123456789',
            'password_hash' => bcrypt('password'),
            'role' => 'super_admin',
            'status' => 'aktif',
        ]);

        $dompet = KasDompet::create([
            'nama_dompet' => 'BSI Operasional',
            'tipe_akun' => 'rekening',
            'nomor_rekening' => '7123456789',
            'atas_nama' => 'DKM AL HIKMAH',
            'is_active' => true,
        ]);

        KasTransaksi::create([
            'dompet_id' => $dompet->id,
            'kategori' => 'Infaq',
            'tipe' => 'pemasukan',
            'nominal' => 5000000,
            'keterangan' => 'Infaq Kotak Jumat Berkah',
            'tanggal' => now()->format('Y-m-d'),
            'created_by' => $user->id,
        ]);

        KasTransaksi::create([
            'dompet_id' => $dompet->id,
            'kategori' => 'Operasional',
            'tipe' => 'pengeluaran',
            'nominal' => 1500000,
            'keterangan' => 'Biaya Kebersihan & Listrik',
            'tanggal' => now()->format('Y-m-d'),
            'created_by' => $user->id,
        ]);

        $response = $this->get('/app/laporan/kas');
        $response->assertOk();
        $response->assertSee('3.500.000'); // Saldo bersih (5jt - 1.5jt)
        $response->assertSee('Infaq Kotak Jumat Berkah');
        $response->assertSee('Biaya Kebersihan & Listrik');
        $response->assertSee('BSI Operasional');
    }

    public function test_pwa_donasi_reflects_dynamic_bank_accounts(): void
    {
        KasDompet::create([
            'nama_dompet' => 'BSI Infaq Masjid',
            'tipe_akun' => 'rekening',
            'nomor_rekening' => '9988776655',
            'atas_nama' => 'DKM AL HIKMAH',
            'is_active' => true,
        ]);

        $response = $this->get('/app/donasi');
        $response->assertOk();
        $response->assertSee('BSI Infaq Masjid');
        $response->assertSee('9988776655');
    }

    public function test_event_lifecycle_and_visibility_scope(): void
    {
        // 1. Event aktif masa depan & tampil publik -> HARUS TAMPIL
        $activeEvent = Event::create([
            'nama' => 'Kajian Rutin Hadits',
            'jenis' => 'Kajian',
            'tanggal_mulai' => now()->addDays(2),
            'status' => 'aktif',
            'tampil_di_publik' => true,
        ]);

        // 2. Event nonaktif/hide oleh admin -> TIDAK BOLEH TAMPIL
        $hiddenEvent = Event::create([
            'nama' => 'Rapat Tertutup Pengurus DKM',
            'jenis' => 'Rapat',
            'tanggal_mulai' => now()->addDays(3),
            'status' => 'hide',
            'tampil_di_publik' => true,
        ]);

        // 3. Event tidak diizinkan ke publik -> TIDAK BOLEH TAMPIL
        $privateEvent = Event::create([
            'nama' => 'Pelatihan Internal Marbot',
            'jenis' => 'Internal',
            'tanggal_mulai' => now()->addDays(4),
            'status' => 'aktif',
            'tampil_di_publik' => false,
        ]);

        // 4. Event yang sudah selesai/lampau -> TIDAK BOLEH TAMPIL di upcoming
        $pastEvent = Event::create([
            'nama' => 'Kajian Pekan Lalu',
            'jenis' => 'Kajian',
            'tanggal_mulai' => now()->subDays(5),
            'tanggal_selesai' => now()->subDays(5),
            'status' => 'aktif',
            'tampil_di_publik' => true,
        ]);

        $visibleEvents = Event::tampilPublik()->pluck('id')->all();

        $this->assertContains($activeEvent->id, $visibleEvents);
        $this->assertNotContains($hiddenEvent->id, $visibleEvents);
        $this->assertNotContains($privateEvent->id, $visibleEvents);
        $this->assertNotContains($pastEvent->id, $visibleEvents);

        // Verifikasi pada respons beranda portal publik
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Kajian Rutin Hadits');
        $response->assertDontSee('Rapat Tertutup Pengurus DKM');
        $response->assertDontSee('Pelatihan Internal Marbot');
        $response->assertDontSee('Kajian Pekan Lalu');
    }

    public function test_app_doa_page_renders_cleanly_with_md3_chips(): void
    {
        $response = $this->get('/app/doa');
        $response->assertOk();
        $response->assertSee('Semua Doa');
        $response->assertSee('Doa Harian');
        $response->assertSee('Dzikir Pagi & Petang', false);
        $response->assertSee('Doa Setelah Sholat');
        $response->assertDontSee('fonts.googleapis.com');

        $content = $response->getContent();
        $this->assertStringNotContainsString('—', $content, 'Halaman doa tidak boleh memuat em dash');
    }

    public function test_app_agenda_page_renders_cleanly_with_md3_chips(): void
    {
        $response = $this->get('/app/agenda');
        $response->assertOk();
        $response->assertSee('Agenda DKM');
        $response->assertDontSee('fonts.googleapis.com');

        $content = $response->getContent();
        $this->assertStringNotContainsString('—', $content, 'Halaman agenda tidak boleh memuat em dash');
    }
    public function test_app_jadwal_sholat_page_renders_cleanly_with_md3_month_selector(): void
    {
        $response = $this->get('/app/jadwal-sholat');
        $response->assertOk();
        $response->assertSee('Jadwal Sholat Bulanan');
        $response->assertSee('Pilih Bulan');
        $response->assertSee('Kemenag RI / Aladhan');
        $response->assertSee('Tanggal');
        $response->assertSee('Subuh');
        $response->assertSee('Dzuhur');
        $response->assertSee('Ashar');
        $response->assertSee('Maghrib');
        $response->assertSee('Isya');
        $response->assertSee('min-w-[640px]');
        $response->assertDontSee('fonts.googleapis.com');

        $content = $response->getContent();
        $this->assertStringNotContainsString('—', $content, 'Halaman jadwal sholat tidak boleh memuat em dash');

        $responseQuery = $this->get('/app/jadwal-sholat?year=2026&month=11');
        $responseQuery->assertOk();
    }
}
