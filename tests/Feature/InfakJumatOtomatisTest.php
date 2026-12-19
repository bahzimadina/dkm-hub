<?php

namespace Tests\Feature;

use App\Models\InfakJumat;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\User;
use App\Services\InfakJumatService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Poin 2 audit bot (2026-09-17) — keputusan owner: rekap infak Jumat OTOMATIS
 * dari kas tunai (entri bertanda "Infak Jumat"), idempoten + tombol hitung ulang.
 */
class InfakJumatOtomatisTest extends TestCase
{
    use RefreshDatabase;

    protected ?User $admin = null;

    protected ?User $marbot = null;

    protected string $jumat = '2026-09-11';

    protected function admin(): User
    {
        if ($this->admin) {
            return $this->admin;
        }

        Role::findOrCreate('super_admin');

        return $this->admin = User::firstOrCreate(
            ['kontak' => '628119990001'],
            ['nama' => 'Admin Infak', 'role' => 'super_admin', 'password_hash' => bcrypt('x'), 'status' => 'aktif']
        )->assignRole('super_admin');
    }

    protected function marbot(): User
    {
        if ($this->marbot) {
            return $this->marbot;
        }

        Role::findOrCreate('marbot');

        return $this->marbot = User::firstOrCreate(
            ['kontak' => '628119990002'],
            ['nama' => 'Marbot Infak', 'role' => 'marbot', 'password_hash' => bcrypt('x'), 'status' => 'aktif']
        )->assignRole('marbot');
    }

    protected function kasTunai(float $nominal, ?string $penanda = null, string $keterangan = 'Kas masuk', ?string $tanggal = null): KasTransaksi
    {
        return KasTransaksi::create([
            'tanggal'    => $tanggal ?? $this->jumat,
            'nominal'    => $nominal,
            'keterangan' => $keterangan,
            'tipe'       => 'pemasukan',
            'kategori'   => 'pemasukan',
            // 'manual' = jalur kas tunai marbot (yang boleh diubah/dihapus marbot).
            'sumber'     => 'manual',
            'penanda'    => $penanda,
            'dompet_id'  => KasDompet::dompetTunai()->id,
            'created_by' => $this->admin()->id,
        ]);
    }

    public function test_kas_tunai_bertanda_infak_jumat_masuk_rekap_mingguan(): void
    {
        $this->kasTunai(150000, InfakJumatService::PENANDA, 'Infak Jumat 11 Sep');
        $this->kasTunai(50000, InfakJumatService::PENANDA, 'Infak Jumat 11 Sep (2)');

        $hasil = app(InfakJumatService::class)->hitungUlang($this->jumat);

        $this->assertSame(200000.0, $hasil['tambahan']);
        $this->assertTrue($hasil['dibuat']);

        $baris = InfakJumat::whereDate('tanggal', $this->jumat)->first();
        $this->assertNotNull($baris);
        $this->assertSame(200000.0, (float) $baris->kas_tunai_otomatis);
        $this->assertSame(200000.0, app(InfakJumatService::class)->totalTunai($baris));
    }

    public function test_data_lama_dengan_keterangan_infak_jumat_ikut_terhitung(): void
    {
        // Tanpa kolom penanda (data sebelum migrasi) → cocok dari keterangan
        $this->kasTunai(75000, null, 'Infak Jumatan 11 Sep');

        $hasil = app(InfakJumatService::class)->hitungUlang($this->jumat);

        $this->assertSame(75000.0, $hasil['tambahan']);
    }

    public function test_kas_yang_sudah_masuk_rekap_manual_tidak_dihitung_dua_kali(): void
    {
        $kas = $this->kasTunai(300000, null, 'Penerimaan Infak Jumat tanggal ' . $this->jumat);

        // Rekap manual sudah menunjuk kas tersebut (seperti storeInfak halaman Jumatan)
        InfakJumat::create([
            'tanggal'            => $this->jumat,
            'jumlah_tunai'       => 300000,
            'jumlah_transfer'    => 0,
            'kas_transaksi_id'   => $kas->id,
            'created_by'         => $this->admin()->id,
        ]);

        $hasil = app(InfakJumatService::class)->hitungUlang($this->jumat);

        $this->assertSame(0.0, $hasil['tambahan']);
        $this->assertSame(300000.0, app(InfakJumatService::class)->totalTunai(
            InfakJumat::whereDate('tanggal', $this->jumat)->first()
        ));
    }

    public function test_hitung_ulang_idempoten(): void
    {
        $this->kasTunai(100000, InfakJumatService::PENANDA);

        $service = app(InfakJumatService::class);
        $service->hitungUlang($this->jumat);
        $service->hitungUlang($this->jumat);
        $hasil = $service->hitungUlang($this->jumat);

        $this->assertSame(100000.0, $hasil['tambahan']);

        $baris = InfakJumat::whereDate('tanggal', $this->jumat)->get();
        $this->assertCount(1, $baris);
        $this->assertSame(100000.0, (float) $baris->first()->kas_tunai_otomatis);
        $this->assertNotNull($baris->first()->dihitung_pada);
    }

    public function test_kas_dompet_non_tunai_tidak_dihitung(): void
    {
        $bank = KasDompet::create([
            'nama_dompet' => 'SEABANK UJI',
            'tipe_akun'   => 'rekening',
            'is_active'   => true,
        ]);

        KasTransaksi::create([
            'tanggal' => $this->jumat, 'nominal' => 500000, 'keterangan' => 'Infak Jumat via transfer',
            'tipe' => 'pemasukan', 'kategori' => 'pemasukan', 'sumber' => 'auto_transfer',
            'dompet_id' => $bank->id, 'created_by' => $this->admin()->id,
        ]);

        $this->assertSame(0.0, app(InfakJumatService::class)->hitungUlang($this->jumat)['tambahan']);
    }

    public function test_endpoint_chat_menyimpan_penanda_infak_jumat(): void
    {
        config(['services.kas_admin_key' => 'test-admin-key-123']);

        $this->withHeaders([
            'X-Admin-Key'      => 'test-admin-key-123',
            'X-Caller-Kontak'  => $this->marbot()->kontak,
        ])->postJson('/api/v1/masjid/kas/tunai', [
            'tanggal'    => $this->jumat,
            'tipe'       => 'pemasukan',
            'nominal'    => 250000,
            'keterangan' => 'Infak Jumat dari chat',
            'penanda'    => 'infak_jumat',
        ])->assertCreated();

        $kas = KasTransaksi::where('sumber', 'marbot_chat')->orderByDesc('id')->first();
        $this->assertSame('infak_jumat', $kas->penanda);
        $this->assertSame(250000.0, app(InfakJumatService::class)->hitungUlang($this->jumat)['tambahan']);
    }

    public function test_halaman_marbot_kas_tunai_bisa_memilih_kategori_infak_jumat(): void
    {
        $this->actingAs($this->marbot())->post('/posko/kas-tunai', [
            'tanggal'    => $this->jumat,
            'tipe'       => 'pemasukan',
            'nominal'    => 60000,
            'keterangan' => 'Kotak amal Jumat',
            'penanda'    => 'infak_jumat',
        ])->assertRedirect();

        $kas = KasTransaksi::orderByDesc('id')->first();
        $this->assertSame('infak_jumat', $kas->penanda);
    }

    public function test_faq_rekap_infak_jumat_memakai_total_otomatis(): void
    {
        $kas = $this->kasTunai(200000, null, 'Penerimaan Infak Jumat tanggal ' . $this->jumat);

        InfakJumat::create([
            'tanggal' => $this->jumat, 'jumlah_tunai' => 200000, 'jumlah_transfer' => 100000,
            'kas_transaksi_id' => $kas->id, 'created_by' => $this->admin()->id,
        ]);

        // Tambahan dari marbot (belum masuk rekap manual)
        $this->kasTunai(50000, InfakJumatService::PENANDA, 'Infak Jumat susulan');
        app(InfakJumatService::class)->hitungUlang($this->jumat);

        $balasan = (string) $this->postJson('/whatsapp/faq', ['question' => 'rekap infak jumat terakhir berapa?'])
            ->json('data.reply_text');

        // 200.000 (manual) + 50.000 (otomatis) = 250.000 tunai, + 100.000 transfer
        $this->assertStringContainsString('250.000', $balasan);
        $this->assertStringContainsString('catatan tunai petugas', $balasan);
    }

    public function test_tombol_hitung_ulang_hanya_super_admin(): void
    {
        // Waktu dibekukan (bukan hardcode tanggal $jumat) -- hitungUlangMingguTerakhir(5)
        // menghitung relatif thd now(), jadi tanpa ini test jadi "bom waktu" yang
        // gagal sendiri begitu $jumat (2026-09-11) lewat dari jendela 5 pekan.
        Carbon::setTestNow(Carbon::parse('2026-09-17'));

        $this->kasTunai(80000, InfakJumatService::PENANDA);

        $this->actingAs($this->marbot())
            ->post('/admin/jumatan/rekap/hitung-ulang')
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->post('/admin/jumatan/rekap/hitung-ulang')
            ->assertRedirect();

        $this->assertSame(80000.0, (float) InfakJumat::whereDate('tanggal', $this->jumat)->first()->kas_tunai_otomatis);

        Carbon::setTestNow();
    }

    public function test_hapus_kas_yang_menempel_di_rekap_tidak_gagal(): void
    {
        // Kas yang sudah dipakai baris rekap manual (seperti rekap 21 Agu di live)
        $kas = $this->kasTunai(300000, null, 'Penerimaan Infak Jumat tanggal ' . $this->jumat);

        $rekap = InfakJumat::create([
            'tanggal' => $this->jumat, 'jumlah_tunai' => 300000, 'jumlah_transfer' => 0,
            'sumber' => 'manual', 'kas_transaksi_id' => $kas->id, 'created_by' => $this->admin()->id,
        ]);

        // Dulu: FK RESTRICT → error 500. Sekarang harus sukses (tautan dilepas).
        $this->actingAs($this->marbot())
            ->delete('/posko/kas-tunai/' . $kas->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('kas_transaksi', ['id' => $kas->id]);
        $this->assertNull($rekap->fresh()->kas_transaksi_id);
        $this->assertSame(300000.0, (float) $rekap->fresh()->jumlah_tunai, 'angka rekap manual tidak boleh hilang');
    }

    public function test_hapus_kas_membersihkan_baris_rekap_otomatis_yang_kosong(): void
    {
        $kas = $this->kasTunai(120000, InfakJumatService::PENANDA, 'Infak Jumat uji hapus');
        app(InfakJumatService::class)->hitungUlang($this->jumat);

        $this->assertSame(1, InfakJumat::whereDate('tanggal', $this->jumat)->count());

        $this->actingAs($this->marbot())
            ->delete('/posko/kas-tunai/' . $kas->id)
            ->assertRedirect();

        // Baris rekap otomatis yang jadi kosong ikut dibersihkan
        $this->assertSame(0, InfakJumat::whereDate('tanggal', $this->jumat)->count());
    }

    public function test_faq_melewati_baris_rekap_kosong(): void
    {
        $this->kasTunai(90000, InfakJumatService::PENANDA, 'Infak Jumat lama', '2026-09-04');
        app(InfakJumatService::class)->hitungUlang('2026-09-04');

        // Baris kosong yang lebih baru tidak boleh dipakai bot
        InfakJumat::create([
            'tanggal' => $this->jumat, 'jumlah_tunai' => 0, 'jumlah_transfer' => 0,
            'kas_tunai_otomatis' => 0, 'sumber' => 'otomatis',
            'kas_transaksi_id' => null, 'created_by' => $this->admin()->id,
        ]);

        $balasan = (string) $this->postJson('/whatsapp/faq', ['question' => 'rekap infak jumat berapa?'])
            ->json('data.reply_text');

        $this->assertStringContainsString('04 September 2026', $balasan);
        // Yang penting bukan rekap "Rp 0" (baris transfer Rp 0 tetap wajar)
        $this->assertStringNotContainsString('Total: *Rp 0*', $balasan);
    }

    public function test_ubah_nominal_kas_ikut_menghitung_ulang_rekap(): void
    {
        $kas = $this->kasTunai(50000, InfakJumatService::PENANDA, 'Infak Jumat uji ubah');
        app(InfakJumatService::class)->hitungUlang($this->jumat);
        $this->assertSame(50000.0, (float) InfakJumat::whereDate('tanggal', $this->jumat)->first()->kas_tunai_otomatis);

        $this->actingAs($this->marbot())
            ->put('/posko/kas-tunai/' . $kas->id, [
                'tanggal' => $this->jumat, 'tipe' => 'pemasukan', 'nominal' => 125000,
                'keterangan' => 'Infak Jumat uji ubah',
            ])
            ->assertRedirect();

        $this->assertSame(125000.0, (float) InfakJumat::whereDate('tanggal', $this->jumat)->first()->kas_tunai_otomatis);
    }

    public function test_halaman_jumatan_menampilkan_tombol_hitung_ulang(): void
    {
        $this->kasTunai(40000, InfakJumatService::PENANDA);

        $this->actingAs($this->admin())
            ->get('/admin/jumatan')
            ->assertOk()
            ->assertSee('Hitung ulang rekap dari kas tunai');
    }

    public function test_daftar_jumat_terakhir_tidak_melewati_hari_ini(): void
    {
        $daftar = app(InfakJumatService::class)->daftarJumat(3, Carbon::parse('2026-09-17'));

        $this->assertSame(['2026-08-28', '2026-09-04', '2026-09-11'], $daftar);
        $this->assertLessThanOrEqual(Carbon::parse('2026-09-17')->toDateString(), end($daftar));
    }

    // ---------------------------------------------------------------------
    // Perbaikan 2026-09-18 — satu baris per tanggal + angka digabung
    // ---------------------------------------------------------------------

    /** Lepas kunci "satu baris per tanggal" untuk meniru data lama yang kembar. */
    protected function lepasKunciTanggal(): void
    {
        try {
            \Illuminate\Support\Facades\Schema::table('infak_jumat', function ($table) {
                $table->dropUnique('infak_jumat_tanggal_unique');
            });
        } catch (\Throwable $e) {
            // Kunci tidak ada — abaikan.
        }
    }

    /** Entri kas "cermin" seperti yang dibuat halaman Jumatan saat simpan rekap manual. */
    protected function kasCermin(float $nominal, string $tanggal): KasTransaksi
    {
        return KasTransaksi::create([
            'tanggal'    => $tanggal,
            'nominal'    => $nominal,
            'keterangan' => 'Penerimaan Infak Jumat tanggal ' . $tanggal,
            'tipe'       => 'pemasukan',
            'kategori'   => 'pemasukan',
            'sumber'     => 'auto_infak_jumat',
            'dompet_id'  => KasDompet::dompetTunai()->id,
            'created_by' => $this->admin()->id,
        ]);
    }

    public function test_setoran_kedua_ditambahkan_ke_baris_tanggal_yang_sama(): void
    {
        $this->actingAs($this->admin())->post('/admin/jumatan', [
            'tanggal'         => $this->jumat,
            'jumlah_tunai'    => 100000,
            'jumlah_transfer' => 0,
        ])->assertRedirect();

        // Petugas menyetor untuk kedua kalinya pada tanggal yang sama.
        $this->actingAs($this->admin())->post('/admin/jumatan', [
            'tanggal'         => $this->jumat,
            'jumlah_tunai'    => 50000,
            'jumlah_transfer' => 25000,
        ])->assertRedirect();

        $baris = InfakJumat::whereDate('tanggal', $this->jumat)->get();

        // Tetap SATU baris, nilainya dijumlahkan.
        $this->assertCount(1, $baris);
        $this->assertSame(150000.0, (float) $baris->first()->jumlah_tunai);
        $this->assertSame(25000.0, (float) $baris->first()->jumlah_transfer);

        // Kedua setoran tetap tercatat di kas (tidak ada uang yang hilang).
        $this->assertSame(2, KasTransaksi::where('sumber', 'auto_infak_jumat')
            ->whereDate('tanggal', $this->jumat)->count());

        // Angka yang dilaporkan bot = gabungan, bukan setoran terakhir saja.
        $balasan = (string) $this->postJson('/whatsapp/faq', ['question' => 'rekap infak jumat terakhir?'])
            ->json('data.reply_text');
        $this->assertStringContainsString('150.000', $balasan);
        $this->assertStringContainsString('25.000', $balasan);
    }

    public function test_baris_kembar_lama_digabung_dan_kas_cermin_tidak_dihitung_dua_kali(): void
    {
        // Kondisi data live 2026-08-21: dua baris rekap manual pada satu tanggal,
        // masing-masing punya entri kas "cermin" sendiri.
        $this->lepasKunciTanggal();

        $kasSatu = $this->kasCermin(320000, $this->jumat);
        $kasDua  = $this->kasCermin(300000, $this->jumat);

        InfakJumat::create([
            'tanggal' => $this->jumat, 'jumlah_tunai' => 120000, 'jumlah_transfer' => 200000,
            'sumber' => 'manual', 'kas_transaksi_id' => $kasSatu->id, 'created_by' => $this->admin()->id,
        ]);
        InfakJumat::create([
            'tanggal' => $this->jumat, 'jumlah_tunai' => 200000, 'jumlah_transfer' => 100000,
            'sumber' => 'manual', 'kas_transaksi_id' => $kasDua->id, 'created_by' => $this->admin()->id,
        ]);

        $hasil = app(InfakJumatService::class)->hitungUlang($this->jumat);

        // Baris kembar digabung → satu baris, angkanya utuh.
        $baris = InfakJumat::whereDate('tanggal', $this->jumat)->get();
        $this->assertCount(1, $baris);
        // 2 baris → 1 baris: satu baris berlebih dihapus.
        $this->assertSame(1, $hasil['baris_kembar_digabung']);
        $this->assertSame(320000.0, (float) $baris->first()->jumlah_tunai);
        $this->assertSame(300000.0, (float) $baris->first()->jumlah_transfer);

        // Entri kas cermin tidak dihitung dua kali oleh rekap otomatis.
        $this->assertSame(0.0, $hasil['tambahan']);
        $this->assertSame(0.0, (float) $baris->first()->kas_tunai_otomatis);

        // Angka yang dikirim bot = gabungan dua baris tersebut.
        $balasan = (string) $this->postJson('/whatsapp/faq', ['question' => 'rekap infak jumat berapa?'])
            ->json('data.reply_text');
        $this->assertStringContainsString('620.000', $balasan); // 320.000 tunai + 300.000 transfer

        // Data setelah migrasi: tidak ada lagi yang kembar.
        $this->assertSame([], app(InfakJumatService::class)->tanggalKembar());
    }

    public function test_kas_marbot_bertanda_infak_jumat_tetap_dihitung_setelah_baris_digabung(): void
    {
        // Rekap manual (dengan entri cermin) + catatan tunai marbot pada tanggal sama.
        $kasCermin = $this->kasCermin(300000, $this->jumat);
        InfakJumat::create([
            'tanggal' => $this->jumat, 'jumlah_tunai' => 300000, 'jumlah_transfer' => 0,
            'sumber' => 'manual', 'kas_transaksi_id' => $kasCermin->id, 'created_by' => $this->admin()->id,
        ]);
        $this->kasTunai(50000, InfakJumatService::PENANDA, 'Infak Jumat susulan');

        app(InfakJumatService::class)->hitungUlang($this->jumat);

        $rekap = app(InfakJumatService::class)->rekapTerakhir();

        $this->assertNotNull($rekap);
        $this->assertSame(350000.0, $rekap['total_tunai']);      // 300.000 manual + 50.000 otomatis
        $this->assertSame(50000.0, $rekap['kas_tunai_otomatis']);
        $this->assertSame(350000.0, $rekap['total']);
    }

    public function test_command_gabung_kembar_merapikan_seluruh_tanggal(): void
    {
        $this->lepasKunciTanggal();

        foreach ([['2026-09-04', 100000], ['2026-09-04', 250000], ['2026-09-11', 40000]] as [$tgl, $nominal]) {
            InfakJumat::create([
                'tanggal' => $tgl, 'jumlah_tunai' => $nominal, 'jumlah_transfer' => 0,
                'sumber' => 'manual', 'created_by' => $this->admin()->id,
            ]);
        }

        $this->artisan('infak:gabung-kembar')->assertSuccessful();

        $this->assertSame(350000.0, (float) InfakJumat::whereDate('tanggal', '2026-09-04')->value('jumlah_tunai'));
        $this->assertSame(1, InfakJumat::whereDate('tanggal', '2026-09-04')->count());
        $this->assertSame(1, InfakJumat::whereDate('tanggal', '2026-09-11')->count());
        $this->assertSame([], app(InfakJumatService::class)->tanggalKembar());
    }
}
