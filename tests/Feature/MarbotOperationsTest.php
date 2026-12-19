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
 * Revisi 2026-09-16 — ranah MARBOT.
 *
 * POSITIF: marbot bisa membuka kas tunai, mencatat/mengubah/menghapus transaksi
 * kas tunai, dan mencatat zakat/infak tatap muka (uang tunai otomatis masuk kas).
 * NEGATIF: marbot tidak melihat dompet lain, tidak bisa menyentuh transaksi
 * dompet lain, tidak bisa mengubah transaksi otomatis sistem, dan logout berfungsi.
 */
class MarbotOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $marbot;
    protected KasDompet $dompetTunai;
    protected KasDompet $dompetBank;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('super_admin');
        Role::findOrCreate('marbot');

        $this->superAdmin = User::create([
            'nama' => 'Super Admin Marbot Ops Test',
            'kontak' => '628110000201',
            'role' => 'super_admin',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
        ]);
        $this->superAdmin->assignRole('super_admin');

        $this->marbot = User::create([
            'nama' => 'Marbot Ops Test',
            'kontak' => '628110000202',
            'role' => 'marbot',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
        ]);
        $this->marbot->assignRole('marbot');

        // Dompet tunai BAWAAN (di-seed migration) adalah kanal kas tunai marbot:
        // controller selalu memakai dompet tunai pertama, jadi test memakai yang sama.
        $this->dompetTunai = KasDompet::where('tipe_akun', 'tunai')->orderBy('id')->first()
            ?? KasDompet::create([
                'nama_dompet' => 'Kas Tunai Infak Jumatan (Test)',
                'tipe_akun' => 'tunai',
                'is_active' => true,
            ]);

        $this->dompetBank = KasDompet::create([
            'nama_dompet' => 'Rekening Bank Rahasia (Test)',
            'tipe_akun' => 'rekening',
            'nomor_rekening' => '999000111222',
            'is_active' => true,
        ]);
    }

    private function transaksi(array $override = []): KasTransaksi
    {
        return KasTransaksi::create(array_merge([
            'tanggal' => now()->toDateString(),
            'kategori' => 'pemasukan',
            'nominal' => 25000,
            'keterangan' => 'Infak tunai jemaah',
            'tipe' => 'pemasukan',
            'sumber' => 'manual',
            'created_by' => $this->marbot->id,
            'dompet_id' => $this->dompetTunai->id,
        ], $override));
    }

    // ------------------------------------------------------------- POSITIF

    public function test_marbot_bisa_buka_kas_tunai(): void
    {
        $this->transaksi();

        $response = $this->actingAs($this->marbot)->get('/posko/kas-tunai');

        $response->assertOk();
        $response->assertSee('Kas Tunai');
        $response->assertSee('Infak tunai jemaah');
    }

    public function test_marbot_tidak_melihat_dompet_lain(): void
    {
        $this->transaksi();
        $this->transaksi([
            'keterangan' => 'Setoran ke rekening bank',
            'dompet_id' => $this->dompetBank->id,
            'nominal' => 777000,
        ]);

        $response = $this->actingAs($this->marbot)->get('/posko/kas-tunai');

        $response->assertOk();
        $response->assertDontSee('Rekening Bank Rahasia');
        $response->assertDontSee('Setoran ke rekening bank');
        $response->assertDontSee('777.000');
    }

    public function test_marbot_bisa_menambah_transaksi_dan_dompet_dipaksa_tunai(): void
    {
        $response = $this->actingAs($this->marbot)->post('/posko/kas-tunai', [
            'tanggal' => now()->toDateString(),
            'tipe' => 'pemasukan',
            'nominal' => 150000,
            'keterangan' => 'Infak Jumatan pekan ini',
            // sengaja mencoba menembak dompet bank — harus DIABAIKAN.
            'dompet_id' => $this->dompetBank->id,
        ]);

        $response->assertRedirect(route('marbot.kas.index'));

        $trx = KasTransaksi::where('keterangan', 'Infak Jumatan pekan ini')->firstOrFail();
        $this->assertSame($this->dompetTunai->id, (int) $trx->dompet_id);
        $this->assertSame('manual', $trx->sumber);
    }

    public function test_marbot_bisa_mengubah_dan_menghapus_transaksi_tunai(): void
    {
        // Saldo dompet tunai perlu cukup supaya hasil edit (jadi pengeluaran
        // 10.000) tidak melanggar guard anti-saldo-negatif (revisi 2026-10-16
        // di KasService::pesanJikaPengeluaranMelebihiSaldo) — transaksi lain
        // ini TIDAK ikut diedit/dihapus di test ini, cuma penyedia saldo.
        $this->transaksi(['keterangan' => 'Buffer saldo supaya edit tidak negatif', 'nominal' => 100000]);

        $trx = $this->transaksi();

        $this->actingAs($this->marbot)->put('/posko/kas-tunai/' . $trx->id, [
            'tanggal' => now()->toDateString(),
            'tipe' => 'pengeluaran',
            'nominal' => 10000,
            'keterangan' => 'Beli kantong plastik',
        ])->assertRedirect(route('marbot.kas.index'));

        $trx->refresh();
        $this->assertSame('pengeluaran', $trx->tipe);
        $this->assertSame('Beli kantong plastik', $trx->keterangan);

        $this->actingAs($this->marbot)->delete('/posko/kas-tunai/' . $trx->id)
            ->assertRedirect(route('marbot.kas.index'));

        $this->assertDatabaseMissing('kas_transaksi', ['id' => $trx->id]);
    }

    public function test_marbot_bisa_catat_zakat_tunai_tatap_muka_dan_masuk_kas_tunai(): void
    {
        $response = $this->actingAs($this->marbot)->post('/posko/zakat/tatap-muka', [
            'jenis' => 'maal',
            'nama_jiwa_keluarga' => 'Jemaah Tunai Test',
            'alamat' => 'Jl. Masjid 1',
            'nominal' => 500000,
            'tanggal' => now()->toDateString(),
        ]);

        $response->assertRedirect();

        $zakat = Zakat::where('nama_jiwa_keluarga', 'Jemaah Tunai Test')->firstOrFail();
        $this->assertSame('maal', $zakat->jenis);
        $this->assertNull($zakat->transaksi_transfer_id, 'Tunai tidak boleh punya transaksi transfer.');

        // Default = MENUNGGU verifikasi → uang belum masuk kas (form tatap-muka
        // punya pilihan status; revisi 2026-09-16).
        $this->assertSame('menunggu', $zakat->status_verifikasi);
        $this->assertNull(
            KasTransaksi::where('keterangan', 'like', '%Jemaah Tunai Test%')->first(),
            'Zakat tunai berstatus menunggu belum boleh masuk kas.'
        );

        // Setelah diverifikasi amil/marbot → masuk dompet TUNAI
        $this->actingAs($this->marbot)
            ->post('/posko/zakat/tatap-muka/' . $zakat->id . '/verifikasi')
            ->assertRedirect();

        $kas = KasTransaksi::where('keterangan', 'like', '%Jemaah Tunai Test%')->firstOrFail();
        $this->assertSame($this->dompetTunai->id, (int) $kas->dompet_id);
        $this->assertSame(500000.0, (float) $kas->nominal);
    }

    public function test_marbot_catat_zakat_tunai_langsung_terverifikasi_masuk_kas(): void
    {
        $this->actingAs($this->marbot)->post('/posko/zakat/tatap-muka', [
            'jenis' => 'infak',
            'nama_jiwa_keluarga' => 'Jemaah Langsung Verifikasi',
            'alamat' => 'Jl. Masjid 2',
            'nominal' => 150000,
            'tanggal' => now()->toDateString(),
            'status_verifikasi' => 'terverifikasi',
        ])->assertRedirect();

        $kas = KasTransaksi::where('keterangan', 'like', '%Jemaah Langsung Verifikasi%')->firstOrFail();
        $this->assertSame($this->dompetTunai->id, (int) $kas->dompet_id);
        $this->assertSame(150000.0, (float) $kas->nominal);
    }

    public function test_marbot_bisa_membuka_halaman_tatap_muka(): void
    {
        $this->actingAs($this->marbot)->get('/posko/zakat/tatap-muka')
            ->assertOk()
            ->assertSee('Tatap Muka');
    }

    public function test_logout_mengakhiri_sesi(): void
    {
        $this->actingAs($this->marbot);

        $this->get('/auth/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    // ------------------------------------------------------------- NEGATIF

    public function test_marbot_tidak_bisa_menyentuh_transaksi_dompet_lain(): void
    {
        $bank = $this->transaksi([
            'dompet_id' => $this->dompetBank->id,
            'keterangan' => 'Transaksi bank',
        ]);

        $this->actingAs($this->marbot)->put('/posko/kas-tunai/' . $bank->id, [
            'tanggal' => now()->toDateString(),
            'tipe' => 'pengeluaran',
            'nominal' => 1,
            'keterangan' => 'coba ubah',
        ])->assertStatus(404);

        $this->actingAs($this->marbot)->delete('/posko/kas-tunai/' . $bank->id)->assertStatus(404);

        $this->assertDatabaseHas('kas_transaksi', ['id' => $bank->id, 'keterangan' => 'Transaksi bank']);
    }

    public function test_marbot_tidak_bisa_mengubah_transaksi_otomatis_sistem(): void
    {
        $auto = $this->transaksi([
            'sumber' => 'auto_infak_jumat',
            'keterangan' => 'Penerimaan Infak Jumat tanggal 2026-09-11',
        ]);

        $this->actingAs($this->marbot)->delete('/posko/kas-tunai/' . $auto->id)->assertStatus(403);

        $this->assertDatabaseHas('kas_transaksi', ['id' => $auto->id]);
    }

    public function test_guest_tidak_bisa_akses_kas_tunai(): void
    {
        $this->get('/posko/kas-tunai')->assertStatus(403);
        $this->post('/posko/kas-tunai', [])->assertStatus(403);
        $this->get('/posko/zakat/tatap-muka')->assertStatus(403);
    }
}
