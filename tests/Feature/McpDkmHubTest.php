<?php

namespace Tests\Feature;

use App\Mcp\Servers\DkmHubServer;
use App\Mcp\Tools\DkmAgenda;
use App\Mcp\Tools\DkmKasSuperadmin;
use App\Mcp\Tools\DkmKasTunai;
use App\Mcp\Tools\DkmLaporanKasPdf;
use App\Mcp\Tools\DkmLinkLogin;
use App\Mcp\Tools\DkmMustahik;
use App\Mcp\Tools\DkmStatusLayanan;
use App\Mcp\Tools\DkmTanyaFaq;
use App\Mcp\Tools\DkmVerifikasiTransfer;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Mustahik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Tool MCP yang berjalan DI DALAM aplikasi (server lokal `dkm-hub`).
 *
 * Yang diuji: pendaftaran tool, gerbang peran (super admin / marbot / jemaah),
 * jalur data internal (tanpa jaringan), tautan berkas memakai alamat publik,
 * dan aturan khusus (OTP di grup ditolak, daftar mustahik marbot tanpa kontak).
 */
class McpDkmHubTest extends TestCase
{
    use RefreshDatabase;

    protected string $adminKey = 'test-admin-key-123';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.kas_admin_key' => $this->adminKey,
            'masjid.base_url' => 'https://contoh-publik.test',
        ]);

        Role::findOrCreate('super_admin');
        Role::findOrCreate('marbot');

        KasDompet::dompetTunai();
    }

    protected function pengguna(string $role, string $kontak): User
    {
        return User::firstOrCreate(
            ['kontak' => $kontak],
            ['nama' => 'Uji ' . $role, 'role' => $role, 'password_hash' => bcrypt('x')]
        )->assignRole($role);
    }

    // ------------------------------------------------------------------

    public function test_seluruh_tool_terdaftar_di_server(): void
    {
        // Nama tool diturunkan dari atribut #[Name] pada masing-masing kelas.
        $harusAda = [
            'dkm_status_layanan', 'dkm_ringkasan_harian', 'dkm_rekap_kas',
            'dkm_laporan_kas_pdf', 'dkm_laporan_kas_excel', 'dkm_cek_peran',
            'dkm_tanya_faq', 'dkm_jadwal_sholat', 'dkm_arah_kiblat',
            'dkm_doa_harian', 'dkm_quran', 'dkm_flyer_jumat', 'dkm_slot_sapi',
            'dkm_slot_sapi_gantung', 'dkm_slot_sapi_usulan', 'dkm_kurban_ringkas',
            'dkm_kurban_kalkulator', 'dkm_diagnostik', 'dkm_kas_superadmin', 'dkm_slot_sapi_mutasi',
            'dkm_mustahik', 'dkm_petugas', 'dkm_petugas_foto', 'dkm_agenda',
            'dkm_kas_tunai', 'dkm_zakat_tatap_muka', 'dkm_link_login',
            'dkm_verifikasi_transfer', 'dkm_dashboard', 'dkm_pengaturan',
            'dkm_integrasi_wa', 'dkm_pengguna', 'dkm_jemaah_mukim', 'dkm_kas_admin',
            'dkm_dompet', 'dkm_ajukan_pembayaran', 'dkm_akun', 'dkm_rekap_keuangan', 'dkm_jumatan_infak',
            'dkm_zakat_admin', 'dkm_kategori_mustahik', 'dkm_kurban_admin',
            'dkm_kurban_tunai', 'dkm_reminder', 'dkm_broadcast', 'dkm_agenda_dokumentasi',
        ];

        $this->assertCount(46, $harusAda);

        $refleksi = new \ReflectionClass(DkmHubServer::class);
        $kelas = $refleksi->getProperty('tools')->getValue($refleksi->newInstanceWithoutConstructor());

        $this->assertCount(46, $kelas);

        $nama = array_map(fn (string $k): string => (new $k)->name(), $kelas);
        sort($nama);

        $harap = $harusAda;
        sort($harap);

        $this->assertSame($harap, $nama);

        DkmHubServer::tools()->assertRegistered($kelas);
    }

    public function test_status_layanan_dan_tanya_jawab_jalan_tanpa_jaringan(): void
    {
        DkmHubServer::tool(DkmStatusLayanan::class)
            ->assertOk()
            ->assertSee('aktif');

        DkmHubServer::tool(DkmTanyaFaq::class, ['pertanyaan' => 'nomor rekening zakat?'])
            ->assertOk()
            ->assertSee('7743543577');
    }

    public function test_tautan_berkas_memakai_alamat_publik(): void
    {
        DkmHubServer::tool(DkmLaporanKasPdf::class, ['period' => 'monthly'])
            ->assertOk()
            ->assertSee('https://contoh-publik.test/exports/');
    }

    // ------------------------------------------------------------------
    // Gerbang peran
    // ------------------------------------------------------------------

    public function test_jemaah_tak_terdaftar_ditolak_dengan_ramah(): void
    {
        DkmHubServer::tool(DkmKasTunai::class, [
            'aksi' => 'lihat', 'kontak' => '6289999999999',
        ])->assertOk()->assertSee('DITOLAK');
    }

    public function test_marbot_boleh_lihat_kas_tunai_tapi_tidak_kas_dompet_utama(): void
    {
        $this->pengguna('marbot', '6288220604831');

        DkmHubServer::tool(DkmKasTunai::class, [
            'aksi' => 'lihat', 'kontak' => '6288220604831',
        ])->assertOk()->assertSee('saldo_tunai');

        DkmHubServer::tool(DkmKasSuperadmin::class, [
            'aksi' => 'hapus', 'kontak' => '6288220604831', 'id' => 1,
        ])->assertOk()->assertSee('DITOLAK');
    }

    public function test_marbot_lihat_mustahik_tanpa_kontak_dan_tidak_boleh_kupon(): void
    {
        $this->pengguna('marbot', '6288220604831');

        Mustahik::create([
            'nama' => 'Uji Mustahik',
            'alamat' => 'Jl. Uji No. 1',
            'kategori' => 'fakir',
            'kontak' => '628111222333',
            'tanggungan' => 1,
        ]);

        DkmHubServer::tool(DkmMustahik::class, [
            'aksi' => 'daftar', 'kontak' => '6288220604831', 'limit' => 10,
        ])->assertOk()
            ->assertSee('Uji Mustahik')
            ->assertDontSee('628111222333');

        DkmHubServer::tool(DkmMustahik::class, [
            'aksi' => 'kupon', 'kontak' => '6288220604831', 'id' => 1,
        ])->assertOk()->assertSee('DITOLAK');
    }

    public function test_marbot_boleh_lihat_agenda_tapi_tidak_boleh_menambah(): void
    {
        $this->pengguna('marbot', '6288220604831');

        DkmHubServer::tool(DkmAgenda::class, [
            'aksi' => 'daftar', 'kontak' => '6288220604831', 'limit' => 5,
        ])->assertOk()->assertSee('agenda');

        DkmHubServer::tool(DkmAgenda::class, [
            'aksi' => 'tambah', 'kontak' => '6288220604831', 'nama' => 'Uji Agenda',
        ])->assertOk()->assertSee('DITOLAK');

        $this->assertDatabaseMissing('events', ['nama' => 'Uji Agenda']);
    }

    public function test_super_admin_bisa_catat_dan_hapus_kas_tunai(): void
    {
        $this->pengguna('super_admin', '628814507348');

        DkmHubServer::tool(DkmKasTunai::class, [
            'aksi' => 'catat',
            'kontak' => '628814507348',
            'tanggal' => '2026-09-28',
            'tipe' => 'pemasukan',
            'nominal' => 25000,
            'keterangan' => 'UJI mcp',
            'penanda' => 'umum',
        ])->assertOk()->assertSee('berhasil dicatat');

        $baris = KasTransaksi::where('keterangan', 'UJI mcp')->first();
        $this->assertNotNull($baris);

        DkmHubServer::tool(DkmKasTunai::class, [
            'aksi' => 'hapus', 'kontak' => '628814507348', 'id' => $baris->id,
        ])->assertOk()->assertSee('berhasil dihapus');

        $this->assertDatabaseMissing('kas_transaksi', ['id' => $baris->id]);
    }

    public function test_kas_tunai_wajib_menyertakan_penanda_yang_benar(): void
    {
        $this->pengguna('marbot', '6288220604831');

        DkmHubServer::tool(DkmKasTunai::class, [
            'aksi' => 'catat',
            'kontak' => '6288220604831',
            'tanggal' => '2026-09-28',
            'tipe' => 'pemasukan',
            'nominal' => 10000,
            'keterangan' => 'UJI tanpa penanda',
        ])->assertOk()->assertSee('penanda');

        $this->assertDatabaseMissing('kas_transaksi', ['keterangan' => 'UJI tanpa penanda']);
    }

    public function test_kode_login_ditolak_bila_diajukan_di_grup(): void
    {
        $this->pengguna('super_admin', '628814507348');

        DkmHubServer::tool(DkmLinkLogin::class, [
            'kontak' => '628814507348', 'diajukan_di_grup' => true,
        ])->assertOk()->assertSee('tidak bisa dikirim lewat grup');
    }

    public function test_verifikasi_transfer_menolak_jenis_tak_dikenal(): void
    {
        DkmHubServer::tool(DkmVerifikasiTransfer::class, [
            'jenis' => 'salah', 'nominal' => 10000, 'kode_unik' => '123',
        ])->assertOk()->assertSee('DITOLAK');
    }
}
