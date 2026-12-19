<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\InfakJumat;
use App\Models\KasAkun;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Setting;
use App\Models\User;
use App\Services\InfakJumatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * BATCH 2 — Paritas MCP/bot WhatsApp: Kas (daftar/ubah), Dompet, Akun (COA),
 * Rekap Infak Jumatan, dan Rekap Keuangan.
 *
 * Kontrak: semua endpoint wajib lewat `kas.write.admin` (X-Admin-Key +
 * X-Caller-Kontak Super Admin terdaftar, fail-closed) dan menjawab
 * { status, message, data, wa_reply }. Tes memakai SQLite :memory: +
 * RefreshDatabase (tanpa menyentuh DB live).
 */
class McpParityKasTest extends TestCase
{
    use RefreshDatabase;

    protected string $adminKey = 'test-admin-key-123';

    protected KasDompet $dompetTunai;

    protected KasDompet $dompetBank;

    protected KasAkun $akun;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.kas_admin_key' => $this->adminKey]);

        Role::findOrCreate('super_admin');
        Role::findOrCreate('marbot');

        // Dompet tunai sudah di-seed migrasi kas_dompet — pakai resolver produksi.
        $this->dompetTunai = KasDompet::dompetTunai();

        $this->dompetBank = KasDompet::create([
            'nama_dompet'    => 'BSI Masjid',
            'tipe_akun'      => 'rekening',
            'nomor_rekening' => '7112233445',
            'atas_nama'      => 'DKM Masjid',
            'is_active'      => true,
        ]);

        $this->akun = KasAkun::create([
            'kode'     => '4-100',
            'nama'     => 'Infak & Sedekah',
            'kategori' => 'Penerimaan',
        ]);
    }

    // ---------------------------------------------------------------- helper

    protected function user(string $role, string $kontak): User
    {
        return User::firstOrCreate(
            ['kontak' => $kontak],
            ['nama' => 'Uji ' . $role, 'role' => $role, 'password_hash' => bcrypt('x')]
        )->assignRole($role);
    }

    protected function hdrAdmin(): array
    {
        $this->user('super_admin', '628814507348');

        return ['X-Admin-Key' => $this->adminKey, 'X-Caller-Kontak' => '628814507348'];
    }

    protected function hdrMarbot(): array
    {
        $this->user('marbot', '6281321312167');

        return ['X-Admin-Key' => $this->adminKey, 'X-Caller-Kontak' => '6281321312167'];
    }

    protected function kas(string $tanggal, string $tipe, float $nominal, array $extra = []): KasTransaksi
    {
        return KasTransaksi::create(array_merge([
            'tanggal'    => $tanggal,
            'tipe'       => $tipe,
            'kategori'   => $tipe,
            'nominal'    => $nominal,
            'keterangan' => 'Uji ' . $tipe . ' ' . $tanggal,
            'dompet_id'  => $this->dompetTunai->id,
            'akun_id'    => $this->akun->id,
            'created_by' => 1,
        ], $extra));
    }

    // =====================================================================
    // Gerbang akses
    // =====================================================================

    public function test_tanpa_kunci_admin_ditolak_401(): void
    {
        $this->getJson('/api/v1/masjid/admin/kas')->assertStatus(401);
        $this->getJson('/api/v1/masjid/admin/dompet')->assertStatus(401);
        $this->getJson('/api/v1/masjid/admin/akun')->assertStatus(401);
        $this->getJson('/api/v1/masjid/admin/jumatan/rekap')->assertStatus(401);
        $this->getJson('/api/v1/masjid/admin/rekap-keuangan')->assertStatus(401);
        $this->postJson('/api/v1/masjid/admin/dompet', ['nama_dompet' => 'X', 'tipe_akun' => 'tunai'])->assertStatus(401);
        $this->postJson('/api/v1/masjid/admin/jumatan/infak', ['tanggal' => '2026-09-04', 'jumlah_tunai' => 1, 'jumlah_transfer' => 0])->assertStatus(401);
    }

    public function test_marbot_ditolak_403_semua_endpoint_batch_ini(): void
    {
        $hdr = $this->hdrMarbot();

        $this->withHeaders($hdr)->getJson('/api/v1/masjid/admin/kas')->assertStatus(403);
        $this->withHeaders($hdr)->getJson('/api/v1/masjid/admin/rekap-keuangan')->assertStatus(403);
        $this->withHeaders($hdr)->postJson('/api/v1/masjid/admin/dompet', [
            'nama_dompet' => 'Dompet Marbot', 'tipe_akun' => 'tunai',
        ])->assertStatus(403);
    }

    public function test_kontak_tak_terdaftar_ditolak_403(): void
    {
        $this->withHeaders([
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '6289999999999',
        ])->getJson('/api/v1/masjid/admin/kas')->assertStatus(403);
    }

    // =====================================================================
    // KAS — daftar
    // =====================================================================

    public function test_daftar_kas_filter_dompet_tipe_dan_ringkasan_periode(): void
    {
        $this->kas('2026-09-04', 'pemasukan', 100000);
        $this->kas('2026-09-05', 'pengeluaran', 25000);
        $this->kas('2026-09-06', 'pemasukan', 500000, ['dompet_id' => $this->dompetBank->id]);
        $this->kas('2026-01-10', 'pemasukan', 999000);

        $response = $this->withHeaders($this->hdrAdmin())->getJson(
            '/api/v1/masjid/admin/kas?dompet_id=' . $this->dompetTunai->id
            . '&tipe=pemasukan&start_date=2026-09-01&end_date=2026-09-30'
        );

        $response->assertStatus(200)->assertJsonPath('status', 'success');

        $this->assertEquals(100000, $response->json('data.ringkasan.total_pemasukan'));
        $this->assertEquals(0, $response->json('data.ringkasan.total_pengeluaran'));
        $this->assertEquals(100000, $response->json('data.ringkasan.saldo_periode'));
        $this->assertEquals(1, $response->json('data.ringkasan.jumlah_transaksi'));
        $this->assertCount(1, $response->json('data.transaksi'));
        $this->assertSame($this->dompetTunai->id, $response->json('data.transaksi.0.dompet.id'));
        $this->assertNotEmpty($response->json('wa_reply'));
    }

    public function test_daftar_kas_filter_tahun_bulan_dan_paging(): void
    {
        $this->kas('2026-09-04', 'pemasukan', 10000);
        $this->kas('2026-09-05', 'pemasukan', 20000);
        $this->kas('2026-09-06', 'pemasukan', 30000);
        $this->kas('2025-09-04', 'pemasukan', 70000);

        $halaman1 = $this->withHeaders($this->hdrAdmin())->getJson(
            '/api/v1/masjid/admin/kas?tahun=2026&bulan=9&limit=2&page=1'
        );
        $halaman1->assertStatus(200);
        $this->assertEquals(3, $halaman1->json('data.halaman.total'));
        $this->assertEquals(2, $halaman1->json('data.halaman.total_halaman'));
        $this->assertCount(2, $halaman1->json('data.transaksi'));

        $halaman2 = $this->withHeaders($this->hdrAdmin())->getJson(
            '/api/v1/masjid/admin/kas?tahun=2026&bulan=9&limit=2&page=2'
        );
        $halaman2->assertStatus(200);
        $this->assertCount(1, $halaman2->json('data.transaksi'));

        // Filter tahun 2025 hanya melihat transaksi 2025 (portabel SQLite).
        $tahun2025 = $this->withHeaders($this->hdrAdmin())->getJson('/api/v1/masjid/admin/kas?tahun=2025');
        $this->assertEquals(1, $tahun2025->json('data.ringkasan.jumlah_transaksi'));
    }

    public function test_daftar_kas_kata_kunci_dan_filter_akun_event(): void
    {
        $event = Event::create(['nama' => 'Santunan Yatim', 'jenis' => 'Sosial', 'tanggal_mulai' => '2026-09-04']);

        $this->kas('2026-09-04', 'pemasukan', 120000, [
            'keterangan' => 'Donasi santunan yatim',
            'event_id'   => $event->id,
        ]);
        $this->kas('2026-09-05', 'pengeluaran', 30000, ['keterangan' => 'Beli air mineral']);

        $cari = $this->withHeaders($this->hdrAdmin())->getJson('/api/v1/masjid/admin/kas?q=santunan');
        $cari->assertStatus(200);
        $this->assertEquals(1, $cari->json('data.ringkasan.jumlah_transaksi'));

        $perEvent = $this->withHeaders($this->hdrAdmin())->getJson('/api/v1/masjid/admin/kas?event_id=' . $event->id);
        $this->assertEquals(1, $perEvent->json('data.ringkasan.jumlah_transaksi'));

        $perAkun = $this->withHeaders($this->hdrAdmin())->getJson('/api/v1/masjid/admin/kas?akun_id=' . $this->akun->id . '&tipe=pengeluaran');
        $this->assertEquals(30000, $perAkun->json('data.ringkasan.total_pengeluaran'));
    }

    // =====================================================================
    // KAS — ubah
    // =====================================================================

    public function test_ubah_kas_menyinkronkan_tipe_kategori_dan_mencatat_audit(): void
    {
        $trx = $this->kas('2026-09-04', 'pemasukan', 50000);

        $response = $this->withHeaders($this->hdrAdmin())->putJson('/api/v1/masjid/admin/kas/' . $trx->id, [
            'nominal'    => 75000,
            'tipe'       => 'pengeluaran',
            'keterangan' => 'Koreksi jadi pengeluaran',
            'akun_id'    => $this->akun->id,
        ]);

        $response->assertStatus(200)->assertJsonPath('status', 'success');

        $trx->refresh();
        $this->assertEquals(75000, (float) $trx->nominal);
        $this->assertSame('pengeluaran', $trx->tipe);
        $this->assertSame('pengeluaran', $trx->kategori);
        $this->assertSame('Koreksi jadi pengeluaran', $trx->keterangan);

        $this->assertDatabaseHas('kas_audit_log', [
            'kas_transaksi_id' => $trx->id,
            'aksi'             => 'updated',
        ]);
        $this->assertNotEmpty($response->json('wa_reply'));
    }

    public function test_ubah_kas_tanpa_perubahan_ditolak_422_dan_id_salah_404(): void
    {
        $trx = $this->kas('2026-09-04', 'pemasukan', 50000);

        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/kas/' . $trx->id, [])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/kas/999999', ['nominal' => 1000])
            ->assertStatus(404);

        // Validasi nominal & dompet tetap mengikuti aturan panel admin.
        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/kas/' . $trx->id, ['nominal' => 0])
            ->assertStatus(422);

        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/kas/' . $trx->id, ['dompet_id' => 999999])
            ->assertStatus(422);
    }

    // =====================================================================
    // DOMPET
    // =====================================================================

    public function test_daftar_dompet_menampilkan_saldo_dan_jumlah_transaksi(): void
    {
        $this->kas('2026-09-04', 'pemasukan', 400000, ['dompet_id' => $this->dompetBank->id]);
        $this->kas('2026-09-05', 'pengeluaran', 100000, ['dompet_id' => $this->dompetBank->id]);

        $response = $this->withHeaders($this->hdrAdmin())->getJson('/api/v1/masjid/admin/dompet');
        $response->assertStatus(200)->assertJsonPath('status', 'success');

        $bank = collect($response->json('data.daftar'))->firstWhere('id', $this->dompetBank->id);
        $this->assertEquals(300000, $bank['saldo']);
        $this->assertSame(2, $bank['jumlah_transaksi']);
        $this->assertSame('7112233445', $bank['nomor_rekening']);
    }

    public function test_dompet_crud_penuh_via_api(): void
    {
        $headers = $this->hdrAdmin();

        // CREATE — 'bank' diterima sebagai alias nama dompet; nomor dibersihkan.
        $store = $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/dompet', [
            'bank'           => 'Dompet Kencleng Masjid',
            'tipe_akun'      => 'kencleng',
            'nomor_rekening' => '1234-5678 90',
            'atas_nama'      => 'DKM',
        ]);
        $store->assertStatus(201);
        $this->assertNotEmpty($store->json('wa_reply'));

        $dompet = KasDompet::where('nama_dompet', 'Dompet Kencleng Masjid')->firstOrFail();
        $this->assertSame('1234567890', $dompet->nomor_rekening);

        // UPDATE
        $this->withHeaders($headers)->putJson('/api/v1/masjid/admin/dompet/' . $dompet->id, [
            'nama_dompet' => 'Kencleng Jumat',
            'is_active'   => false,
        ])->assertStatus(200);

        $dompet->refresh();
        $this->assertSame('Kencleng Jumat', $dompet->nama_dompet);
        $this->assertFalse((bool) $dompet->is_active);

        // DELETE — belum ada transaksi → boleh hapus.
        $this->withHeaders($headers)->deleteJson('/api/v1/masjid/admin/dompet/' . $dompet->id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('kas_dompet', ['id' => $dompet->id]);

        // Validasi tipe dompet.
        $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/dompet', [
            'nama_dompet' => 'Salah Tipe', 'tipe_akun' => 'bitcoin',
        ])->assertStatus(422);

        // Nama wajib ada.
        $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/dompet', [
            'tipe_akun' => 'lainnya',
        ])->assertStatus(422);
    }

    public function test_hapus_dompet_ditolak_bila_masih_punya_transaksi(): void
    {
        $this->kas('2026-09-04', 'pemasukan', 10000, ['dompet_id' => $this->dompetBank->id]);

        $this->withHeaders($this->hdrAdmin())
            ->deleteJson('/api/v1/masjid/admin/dompet/' . $this->dompetBank->id)
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->assertDatabaseHas('kas_dompet', ['id' => $this->dompetBank->id]);
    }

    public function test_hapus_dompet_kas_tunai_ditolak(): void
    {
        $this->withHeaders($this->hdrAdmin())
            ->deleteJson('/api/v1/masjid/admin/dompet/' . $this->dompetTunai->id)
            ->assertStatus(422);

        $this->assertDatabaseHas('kas_dompet', ['id' => $this->dompetTunai->id]);
    }

    public function test_hapus_dompet_rekening_resmi_ditolak(): void
    {
        Setting::set('masjid.rekening_no', '7112233445', 'masjid');

        $this->withHeaders($this->hdrAdmin())
            ->deleteJson('/api/v1/masjid/admin/dompet/' . $this->dompetBank->id)
            ->assertStatus(422);

        $this->assertDatabaseHas('kas_dompet', ['id' => $this->dompetBank->id]);

        Setting::set('masjid.rekening_no', '', 'masjid');
    }

    // =====================================================================
    // AKUN / COA
    // =====================================================================

    public function test_akun_crud_dan_tolak_hapus_bila_dipakai_transaksi(): void
    {
        $headers = $this->hdrAdmin();

        $index = $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/akun');
        $index->assertStatus(200);
        $this->assertSame(1, $index->json('data.total'));
        $this->assertNotEmpty($index->json('wa_reply'));

        $store = $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/akun', [
            'kode' => '5-200', 'nama' => 'Biaya Operasional', 'kategori' => 'Pengeluaran',
        ]);
        $store->assertStatus(201);
        $akunBaru = KasAkun::where('kode', '5-200')->firstOrFail();

        // Kode duplikat ditolak.
        $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/akun', [
            'kode' => '5-200', 'nama' => 'Duplikat', 'kategori' => 'Pengeluaran',
        ])->assertStatus(422);

        // UPDATE
        $this->withHeaders($headers)->putJson('/api/v1/masjid/admin/akun/' . $akunBaru->id, [
            'nama' => 'Biaya Operasional & Perlengkapan',
        ])->assertStatus(200);
        $this->assertSame('Biaya Operasional & Perlengkapan', $akunBaru->fresh()->nama);

        // Akun yang sudah dipakai transaksi tidak boleh dihapus.
        $this->kas('2026-09-04', 'pengeluaran', 15000, ['akun_id' => $akunBaru->id]);
        $this->withHeaders($headers)->deleteJson('/api/v1/masjid/admin/akun/' . $akunBaru->id)
            ->assertStatus(422);

        // Akun yang belum punya transaksi boleh dihapus.
        $bersih = KasAkun::create(['kode' => '6-900', 'nama' => 'Akun Bersih', 'kategori' => 'Lainnya']);
        $this->withHeaders($headers)->deleteJson('/api/v1/masjid/admin/akun/' . $bersih->id)
            ->assertStatus(200);
        $this->assertDatabaseMissing('kas_akuns', ['id' => $bersih->id]);

        // ID tak dikenal → 404, bukan 500.
        $this->withHeaders($headers)->putJson('/api/v1/masjid/admin/akun/999999', ['nama' => 'X'])
            ->assertStatus(404);
    }

    // =====================================================================
    // JUMATAN — rekap infak
    // =====================================================================

    public function test_rekap_infak_dari_kas_tunai_berpenanda_dan_digabung_per_tanggal(): void
    {
        // Kas tunai bertanda infak Jumat (seperti input marbot dari chat).
        $this->kas('2026-09-04', 'pemasukan', 150000, [
            'keterangan' => 'Infak Jumat 4 Sep',
            'penanda'    => InfakJumatService::PENANDA,
        ]);

        // Tanpa hitung ulang, belum ada baris rekap → rekap kosong (bukan error).
        $kosong = $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/jumatan/rekap?tanggal=2026-09-04');
        $kosong->assertStatus(200)->assertJsonPath('data.rekap', null);

        // Hitung ulang untuk tanggal itu → baris rekap otomatis terbentuk.
        $hitung = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/jumatan/hitung-ulang', ['tanggal' => '2026-09-04']);
        $hitung->assertStatus(200);
        $this->assertEquals(150000, $hitung->json('data.total_tambahan'));
        $this->assertNotEmpty($hitung->json('wa_reply'));

        $rekap = $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/jumatan/rekap?tanggal=2026-09-04');
        $rekap->assertStatus(200);
        $this->assertEquals(150000, $rekap->json('data.rekap.kas_tunai_otomatis'));
        $this->assertEquals(150000, $rekap->json('data.rekap.total_tunai'));
        $this->assertEquals(150000, $rekap->json('data.rekap.total'));
        $this->assertNotEmpty($rekap->json('wa_reply'));

        // Tanpa `tanggal` → rekap terakhir (tanggal itu juga).
        $terakhir = $this->withHeaders($this->hdrAdmin())->getJson('/api/v1/masjid/admin/jumatan/rekap');
        $terakhir->assertStatus(200);
        $this->assertSame('2026-09-04', $terakhir->json('data.rekap.tanggal'));

        // Tanggal tak dikenal → 422 ramah, bukan 500.
        $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/jumatan/rekap?tanggal=bukan-tanggal')
            ->assertStatus(422);
    }

    public function test_input_rekap_infak_manual_membuat_entri_kas_dan_menggabung_setoran_kedua(): void
    {
        $headers = $this->hdrAdmin();

        $pertama = $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/jumatan/infak', [
            'tanggal'         => '2026-09-11',
            'jumlah_tunai'    => 200000,
            'jumlah_transfer' => 50000,
            'catatan'         => 'Setoran petugas Jumat',
        ]);
        $pertama->assertStatus(201)->assertJsonPath('status', 'success');
        $this->assertFalse($pertama->json('data.digabung'));
        $this->assertNotEmpty($pertama->json('wa_reply'));

        $baris = InfakJumat::whereDate('tanggal', '2026-09-11')->firstOrFail();
        $this->assertEquals(200000, (float) $baris->jumlah_tunai);
        $this->assertEquals(50000, (float) $baris->jumlah_transfer);

        // Entri kas cermin dibuat (sumber auto_infak_jumat) sebesar total setoran.
        $kas = KasTransaksi::where('sumber', InfakJumatService::SUMBER_CERMIN)->firstOrFail();
        $this->assertEquals(250000, (float) $kas->nominal);
        $this->assertSame($this->dompetTunai->id, (int) $kas->dompet_id);

        // Setoran kedua pada tanggal sama → DIGABUNG, bukan baris kembar.
        $kedua = $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/jumatan/infak', [
            'tanggal'         => '2026-09-11',
            'jumlah_tunai'    => 100000,
            'jumlah_transfer' => 0,
        ]);
        $kedua->assertStatus(201);
        $this->assertTrue($kedua->json('data.digabung'));

        $this->assertSame(1, InfakJumat::whereDate('tanggal', '2026-09-11')->count());
        $baris->refresh();
        $this->assertEquals(300000, (float) $baris->jumlah_tunai);
        $this->assertSame(2, KasTransaksi::where('sumber', InfakJumatService::SUMBER_CERMIN)->count());

        // Total rekap = tunai manual + otomatis dari kas tunai.
        $rekap = $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/jumatan/rekap?tanggal=2026-09-11');
        $this->assertEquals(300000, $rekap->json('data.rekap.tunai_manual'));
        $this->assertEquals(300000, $rekap->json('data.rekap.total_tunai'));

        // 0 + 0 ditolak (jangan bikin rekap Rp 0).
        $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/jumatan/infak', [
            'tanggal' => '2026-09-18', 'jumlah_tunai' => 0, 'jumlah_transfer' => 0,
        ])->assertStatus(422);
    }

    public function test_hitung_ulang_tanpa_tanggal_memproses_lima_jumat_terakhir(): void
    {
        $jumat = app(InfakJumatService::class)->daftarJumat(1)[0];

        $this->kas($jumat, 'pemasukan', 75000, [
            'keterangan' => 'Infak Jumat ' . $jumat,
            'penanda'    => InfakJumatService::PENANDA,
        ]);

        $response = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/jumatan/hitung-ulang');

        $response->assertStatus(200);
        $this->assertSame(5, $response->json('data.jumlah_diproses'));
        $this->assertEquals(75000, $response->json('data.total_tambahan'));
    }

    public function test_input_rekap_infak_butuh_tanggal_dan_jumlah_valid(): void
    {
        $headers = $this->hdrAdmin();

        $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/jumatan/infak', [
            'jumlah_tunai' => 1000, 'jumlah_transfer' => 0,
        ])->assertStatus(422);

        $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/jumatan/infak', [
            'tanggal' => '2026-09-11', 'jumlah_tunai' => -5, 'jumlah_transfer' => 0,
        ])->assertStatus(422);
    }

    // =====================================================================
    // REKAP KEUANGAN
    // =====================================================================

    public function test_rekap_keuangan_custom_date_menang_atas_preset_periode(): void
    {
        $event = Event::create(['nama' => 'Renovasi Aula', 'jenis' => 'Pembangunan', 'tanggal_mulai' => '2026-09-10']);

        $this->kas('2026-09-10', 'pemasukan', 300000, [
            'keterangan' => 'Donasi renovasi', 'event_id' => $event->id,
        ]);
        $this->kas('2026-09-12', 'pengeluaran', 100000, [
            'keterangan' => 'Semen dan pasir', 'event_id' => $event->id,
        ]);
        $this->kas('2026-01-15', 'pemasukan', 900000, ['keterangan' => 'Transaksi lama']);

        // Custom date MENANG atas preset periode (perilaku web 2026-09-22).
        $response = $this->withHeaders($this->hdrAdmin())->getJson(
            '/api/v1/masjid/admin/rekap-keuangan?periode=1_bulan'
            . '&tanggal_mulai=2026-09-01&tanggal_selesai=2026-09-30'
        );
        $response->assertStatus(200)->assertJsonPath('status', 'success');
        $this->assertTrue($response->json('data.filter.pakai_custom_date'));
        $this->assertEquals(300000, $response->json('data.ringkasan.total_pemasukan'));
        $this->assertEquals(100000, $response->json('data.ringkasan.total_pengeluaran'));
        $this->assertEquals(200000, $response->json('data.ringkasan.saldo'));
        $this->assertEquals(2, $response->json('data.ringkasan.jumlah_transaksi'));
        $this->assertNotEmpty($response->json('wa_reply'));

        // Agregasi per kategori & per dompet ikut filter yang sama.
        $kategori = collect($response->json('data.per_kategori'))->firstWhere('akun_id', $this->akun->id);
        $this->assertEquals(300000, $kategori['masuk']);
        $this->assertEquals(100000, $kategori['keluar']);

        $dompet = collect($response->json('data.per_dompet'))->firstWhere('dompet_id', $this->dompetTunai->id);
        $this->assertEquals(2, $dompet['jumlah']);

        $perEvent = collect($response->json('data.per_event'))->firstWhere('event_id', $event->id);
        $this->assertEquals(300000, $perEvent['masuk']);
        $this->assertEquals('Renovasi Aula', $perEvent['nama']);
    }

    public function test_rekap_keuangan_filter_event_tahun_dan_kategori(): void
    {
        $event = Event::create(['nama' => 'Kurban 1447', 'jenis' => 'Kurban', 'tanggal_mulai' => '2026-05-20']);

        $this->kas('2026-05-20', 'pemasukan', 250000, ['event_id' => $event->id, 'keterangan' => 'Setoran kurban']);
        $this->kas('2025-05-20', 'pemasukan', 400000, ['keterangan' => 'Setoran kurban lama']);

        // Filter tahun (tanpa custom date) → hanya tahun itu.
        $perTahun = $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/rekap-keuangan?tahun=2025');
        $perTahun->assertStatus(200);
        $this->assertEquals(1, $perTahun->json('data.ringkasan.jumlah_transaksi'));
        $this->assertEquals(400000, $perTahun->json('data.ringkasan.total_pemasukan'));

        // Filter event → ikut event_id eksplisit.
        $perEvent = $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/rekap-keuangan?event_id=' . $event->id);
        $perEvent->assertStatus(200);
        $this->assertEquals(1, $perEvent->json('data.ringkasan.jumlah_transaksi'));
        $this->assertSame('Kurban 1447', $perEvent->json('data.filter.event_nama'));

        // Filter kategori (akun COA).
        $perKategori = $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/rekap-keuangan?kategori_id=' . $this->akun->id);
        $perKategori->assertStatus(200);
        $this->assertEquals(2, $perKategori->json('data.ringkasan.jumlah_transaksi'));

        // Tanpa data cocok → tetap 200 dengan pesan ramah.
        $kosong = $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/rekap-keuangan?search=tidak-ada-sama-sekali');
        $kosong->assertStatus(200)->assertJsonPath('data.ringkasan.jumlah_transaksi', 0);
    }
}
