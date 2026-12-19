<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\KategoriMustahik;
use App\Models\Kurban;
use App\Models\Mustahik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Penyelarasan view kurban owner (2026-09-15).
 *
 * Alur publik: /ui/kurban (daftar) → /ui/kurban/transfer/{code} (rekening resmi
 * + unggah bukti) → /ui/kurban/berhasil. Plus verifikasi pembayaran oleh admin
 * dan form mustahik kategori dinamis (FR-MUS-01).
 *
 * POSITIF: halaman render, simpan pendaftaran (transfer & cash), simpan
 * rekening, unggah bukti, verifikasi LUNAS, update status oleh marbot.
 * NEGATIF: field wajib kosong, paket/opsi invalid, kode tracking tak dikenal,
 * berkas bukan gambar, RBAC guest & marbot pada verifikasi pembayaran.
 */
class KurbanPublicFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $marbot;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('super_admin');
        Role::findOrCreate('marbot');

        $this->superAdmin = User::create([
            'nama' => 'Super Admin Kurban Flow Test',
            'kontak' => '628110000101',
            'role' => 'super_admin',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
        ]);
        $this->superAdmin->assignRole('super_admin');

        $this->marbot = User::create([
            'nama' => 'Marbot Kurban Flow Test',
            'kontak' => '628110000102',
            'role' => 'marbot',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
        ]);
        $this->marbot->assignRole('marbot');

        // Gerbang FR-KRB-09: halaman pendaftaran hanya hidup di dalam periode
        // (event) kurban yang aktif.
        Event::create([
            'nama' => 'Idul Adha & Qurban (Test)',
            'jenis' => 'Kurban',
            'status' => 'aktif',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(30),
        ]);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'paket' => 'kambing_standar',
            'nama' => 'Bpk. Ahmad Test',
            'whatsapp' => '628111222333',
            'opsi_daging' => 'sepertiga',
            'payment_method' => 'transfer',
        ], $override);
    }

    // ---------------------------------------------------------------- POSITIF

    public function test_halaman_pendaftaran_tampil_dan_form_memakai_route_baru(): void
    {
        $response = $this->get('/ui/kurban');

        $response->assertOk();
        $response->assertSee('Pendaftaran Kurban', false);
        // Form harus menunjuk ke route kurban.public.store (dulu nama
        // kurban.store → view owner memicu 500 RouteNotFoundException).
        $response->assertSee(route('kurban.public.store'), false);
        // Rekening resmi masjid, bukan placeholder "Masjid Al-Hikmah".
        $response->assertSee(config('masjid.rekening.teks'), false);
    }

    public function test_pendaftaran_transfer_diarahkan_ke_halaman_instruksi_transfer(): void
    {
        $response = $this->post('/ui/kurban', $this->payload());

        $kurban = Kurban::firstOrFail();

        $response->assertRedirect(route('kurban.public.transferInfo', ['code' => $kurban->tracking_code]));

        $this->assertSame('kambing', $kurban->jenis_hewan);
        $this->assertSame('standar', $kurban->tipe_paket);
        $this->assertSame(3000000, (int) $kurban->nominal);
        $this->assertSame('transfer', $kurban->payment_method);
        $this->assertSame('menunggu_verifikasi', $kurban->status_pembayaran);
        $this->assertSame('Bpk. Ahmad Test', $kurban->atas_nama);
        $this->assertSame('628111222333', $kurban->nomor_whatsapp);
        // Rekening tujuan wajib rekening resmi (config), bukan input pendaftar.
        $this->assertSame(config('masjid.rekening.nomor'), $kurban->account_number);
        $this->assertSame(config('masjid.rekening.atas_nama'), $kurban->account_name);
    }

    public function test_halaman_transfer_menampilkan_rekening_resmi_dan_form_unggah_bukti(): void
    {
        $this->post('/ui/kurban', $this->payload());
        $kurban = Kurban::firstOrFail();

        $response = $this->get('/ui/kurban/transfer/' . $kurban->tracking_code);

        $response->assertOk();
        $response->assertSee(config('masjid.rekening.bank'), false);
        $response->assertSee(config('masjid.rekening.nomor'), false);
        $response->assertSee(route('kurban.public.uploadProof'), false);
        $response->assertSee($kurban->tracking_code, false);
        // Placeholder lama tidak boleh muncul lagi.
        $response->assertDontSee('Bank XYZ', false);
        $response->assertDontSee('1234567890', false);
    }

    public function test_simpan_rekening_transfer_mengunci_ke_rekening_resmi(): void
    {
        $this->post('/ui/kurban', $this->payload());
        $kurban = Kurban::firstOrFail();

        $response = $this->post('/ui/kurban/transfer', [
            'tracking_code' => $kurban->tracking_code,
            // Nilai "nakal" dari form: harus DIABAIKAN, diganti rekening resmi.
            'account_number' => '9999999999',
            'account_name' => 'Rekening Palsu',
        ]);

        $response->assertRedirect(route('kurban.public.transferInfo', ['code' => $kurban->tracking_code]));

        $kurban->refresh();
        $this->assertSame(config('masjid.rekening.nomor'), $kurban->account_number);
        $this->assertSame(config('masjid.rekening.atas_nama'), $kurban->account_name);
        $this->assertSame('transfer', $kurban->payment_method);
        $this->assertSame('menunggu_verifikasi', $kurban->status_pembayaran);
    }

    public function test_unggah_bukti_transfer_tersimpan_dan_berlanjut_ke_halaman_sukses(): void
    {
        Storage::fake('public');

        $this->post('/ui/kurban', $this->payload());
        $kurban = Kurban::firstOrFail();

        $response = $this->post('/ui/kurban/bukti', [
            'tracking_code' => $kurban->tracking_code,
            'paket' => 'kambing_standar',
            'nama' => 'Bpk. Ahmad Test',
            'whatsapp' => '628111222333',
            'payment_method' => 'transfer',
            'account_number' => config('masjid.rekening.nomor'),
            'account_name' => config('masjid.rekening.atas_nama'),
            'meat_share_option' => 'sepertiga',
            'organ_detail' => 'hati, ginjal',
            'proof_image' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $response->assertRedirect(route('kurban.public.uploadSuccess'));

        $kurban->refresh();
        $this->assertNotNull($kurban->proof_image);
        $this->assertStringStartsWith('bukti_kurban/', $kurban->proof_image);
        Storage::disk('public')->assertExists($kurban->proof_image);
        $this->assertSame('menunggu_verifikasi', $kurban->status_pembayaran);
        $this->assertSame('hati, ginjal', $kurban->organ_detail);
        $this->assertNotNull($kurban->proof_url);

        $this->get('/ui/kurban/berhasil')
            ->assertOk()
            ->assertSee('Bukti Transfer Terkirim', false);
    }

    public function test_pendaftaran_cash_langsung_ke_tracking_dan_belum_terverifikasi(): void
    {
        $response = $this->post('/ui/kurban', $this->payload([
            'payment_method' => 'cash',
        ]));

        $kurban = Kurban::firstOrFail();

        $response->assertRedirect(route('kurban.tracking', ['code' => $kurban->tracking_code]));
        $this->assertSame('cash', $kurban->payment_method);
        // Revisi 2026-09-16: pendaftaran TUNAI wajib diverifikasi marbot/DKM
        // lebih dulu, jadi statusnya "pembayaran_tidak_terverifikasi"
        // (dulu 'belum_bayar').
        $this->assertSame('pembayaran_tidak_terverifikasi', $kurban->status_pembayaran);
    }

    public function test_payload_lama_bot_wa_masih_diterima(): void
    {
        // Bot WA memakai POST /api/kurban/pendaftaran dengan nama field lama.
        $response = $this->post('/api/kurban/pendaftaran', [
            'paket' => 'sapi_patungan',
            'atas_nama' => 'Bpk. Lama Test',
            'nomor_whatsapp' => '628999888777',
            'opsi_daging' => 'paha',
            'status_pembayaran' => 'lunas',
        ]);

        $kurban = Kurban::firstOrFail();

        $response->assertRedirect(route('kurban.tracking', ['code' => $kurban->tracking_code]));
        $this->assertSame('Bpk. Lama Test', $kurban->atas_nama);
        $this->assertSame('628999888777', $kurban->nomor_whatsapp);
        $this->assertSame('lunas', $kurban->status_pembayaran);
        $this->assertSame('sapi', $kurban->jenis_hewan);
    }

    public function test_accessor_alias_whatsapp_dan_meat_share_option(): void
    {
        $this->post('/ui/kurban', $this->payload());
        $kurban = Kurban::firstOrFail();

        // View owner memakai nama atribut ini.
        $this->assertSame($kurban->nomor_whatsapp, $kurban->whatsapp);
        $this->assertSame($kurban->opsi_daging, $kurban->meat_share_option);
    }

    public function test_admin_verifikasi_pembayaran_menjadi_lunas(): void
    {
        $this->post('/ui/kurban', $this->payload());
        $kurban = Kurban::firstOrFail();

        $response = $this->actingAs($this->superAdmin)
            ->put('/posko/kurban/' . $kurban->id . '/verifikasi');

        $response->assertRedirect();
        $this->assertSame('lunas', $kurban->fresh()->status_pembayaran);
    }

    public function test_marbot_boleh_update_status_hewan_via_route_view_admin(): void
    {
        $this->post('/ui/kurban', $this->payload());
        $kurban = Kurban::firstOrFail();

        // FR-KRB-07: marbot di posko harus bisa update status.
        $response = $this->actingAs($this->marbot)->put('/posko/kurban/' . $kurban->id . '/status', [
            'status' => 'tiba',
            'berat_bersih' => 25.5,
        ]);

        $response->assertRedirect();
        $kurban->refresh();
        $this->assertSame('tiba', $kurban->status);
        $this->assertNotNull($kurban->waktu_tiba);
        $this->assertEquals(25.5, (float) $kurban->berat_bersih);
    }

    public function test_halaman_manajemen_kurban_admin_dan_ui_tampil(): void
    {
        $this->post('/ui/kurban', $this->payload());
        $kurban = Kurban::firstOrFail();

        // D3 (2026-10-15): super admin tidak lagi lewat gerbang posko marbot
        // (/posko/kurban/manajemen), dia punya halaman sendiri /admin/kurban
        // (controller sama -- KurbanController::adminIndex).
        $this->actingAs($this->superAdmin)->get('/admin/kurban')
            ->assertOk()
            ->assertSee($kurban->tracking_code, false)
            ->assertSee('Bpk. Ahmad Test', false)
            // Tombol verifikasi pembayaran muncul karena status menunggu_verifikasi.
            ->assertSee(route('kurban.verifikasi-pembayaran', $kurban->id), false);

        // Cermin panel admin (view yang sama di konteks /admin/*).
        $this->actingAs($this->superAdmin)->get('/admin/kurban')
            ->assertOk()
            ->assertSee($kurban->tracking_code, false);
    }

    public function test_halaman_kalkulator_kurban_tampil_di_dua_konteks(): void
    {
        $this->actingAs($this->superAdmin)->get('/ui/kurban/kalkulator')->assertOk();
        $this->actingAs($this->superAdmin)->get('/admin/kurban/kalkulator')->assertOk();
    }

    public function test_mustahik_form_store_dengan_kategori_dinamis(): void
    {
        $kategori = KategoriMustahik::create([
            'nama' => 'Fakir Test',
            'status' => 'aktif',
        ]);

        $response = $this->actingAs($this->marbot)->post('/posko/mustahik', [
            'nama' => 'Warga Test',
            'kategori_mustahik_id' => $kategori->id,
            'kontak' => '628123456789',
            'alamat' => 'RT 01 / RW 02',
        ]);

        $response->assertRedirect();

        $mustahik = Mustahik::firstOrFail();
        $this->assertSame($kategori->id, $mustahik->kategori_mustahik_id);
        $this->assertSame('belum_terima', $mustahik->status_penerimaan_kupon);

        $this->actingAs($this->marbot)->get('/posko/mustahik')
            ->assertOk()
            ->assertSee('Fakir Test', false);
    }

    public function test_mustahik_update_status_penerimaan_kupon(): void
    {
        $kategori = KategoriMustahik::create([
            'nama' => 'Miskin Test',
            'status' => 'aktif',
        ]);

        $mustahik = Mustahik::create([
            'nama' => 'Warga Update Test',
            'kategori_mustahik_id' => $kategori->id,
            'alamat' => 'RT 03 / RW 04',
            'status' => 'terverifikasi',
            'status_penerimaan_kupon' => 'belum_terima',
            'created_by' => $this->marbot->id,
        ]);

        $response = $this->actingAs($this->marbot)->put('/posko/mustahik/' . $mustahik->id, [
            'nama' => 'Warga Update Test',
            'kategori_mustahik_id' => $kategori->id,
            'kontak' => '628123456780',
            'alamat' => 'RT 03 / RW 04',
            'status_penerimaan_kupon' => 'sudah_terima',
        ]);

        $response->assertRedirect();
        $this->assertSame('sudah_terima', $mustahik->fresh()->status_penerimaan_kupon);
    }

    // ---------------------------------------------------------------- NEGATIF

    public function test_pendaftaran_tanpa_nama_dan_whatsapp_ditolak(): void
    {
        $response = $this->post('/ui/kurban', [
            'paket' => 'kambing_standar',
            'opsi_daging' => 'sepertiga',
        ]);

        $response->assertSessionHasErrors(['nama', 'whatsapp']);
        $this->assertSame(0, Kurban::count());
    }

    public function test_pendaftaran_opsi_daging_dan_paket_tidak_valid_ditolak(): void
    {
        $this->post('/ui/kurban', $this->payload(['opsi_daging' => 'gratis_semua']))
            ->assertSessionHasErrors(['opsi_daging']);

        // paket asing → jatuh ke default kambing_standar (perilaku lama),
        // jadi yang diuji di sini hanya opsi_daging yang invalid.
        $this->assertSame(0, Kurban::count());
    }

    public function test_unggah_bukti_tanpa_kode_tracking_ditolak(): void
    {
        Storage::fake('public');

        $this->post('/ui/kurban/bukti', [
            'proof_image' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasErrors(['tracking_code']);

        $this->assertSame(0, Kurban::count());
    }

    public function test_unggah_bukti_kode_tracking_tak_dikenal_diarahkan_daftar_ulang(): void
    {
        Storage::fake('public');

        $response = $this->post('/ui/kurban/bukti', [
            'tracking_code' => 'KRB-2026-999',
            'proof_image' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $response->assertRedirect(route('kurban.public.create'));
        $response->assertSessionHas('error');
    }

    public function test_unggah_bukti_bukan_gambar_ditolak(): void
    {
        Storage::fake('public');

        $this->post('/ui/kurban', $this->payload());
        $kurban = Kurban::firstOrFail();

        $this->post('/ui/kurban/bukti', [
            'tracking_code' => $kurban->tracking_code,
            'proof_image' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors(['proof_image']);

        $this->assertNull($kurban->fresh()->proof_image);
    }

    public function test_halaman_transfer_kode_tak_dikenal_404(): void
    {
        $this->get('/ui/kurban/transfer/KRB-2026-999')->assertNotFound();
    }

    public function test_guest_dan_marbot_tidak_boleh_verifikasi_pembayaran_transfer(): void
    {
        $this->post('/ui/kurban', $this->payload());
        $kurban = Kurban::firstOrFail();

        // Guest: middleware Spatie menolak (403).
        $this->put('/posko/kurban/' . $kurban->id . '/verifikasi')->assertStatus(403);

        // Marbot: boleh urus status hewan & verifikasi pembayaran TUNAI, tetapi
        // TIDAK boleh memverifikasi bukti TRANSFER (revisi 2026-09-16).
        $this->actingAs($this->marbot)
            ->put('/posko/kurban/' . $kurban->id . '/verifikasi')
            ->assertStatus(403);

        $this->assertSame('menunggu_verifikasi', $kurban->fresh()->status_pembayaran);
    }

    public function test_marbot_boleh_verifikasi_pembayaran_tunai(): void
    {
        $this->post('/ui/kurban', $this->payload(['payment_method' => 'cash']));
        $kurban = Kurban::firstOrFail();
        $this->assertSame('pembayaran_tidak_terverifikasi', $kurban->status_pembayaran);

        // Marbot menerima uang tunai di masjid → boleh memverifikasi.
        $this->actingAs($this->marbot)
            ->put('/posko/kurban/' . $kurban->id . '/verifikasi')
            ->assertRedirect();

        $this->assertSame('lunas', $kurban->fresh()->status_pembayaran);
    }

    public function test_pembayaran_tunai_bisa_ditandai_tidak_terverifikasi(): void
    {
        $this->post('/ui/kurban', $this->payload(['payment_method' => 'cash']));
        $kurban = Kurban::firstOrFail();

        $this->actingAs($this->marbot)
            ->put('/posko/kurban/' . $kurban->id . '/tolak-pembayaran')
            ->assertRedirect();

        $this->assertSame('pembayaran_tidak_terverifikasi', $kurban->fresh()->status_pembayaran);
    }

    public function test_qr_tracking_kurban_belum_tampil_sebelum_lunas(): void
    {
        $this->post('/ui/kurban', $this->payload(['payment_method' => 'cash']));
        $kurban = Kurban::firstOrFail();

        // Sebelum verifikasi: QR/kupon belum terbuka.
        $this->get('/ui/kurban/tracking?code=' . $kurban->tracking_code)
            ->assertOk()
            ->assertDontSee('QR Code Digital');

        $kurban->update(['status_pembayaran' => 'lunas']);

        // Sesudah LUNAS: QR tampil.
        $this->get('/ui/kurban/tracking?code=' . $kurban->tracking_code)
            ->assertOk()
            ->assertSee('QR Code Digital');
    }

    public function test_jemaah_anonim_tidak_melihat_layout_admin_di_halaman_publik(): void
    {
        // Revisi 2026-09-16: layout admin/marbot tidak boleh bocor ke jemaah.
        $this->get('/ui/kurban/tracking')->assertOk()->assertDontSee('Keluar / Logout');

        // F1 (2026-09-29): scanner penyerahan daging kini WAJIB peran
        // (dulu halaman ini terbuka untuk siapa saja) → anonim 403.
        $this->get('/posko/scanner')->assertStatus(403);
    }

    public function test_guest_tidak_boleh_akses_halaman_manajemen_kurban(): void
    {
        $this->get('/posko/kurban/manajemen')->assertStatus(403);
        $this->get('/admin/kurban')->assertStatus(403);
    }

    public function test_pendaftaran_di_luar_periode_kurban_404(): void
    {
        // Nonaktifkan event kurban → gerbang FR-KRB-09 menutup pendaftaran.
        Event::query()->update(['status' => 'selesai']);

        $this->get('/ui/kurban')->assertNotFound();
    }
}
