<?php

namespace Tests\Feature;

use App\Models\IntegrationConfig;
use App\Models\Jemaah;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Setting;
use App\Models\User;
use App\Services\IntegrationConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * BATCH 1 — Paritas kontrak MCP (2026-09-23): Pengaturan, Pengguna,
 * Jemaah Mukim, Integrasi WhatsApp, Dashboard.
 *
 * Menguji endpoint /api/v1/masjid/admin/* untuk bot WhatsApp / klien MCP:
 *   - gerbang `kas.write.admin` (X-Admin-Key + X-Caller-Kontak super_admin)
 *   - bentuk jawaban kontrak (status/message/data/wa_reply)
 *   - validasi & whitelist setelan
 *   - tidak pernah membocorkan kredensial integrasi
 *
 * Semua tes memakai SQLite :memory: (RefreshDatabase) — tidak menyentuh data live.
 */
class McpParityPengaturanTest extends TestCase
{
    use RefreshDatabase;

    protected string $adminKey = 'test-admin-key-123';

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.kas_admin_key' => $this->adminKey]);

        Role::findOrCreate('super_admin', 'web');
        Role::findOrCreate('marbot', 'web');

        $this->admin = $this->buatUser('super_admin', '628814507348', 'Admin Uji MCP');
    }

    // ------------------------------------------------------------ helper uji

    protected function buatUser(string $role, string $kontak, string $nama): User
    {
        $user = User::create([
            'nama'          => $nama,
            'kontak'        => $kontak,
            'role'          => $role,
            'status'        => 'aktif',
            'password_hash' => bcrypt('rahasia'),
        ]);

        $user->assignRole($role);

        return $user;
    }

    protected function hdrAdmin(): array
    {
        return ['X-Admin-Key' => $this->adminKey, 'X-Caller-Kontak' => '628814507348'];
    }

    protected function hdrMarbot(): array
    {
        $this->buatUser('marbot', '6281321312167', 'Marbot Uji MCP');

        return ['X-Admin-Key' => $this->adminKey, 'X-Caller-Kontak' => '6281321312167'];
    }

    protected function trx(string $tipe, float $nominal, ?KasDompet $dompet = null, string $tanggal = null): KasTransaksi
    {
        return KasTransaksi::create([
            'tanggal'    => $tanggal ?? now()->toDateString(),
            'tipe'       => $tipe,
            'kategori'   => $tipe,
            'nominal'    => $nominal,
            'keterangan' => 'UJI MCP ' . $tipe,
            'dompet_id'  => ($dompet ?? KasDompet::dompetTunai())->id,
            'created_by' => $this->admin->id,
        ]);
    }

    // =================================================================
    // 1) GERBANG KEAMANAN
    // =================================================================

    public function test_tanpa_kunci_admin_ditolak_401(): void
    {
        $this->getJson('/api/v1/masjid/admin/dashboard')->assertStatus(401);
        $this->getJson('/api/v1/masjid/admin/pengaturan')->assertStatus(401);
        $this->getJson('/api/v1/masjid/admin/pengguna')->assertStatus(401);
        $this->getJson('/api/v1/masjid/admin/jemaah')->assertStatus(401);
        $this->getJson('/api/v1/masjid/admin/integrasi/whatsapp')->assertStatus(401);

        $this->postJson('/api/v1/masjid/admin/integrasi/whatsapp', ['aktif' => false])->assertStatus(401);
        $this->postJson('/api/v1/masjid/admin/pengaturan', ['setelan' => ['masjid.nama' => 'X']])->assertStatus(401);
    }

    public function test_marbot_dan_kontak_tak_terdaftar_ditolak_403(): void
    {
        $marbot = $this->hdrMarbot();

        $this->withHeaders($marbot)
            ->getJson('/api/v1/masjid/admin/dashboard')
            ->assertStatus(403);

        $this->withHeaders($marbot)
            ->postJson('/api/v1/masjid/admin/pengguna', ['nama' => 'X', 'kontak' => '628123', 'role' => 'marbot'])
            ->assertStatus(403);

        $this->withHeaders($marbot)
            ->postJson('/api/v1/masjid/admin/integrasi/whatsapp', ['aktif' => false])
            ->assertStatus(403);

        $this->withHeaders(['X-Admin-Key' => $this->adminKey, 'X-Caller-Kontak' => '6289999999999'])
            ->getJson('/api/v1/masjid/admin/pengaturan')
            ->assertStatus(403);
    }

    public function test_super_admin_bisa_akses_dan_bentuk_jawaban_sesuai_kontrak(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonStructure(['status', 'message', 'data', 'wa_reply'])
            ->assertJsonPath('status', 'success');
    }

    // =================================================================
    // 2) DASHBOARD
    // =================================================================

    public function test_dashboard_meringkas_kas_dompet_aktivitas_dan_grafik(): void
    {
        $tunai = KasDompet::dompetTunai();
        $bank = KasDompet::create(['nama_dompet' => 'SEABANK UJI', 'tipe_akun' => 'rekening', 'is_active' => true]);

        $this->trx('pemasukan', 100000, $tunai);
        $this->trx('pengeluaran', 40000, $bank);

        $response = $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/dashboard')
            ->assertStatus(200)
            ->assertJsonPath('data.bulan_ini.pemasukan', 100000)
            ->assertJsonPath('data.bulan_ini.pengeluaran', 40000)
            ->assertJsonPath('data.bulan_ini.selisih', 60000)
            ->assertJsonPath('data.bulan_ini.jumlah_transaksi', 2)
            ->assertJsonPath('data.grafik.filter', 'bulanan')
            ->assertJsonPath('status', 'success');

        $data = $response->json('data');

        // Saldo kas = pemasukan - pengeluaran (semua dompet).
        $this->assertEquals(60000.0, (float) $data['saldo_kas']);

        // Persentase pengeluaran terhadap pemasukan = 40%.
        $this->assertEquals(40.0, (float) $data['bulan_ini']['persentase_pengeluaran_terhadap_pemasukan']);

        // Saldo per dompet: dompet tunai + dompet bank uji.
        $namaDompet = collect($data['saldo_per_dompet'])->pluck('nama');
        $this->assertTrue($namaDompet->contains($tunai->nama_dompet));
        $this->assertTrue($namaDompet->contains('SEABANK UJI'));

        // Grafik 6 bulan terakhir (labels/masuk/keluar sepanjang sama).
        $this->assertCount(6, $data['grafik']['labels']);
        $this->assertCount(6, $data['grafik']['masuk']);
        $this->assertCount(6, $data['grafik']['keluar']);

        // Aktivitas transaksi terbaru (kas + zakat).
        $this->assertCount(2, $data['aktivitas_terbaru']);
        $this->assertNotEmpty($response->json('wa_reply'));
    }

    public function test_dashboard_menerima_filter_grafik_harian_dan_mingguan(): void
    {
        $harian = $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/dashboard?filter=harian')
            ->assertStatus(200)
            ->json('data.grafik');

        $this->assertSame('harian', $harian['filter']);
        $this->assertCount(7, $harian['labels']);

        $mingguan = $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/dashboard?filter=mingguan')
            ->assertStatus(200)
            ->json('data.grafik');

        $this->assertSame('mingguan', $mingguan['filter']);
        $this->assertCount(4, $mingguan['labels']);
    }

    // =================================================================
    // 3) PENGATURAN
    // =================================================================

    public function test_pengaturan_menampilkan_profil_kurban_fitrah_maal_hari_besar_dan_saklar_wa(): void
    {
        $response = $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/pengaturan')
            ->assertStatus(200)
            ->assertJsonStructure([
                'status', 'message', 'wa_reply',
                'data' => [
                    'profil', 'kurban', 'zakat_fitrah', 'zakat_maal',
                    'hari_besar' => ['daftar', 'diubah_manual'],
                    'whatsapp' => ['aktif', 'obrolan_santai'],
                    'kunci_diizinkan',
                ],
            ]);

        $data = $response->json('data');

        // Default zakat maal di-seed migrasi (85 gram / Rp 1.000.000 / 2,5%).
        $this->assertEquals(85.0, (float) $data['zakat_maal']['nisab_gram']);
        $this->assertEquals(1000000.0, (float) $data['zakat_maal']['harga_emas_per_gram']);
        $this->assertEquals(2.5, (float) $data['zakat_maal']['persentase']);

        // Hari besar Islam dari config/hari_besar.php (bukan kosong).
        $this->assertNotEmpty($data['hari_besar']['daftar']);
        $this->assertContains('masjid.nama', $data['kunci_diizinkan']);
        $this->assertContains('harga_beras_per_kg', $data['kunci_diizinkan']);
    }

    public function test_pengaturan_menyimpan_setelan_whitelist_dan_dual_write_kunci_lama(): void
    {
        $response = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan', [
                'setelan' => [
                    'masjid.nama'        => 'Masjid Uji MCP',
                    'masjid.alamat'      => 'Jl. Uji MCP No. 1',
                    'harga_beras_per_kg' => 18000,
                    'kurban.alokasi.sapi' => 8,
                ],
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.jumlah', 4);

        // Kunci di `data.diubah` memuat titik (nama kunci setelan), jadi dibaca
        // lewat array — bukan lewat json path bertitik.
        $diubah = $response->json('data.diubah');
        $this->assertSame('Masjid Uji MCP', $diubah['masjid.nama']);
        $this->assertSame(18000, (int) $diubah['harga_beras_per_kg']);

        $this->assertSame('Masjid Uji MCP', Setting::get('masjid.nama'));
        $this->assertSame('Jl. Uji MCP No. 1', Setting::get('masjid.alamat'));
        $this->assertSame('18000', (string) Setting::get('harga_beras_per_kg'));
        $this->assertSame('8', (string) Setting::get('kurban.alokasi.sapi'));

        // Kunci kembar (dibaca modul lain) ikut tertulis — meniru panel web.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan', [
                'setelan' => [
                    'masjid.rekening_no'          => '901110038690',
                    'masjid.rekening_an'          => 'Margodemaz',
                    'kurban.hak.sepertiga_persen' => 30,
                    'kurban.hak.paha_cap_kg'      => 4,
                ],
            ])
            ->assertStatus(200);

        $this->assertSame('901110038690', Setting::get('masjid.no_rekening'));
        $this->assertSame('Margodemaz', Setting::get('masjid.nama_rekening'));
        $this->assertSame('30', (string) Setting::get('kurban.sepertiga_persen'));
        $this->assertSame('4', (string) Setting::get('kurban.paha_cap_kg'));
    }

    public function test_pengaturan_menolak_kunci_di_luar_whitelist_dengan_pesan_ramah(): void
    {
        $response = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan', [
                'setelan' => ['masjid.nama' => 'Masjid Uji', 'sembarang.kunci' => 'x'],
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $pesan = (string) $response->json('message');
        $this->assertStringContainsString('sembarang.kunci', $pesan);
        $this->assertNotEmpty($response->json('data.kunci_diizinkan'));

        // Nilai yang valid TIDAK ikut tersimpan (semua atau tidak sama sekali).
        $this->assertNotSame('Masjid Uji', Setting::get('masjid.nama'));
    }

    public function test_pengaturan_tanpa_setelan_ditolak_422(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan', [])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');
    }

    public function test_pengaturan_validasi_nilai_tidak_valid_422(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan', [
                'setelan' => ['masjid.email' => 'bukan-email'],
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan', [
                'setelan' => ['kurban.alokasi.sapi' => 0],
            ])
            ->assertStatus(422);
    }

    public function test_hari_besar_diubah_lalu_direset_ke_data_bawaan(): void
    {
        $bawaan = collect(config('hari_besar.items'))->firstWhere('key', 'idul_adha_1448');
        $this->assertNotNull($bawaan);

        // Ubah satu entri.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/hari-besar', [
                'key'     => 'idul_adha_1448',
                'tanggal' => '2027-05-17',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.tanggal', '2027-05-17')
            ->assertJsonPath('data.diubah_manual', true);

        $this->assertStringContainsString('2027-05-17', (string) Setting::get('hari_besar.overrides'));

        // GET pengaturan memakai tanggal yang sudah diubah.
        $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/pengaturan')
            ->assertStatus(200)
            ->assertJsonPath('data.hari_besar.diubah_manual.idul_adha_1448', '2027-05-17');

        // Reset → kembali ke data bawaan config/hari_besar.php.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/hari-besar/reset')
            ->assertStatus(200);

        $this->assertNull(Setting::where('key', 'hari_besar.overrides')->first());

        $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/pengaturan')
            ->assertStatus(200)
            ->assertJsonPath('data.hari_besar.diubah_manual', []);
    }

    public function test_hari_besar_kunci_tidak_dikenal_ditolak_422(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/hari-besar', [
                'key'     => 'hari_besar_palsu',
                'tanggal' => '2027-05-17',
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');
    }

    public function test_periode_fitrah_disimpan_dan_divalidasi(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/periode-fitrah', [
                'tanggal_mulai'   => '2027-03-01',
                'tanggal_selesai' => '2027-03-09',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.periode_mulai', '2027-03-01')
            ->assertJsonPath('data.periode_selesai', '2027-03-09');

        $this->assertSame('2027-03-01', Setting::get('zakat_fitrah_periode_mulai'));
        $this->assertSame('2027-03-09', Setting::get('zakat_fitrah_periode_selesai'));

        // Format DD/MM/YYYY juga diterima (kebiasaan panel web).
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/periode-fitrah', [
                'periode_mulai'   => '01/03/2027',
                'periode_selesai' => '10/03/2027',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.periode_selesai', '2027-03-10');

        // Selesai sebelum mulai → 422.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/periode-fitrah', [
                'tanggal_mulai'   => '2027-03-10',
                'tanggal_selesai' => '2027-03-01',
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        // Tanggal kosong → 422.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/periode-fitrah', [])
            ->assertStatus(422);
    }

    public function test_zakat_maal_disimpan_sebagian_tanpa_menimpa_field_lain(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/zakat-maal', [
                'nisab_gram'          => 90,
                'harga_emas_per_gram' => 1200000,
                'persentase'          => 2.5,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.nisab_gram', 90);

        $this->assertSame('90', (string) Setting::get('zakat_maal_nisab_gram'));
        $this->assertSame('1200000', (string) Setting::get('zakat_maal_harga_emas_per_gram'));

        // Hanya ubah persentase → nisab tetap.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/zakat-maal', ['kadar' => 3])
            ->assertStatus(200);

        $this->assertSame('3', (string) Setting::get('zakat_maal_persentase'));
        $this->assertSame('90', (string) Setting::get('zakat_maal_nisab_gram'));

        // Tanpa field apa pun → 422, serta nilai di luar rentang → 422.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/zakat-maal', [])
            ->assertStatus(422);

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/zakat-maal', ['persentase' => 150])
            ->assertStatus(422);
    }

    public function test_bersihkan_cache_membuat_nilai_baru_langsung_terbaca(): void
    {
        Setting::set('harga_beras_per_kg', 15000, 'zakat_fitrah');
        $this->assertSame('15000', (string) Setting::get('harga_beras_per_kg')); // cache terisi

        // Ubah langsung di DB (melewati event model → cache tetap basi).
        DB::table('settings')->where('key', 'harga_beras_per_kg')->update(['value' => '17000']);
        $this->assertSame('15000', (string) Setting::get('harga_beras_per_kg'));

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/cache')
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertSame('17000', (string) Setting::get('harga_beras_per_kg'));
    }

    public function test_reset_queue_mengembalikan_status_antrean(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/queue', ['bersihkan_gagal' => true])
            ->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data' => ['antrean_menunggu', 'antrean_gagal', 'gagal_dibersihkan']]);

        // Nilai boolean tak dikenali → 422.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengaturan/queue', ['bersihkan_gagal' => 'mungkin'])
            ->assertStatus(422);
    }

    // =================================================================
    // 4) PENGGUNA
    // =================================================================

    public function test_pengguna_crud_menormalisasi_kontak_dan_menyinkronkan_peran_spatie(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengguna', [
                'nama'   => 'Petugas Uji MCP',
                'kontak' => '0812-3456-7001',
                'role'   => 'marbot',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.kontak', '6281234567001')
            ->assertJsonPath('data.role', 'marbot')
            ->assertJsonPath('data.aktif', true);

        $user = User::where('kontak', '6281234567001')->firstOrFail();
        $this->assertTrue($user->hasRole('marbot'), 'peran Spatie harus tersinkron');

        // Daftar + filter pencarian.
        $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/pengguna?q=Petugas Uji')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1);

        // Ubah nama, peran, dan status.
        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/pengguna/' . $user->id, [
                'nama'   => 'Petugas Uji MCP (diubah)',
                'role'   => 'super_admin',
                'status' => 'nonaktif',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.role', 'super_admin')
            ->assertJsonPath('data.aktif', false);

        $user->refresh();
        $this->assertSame('Petugas Uji MCP (diubah)', $user->nama);
        $this->assertTrue($user->hasRole('super_admin'));

        // Hapus.
        $this->withHeaders($this->hdrAdmin())
            ->deleteJson('/api/v1/masjid/admin/pengguna/' . $user->id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_pengguna_menolak_kontak_kembar_dan_peran_tak_dikenal(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengguna', [
                'nama' => 'Kembar', 'kontak' => '628814507348', 'role' => 'marbot',
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengguna', [
                'nama' => 'Peran Salah', 'kontak' => '628129990001', 'role' => 'admin',
            ])
            ->assertStatus(422);

        // `users.role` DB masih ENUM (super_admin, marbot) → peran jemaah dijawab
        // ramah 422, bukan 500 (perlu migrasi pelebaran enum untuk mendukungnya).
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/pengguna', [
                'nama' => 'Jemaah Baru', 'kontak' => '628129990002', 'role' => 'jemaah',
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');
    }

    public function test_pengguna_tidak_bisa_menghapus_akun_yang_sedang_dipakai(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->deleteJson('/api/v1/masjid/admin/pengguna/' . $this->admin->id)
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_pengguna_tidak_ditemukan_404(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/pengguna/999999', ['nama' => 'X'])
            ->assertStatus(404);

        $this->withHeaders($this->hdrAdmin())
            ->deleteJson('/api/v1/masjid/admin/pengguna/999999')
            ->assertStatus(404);
    }

    // =================================================================
    // 5) JEMAAH MUKIM
    // =================================================================

    public function test_jemaah_mukim_crud_dan_normalisasi_kontak(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/jemaah', [
                'nama'          => 'Mukim Uji MCP',
                'kontak'        => '0812-0000-0009',
                'status_mukim'  => 'mukim',
                'jenis_kelamin' => 'L',
                'tanggungan'    => 3,
                'alamat'        => 'Jl. Mukim Uji No. 3',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.kontak', '6281200000009')
            ->assertJsonPath('data.status_mukim', 'mukim')
            ->assertJsonPath('data.sumber', 'manual');

        $jemaah = Jemaah::where('kontak', '6281200000009')->firstOrFail();

        // Daftar + statistik.
        $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/jemaah?status_mukim=mukim')
            ->assertStatus(200)
            ->assertJsonPath('data.statistik.total', 1)
            ->assertJsonPath('data.statistik.mukim', 1)
            ->assertJsonPath('data.statistik.tanggungan', 3);

        // Ubah status & tanggungan.
        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/jemaah/' . $jemaah->id, [
                'status_mukim' => 'non_mukim',
                'tanggungan'   => 4,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.status_mukim', 'non_mukim')
            ->assertJsonPath('data.tanggungan', 4);

        // Hapus.
        $this->withHeaders($this->hdrAdmin())
            ->deleteJson('/api/v1/masjid/admin/jemaah/' . $jemaah->id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('jemaah', ['id' => $jemaah->id]);
    }

    public function test_jemaah_menolak_kontak_kembar_dan_nilai_tak_valid(): void
    {
        Jemaah::create(['nama' => 'Sudah Ada', 'status_mukim' => 'mukim', 'kontak' => '628111222333']);

        // Kontak sama dengan format 08… → tetap dianggap kembar setelah normalisasi.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/jemaah', [
                'nama' => 'Kembar', 'kontak' => '08111222333', 'status_mukim' => 'mukim',
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        // Nama wajib.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/jemaah', ['status_mukim' => 'mukim'])
            ->assertStatus(422);

        // Nilai enum tidak valid.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/jemaah', [
                'nama' => 'Gender Salah', 'jenis_kelamin' => 'X',
            ])
            ->assertStatus(422);

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/jemaah', [
                'nama' => 'Status Salah', 'status_mukim' => 'pendatang',
            ])
            ->assertStatus(422);

        // Boleh menambah kontak baru tanpa format 0 di depan.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/jemaah', [
                'nama' => 'Tanpa Kontak', 'kontak' => '',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.kontak', null);
    }

    public function test_jemaah_tidak_ditemukan_404_dan_hapus_data_hilang(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/jemaah/999999', ['nama' => 'X'])
            ->assertStatus(404);

        $this->withHeaders($this->hdrAdmin())
            ->deleteJson('/api/v1/masjid/admin/jemaah/999999')
            ->assertStatus(404);
    }

    // =================================================================
    // 6) INTEGRASI WHATSAPP
    // =================================================================

    public function test_integrasi_whatsapp_menampilkan_status_tanpa_membocorkan_kredensial(): void
    {
        app(IntegrationConfigService::class)->set('secret.wa_gateway_key', 'rahasia123', true, 'Kunci gateway');

        $response = $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/integrasi/whatsapp')
            ->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['aktif', 'obrolan_santai', 'nomor_terhubung', 'sender', 'kredensial', 'jumlah_kredensial'],
            ]);

        $data = $response->json('data');

        $this->assertTrue((bool) $data['aktif']);
        $this->assertTrue((bool) $data['obrolan_santai']);
        $this->assertSame(1, $data['jumlah_kredensial']);

        // Masking saja: nilai asli tidak pernah keluar.
        $this->assertStringStartsWith('••••', $data['kredensial'][0]['masking']);
        $this->assertStringContainsString('a123', $data['kredensial'][0]['masking']);
        $response->assertDontSee('rahasia123');
    }

    public function test_integrasi_whatsapp_mengubah_saklar_dan_menyertakan_wa_reply(): void
    {
        $response = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/integrasi/whatsapp', [
                'aktif'           => false,
                'obrolan_santai'  => 'tidak',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.aktif', false)
            ->assertJsonPath('data.obrolan_santai', false);

        $this->assertStringContainsString('NONAKTIF', (string) $response->json('wa_reply'));

        // Perubahan terbaca endpoint status.
        $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/integrasi/whatsapp')
            ->assertStatus(200)
            ->assertJsonPath('data.aktif', false)
            ->assertJsonPath('data.obrolan_santai', false);

        // Nyalakan lagi dengan "ya" — bentuk yang lazim dikirim bot.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/integrasi/whatsapp', ['aktif' => 'ya'])
            ->assertStatus(200)
            ->assertJsonPath('data.aktif', true);

        // Nilai boolean tak dikenali & body kosong → 422.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/integrasi/whatsapp', ['aktif' => 'mungkin'])
            ->assertStatus(422);

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/integrasi/whatsapp', [])
            ->assertStatus(422);
    }

    public function test_integrasi_whatsapp_menyimpan_kredensial_terenkripsi(): void
    {
        $response = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/integrasi/whatsapp', [
                'nomor_terhubung' => '628123456789',
                'kredensial'      => ['secret.wa_gateway_key' => 'kunci-palsu-12345'],
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.nomor_terhubung', '628123456789');

        // Jawaban hanya memuat masking, bukan plaintext.
        $this->assertStringStartsWith('••••', $response->json('data.kredensial.0.masking'));
        $response->assertDontSee('kunci-palsu-12345');

        // Di DB tersimpan terenkripsi.
        $row = IntegrationConfig::where('key', 'secret.wa_gateway_key')->firstOrFail();
        $this->assertTrue((bool) $row->is_encrypted);
        $this->assertNotSame('kunci-palsu-12345', $row->value);
        $this->assertStringNotContainsString('kunci-palsu-12345', (string) $row->value);

        // Layanan tetap bisa membacanya kembali (decrypt).
        $this->assertSame('kunci-palsu-12345', app(IntegrationConfigService::class)->get('secret.wa_gateway_key'));

        // Kunci kredensial tanpa awalan `secret.` ditolak.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/integrasi/whatsapp', [
                'kredensial' => ['api_key' => 'x'],
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');
    }
}
