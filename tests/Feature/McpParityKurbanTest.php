<?php

namespace Tests\Feature;

use App\Models\BroadcastLog;
use App\Models\Event;
use App\Models\JadwalReminder;
use App\Models\Jemaah;
use App\Models\Kurban;
use App\Models\KurbanKupon;
use App\Models\Mustahik;
use App\Models\User;
use App\Services\WhatsAppBridgeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * BATCH 4 — Paritas MCP: Kurban (admin + marbot), Reminder, Broadcast,
 * Dokumentasi Agenda.
 *
 * Kontrak: /home/zenith/.hermes/plans/2026-09-23-mcp-parity-contract.md
 *
 * Yang diuji:
 *  - gerbang peran: kas.write.admin (super admin) & kas.write.tunai (marbot)
 *  - kurban: daftar+filter, ubah data/override daging, verifikasi, tolak,
 *    status proses, kalkulator (simulasi tidak disimpan), terbitkan kupon,
 *    scan & redeem kupon
 *  - marbot: daftar kurban tunai + verifikasi tunai (non-tunai → 403)
 *  - reminder: CRUD, toggle, kirim-test ke nomor sendiri
 *  - broadcast: preview, pengaturan (grup tujuan), kirim → broadcast_log + antrean
 *  - dokumentasi agenda: unggah 1..n foto (foto pertama jadi sampul) & hapus
 */
class McpParityKurbanTest extends TestCase
{
    use RefreshDatabase;

    protected string $adminKey = 'test-admin-key-123';

    protected User $admin;

    protected User $marbot;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.kas_admin_key' => $this->adminKey]);

        Role::findOrCreate('super_admin');
        Role::findOrCreate('marbot');

        $this->admin = User::create([
            'nama'          => 'Super Admin Uji',
            'kontak'        => '628110001111',
            'role'          => 'super_admin',
            'password_hash' => bcrypt('x'),
            'status'        => 'aktif',
        ])->assignRole('super_admin');

        $this->marbot = User::create([
            'nama'          => 'Marbot Uji',
            'kontak'        => '628110002222',
            'role'          => 'marbot',
            'password_hash' => bcrypt('x'),
            'status'        => 'aktif',
        ])->assignRole('marbot');
    }

    // ------------------------------------------------------------------ helper

    protected function hdrAdmin(): array
    {
        return ['X-Admin-Key' => $this->adminKey, 'X-Caller-Kontak' => '628110001111'];
    }

    protected function hdrMarbot(): array
    {
        return ['X-Admin-Key' => $this->adminKey, 'X-Caller-Kontak' => '628110002222'];
    }

    protected function buatKurban(array $override = []): Kurban
    {
        return Kurban::create(array_merge([
            'tracking_code'     => 'KRB-2026-' . strtoupper(Str::random(6)),
            'jenis_hewan'       => 'sapi',
            'tipe_paket'        => 'patungan',
            'nominal'           => 3500000,
            'atas_nama'         => 'Hamba Allah',
            'opsi_daging'       => 'sepertiga',
            'status'            => 'pendaftaran',
            'status_pembayaran' => 'belum_bayar',
            'payment_method'    => 'cash',
            'waktu_pendaftaran' => Carbon::now(),
            'created_by'        => $this->admin->id,
        ], $override));
    }

    protected function buatKupon(array $override = []): KurbanKupon
    {
        return KurbanKupon::create(array_merge([
            'code'              => 'KPN-KRB-2026-' . strtoupper(Str::random(6)),
            'expired_at'        => Carbon::now()->addDays(5),
            'status'            => 'aktif',
            'berat_daging_gram' => 5000,
        ], $override));
    }

    // ===================================================================
    // GERBANG PERAN
    // ===================================================================

    public function test_endpoint_admin_menolak_tanpa_kunci_dan_bukan_super_admin(): void
    {
        // tanpa X-Admin-Key → 401 (fail-closed)
        $this->getJson('/api/v1/masjid/admin/kurban')->assertStatus(401);
        $this->postJson('/api/v1/masjid/admin/reminder', [])->assertStatus(401);
        $this->postJson('/api/v1/masjid/admin/broadcast/kirim', [])->assertStatus(401);

        // endpoint marbot kurban: tanpa kunci → 401
        // (dicek SEBELUM withHeaders() karena header default menempel
        //  pada seluruh request berikutnya di dalam satu test)
        $this->getJson('/api/v1/masjid/kurban/daftar-tunai')->assertStatus(401);
        $this->postJson('/api/v1/masjid/kurban/1/verifikasi-tunai')->assertStatus(401);

        // marbot terdaftar → 403 (hanya jalur marbot kurban tunai yang boleh)
        $this->withHeaders($this->hdrMarbot())
            ->getJson('/api/v1/masjid/admin/kurban')
            ->assertStatus(403);

        $this->withHeaders($this->hdrMarbot())
            ->getJson('/api/v1/masjid/admin/reminder')
            ->assertStatus(403);

        // kontak tak terdaftar → 403
        $this->withHeaders(['X-Admin-Key' => $this->adminKey, 'X-Caller-Kontak' => '6289999999999'])
            ->getJson('/api/v1/masjid/kurban/daftar-tunai')
            ->assertStatus(403);
    }

    // ===================================================================
    // KURBAN — ADMIN
    // ===================================================================

    public function test_daftar_kurban_dengan_filter_dan_ringkasan(): void
    {
        $this->buatKurban(['atas_nama' => 'Ahmad Fauzi', 'status_pembayaran' => 'lunas', 'payment_method' => 'transfer']);
        $this->buatKurban(['atas_nama' => 'Siti Aminah', 'status_pembayaran' => 'lunas', 'payment_method' => 'transfer']);
        $this->buatKurban(['atas_nama' => 'Budi Santoso', 'jenis_hewan' => 'kambing', 'tipe_paket' => 'standar']);

        $semua = $this->withHeaders($this->hdrAdmin())->getJson('/api/v1/masjid/admin/kurban');

        $semua->assertStatus(200)
            ->assertJsonStructure([
                'status', 'message',
                'data' => ['ringkasan', 'total', 'daftar'],
                'wa_reply',
            ])
            ->assertJson([
                'status' => 'success',
                'data'   => [
                    'total'     => 3,
                    'ringkasan' => [
                        'total_pendaftar' => 3,
                        'total_ekor'      => 3,
                        'total_sapi'      => 2,
                        'total_kambing'   => 1,
                        'total_lunas'     => 2,
                    ],
                ],
            ]);

        $this->assertNotEmpty($semua->json('wa_reply'));

        // filter status pembayaran
        $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/kurban?status_pembayaran=lunas')
            ->assertStatus(200)
            ->assertJson(['data' => ['total' => 2]]);

        // filter jenis hewan
        $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/kurban?jenis_hewan=kambing')
            ->assertStatus(200)
            ->assertJson(['data' => ['total' => 1]]);

        // filter pencarian nama
        $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/kurban?q=Siti')
            ->assertStatus(200)
            ->assertJson(['data' => ['total' => 1]])
            ->assertJsonPath('data.daftar.0.atas_nama', 'Siti Aminah');
    }

    public function test_ubah_data_kurban_menyimpan_override_daging(): void
    {
        $kurban = $this->buatKurban();

        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/kurban/' . $kurban->id, [
                'berat_bersih'        => 122.5,
                'hak_persen'          => 30,
                'hak_paha_cap_kg'     => 3.5,
                'jatah_per_jiwa_gram' => 700,
                'opsi_daging'         => 'paha',
                'organ_detail'        => 'paha belakang kiri',
                'nomor_kelompok'      => 'Kelompok 2',
                'nomor_whatsapp'      => '628120000001',
                'atas_nama'           => 'Hamba Allah (revisi)',
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success'])
            ->assertJsonPath('data.jatah_per_jiwa_gram', 700)
            ->assertJsonPath('data.berat_bersih', 122.5);

        $kurban->refresh();
        $this->assertEquals(122.5, (float) $kurban->berat_bersih);
        $this->assertEquals(30.0, (float) $kurban->hak_persen);
        $this->assertEquals(3.5, (float) $kurban->hak_paha_cap_kg);
        $this->assertSame(700, (int) $kurban->jatah_per_jiwa_gram);
        $this->assertSame('paha', $kurban->opsi_daging);
        $this->assertSame('Kelompok 2', $kurban->nomor_kelompok);
        $this->assertSame('Hamba Allah (revisi)', $kurban->atas_nama);

        // Mengosongkan override angka → kembali ke setelan global (null)
        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/kurban/' . $kurban->id, [
                'berat_bersih'        => null,
                'jatah_per_jiwa_gram' => null,
            ])
            ->assertStatus(200);

        $kurban->refresh();
        $this->assertNull($kurban->berat_bersih);
        $this->assertNull($kurban->jatah_per_jiwa_gram);
        // field yang tidak dikirim tetap utuh
        $this->assertSame('Kelompok 2', $kurban->nomor_kelompok);

        // validasi & 404
        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/kurban/' . $kurban->id, ['hak_persen' => 150])
            ->assertStatus(422);

        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/kurban/99999', ['berat_bersih' => 10])
            ->assertStatus(404);
    }

    public function test_verifikasi_pembayaran_menandai_lunas_dengan_wa_reply_kupon(): void
    {
        $kurban = $this->buatKurban(['status_pembayaran' => 'menunggu_verifikasi', 'payment_method' => 'transfer']);
        $this->buatKupon(['kurban_id' => $kurban->id, 'mustahik_id' => null]);

        $response = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/' . $kurban->id . '/verifikasi');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data'   => ['status_pembayaran' => 'lunas', 'kupon_terbit' => 1],
            ]);

        $this->assertStringContainsString('LUNAS', $response->json('wa_reply'));
        $this->assertStringContainsString('Kupon', $response->json('wa_reply'));

        $this->assertSame('lunas', $kurban->fresh()->status_pembayaran);

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/99999/verifikasi')
            ->assertStatus(404);
    }

    public function test_tolak_pembayaran_menandai_tidak_terverifikasi_dan_mengembalikan_alasan(): void
    {
        $kurban = $this->buatKurban(['status_pembayaran' => 'menunggu_verifikasi', 'payment_method' => 'transfer']);

        $response = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/' . $kurban->id . '/tolak', [
                'alasan' => 'Bukti transfer tidak sesuai mutasi bank',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data'   => [
                    'status_pembayaran' => 'pembayaran_tidak_terverifikasi',
                    'alasan'            => 'Bukti transfer tidak sesuai mutasi bank',
                ],
            ]);

        $this->assertStringContainsString('tidak terverifikasi', strtolower((string) $response->json('wa_reply')));
        $this->assertSame('pembayaran_tidak_terverifikasi', $kurban->fresh()->status_pembayaran);
    }

    public function test_ubah_status_proses_dan_alias_disembelih(): void
    {
        $kurban = $this->buatKurban();

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/' . $kurban->id . '/status', ['status' => 'tiba'])
            ->assertStatus(200);

        $kurban->refresh();
        $this->assertSame('tiba', $kurban->status);
        $this->assertNotNull($kurban->waktu_tiba);

        // alias 'disembelih' → disimpan sebagai 'penyembelihan' (nilai halaman web)
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/' . $kurban->id . '/status', [
                'status'       => 'disembelih',
                'berat_bersih' => 90,
            ])
            ->assertStatus(200);

        $kurban->refresh();
        $this->assertSame('penyembelihan', $kurban->status);
        $this->assertNotNull($kurban->waktu_sembelih);
        $this->assertEquals(90.0, (float) $kurban->berat_bersih);

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/' . $kurban->id . '/status', ['status' => 'ngawur'])
            ->assertStatus(422);
    }

    public function test_kalkulator_menghitung_dan_simulasi_tidak_disimpan(): void
    {
        $kurban = $this->buatKurban(['berat_bersih' => 17.5, 'jenis_hewan' => 'kambing', 'tipe_paket' => 'standar']);

        Mustahik::create([
            'nama' => 'Pak Budi', 'kategori' => 'fakir', 'kontak' => '628120000111',
            'tanggungan' => 4, 'alamat' => 'Jl. Mawar', 'status' => 'terverifikasi',
            'created_by' => $this->admin->id,
        ]);

        Jemaah::create([
            'nama' => 'Keluarga Mukim', 'status_mukim' => 'mukim', 'tanggungan' => 3,
            'kontak' => '628120000222', 'alamat' => 'Jl. Melati',
        ]);

        $dasar = $this->withHeaders($this->hdrAdmin())->getJson('/api/v1/masjid/admin/kurban/kalkulator');

        $dasar->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data'   => ['simulasi' => false, 'disimpan' => false],
            ]);

        $this->assertGreaterThan(0, $dasar->json('data.jatah_per_poin_gram'));
        $this->assertSame(1, $dasar->json('data.total_jemaah_kk'));
        $this->assertNotEmpty($dasar->json('wa_reply'));

        // simulasi override per ekor → tidak boleh tersimpan
        $simulasi = $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/kurban/kalkulator?kurban_id=' . $kurban->id . '&jatah_per_jiwa_gram=900');

        $simulasi->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data'   => ['simulasi' => true, 'disimpan' => false, 'kurban_id' => $kurban->id],
            ]);

        $this->assertSame(900, $simulasi->json('data.jatah_manual_per_kurban.' . $kurban->id));
        $this->assertNull($kurban->fresh()->jatah_per_jiwa_gram, 'Simulasi tidak boleh mengubah data kurban');

        // kurban_id tidak ada → 404
        $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/kurban/kalkulator?kurban_id=99999')
            ->assertStatus(404);
    }

    public function test_terbitkan_kupon_untuk_mustahik_dan_jemaah_mukim(): void
    {
        $kurban = $this->buatKurban(['berat_bersih' => 50]);

        Mustahik::create([
            'nama' => 'Pak Budi', 'kategori' => 'fakir', 'kontak' => '628120000111',
            'tanggungan' => 4, 'alamat' => 'Jl. Mawar', 'status' => 'terverifikasi',
            'created_by' => $this->admin->id,
        ]);
        Mustahik::create([
            'nama' => 'Menunggu Verifikasi', 'kategori' => 'fakir', 'kontak' => '628120000333',
            'tanggungan' => 1, 'alamat' => 'Jl. Anggrek', 'status' => 'menunggu',
            'created_by' => $this->admin->id,
        ]);
        Jemaah::create([
            'nama' => 'Keluarga Mukim', 'status_mukim' => 'mukim', 'tanggungan' => 3,
            'kontak' => '628120000222', 'alamat' => 'Jl. Melati',
        ]);

        $response = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/terbitkan-kupon', [
                'kurban_id'       => $kurban->id,
                'sumber_penerima' => 'semua',
                'masa_berlaku_hari' => 7,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data'   => [
                    'total_kupon'    => 2,
                    'total_mustahik' => 1,
                    'total_jemaah'   => 1,
                ],
            ]);

        $this->assertDatabaseCount('kurban_kupon', 2);
        $this->assertNotEmpty($response->json('wa_reply'));

        // kurban tanpa berat bersih → 422 (cermin pengaman web)
        $tanpaBerat = $this->buatKurban(['berat_bersih' => null]);
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/terbitkan-kupon', ['kurban_id' => $tanpaBerat->id])
            ->assertStatus(422);
    }

    public function test_scan_dan_redeem_kupon(): void
    {
        $mustahik = Mustahik::create([
            'nama' => 'Pak Budi', 'kategori' => 'fakir', 'kontak' => '628120000111',
            'tanggungan' => 4, 'alamat' => 'Jl. Mawar', 'status' => 'terverifikasi',
            'created_by' => $this->admin->id,
        ]);

        $kupon = $this->buatKupon(['mustahik_id' => $mustahik->id, 'berat_daging_gram' => 4000]);

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/scan', ['code' => $kupon->code])
            ->assertStatus(200)
            ->assertJson([
                'status'        => 'success',
                'valid'         => true,
                'coupon_status' => 'aktif',
                'data'          => ['code' => $kupon->code],
            ])
            ->assertJsonPath('data.penerima.nama', 'Pak Budi');

        // kode tidak dikenal → 404
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/scan', ['kode' => 'KPN-TIDAK-ADA'])
            ->assertStatus(404);

        // kupon hangus → 422
        $hangus = $this->buatKupon(['mustahik_id' => $mustahik->id, 'expired_at' => Carbon::now()->subDays(1)]);
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/scan', ['code' => $hangus->code])
            ->assertStatus(422)
            ->assertJson(['valid' => false, 'coupon_status' => 'hangus']);

        // redeem + berat opsional
        $redeem = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/redeem', [
                'code'              => $kupon->code,
                'berat_daging_gram' => 4200,
            ]);

        $redeem->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data'   => ['status' => 'digunakan', 'berat_daging_gram' => 4200],
            ]);

        $this->assertSame('digunakan', $kupon->fresh()->status);
        $this->assertEquals(4200.0, (float) $kupon->fresh()->berat_daging_gram);

        // redeem kedua kali harus gagal → 422
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/kurban/redeem', ['code' => $kupon->code])
            ->assertStatus(422);
    }

    // ===================================================================
    // KURBAN — MARBOT (kas.write.tunai)
    // ===================================================================

    public function test_marbot_daftar_tunai_hanya_kurban_cash_yang_belum_lunas(): void
    {
        $tunai = $this->buatKurban(['atas_nama' => 'Tunai Belum Lunas', 'payment_method' => 'cash', 'status_pembayaran' => 'pembayaran_tidak_terverifikasi']);
        $this->buatKurban(['atas_nama' => 'Tunai Lunas', 'payment_method' => 'cash', 'status_pembayaran' => 'lunas']);
        $this->buatKurban(['atas_nama' => 'Transfer', 'payment_method' => 'transfer', 'status_pembayaran' => 'menunggu_verifikasi']);

        $response = $this->withHeaders($this->hdrMarbot())->getJson('/api/v1/masjid/kurban/daftar-tunai');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data'   => ['total' => 1],
            ])
            ->assertJsonPath('data.daftar.0.atas_nama', 'Tunai Belum Lunas');

        $this->assertNotEmpty($response->json('wa_reply'));
        $this->assertSame($tunai->id, $response->json('data.daftar.0.id'));
    }

    public function test_marbot_verifikasi_tunai_diterima_untuk_cash_dan_ditolak_403_untuk_transfer(): void
    {
        $tunai = $this->buatKurban(['payment_method' => 'cash', 'status_pembayaran' => 'pembayaran_tidak_terverifikasi']);
        $transfer = $this->buatKurban(['payment_method' => 'transfer', 'status_pembayaran' => 'menunggu_verifikasi']);

        $response = $this->withHeaders($this->hdrMarbot())
            ->postJson('/api/v1/masjid/kurban/' . $tunai->id . '/verifikasi-tunai');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data'   => ['status_pembayaran' => 'lunas'],
            ]);

        $this->assertSame('lunas', $tunai->fresh()->status_pembayaran);
        $this->assertStringContainsString('LUNAS', $response->json('wa_reply'));

        // TRANSFER → 403 dan TIDAK berubah
        $this->withHeaders($this->hdrMarbot())
            ->postJson('/api/v1/masjid/kurban/' . $transfer->id . '/verifikasi-tunai')
            ->assertStatus(403);

        $this->assertSame('menunggu_verifikasi', $transfer->fresh()->status_pembayaran);

        // super admin boleh memakai jalur marbot ini juga (kas.write.tunai)
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/kurban/' . $transfer->id . '/verifikasi-tunai')
            ->assertStatus(403);
    }

    // ===================================================================
    // REMINDER
    // ===================================================================

    public function test_reminder_crud_toggle_dan_kirim_test(): void
    {
        Queue::fake();

        // daftar awal → tabel kosong diisi contoh default (cermin halaman web)
        $awal = $this->withHeaders($this->hdrAdmin())->getJson('/api/v1/masjid/admin/reminder');
        $awal->assertStatus(200)->assertJson(['status' => 'success']);
        $this->assertSame(8, $awal->json('data.total'));
        $this->assertSame(8, JadwalReminder::count());

        // tambah
        $tambah = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/reminder', [
                'jenis'        => 'kajian_mingguan',
                'waktu_kirim'  => '2026-10-01 19:30:00',
                'status_aktif' => true,
                'isi_pesan'    => 'Pengingat kajian mingguan ba\'da Isya.',
            ]);

        $tambah->assertStatus(201)->assertJson(['status' => 'success']);

        $reminder = JadwalReminder::where('jenis', 'kajian_mingguan')->firstOrFail();
        $this->assertTrue((bool) $reminder->status_aktif);

        // ubah
        $this->withHeaders($this->hdrAdmin())
            ->putJson('/api/v1/masjid/admin/reminder/' . $reminder->id, [
                'jenis'        => 'kajian_mingguan',
                'waktu_kirim'  => '2026-10-02 20:00:00',
                'status_aktif' => true,
                'isi_pesan'    => 'Pengingat kajian mingguan (revisi).',
            ])
            ->assertStatus(200)
            ->assertJson(['data' => ['jenis' => 'kajian_mingguan']]);

        $this->assertSame('Pengingat kajian mingguan (revisi).', $reminder->fresh()->isi_pesan);

        // toggle
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/reminder/' . $reminder->id . '/toggle')
            ->assertStatus(200)
            ->assertJson(['data' => ['status_aktif' => false]]);

        $this->assertFalse((bool) $reminder->fresh()->status_aktif);

        // uji kirim → hanya ke nomor pengirim sendiri, tercatat di broadcast_log
        $kirimTest = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/reminder/' . $reminder->id . '/kirim-test');

        $kirimTest->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data'   => ['terkirim' => true, 'nomor_tujuan' => '628110001111'],
            ]);

        $this->assertDatabaseHas('broadcast_log', [
            'jadwal_reminder_id' => $reminder->id,
            'nomor_tujuan'       => '628110001111',
            'sumber'             => 'reminder_test',
            'tipe_target'        => 'pribadi',
        ]);

        // hapus
        $this->withHeaders($this->hdrAdmin())
            ->deleteJson('/api/v1/masjid/admin/reminder/' . $reminder->id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('jadwal_reminders', ['id' => $reminder->id]);

        // 404 untuk id tidak dikenal
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/reminder/99999/toggle')
            ->assertStatus(404);

        // validasi
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/reminder', ['jenis' => 'x'])
            ->assertStatus(422);
    }

    // ===================================================================
    // BROADCAST
    // ===================================================================

    public function test_broadcast_pengaturan_menyimpan_daftar_grup_tujuan(): void
    {
        $simpan = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/broadcast/pengaturan', [
                'grup_reminder' => "120363000000000001\n120363000000000002@g.us",
            ]);

        $simpan->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data'   => [
                    'total'         => 2,
                    'grup_reminder' => ['120363000000000001@g.us', '120363000000000002@g.us'],
                ],
            ]);

        $this->withHeaders($this->hdrAdmin())
            ->getJson('/api/v1/masjid/admin/broadcast/pengaturan')
            ->assertStatus(200)
            ->assertJsonPath('data.grup_reminder.0', '120363000000000001@g.us')
            ->assertJsonStructure(['data' => ['grup_reminder', 'broadcast_otomatis', 'jeda_detik', 'statistik', 'log_terakhir'], 'wa_reply']);
    }

    public function test_broadcast_preview_mengembalikan_daftar_penerima_dari_bridge(): void
    {
        $this->mock(WhatsAppBridgeService::class, function ($mock) {
            $mock->shouldReceive('fetchGroup')
                ->with('120363000000000001@g.us')
                ->andReturn([
                    'name'         => 'Grup DKM Uji',
                    'is_group'     => true,
                    'participants' => ['628111@lid', '628222@lid'],
                ]);
        });

        $response = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/broadcast/preview', [
                'grup_jid' => '120363000000000001',
                'pesan'    => 'Assalamu\'alaikum, pengumuman kegiatan masjid.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'data'   => [
                    'grup_jid'       => '120363000000000001@g.us',
                    'nama_grup'      => 'Grup DKM Uji',
                    'jumlah_anggota' => 2,
                    'total_penerima' => 3,
                    'bridge_tersedia' => true,
                ],
            ]);

        $this->assertStringContainsString('Grup DKM Uji', $response->json('wa_reply'));

        // tanpa grup_jid → tawarkan daftar grup terdaftar (tidak menebak)
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/broadcast/pengaturan', ['grup_reminder' => '120363000000000009'])
            ->assertStatus(200);

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/broadcast/preview', ['pesan' => 'Halo'])
            ->assertStatus(200)
            ->assertJsonPath('data.grup_reminder.0', '120363000000000009@g.us')
            ->assertJsonPath('data.total_penerima', 0);
    }

    public function test_broadcast_kirim_membuat_broadcast_log_dan_masuk_antrean(): void
    {
        Queue::fake();

        $this->mock(WhatsAppBridgeService::class, function ($mock) {
            $mock->shouldReceive('fetchGroup')
                ->andReturn([
                    'name'         => 'Grup DKM Uji',
                    'is_group'     => true,
                    'participants' => ['628111@lid', '628222@lid'],
                ]);
        });

        // FIX 2026-10-15 (fitur anti-salah-kirim): 'kirim' WAJIB didahului
        // 'preview' untuk pesan yang SAMA PERSIS, supaya dapat token
        // konfirmasi (berlaku 10 menit) -- lihat broadcastPreview/broadcastKirim.
        $pesan1 = 'Pengingat kajian ba\'da Isya malam ini di masjid.';
        $token1 = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/broadcast/preview', [
                'grup_jid' => '120363000000000001',
                'pesan'    => $pesan1,
            ])->assertStatus(200)->json('data.konfirmasi_token');

        $response = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/broadcast/kirim', [
                'grup_jid'         => '120363000000000001',
                'pesan'            => $pesan1,
                'token'            => $token1,
                'sertakan_grup'    => true,
                'sertakan_anggota' => true,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'data'   => [
                    'total_penerima' => 3,
                    'masuk_antrean'  => 3,
                ],
            ]);

        $this->assertDatabaseCount('broadcast_log', 3);
        $this->assertDatabaseHas('broadcast_log', ['nomor_tujuan' => '120363000000000001@g.us', 'tipe_target' => 'grup', 'status' => 'queued']);
        $this->assertDatabaseHas('broadcast_log', ['nomor_tujuan' => '628111@lid', 'tipe_target' => 'pribadi']);

        // hanya ke grup → 1 baris
        $pesan2 = 'Pesan ke grup saja.';
        $token2 = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/broadcast/preview', [
                'grup_jid' => '120363000000000001',
                'pesan'    => $pesan2,
            ])->assertStatus(200)->json('data.konfirmasi_token');

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/broadcast/kirim', [
                'grup_jid'         => '120363000000000001',
                'pesan'            => $pesan2,
                'token'            => $token2,
                'sertakan_grup'    => true,
                'sertakan_anggota' => false,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.total_penerima', 1);

        $this->assertDatabaseCount('broadcast_log', 4);

        // tanpa sasaran → 422 (token tetap WAJIB disertakan, validasi sasaran dicek sesudahnya)
        $pesan3 = 'Tidak ada sasaran.';
        $token3 = $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/broadcast/preview', [
                'grup_jid' => '120363000000000001',
                'pesan'    => $pesan3,
            ])->assertStatus(200)->json('data.konfirmasi_token');

        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/broadcast/kirim', [
                'grup_jid'         => '120363000000000001',
                'pesan'            => $pesan3,
                'token'            => $token3,
                'sertakan_grup'    => false,
                'sertakan_anggota' => false,
            ])
            ->assertStatus(422);

        // pesan terlalu pendek / tanpa token → 422 validasi Laravel
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/broadcast/kirim', ['grup_jid' => 'x', 'pesan' => 'ab'])
            ->assertStatus(422);
    }

    public function test_broadcast_kirim_gagal_ramah_bila_bridge_tidak_terjangkau(): void
    {
        $this->mock(WhatsAppBridgeService::class, function ($mock) {
            $mock->shouldReceive('fetchGroup')->andThrow(new RuntimeException('Bridge mati'));
        });

        // Preview sendiri gagal duluan (bridge mati) -- tidak pernah sampai
        // terbit token, jadi 'kirim' dipanggil tanpa token sama sekali di sini
        // untuk membuktikan dia TETAP fail-closed (422) pada kondisi ini.
        $this->withHeaders($this->hdrAdmin())
            ->postJson('/api/v1/masjid/admin/broadcast/kirim', [
                'grup_jid' => '120363000000000001',
                'pesan'    => 'Pesan uji saat bridge mati.',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('token');

        $this->assertDatabaseCount('broadcast_log', 0);
    }

    // ===================================================================
    // DOKUMENTASI AGENDA
    // ===================================================================

    public function test_unggah_dan_hapus_dokumentasi_agenda(): void
    {
        Storage::fake('public');

        $event = Event::create([
            'nama'          => 'SANTUNAN RAMADHAN 2026',
            'jenis'         => 'Kegiatan',
            'tanggal_mulai' => Carbon::parse('2026-03-10 08:00:00'),
        ]);

        $unggah = $this->withHeaders($this->hdrAdmin())->post(
            '/api/v1/masjid/admin/agenda/' . $event->id . '/dokumentasi',
            [
                'foto' => [
                    UploadedFile::fake()->image('foto1.jpg', 800, 600),
                    UploadedFile::fake()->image('foto2.png', 640, 480),
                ],
            ]
        );

        $unggah->assertStatus(201)
            ->assertJson([
                'status' => 'success',
                'data'   => ['jumlah_ditambah' => 2, 'total_galeri' => 2],
            ]);

        $event->refresh();
        $this->assertCount(2, $event->galeri);
        $this->assertNotNull($event->gambar_url, 'Foto pertama otomatis jadi sampul');
        $this->assertSame($event->galeri[0], $event->gambar_url);

        foreach ($event->galeri as $berkas) {
            Storage::disk('public')->assertExists($berkas);
        }

        // hapus sampul → sampul pindah ke foto berikutnya
        $pertama = $event->galeri[0];
        $kedua = $event->galeri[1];

        $this->withHeaders($this->hdrAdmin())
            ->deleteJson('/api/v1/masjid/admin/agenda/' . $event->id . '/dokumentasi', ['foto' => $pertama])
            ->assertStatus(200)
            ->assertJson(['data' => ['total_galeri' => 1]]);

        $event->refresh();
        $this->assertSame([$kedua], $event->galeri);
        $this->assertSame($kedua, $event->gambar_url);
        Storage::disk('public')->assertMissing($pertama);

        // hapus berkas yang tidak ada di galeri → 404
        $this->withHeaders($this->hdrAdmin())
            ->deleteJson('/api/v1/masjid/admin/agenda/' . $event->id . '/dokumentasi', ['foto' => 'dokumentasi-kegiatan/999/tidak-ada.jpg'])
            ->assertStatus(404);

        // tanpa foto → 422
        $this->withHeaders($this->hdrAdmin())
            ->post('/api/v1/masjid/admin/agenda/' . $event->id . '/dokumentasi', [])
            ->assertStatus(422);

        // agenda tidak ada → 404
        $this->withHeaders($this->hdrAdmin())->postJson('/api/v1/masjid/admin/agenda/99999/dokumentasi', [])
            ->assertStatus(404);

        $this->withHeaders($this->hdrAdmin())
            ->deleteJson('/api/v1/masjid/admin/agenda/99999/dokumentasi', ['foto' => 'x.jpg'])
            ->assertStatus(404);
    }
}
