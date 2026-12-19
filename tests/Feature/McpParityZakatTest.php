<?php

namespace Tests\Feature;

use App\Models\KategoriMustahik;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Mustahik;
use App\Models\TransaksiTransfer;
use App\Models\User;
use App\Models\Zakat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Batch 3 kontrak MCP Parity (2026-09-23): ZAKAT + KATEGORI MUSTAHIK dari chat.
 *
 * Yang dikunci di sini:
 *   - fail-closed: tanpa X-Admin-Key 401, caller marbot 403 (semua endpoint);
 *   - daftar zakat: filter jenis/status/q/tahun/limit + ringkasan nominal & jiwa,
 *     dan pengajuan infak via transfer tetap terbaca (tidak ada baris di zakat);
 *   - input direct menghitung `nilai_beras` dan TIDAK menyentuh kas selama
 *     status masih `menunggu`;
 *   - verifikasi tatap muka → uang tunai masuk dompet TUNAI + baris kas cermin;
 *   - tolak tatap muka → status ditolak, tidak ada kas;
 *   - antrean transfer (read-only) & proses verifikasi transfer (valid/ditolak/
 *     perlu_tinjauan) → kas tercatat otomatis HANYA saat valid;
 *   - kuitansi PDF benar-benar berkas PDF dan URL-nya bertoken acak;
 *   - kategori mustahik CRUD + pengaman "tidak boleh hapus kategori terpakai".
 */
class McpParityZakatTest extends TestCase
{
    use RefreshDatabase;

    protected string $adminKey = 'uji-kunci-batch3-zakat';

    protected ?User $superAdmin = null;

    protected ?User $marbotUser = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.kas_admin_key' => $this->adminKey]);
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    protected function buatUser(string $role, string $kontak): User
    {
        Role::findOrCreate($role);

        return User::firstOrCreate(
            ['kontak' => $kontak],
            [
                'nama'          => 'User ' . $role,
                'role'          => $role,
                'password_hash' => bcrypt('secret'),
                'status'        => 'aktif',
            ]
        )->assignRole($role);
    }

    protected function headersSuperAdmin(): array
    {
        $this->superAdmin ??= $this->buatUser('super_admin', '628814507348');

        return [
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '628814507348',
        ];
    }

    protected function headersMarbot(): array
    {
        $this->marbotUser ??= $this->buatUser('marbot', '6281321312167');

        return [
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '6281321312167',
        ];
    }

    protected function buatZakat(array $override = []): Zakat
    {
        return Zakat::create(array_merge([
            'jenis'              => 'fitrah',
            'nama_jiwa_keluarga' => 'Muzakki Uji',
            'alamat'             => 'Jl. Uji No. 1',
            'nominal'            => 0,
            'berat_beras_kg'     => null,
            'harga_beras_per_kg' => null,
            'nilai_beras'        => null,
            'jumlah_jiwa'        => null,
            'tanggal'            => now()->toDateString(),
            'created_by'         => 1,
            'status_verifikasi'  => 'menunggu',
        ], $override));
    }

    protected function buatTransfer(array $override = []): TransaksiTransfer
    {
        static $urut = 0;
        $urut++;

        return TransaksiTransfer::create(array_merge([
            'jenis_pembayaran'   => 'zakat',
            'nominal'            => 100000,
            'kode_unik'          => str_pad((string) $urut, 3, '0', STR_PAD_LEFT),
            'rekening_tujuan'    => 'BCA - 1234567890 (a.n. DKM Masjid)',
            'waktu_transaksi'    => now(),
            'nomor_referensi'    => 'REF-UJI-' . $urut,
            'bukti_transfer_url' => null,
            'status_verifikasi'  => 'pending',
        ], $override));
    }

    // ------------------------------------------------------------------
    // 1) GERBANG KEAMANAN (fail-closed)
    // ------------------------------------------------------------------

    public function test_semua_endpoint_zakat_dan_kategori_butuh_kunci_admin(): void
    {
        $this->getJson('/api/v1/masjid/admin/zakat')->assertStatus(401);

        $this->postJson('/api/v1/masjid/admin/zakat/direct', [
            'jenis' => 'fitrah', 'nama_jiwa_keluarga' => 'Uji',
        ])->assertStatus(401);

        $this->postJson('/api/v1/masjid/admin/zakat/tatap-muka/1/verifikasi')->assertStatus(401);
        $this->postJson('/api/v1/masjid/admin/zakat/tatap-muka/1/tolak')->assertStatus(401);
        $this->getJson('/api/v1/masjid/admin/zakat/antrean-transfer')->assertStatus(401);
        $this->postJson('/api/v1/masjid/admin/zakat/verifikasi/1', ['status' => 'valid'])->assertStatus(401);
        $this->getJson('/api/v1/masjid/admin/zakat/kuitansi/1')->assertStatus(401);

        $this->getJson('/api/v1/masjid/admin/kategori-mustahik')->assertStatus(401);
        $this->postJson('/api/v1/masjid/admin/kategori-mustahik', [
            'nama' => 'Uji', 'status' => 'aktif',
        ])->assertStatus(401);
        $this->putJson('/api/v1/masjid/admin/kategori-mustahik/1', [
            'nama' => 'Uji', 'status' => 'aktif',
        ])->assertStatus(401);
        $this->deleteJson('/api/v1/masjid/admin/kategori-mustahik/1')->assertStatus(401);
    }

    public function test_marbot_tidak_boleh_akses_zakat(): void
    {
        $headers = $this->headersMarbot();

        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat')->assertStatus(403);

        $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/zakat/direct', [
            'jenis' => 'fitrah', 'nama_jiwa_keluarga' => 'Uji',
        ])->assertStatus(403);

        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat/antrean-transfer')->assertStatus(403);
        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/kategori-mustahik')->assertStatus(403);
        $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/zakat/verifikasi/1', [
            'status' => 'valid',
        ])->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 2) DAFTAR ZAKAT + RINGKASAN
    // ------------------------------------------------------------------

    public function test_daftar_zakat_filter_dan_ringkasan(): void
    {
        $fitrah2026 = $this->buatZakat([
            'jenis' => 'fitrah', 'nama_jiwa_keluarga' => 'Fitrah Uji 2026',
            'nominal' => 0, 'berat_beras_kg' => 2.5, 'harga_beras_per_kg' => 20000,
            'nilai_beras' => 50000, 'jumlah_jiwa' => 4, 'tanggal' => '2026-04-01',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $maal2026 = $this->buatZakat([
            'jenis' => 'maal', 'nama_jiwa_keluarga' => 'Maal Uji 2026',
            'nominal' => 500000, 'tanggal' => '2026-05-02', 'status_verifikasi' => 'menunggu',
        ]);

        $fitrah2025 = $this->buatZakat([
            'jenis' => 'fitrah', 'nama_jiwa_keluarga' => 'Fitrah Uji 2025',
            'nominal' => 100000, 'tanggal' => '2025-03-01', 'status_verifikasi' => 'terverifikasi',
        ]);

        // Zakat maal lewat TRANSFER: statusnya dinilai dari pengajuan transfernya.
        $transferZakat = $this->buatTransfer([
            'jenis_pembayaran' => 'zakat', 'nominal' => 200000,
            'nomor_referensi' => 'REF-TAHUN-2026', 'status_verifikasi' => 'terverifikasi',
        ]);

        $maalTransfer2026 = $this->buatZakat([
            'jenis' => 'maal', 'nama_jiwa_keluarga' => 'Maal via Transfer 2026',
            'nominal' => 200000, 'tanggal' => '2026-06-01',
            'transaksi_transfer_id' => $transferZakat->id, 'status_verifikasi' => 'menunggu',
        ]);

        // Infak via transfer: TIDAK pernah membuat baris di tabel zakat.
        $this->buatTransfer([
            'jenis_pembayaran' => 'infak', 'nominal' => 30000,
            'nomor_referensi' => 'REF-INFAK-1', 'status_verifikasi' => 'pending',
        ]);

        $headers = $this->headersSuperAdmin();

        // Tanpa filter: 4 baris zakat + 1 pengajuan infak transfer.
        $semua = $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat');
        $semua->assertStatus(200)->assertJsonPath('status', 'success');
        $semua->assertJsonPath('data.total', 4);
        $semua->assertJsonPath('data.ringkasan.total_baris', 4);
        $semua->assertJsonPath('data.ringkasan.total_nominal', 800000);
        $semua->assertJsonPath('data.ringkasan.total_jiwa', 4);
        $semua->assertJsonPath('data.ringkasan.total_infak_transfer', 1);
        $semua->assertJsonPath('data.ringkasan.nominal_infak_transfer', 30000);
        $this->assertCount(1, $semua->json('data.infak_transfer'));
        $this->assertNotEmpty($semua->json('wa_reply'));

        // Filter tahun (rentang tanggal, bukan YEAR()).
        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat?tahun=2026')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.ringkasan.total_nominal', 700000);

        // Filter jenis fitrah → infak transfer tidak ikut dilampirkan.
        $fitrah = $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat?jenis=fitrah');
        $fitrah->assertStatus(200)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.ringkasan.total_jiwa', 4)
            ->assertJsonPath('data.ringkasan.total_infak_transfer', 0);
        $this->assertSame([], $fitrah->json('data.infak_transfer'));

        // Filter jenis maal + tahun → 2 baris (satu di antaranya via transfer).
        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat?jenis=maal&tahun=2026')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.ringkasan.total_nominal', 700000);

        // Status efektif: baris transfer menang atas status baris zakatnya.
        $menunggu = $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat?status_verifikasi=menunggu');
        $menunggu->assertStatus(200)->assertJsonPath('data.total', 1);
        $this->assertSame($maal2026->id, $menunggu->json('data.daftar.0.id'));

        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat?status_verifikasi=terverifikasi')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.ringkasan.total_nominal', 300000);

        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat?status_verifikasi=no_transfer')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 3);

        // Pencarian nama/alamat.
        $cari = $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat?q=Maal Uji');
        $cari->assertStatus(200)->assertJsonPath('data.total', 1);
        $this->assertSame($maal2026->id, $cari->json('data.daftar.0.id'));

        // Jenis infak (tidak ada baris zakat, hanya pengajuan transfer).
        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat?jenis=infak')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.ringkasan.total_infak_transfer', 1);

        // Bentuk baris zakat lengkap untuk bot.
        $baris = collect($semua->json('data.daftar'))->firstWhere('id', $maalTransfer2026->id);
        $this->assertSame('maal', $baris['jenis']);
        $this->assertSame('transfer', $baris['sumber']);
        $this->assertSame('terverifikasi', $baris['status_verifikasi']);
        $this->assertSame('REF-TAHUN-2026', $baris['nomor_referensi']);

        $barisFitrah = collect($semua->json('data.daftar'))->firstWhere('id', $fitrah2026->id);
        $this->assertSame('tatap_muka', $barisFitrah['sumber']);
        $this->assertEquals(50000, $barisFitrah['nilai_beras']);
        $this->assertSame(4, $barisFitrah['jumlah_jiwa']);
        $this->assertSame('2025-03-01', $fitrah2025->tanggal);
    }

    public function test_daftar_zakat_parameter_tidak_valid_422(): void
    {
        $headers = $this->headersSuperAdmin();

        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat?jenis=sedekah')->assertStatus(422);
        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat?status_verifikasi=ngawur')->assertStatus(422);
        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat?tahun=1000')->assertStatus(422);
    }

    // ------------------------------------------------------------------
    // 3) INPUT DIRECT
    // ------------------------------------------------------------------

    public function test_input_direct_menghitung_nilai_beras_dan_belum_masuk_kas(): void
    {
        $response = $this->withHeaders($this->headersSuperAdmin())
            ->postJson('/api/v1/masjid/admin/zakat/direct', [
                'jenis'              => 'fitrah',
                'nama_jiwa_keluarga' => 'Ibu Beras Bot',
                'alamat'             => 'Jl. Uji No. 2',
                'nominal'            => 0,
                'berat_beras_kg'     => 2.5,
                'harga_beras_per_kg' => 20000,
                'jumlah_jiwa'        => 4,
                'tanggal'            => now()->toDateString(),
                'keterangan'         => 'Beras premium',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.jenis', 'fitrah')
            ->assertJsonPath('data.nilai_beras', 50000)
            ->assertJsonPath('data.jumlah_jiwa', 4)
            ->assertJsonPath('data.status_verifikasi', 'menunggu');

        $this->assertNotNull($response->json('wa_reply'));
        $this->assertStringContainsString('menunggu verifikasi', (string) $response->json('wa_reply'));

        $id = $response->json('data.id');

        $this->assertDatabaseHas('zakat', [
            'id'                 => $id,
            'jenis'              => 'fitrah',
            'harga_beras_per_kg' => 20000,
            'status_verifikasi'  => 'menunggu',
        ]);

        // Status menunggu → uang/beras BELUM masuk kas.
        $this->assertSame(0, KasTransaksi::count());
    }

    public function test_input_direct_terverifikasi_langsung_masuk_kas_tunai(): void
    {
        $response = $this->withHeaders($this->headersSuperAdmin())
            ->postJson('/api/v1/masjid/admin/zakat/direct', [
                'jenis'              => 'maal',
                'nama_jiwa_keluarga' => 'Bapak Maal Bot',
                'alamat'             => 'Jl. Uji No. 3',
                'nominal'            => 150000,
                'jumlah_jiwa'        => 2,
                'tanggal'            => now()->toDateString(),
                'status_verifikasi'  => 'terverifikasi',
            ]);

        $response->assertStatus(201)->assertJsonPath('data.status_verifikasi', 'terverifikasi');

        $zakat = Zakat::where('nama_jiwa_keluarga', 'Bapak Maal Bot')->firstOrFail();
        $dompet = KasDompet::dompetTunai();

        $kas = KasTransaksi::where('sumber', 'marbot_direct_' . $zakat->id)->first();

        $this->assertNotNull($kas, 'Verifikasi langsung harus membuat baris kas cermin.');
        $this->assertEquals(150000, (float) $kas->nominal);
        $this->assertSame('pemasukan', $kas->tipe);
        $this->assertSame((int) $dompet->id, (int) $kas->dompet_id);
    }

    public function test_input_direct_jenis_tidak_valid_422(): void
    {
        $this->withHeaders($this->headersSuperAdmin())
            ->postJson('/api/v1/masjid/admin/zakat/direct', [
                'jenis' => 'zakat_fitrah', 'nama_jiwa_keluarga' => 'Uji',
            ])
            ->assertStatus(422);
    }

    // ------------------------------------------------------------------
    // 4) VERIFIKASI / TOLAK TATAP MUKA
    // ------------------------------------------------------------------

    public function test_verifikasi_tatap_muka_mencatat_kas_tunai_dan_idempoten_ditolak(): void
    {
        $zakat = $this->buatZakat([
            'jenis' => 'infak', 'nama_jiwa_keluarga' => 'Jemaah Tatap Muka',
            'nominal' => 75000, 'status_verifikasi' => 'menunggu',
        ]);

        $headers = $this->headersSuperAdmin();

        $response = $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/zakat/tatap-muka/' . $zakat->id . '/verifikasi');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status_verifikasi', 'terverifikasi');

        $this->assertDatabaseHas('zakat', ['id' => $zakat->id, 'status_verifikasi' => 'terverifikasi']);

        $kas = KasTransaksi::where('sumber', 'zakat_tatapmuka')->first();
        $this->assertNotNull($kas);
        $this->assertEquals(75000, (float) $kas->nominal);
        $this->assertSame((int) KasDompet::dompetTunai()->id, (int) $kas->dompet_id);
        $this->assertStringContainsString('Saldo kas tunai', (string) $response->json('wa_reply'));

        // Verifikasi dua kali harus ditolak (sama seperti halaman web).
        $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/zakat/tatap-muka/' . $zakat->id . '/verifikasi')
            ->assertStatus(422);

        $this->assertSame(1, KasTransaksi::count());
    }

    public function test_tolak_tatap_muka_tidak_masuk_kas(): void
    {
        $zakat = $this->buatZakat([
            'nama_jiwa_keluarga' => 'Jemaah Ditolak', 'nominal' => 50000,
        ]);

        $response = $this->withHeaders($this->headersSuperAdmin())
            ->postJson('/api/v1/masjid/admin/zakat/tatap-muka/' . $zakat->id . '/tolak', [
                'alasan' => 'Bukti tidak sesuai',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status_verifikasi', 'ditolak')
            ->assertJsonPath('data.alasan', 'Bukti tidak sesuai');

        $this->assertDatabaseHas('zakat', ['id' => $zakat->id, 'status_verifikasi' => 'ditolak']);
        $this->assertStringContainsString('Bukti tidak sesuai', (string) $response->json('wa_reply'));
        $this->assertSame(0, KasTransaksi::count());
    }

    public function test_tatap_muka_tidak_ditemukan_404_dan_pengajuan_transfer_diarahkan(): void
    {
        $headers = $this->headersSuperAdmin();

        $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/zakat/tatap-muka/999999/verifikasi')
            ->assertStatus(404);

        $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/zakat/tatap-muka/999999/tolak', ['alasan' => 'x'])
            ->assertStatus(404);

        // Baris zakat yang berasal dari pengajuan transfer tidak boleh
        // diverifikasi lewat jalur tatap muka (harus verifikasi transfer).
        $transfer = $this->buatTransfer(['nomor_referensi' => 'REF-TM-1']);
        $zakat = $this->buatZakat([
            'nama_jiwa_keluarga' => 'Transfer Bukan Tatap Muka',
            'nominal' => 120000,
            'transaksi_transfer_id' => $transfer->id,
        ]);

        $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/zakat/tatap-muka/' . $zakat->id . '/verifikasi')
            ->assertStatus(422);

        $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/zakat/tatap-muka/' . $zakat->id . '/tolak', ['alasan' => 'x'])
            ->assertStatus(422);

        $this->assertSame(0, KasTransaksi::count());
    }

    // ------------------------------------------------------------------
    // 5) ANTREAN TRANSFER
    // ------------------------------------------------------------------

    public function test_antrean_transfer_menampilkan_pengajuan_menunggu(): void
    {
        $zakat = $this->buatZakat([
            'jenis' => 'maal', 'nama_jiwa_keluarga' => 'Muzakki Antrean',
            'nominal' => 250000, 'status_verifikasi' => 'menunggu',
        ]);

        $adaBukti = $this->buatTransfer([
            'nomor_referensi' => 'REF-ANTRE-1', 'nominal' => 250000,
            'bukti_transfer_url' => 'bukti_transfer/uji.jpg',
        ]);
        $zakat->update(['transaksi_transfer_id' => $adaBukti->id]);

        $tanpaBukti = $this->buatTransfer([
            'jenis_pembayaran' => 'infak', 'nominal' => 40000, 'nomor_referensi' => 'REF-ANTRE-2',
        ]);

        $this->buatTransfer([
            'nomor_referensi' => 'REF-ANTRE-3', 'status_verifikasi' => 'terverifikasi',
            'bukti_transfer_url' => 'bukti_transfer/lama.jpg',
        ]);

        $headers = $this->headersSuperAdmin();

        $respons = $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat/antrean-transfer');
        $respons->assertStatus(200)
            ->assertJsonPath('data.ringkasan.total', 2)
            ->assertJsonPath('data.ringkasan.nominal_total', 290000);

        // Terbaru dulu → yang tanpa bukti (id terbesar) di depan.
        $this->assertSame($tanpaBukti->id, $respons->json('data.daftar.0.id'));

        $barisBukti = collect($respons->json('data.daftar'))->firstWhere('id', $adaBukti->id);
        $this->assertTrue($barisBukti['bukti_ada']);
        $this->assertSame('Muzakki Antrean', $barisBukti['nama']);
        $this->assertSame($zakat->id, $barisBukti['zakat_id']);
        $this->assertSame('250.000', number_format((float) $barisBukti['nominal'], 0, ',', '.'));
        $this->assertStringContainsString('storage/bukti_transfer/uji.jpg', (string) $barisBukti['bukti_url']);

        // Hanya yang sudah ada bukti (cermin halaman Verifikasi panel).
        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat/antrean-transfer?hanya_bukti=1')
            ->assertStatus(200)
            ->assertJsonPath('data.ringkasan.total', 1);

        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat/antrean-transfer?jenis=infak')
            ->assertStatus(200)
            ->assertJsonPath('data.ringkasan.total', 1)
            ->assertJsonPath('data.daftar.0.nama', 'Donatur Infak');

        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat/antrean-transfer?status=semua')
            ->assertStatus(200)
            ->assertJsonPath('data.ringkasan.total', 3);

        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat/antrean-transfer?q=REF-ANTRE-1')
            ->assertStatus(200)
            ->assertJsonPath('data.ringkasan.total', 1);

        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat/antrean-transfer?status=ngawur')
            ->assertStatus(422);
    }

    // ------------------------------------------------------------------
    // 6) PROSES VERIFIKASI TRANSFER
    // ------------------------------------------------------------------

    public function test_verifikasi_transfer_valid_mencatat_kas_otomatis(): void
    {
        $transfer = $this->buatTransfer([
            'nominal' => 250000, 'nomor_referensi' => 'REF-VERIF-1',
            'bukti_transfer_url' => 'bukti_transfer/verif.jpg',
        ]);

        $zakat = $this->buatZakat([
            'jenis' => 'maal', 'nama_jiwa_keluarga' => 'Muzakki Verif',
            'nominal' => 250000, 'transaksi_transfer_id' => $transfer->id,
        ]);

        $admin = $this->superAdmin ?? $this->buatUser('super_admin', '628814507348');

        $response = $this->withHeaders($this->headersSuperAdmin())
            ->postJson('/api/v1/masjid/admin/zakat/verifikasi/' . $transfer->id, ['status' => 'valid']);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.status_verifikasi', 'terverifikasi');

        $transfer->refresh();
        $this->assertSame('terverifikasi', $transfer->status_verifikasi);
        $this->assertSame((int) $admin->id, (int) $transfer->overridden_by);

        // Baris zakat terkait ikut diselaraskan agar daftar zakat tidak salah status.
        $this->assertSame('terverifikasi', $zakat->refresh()->status_verifikasi);

        $kas = KasTransaksi::where('sumber', 'auto_transfer')->first();
        $this->assertNotNull($kas, 'Status valid harus mencatat kas otomatis.');
        $this->assertEquals(250000, (float) $kas->nominal);
        $this->assertStringContainsString('REF-VERIF-1', (string) $kas->keterangan);

        $this->assertStringContainsString('lunas', strtolower((string) $response->json('wa_reply')));

        // Verifikasi ulang tidak boleh dobel kas.
        $this->withHeaders($this->headersSuperAdmin())
            ->postJson('/api/v1/masjid/admin/zakat/verifikasi/' . $transfer->id, ['status' => 'valid'])
            ->assertStatus(422);

        $this->assertSame(1, KasTransaksi::count());
    }

    public function test_verifikasi_transfer_wajib_ada_bukti(): void
    {
        $transfer = $this->buatTransfer(['nomor_referensi' => 'REF-NOBUKTI-1']);

        $this->withHeaders($this->headersSuperAdmin())
            ->postJson('/api/v1/masjid/admin/zakat/verifikasi/' . $transfer->id, ['status' => 'valid'])
            ->assertStatus(422);

        $this->assertSame(0, KasTransaksi::count());
    }

    public function test_verifikasi_transfer_ditolak_dan_perlu_tinjauan_butuh_catatan(): void
    {
        $transfer = $this->buatTransfer([
            'nominal' => 90000, 'nomor_referensi' => 'REF-DITOLAK-1',
            'bukti_transfer_url' => 'bukti_transfer/ditolak.jpg',
        ]);

        $headers = $this->headersSuperAdmin();

        // Tanpa catatan → ditolak validasi.
        $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/zakat/verifikasi/' . $transfer->id, ['status' => 'ditolak'])
            ->assertStatus(422);

        $ditolak = $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/zakat/verifikasi/' . $transfer->id, [
                'status' => 'ditolak', 'catatan' => 'Nominal tidak cocok dengan struk',
            ]);

        $ditolak->assertStatus(200)->assertJsonPath('data.status_verifikasi', 'ditolak');

        $transfer->refresh();
        $this->assertSame('ditolak', $transfer->status_verifikasi);
        $this->assertSame('Nominal tidak cocok dengan struk', $transfer->catatan_verifikasi);

        // Ditolak TIDAK mencatat kas.
        $this->assertSame(0, KasTransaksi::count());

        // Istilah MCP `perlu_tinjauan` disimpan sebagai `pending` + catatan.
        $tinjau = $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/zakat/verifikasi/' . $transfer->id, [
                'status' => 'perlu_tinjauan', 'catatan' => 'Perlu cek mutasi bank',
            ]);

        $tinjau->assertStatus(200)->assertJsonPath('data.status_verifikasi', 'pending');
        $this->assertSame('Perlu cek mutasi bank', $transfer->refresh()->catatan_verifikasi);
        $this->assertSame(0, KasTransaksi::count());
    }

    public function test_verifikasi_transfer_404_dan_status_tidak_dikenal_422(): void
    {
        $headers = $this->headersSuperAdmin();

        $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/zakat/verifikasi/999999', ['status' => 'valid'])
            ->assertStatus(404);

        $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/zakat/verifikasi/999999', ['status' => 'ngawur'])
            ->assertStatus(422);

        $transfer = $this->buatTransfer(['nomor_referensi' => 'REF-STATUS-1']);

        $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/zakat/verifikasi/' . $transfer->id, ['status' => 'ngawur'])
            ->assertStatus(422);
    }

    // ------------------------------------------------------------------
    // 7) KUITANSI PDF
    // ------------------------------------------------------------------

    public function test_kuitansi_pdf_siap_kirim(): void
    {
        $transfer = $this->buatTransfer([
            'nominal' => 150000, 'nomor_referensi' => 'REF-KWT-1',
            'bukti_transfer_url' => 'bukti_transfer/kwt.jpg',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $zakat = $this->buatZakat([
            'jenis' => 'maal', 'nama_jiwa_keluarga' => 'Muzakki Kuitansi',
            'nominal' => 150000, 'transaksi_transfer_id' => $transfer->id,
            'status_verifikasi' => 'terverifikasi',
        ]);

        $headers = $this->headersSuperAdmin();
        $berkasDibuat = [];

        // 1) Lewat ID pengajuan transfer.
        $response = $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat/kuitansi/' . $transfer->id);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nama', 'Muzakki Kuitansi')
            ->assertJsonPath('data.nomor_referensi', 'REF-KWT-1')
            ->assertJsonStructure(['kuitansi_url', 'nama_berkas', 'wa_reply']);

        $berkasDibuat[] = $response->json('nama_berkas');

        $path = public_path('exports/kuitansi/' . $response->json('nama_berkas'));
        $this->assertFileExists($path);
        $this->assertSame('%PDF', substr((string) file_get_contents($path), 0, 4));
        $this->assertStringContainsString('/exports/kuitansi/', (string) $response->json('kuitansi_url'));
        $this->assertMatchesRegularExpression('/^Kuitansi-REF-KWT-1-[0-9a-f]{8}\.pdf$/', (string) $response->json('nama_berkas'));

        // 2) ID yang sama tapi ditunjuk sebagai catatan zakat.
        $lewatZakat = $this->withHeaders($headers)
            ->getJson('/api/v1/masjid/admin/zakat/kuitansi/' . $zakat->id . '?sumber=zakat');

        $lewatZakat->assertStatus(200);
        $berkasDibuat[] = $lewatZakat->json('nama_berkas');

        // 3) Catatan tatap muka (tanpa pengajuan transfer) belum punya kuitansi.
        $tatapMuka = $this->buatZakat([
            'nama_jiwa_keluarga' => 'Tatap Muka Tanpa Transfer', 'nominal' => 20000,
        ]);

        $this->withHeaders($headers)
            ->getJson('/api/v1/masjid/admin/zakat/kuitansi/' . $tatapMuka->id . '?sumber=zakat')
            ->assertStatus(422);

        // 4) Tidak ditemukan & parameter sumber tidak dikenal.
        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/zakat/kuitansi/999999')->assertStatus(404);
        $this->withHeaders($headers)
            ->getJson('/api/v1/masjid/admin/zakat/kuitansi/' . $transfer->id . '?sumber=ngawur')
            ->assertStatus(422);

        // Bersihkan berkas hasil uji.
        foreach ($berkasDibuat as $nama) {
            @unlink(public_path('exports/kuitansi/' . $nama));
        }

        @rmdir(public_path('exports/kuitansi'));
    }

    // ------------------------------------------------------------------
    // 8) KATEGORI MUSTAHIK
    // ------------------------------------------------------------------

    public function test_kategori_mustahik_crud(): void
    {
        $headers = $this->headersSuperAdmin();

        $store = $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/kategori-mustahik', [
            'nama'      => 'Yatim',
            'deskripsi' => 'Anak yatim di lingkungan masjid',
            'status'    => 'aktif',
        ]);

        $store->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.nama', 'Yatim')
            ->assertJsonPath('data.status', 'aktif')
            ->assertJsonPath('data.jumlah_penerima', 0);

        $id = $store->json('data.id');
        $this->assertDatabaseHas('kategori_mustahik', ['id' => $id, 'nama' => 'Yatim', 'status' => 'aktif']);

        // Daftar kategori: memuat kategori bawaan + yang baru.
        $list = $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/kategori-mustahik');
        $list->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, $list->json('data.total'));
        $this->assertStringContainsString('Yatim', json_encode($list->json('data.daftar')));
        $this->assertNotEmpty($list->json('data.kategori_default'));

        // Filter status.
        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/kategori-mustahik?status=aktif')
            ->assertStatus(200);
        $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/kategori-mustahik?status=ngawur')
            ->assertStatus(422);

        // Duplikat & data kurang → 422.
        $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/kategori-mustahik', [
            'nama' => 'Yatim', 'status' => 'aktif',
        ])->assertStatus(422);

        $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/kategori-mustahik', [
            'status' => 'aktif',
        ])->assertStatus(422);

        // Ubah nama + nonaktifkan.
        $update = $this->withHeaders($headers)->putJson('/api/v1/masjid/admin/kategori-mustahik/' . $id, [
            'nama' => 'Yatim & Piatu', 'status' => 'nonaktif',
        ]);

        $update->assertStatus(200)->assertJsonPath('data.nama', 'Yatim & Piatu')
            ->assertJsonPath('data.status', 'nonaktif');

        $this->assertDatabaseHas('kategori_mustahik', [
            'id' => $id, 'nama' => 'Yatim & Piatu', 'status' => 'nonaktif',
        ]);

        // Nama yang sudah dipakai kategori lain → 422.
        KategoriMustahik::create(['nama' => 'Dhuafa Uji', 'status' => 'aktif']);

        $this->withHeaders($headers)->putJson('/api/v1/masjid/admin/kategori-mustahik/' . $id, [
            'nama' => 'Dhuafa Uji', 'status' => 'aktif',
        ])->assertStatus(422);

        // Hapus.
        $this->withHeaders($headers)->deleteJson('/api/v1/masjid/admin/kategori-mustahik/' . $id)
            ->assertStatus(200);
        $this->assertDatabaseMissing('kategori_mustahik', ['id' => $id]);

        $this->withHeaders($headers)->deleteJson('/api/v1/masjid/admin/kategori-mustahik/999999')
            ->assertStatus(404);
        $this->withHeaders($headers)->putJson('/api/v1/masjid/admin/kategori-mustahik/999999', [
            'nama' => 'X', 'status' => 'aktif',
        ])->assertStatus(404);
    }

    public function test_kategori_bentuk_pilihan_panel_didukung(): void
    {
        $headers = $this->headersSuperAdmin();

        $store = $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/kategori-mustahik', [
            'kategori_pilihan' => 'custom',
            'kategori_baru'    => 'Muallaf',
            'status'           => 'aktif',
        ]);

        $store->assertStatus(201)->assertJsonPath('data.nama', 'Muallaf');

        // Pilihan dari daftar bawaan (Fakir sudah di-seed migrasi) → duplikat.
        $this->withHeaders($headers)->postJson('/api/v1/masjid/admin/kategori-mustahik', [
            'kategori_pilihan' => 'Fakir', 'status' => 'aktif',
        ])->assertStatus(422);
    }

    public function test_kategori_tidak_bisa_dihapus_bila_masih_dipakai_penerima(): void
    {
        $headers = $this->headersSuperAdmin();

        $kategori = KategoriMustahik::create(['nama' => 'Kategori Terpakai', 'status' => 'aktif']);

        Mustahik::create([
            'nama'                 => 'Penerima Uji',
            'kategori'             => 'other',
            'kategori_mustahik_id' => $kategori->id,
            'alamat'               => 'Jl. Uji',
            'tanggungan'           => 1,
            'status'               => 'terverifikasi',
        ]);

        $response = $this->withHeaders($headers)
            ->deleteJson('/api/v1/masjid/admin/kategori-mustahik/' . $kategori->id);

        $response->assertStatus(422)
            ->assertJsonPath('data.jumlah_penerima', 1);

        $this->assertDatabaseHas('kategori_mustahik', ['id' => $kategori->id]);

        // Jumlah penerima juga terlihat di daftar kategori.
        $list = $this->withHeaders($headers)->getJson('/api/v1/masjid/admin/kategori-mustahik');
        $baris = collect($list->json('data.daftar'))->firstWhere('id', $kategori->id);
        $this->assertSame(1, $baris['jumlah_penerima']);
    }
}
