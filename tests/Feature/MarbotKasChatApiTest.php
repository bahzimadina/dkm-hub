<?php

namespace Tests\Feature;

use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\User;
use App\Models\Zakat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * FR-WA-05 (revisi 2026-09-17): KAS TUNAI dari chat WhatsApp.
 *
 * Website marbot = CRUD transaksi dompet TUNAI (`/posko/kas-tunai`) + catat
 * zakat/infak tatap muka (uang tunai & beras). Endpoint chat memberi kemampuan
 * SAMA dengan batas SAMA:
 *   - caller super_admin atau marbot terdaftar (X-Admin-Key + X-Caller-Kontak)
 *   - dompet DIPAKSA tunai; marbot tidak bisa menyentuh transaksi nontunai
 */
class MarbotKasChatApiTest extends TestCase
{
    use RefreshDatabase;

    protected string $adminKey = 'test-admin-key-123';

    protected KasDompet $dompetTunai;

    protected KasDompet $dompetBank;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.kas_admin_key' => $this->adminKey]);

        Role::findOrCreate('super_admin');
        Role::findOrCreate('marbot');

        // Dompet tunai sudah di-seed migrasi kas_dompet ('Kas Utama (Tunai)');
        // pakai resolver yang sama dengan produksi (bukan bikin dompet baru).
        $this->dompetTunai = KasDompet::dompetTunai();

        $this->dompetBank = KasDompet::create([
            'nama_dompet' => 'SEABANK',
            'tipe_akun'   => 'rekening',
            'is_active'   => true,
        ]);
    }

    protected function user(string $role, string $kontak): User
    {
        return User::firstOrCreate(
            ['kontak' => $kontak],
            ['nama' => 'Uji ' . $role, 'role' => $role, 'password_hash' => bcrypt('x')]
        )->assignRole($role);
    }

    protected function hdrMarbot(): array
    {
        $this->user('marbot', '6281321312167');

        return ['X-Admin-Key' => $this->adminKey, 'X-Caller-Kontak' => '6281321312167'];
    }

    protected function hdrAdmin(): array
    {
        $this->user('super_admin', '628814507348');

        return ['X-Admin-Key' => $this->adminKey, 'X-Caller-Kontak' => '628814507348'];
    }

    // ---------------------------------------------------------------- gerbang

    public function test_tanpa_kunci_ditolak_401(): void
    {
        $this->getJson('/api/v1/masjid/kas/tunai')->assertStatus(401);
        $this->postJson('/api/v1/masjid/kas/tunai', [
            'tanggal' => '2026-09-17', 'nominal' => 50000, 'keterangan' => 'Infak Jumatan',
        ])->assertStatus(401);
        $this->postJson('/api/v1/masjid/zakat/tatap-muka', [
            'jenis' => 'infak', 'nama_jiwa_keluarga' => 'Uji', 'tanggal' => '2026-09-17',
        ])->assertStatus(401);
    }

    public function test_kontak_tak_terdaftar_ditolak_403(): void
    {
        $this->withHeaders([
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '6289999999999',
        ])->postJson('/api/v1/masjid/kas/tunai', [
            'tanggal' => '2026-09-17', 'nominal' => 50000, 'keterangan' => 'Uji',
        ])->assertStatus(403);
    }

    // ---------------------------------------------------------------- marbot

    public function test_marbot_bisa_catat_kas_tunai_dan_dompet_dipaksa_tunai(): void
    {
        $response = $this->withHeaders($this->hdrMarbot())->postJson('/api/v1/masjid/kas/tunai', [
            'tanggal'    => '2026-09-17',
            'tipe'       => 'pemasukan',
            'nominal'    => 125000,
            'keterangan' => 'Infak Jumatan 17 Sep',
            // Mencoba menabrak dompet bank → harus DIABAIKAN
            'dompet_id'  => $this->dompetBank->id,
        ]);

        $response->assertStatus(201);

        $trx = KasTransaksi::latest('id')->firstOrFail();
        $this->assertSame($this->dompetTunai->id, (int) $trx->dompet_id);
        $this->assertSame('pemasukan', $trx->tipe);
        $this->assertSame('marbot_chat', $trx->sumber);
        $this->assertEquals(125000, (float) $trx->nominal);
    }

    public function test_marbot_bisa_ubah_dan_hapus_transaksi_tunai(): void
    {
        $trx = KasTransaksi::create([
            'tanggal' => '2026-09-17', 'tipe' => 'pemasukan', 'kategori' => 'pemasukan',
            'nominal' => 20000, 'keterangan' => 'Awal', 'dompet_id' => $this->dompetTunai->id,
            'created_by' => 1,
        ]);

        $this->withHeaders($this->hdrMarbot())
            ->putJson('/api/v1/masjid/kas/tunai/' . $trx->id, ['nominal' => 25000, 'keterangan' => 'Diubah'])
            ->assertStatus(200);

        $this->assertEquals(25000, (float) $trx->fresh()->nominal);

        $this->withHeaders($this->hdrMarbot())
            ->deleteJson('/api/v1/masjid/kas/tunai/' . $trx->id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('kas_transaksi', ['id' => $trx->id]);
    }

    public function test_marbot_tidak_bisa_menyentuh_transaksi_nontunai(): void
    {
        $trxBank = KasTransaksi::create([
            'tanggal' => '2026-09-17', 'tipe' => 'pemasukan', 'kategori' => 'pemasukan',
            'nominal' => 500000, 'keterangan' => 'Transfer bank', 'dompet_id' => $this->dompetBank->id,
            'created_by' => 1,
        ]);

        $this->withHeaders($this->hdrMarbot())
            ->putJson('/api/v1/masjid/kas/tunai/' . $trxBank->id, ['nominal' => 1])
            ->assertStatus(403);

        $this->withHeaders($this->hdrMarbot())
            ->deleteJson('/api/v1/masjid/kas/tunai/' . $trxBank->id)
            ->assertStatus(403);

        $this->assertDatabaseHas('kas_transaksi', ['id' => $trxBank->id, 'nominal' => 500000]);
    }

    public function test_marbot_bisa_lihat_saldo_dan_riwayat_tunai(): void
    {
        KasTransaksi::create([
            'tanggal' => '2026-09-17', 'tipe' => 'pemasukan', 'kategori' => 'pemasukan',
            'nominal' => 75000, 'keterangan' => 'Infak Jumatan', 'dompet_id' => $this->dompetTunai->id,
            'created_by' => 1,
        ]);
        KasTransaksi::create([
            'tanggal' => '2026-09-17', 'tipe' => 'pemasukan', 'kategori' => 'pemasukan',
            'nominal' => 999000, 'keterangan' => 'Bank (tidak boleh terlihat di tunai)',
            'dompet_id' => $this->dompetBank->id, 'created_by' => 1,
        ]);

        $this->withHeaders($this->hdrMarbot())
            ->getJson('/api/v1/masjid/kas/tunai')
            ->assertStatus(200)
            ->assertJsonPath('data.saldo_tunai', 75000)
            ->assertJsonPath('data.total', 1);
    }

    // ------------------------------------------------------- zakat tatap muka

    public function test_zakat_tunai_status_menunggu_belum_masuk_kas(): void
    {
        $this->withHeaders($this->hdrMarbot())->postJson('/api/v1/masjid/zakat/tatap-muka', [
            'jenis'              => 'maal',
            'nama_jiwa_keluarga' => 'Jemaah Chat',
            'alamat'             => 'Jl. Masjid 5',
            'nominal'            => 300000,
            'tanggal'            => '2026-09-17',
        ])->assertStatus(201);

        $zakat = Zakat::where('nama_jiwa_keluarga', 'Jemaah Chat')->firstOrFail();
        $this->assertSame('menunggu', $zakat->status_verifikasi);
        $this->assertSame(0, KasTransaksi::where('sumber', 'like', 'zakat_tatapmuka%')->count());
    }

    public function test_zakat_tunai_terverifikasi_masuk_kas_dompet_tunai(): void
    {
        $this->withHeaders($this->hdrMarbot())->postJson('/api/v1/masjid/zakat/tatap-muka', [
            'jenis'              => 'infak',
            'nama_jiwa_keluarga' => 'Jemaah Chat Verif',
            'nominal'            => 150000,
            'tanggal'            => '2026-09-17',
            'status_verifikasi'  => 'terverifikasi',
        ])->assertStatus(201);

        $kas = KasTransaksi::where('sumber', 'like', 'zakat_tatapmuka%')->firstOrFail();
        $this->assertSame($this->dompetTunai->id, (int) $kas->dompet_id);
        $this->assertEquals(150000, (float) $kas->nominal);
    }

    public function test_zakat_beras_tanpa_nominal_tidak_masuk_kas(): void
    {
        $this->withHeaders($this->hdrMarbot())->postJson('/api/v1/masjid/zakat/tatap-muka', [
            'jenis'              => 'fitrah',
            'nama_jiwa_keluarga' => 'Jemaah Beras',
            'nominal'            => 0,
            'berat_beras_kg'     => 12.5,
            'tanggal'            => '2026-09-17',
            'status_verifikasi'  => 'terverifikasi',
        ])->assertStatus(201);

        $zakat = Zakat::where('nama_jiwa_keluarga', 'Jemaah Beras')->firstOrFail();
        $this->assertEquals(12.5, (float) $zakat->berat_beras_kg);
        $this->assertSame(0, KasTransaksi::where('sumber', 'like', 'zakat_tatapmuka%')->count());
    }

    // -------------------------------------------------------- super admin juga

    public function test_super_admin_juga_bisa_pakai_endpoint_tunai(): void
    {
        KasTransaksi::create([
            'dompet_id' => $this->dompetTunai->id, 'tanggal' => '2026-09-17',
            'tipe' => 'pemasukan', 'kategori' => 'pemasukan', 'nominal' => 100000,
            'keterangan' => 'Saldo awal kas tunai',
            'created_by' => 1,
        ]);

        $this->withHeaders($this->hdrAdmin())->postJson('/api/v1/masjid/kas/tunai', [
            'tanggal' => '2026-09-17', 'tipe' => 'pengeluaran', 'nominal' => 30000,
            'keterangan' => 'Beli kantong plastik',
        ])->assertStatus(201);

        $this->assertSame(1, KasTransaksi::where('sumber', 'marbot_chat')->count());
    }
}
