<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\KasAkun;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * FR-EVT-03 / FR-KAS-08 — rekap keuangan per event & kategori (akun).
 *
 * Diselaraskan 2026-09-15 (audit v1.3) dengan kontrak yang BENAR-BENAR ada:
 *  - Panel admin terkunci `role:super_admin` → tes wajib actingAs (dulu guest,
 *    403, dan salah nama variabel view: 'kategori'/'rekapKeuangan' vs
 *    'kategoriList'/'rekapData').
 *  - `events` tidak punya kolom `tanggal` (pakai `tanggal_mulai`) dan `jenis`
 *    wajib diisi; `kas_transaksi` TIDAK punya kolom `event_id`.
 *  - Filter per-Event di controller masih memakai
 *    `where('kategori','like',"%<nama event>%")` padahal `kategori` adalah ENUM
 *    ('pemasukan'/'pengeluaran') → filter event selalu kosong. Itu dicatat
 *    sebagai tes "gap" eksplisit sampai kolom `event_id` ditambahkan (F7).
 */
class RekapKeuanganEventTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('super_admin');

        $this->superAdmin = User::factory()->create([
            'nama'   => 'Super Admin Rekap Test',
            'kontak' => '628110000601',
            'role'   => 'super_admin',
        ]);
        $this->superAdmin->assignRole('super_admin');
    }

    /** @test */
    public function rekap_keuangan_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.rekap-keuangan.index'));

        $response->assertStatus(200);
        $response->assertViewIs('rekap-keuangan.index');
        $response->assertViewHasAll([
            'events',
            'kategoriList',
            'rekapData',
            'totalPemasukan',
            'totalPengeluaran',
            'saldoAkhir',
        ]);
        // Tombol kembali ke kas transaksi
        $response->assertSee(route('admin.kas.index'));
    }

    /** @test */
    public function rekap_keuangan_filter_akun_bekerja(): void
    {
        $dompet = KasDompet::create([
            'nama_dompet' => 'Kas Operasional',
            'tipe_akun'   => 'tunai',
        ]);

        $akun = KasAkun::create([
            'kode'     => '4101',
            'nama'     => 'Infaq Pengajian',
            'kategori' => 'pemasukan',
        ]);

        $akunLain = KasAkun::create([
            'kode'     => '4102',
            'nama'     => 'Infaq Umum',
            'kategori' => 'pemasukan',
        ]);

        KasTransaksi::create([
            'dompet_id'  => $dompet->id,
            'akun_id'    => $akun->id,
            'kategori'   => 'pemasukan',
            'tipe'       => 'pemasukan',
            'nominal'    => 500000,
            'tanggal'    => '2027-02-10',
            'keterangan' => 'Infaq kajian',
            'created_by' => $this->superAdmin->id,
        ]);

        KasTransaksi::create([
            'dompet_id'  => $dompet->id,
            'akun_id'    => $akunLain->id,
            'kategori'   => 'pemasukan',
            'tipe'       => 'pemasukan',
            'nominal'    => 777000,
            'tanggal'    => '2027-02-10',
            'keterangan' => 'Infaq umum',
            'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.rekap-keuangan.index', ['kategori_id' => $akun->id]));

        $response->assertStatus(200);
        $response->assertSee('500.000');
        $response->assertDontSee('777.000');
    }

    /** @test */
    public function rekap_keuangan_filter_akun_dan_rentang_tanggal(): void
    {
        $dompet = KasDompet::create(['nama_dompet' => 'Kas Utama', 'tipe_akun' => 'tunai']);
        $akun = KasAkun::create(['kode' => '4201', 'nama' => 'Zakat', 'kategori' => 'pemasukan']);

        KasTransaksi::create([
            'dompet_id' => $dompet->id, 'akun_id' => $akun->id, 'kategori' => 'pemasukan',
            'tipe' => 'pemasukan', 'nominal' => 250000, 'tanggal' => '2027-02-10', 'keterangan' => 'dalam rentang', 'created_by' => $this->superAdmin->id,
        ]);
        KasTransaksi::create([
            'dompet_id' => $dompet->id, 'akun_id' => $akun->id, 'kategori' => 'pemasukan',
            'tipe' => 'pemasukan', 'nominal' => 999000, 'tanggal' => '2027-05-01', 'keterangan' => 'di luar rentang', 'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.rekap-keuangan.index', [
            'kategori_id'     => $akun->id,
            'tanggal_mulai'   => '2027-02-01',
            'tanggal_selesai' => '2027-02-28',
        ]));

        $response->assertStatus(200);
        $response->assertSee('250.000');
        $response->assertDontSee('999.000');
    }

    /**
     * GAP TERDOKUMENTASI (FR-KAS-08/FR-EVT-03): filter berdasarkain Event belum
     * berfungsi karena `kas_transaksi` tidak punya `event_id`; controller
     * mencocokkan nama event ke kolom ENUM `kategori` → selalu kosong.
     */
    /** @test */
    public function filter_per_event_belum_berfungsi_tanpa_kolom_event_id(): void
    {
        $dompet = KasDompet::create(['nama_dompet' => 'Kas Kurban', 'tipe_akun' => 'tunai']);

        $event = Event::create([
            'nama'          => 'Idul Adha 2027',
            'jenis'         => 'Kurban',
            'tanggal_mulai' => '2027-05-20',
            'tanggal_selesai' => '2027-05-21',
            'deskripsi'     => 'Kurban tahunan',
            'lokasi'        => 'Masjid Utama',
            'status'        => 'aktif',
            'tampil_di_publik' => true,
        ]);

        KasTransaksi::create([
            'dompet_id' => $dompet->id, 'kategori' => 'pemasukan', 'tipe' => 'pemasukan',
            'nominal' => 700000, 'tanggal' => '2027-05-20', 'keterangan' => 'Kurban warga', 'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.rekap-keuangan.index', ['event_id' => $event->id]));

        $response->assertStatus(200);

        // Nama event tetap muncul di dropdown filter (data event ada)...
        $response->assertSee('Idul Adha 2027');

        // ...tetapi transaksinya TIDAK terambil oleh filter event (gap).
        $response->assertDontSee('700.000');
    }

    /**
     * Fix 2026-09-22: custom date HARUS tetap dipakai walaupun preset periode dipilih.
     * Sebelumnya `tanggal_mulai/selesai` hanya dibaca di cabang `else` sehingga
     * diam-diam tidak berefek saat `periode` diisi.
     */
    /** @test */
    public function custom_date_menang_atas_preset_periode(): void
    {
        $dompet = KasDompet::create(['nama_dompet' => 'Kas Uji Custom Date', 'tipe_akun' => 'tunai']);

        // Masuk preset "1 Bulan" (30 hari terakhir), tapi DI LUAR rentang custom Feb 2027.
        KasTransaksi::create([
            'dompet_id' => $dompet->id, 'kategori' => 'pemasukan', 'tipe' => 'pemasukan',
            'nominal' => 123456, 'tanggal' => now()->subDays(5)->toDateString(),
            'keterangan' => 'masuk preset 1 bulan', 'created_by' => $this->superAdmin->id,
        ]);

        // Di LUAR preset 1 bulan, tapi DI DALAM rentang custom.
        KasTransaksi::create([
            'dompet_id' => $dompet->id, 'kategori' => 'pemasukan', 'tipe' => 'pemasukan',
            'nominal' => 654321, 'tanggal' => '2027-02-10',
            'keterangan' => 'masuk rentang custom', 'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.rekap-keuangan.index', [
            'periode'         => '1_bulan',
            'tanggal_mulai'   => '2027-02-01',
            'tanggal_selesai' => '2027-02-28',
        ]));

        $response->assertStatus(200);
        $response->assertSee('654.321');      // custom date dihormati
        $response->assertDontSee('123.456');  // preset 1 bulan tidak lagi menimpa custom date
    }

    /** @test */
    public function custom_date_masih_menghormati_filter_akun(): void
    {
        $dompet = KasDompet::create(['nama_dompet' => 'Kas Uji Akun Custom', 'tipe_akun' => 'tunai']);
        $akun = KasAkun::create(['kode' => '4301', 'nama' => 'Infaq Custom', 'kategori' => 'pemasukan']);
        $akunLain = KasAkun::create(['kode' => '4302', 'nama' => 'Infaq Lain', 'kategori' => 'pemasukan']);

        KasTransaksi::create([
            'dompet_id' => $dompet->id, 'akun_id' => $akun->id, 'kategori' => 'pemasukan',
            'tipe' => 'pemasukan', 'nominal' => 240000, 'tanggal' => '2027-02-15',
            'keterangan' => 'akun dipilih', 'created_by' => $this->superAdmin->id,
        ]);
        KasTransaksi::create([
            'dompet_id' => $dompet->id, 'akun_id' => $akunLain->id, 'kategori' => 'pemasukan',
            'tipe' => 'pemasukan', 'nominal' => 880000, 'tanggal' => '2027-02-15',
            'keterangan' => 'akun lain', 'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.rekap-keuangan.index', [
            'kategori_id'     => $akun->id,
            'periode'         => '12_bulan',
            'tanggal_mulai'   => '2027-02-01',
            'tanggal_selesai' => '2027-02-28',
        ]));

        $response->assertStatus(200);
        $response->assertSee('240.000');
        $response->assertDontSee('880.000');
    }

    /** @test */
    public function filter_tahun_mandiri_tetap_berfungsi(): void
    {
        $dompet = KasDompet::create(['nama_dompet' => 'Kas Uji Tahun', 'tipe_akun' => 'tunai']);

        KasTransaksi::create([
            'dompet_id' => $dompet->id, 'kategori' => 'pemasukan', 'tipe' => 'pemasukan',
            'nominal' => 111222, 'tanggal' => '2027-03-01', 'keterangan' => 'tahun 2027',
            'created_by' => $this->superAdmin->id,
        ]);
        KasTransaksi::create([
            'dompet_id' => $dompet->id, 'kategori' => 'pemasukan', 'tipe' => 'pemasukan',
            'nominal' => 333444, 'tanggal' => '2026-03-01', 'keterangan' => 'tahun 2026',
            'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.rekap-keuangan.index', ['tahun' => 2027]));

        $response->assertStatus(200);
        $response->assertSee('111.222');
        $response->assertDontSee('333.444');
    }

    /** @test */
    public function kas_page_contains_button_to_rekap_keuangan(): void
    {
        KasDompet::create([
            'nama_dompet' => 'Kas Utama',
            'tipe_akun'   => 'tunai',
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.kas.index'));

        $response->assertStatus(200);
        $response->assertSee(route('admin.rekap-keuangan.index'));
    }

    /** @test */
    public function guest_tidak_boleh_mengakses_rekap_keuangan(): void
    {
        $this->get(route('admin.rekap-keuangan.index'))->assertForbidden();
    }
}
