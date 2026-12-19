<?php

namespace Tests\Feature;

use App\Models\KasTransaksi;
use App\Models\Kurban;
use App\Models\PetugasJumatan;
use App\Models\TransaksiTransfer;
use App\Services\IntegrationConfigService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WhatsappFaqTest extends TestCase
{
    use RefreshDatabase;

    protected function askFaq(string $question)
    {
        return $this->postJson('/whatsapp/faq', ['question' => $question]);
    }

    /**
     * Tabel transaksi_transfer tidak punya migration (dibuat via SQL
     * langsung di MySQL live) — buat manual untuk environment test.
     */
    protected function createTransaksiTransferTable(): void
    {
        if (Schema::hasTable('transaksi_transfer')) {
            return;
        }

        Schema::create('transaksi_transfer', function ($table) {
            $table->id();
            $table->string('jenis_pembayaran', 50);
            $table->decimal('nominal', 15, 2);
            $table->string('kode_unik', 10)->nullable();
            $table->string('rekening_tujuan', 255)->nullable();
            $table->dateTime('waktu_transaksi')->nullable();
            $table->string('nomor_referensi', 100);
            $table->string('bukti_transfer_url', 255)->nullable();
            $table->string('status_verifikasi', 30)->default('pending');
            $table->text('catatan_verifikasi')->nullable();
            $table->unsignedBigInteger('overridden_by')->nullable();
            $table->dateTime('overridden_at')->nullable();
        });
    }

    public function test_endpoint_faq_menerima_pertanyaan_dan_membalas(): void
    {
        $response = $this->askFaq('nomor rekening zakat berapa?');

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.intent', 'rekening');
        $this->assertStringContainsString('7743543577', $response->json('data.reply_text'));
    }

    public function test_api_v1_faq_tersedia_untuk_bot(): void
    {
        $response = $this->postJson('/api/v1/masjid/faq', ['question' => 'siapa imam jumat minggu ini?']);

        $response->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.intent', 'jadwal_jumatan');
    }

    public function test_faq_pertanyaan_kosong_ditolak(): void
    {
        $this->askFaq('')->assertStatus(422);
    }

    public function test_faq_jadwal_jumatan_menggunakan_data_nyata(): void
    {
        $friday = Carbon::now()->startOfWeek(Carbon::MONDAY)->addDays(4)->toDateString();

        PetugasJumatan::create([
            'nama'           => 'Ust. Fauzi Al-Khatib',
            'jabatan'        => 'khatib',
            'tanggal_jadwal' => $friday,
            'kontak'         => '08123456789',
        ]);

        $response = $this->askFaq('siapa khatib jumat ini?');

        $response->assertOk()->assertJsonPath('data.intent', 'jadwal_jumatan');
        $this->assertStringContainsString('Ust. Fauzi Al-Khatib', $response->json('data.reply_text'));
        $this->assertStringContainsString('Khatib', $response->json('data.reply_text'));
    }

    public function test_faq_jadwal_jumatan_saat_kosong_menampilkan_fallback(): void
    {
        PetugasJumatan::query()->delete();

        $response = $this->askFaq('ada jadwal jumat minggu ini?');

        $response->assertOk()->assertJsonPath('data.intent', 'jadwal_jumatan');
        $this->assertStringContainsString('Belum ada jadwal', $response->json('data.reply_text'));
    }

    public function test_faq_rekening_menampilkan_rekening_resmi_dari_config(): void
    {
        $response = $this->askFaq('nomor rekening untuk bayar zakat infak?');

        $response->assertOk()->assertJsonPath('data.intent', 'rekening');
        $this->assertStringContainsString(config('masjid.rekening.bank'), $response->json('data.reply_text'));
        $this->assertStringContainsString(config('masjid.rekening.nomor'), $response->json('data.reply_text'));
        $this->assertStringContainsString('kode unik', strtolower($response->json('data.reply_text')));
    }

    public function test_faq_status_kurban_dengan_kode_tracking(): void
    {
        Kurban::create([
            'tracking_code'     => 'KRB-2026-001',
            'jenis_hewan'       => 'kambing',
            'tipe_paket'        => 'standar',
            'nominal'           => 3000000,
            'atas_nama'         => 'Budi Santoso',
            'opsi_daging'       => 'sepertiga',
            'status'            => 'penyembelihan',
            'waktu_pendaftaran' => now(),
            'created_by'        => 1,
        ]);

        $response = $this->askFaq('status kurban saya KRB-2026-001 gimana?');

        $response->assertOk()->assertJsonPath('data.intent', 'kurban');
        $this->assertStringContainsString('Budi Santoso', $response->json('data.reply_text'));
        $this->assertStringContainsString('Sedang disembelih', $response->json('data.reply_text'));
    }

    public function test_faq_status_kurban_kode_tidak_ditemukan(): void
    {
        $response = $this->askFaq('cek status KRB-2026-999 ya');

        $response->assertOk()->assertJsonPath('data.intent', 'kurban');
        $this->assertStringContainsString('tidak ditemukan', strtolower($response->json('data.reply_text')));
    }

    public function test_faq_kuitansi_dengan_nomor_referensi_terverifikasi(): void
    {
        $this->createTransaksiTransferTable();

        TransaksiTransfer::create([
            'jenis_pembayaran'  => 'zakat',
            'nominal'           => 150000,
            'kode_unik'         => '123',
            'rekening_tujuan'   => config('masjid.rekening.teks'),
            'waktu_transaksi'   => now(),
            'nomor_referensi'   => 'REF-20260831123456-101',
            'status_verifikasi' => 'terverifikasi',
        ]);

        $response = $this->askFaq('kuitansi REF-20260831123456-101 sudah bisa dicetak?');

        $response->assertOk()->assertJsonPath('data.intent', 'kuitansi');
        $this->assertStringContainsString('REF-20260831123456-101', $response->json('data.reply_text'));
        $this->assertStringContainsString('Terverifikasi', $response->json('data.reply_text'));
    }

    public function test_faq_kuitansi_tanpa_nomor_referensi_menjelaskan_cara_cek(): void
    {
        $response = $this->askFaq('cara dapat kuitansi?');

        $response->assertOk()->assertJsonPath('data.intent', 'kuitansi');
        $this->assertStringContainsString('nomor referensi', strtolower($response->json('data.reply_text')));
    }

    public function test_faq_saldo_kas_dari_data_nyata(): void
    {
        KasTransaksi::create([
            'tanggal'    => now()->toDateString(),
            'kategori'   => 'pemasukan',
            'tipe'       => 'pemasukan',
            'nominal'    => 100000,
            'keterangan' => 'Infak Jumat',
            'sumber'     => 'manual',
            'created_by' => 1,
        ]);

        $response = $this->askFaq('saldo kas masjid berapa sekarang?');

        $response->assertOk()->assertJsonPath('data.intent', 'kas');
        $this->assertStringContainsString('100.000', $response->json('data.reply_text'));
    }

    public function test_faq_sapaan_mendapat_balasan_salam(): void
    {
        $response = $this->askFaq('Assalamualaikum');

        $response->assertOk()->assertJsonPath('data.intent', 'greeting');
        $this->assertStringContainsString('Waalaikumsalam', $response->json('data.reply_text'));
    }

    public function test_faq_pertanyaan_di_luar_topik_dijawab_obrolan_santai(): void
    {
        $response = $this->askFaq('berapa harga cabe di pasar?');

        // FR-WA-06: pesan di luar topik masjid TETAP dijawab (santai), bukan
        // hanya daftar topik yang kaku.
        $response->assertOk()
            ->assertJsonPath('data.intent', 'obrolan')
            ->assertJsonPath('data.obrolan_santai', true);

        $this->assertStringContainsString('ngobrol', $response->json('data.reply_text'));
    }

    public function test_faq_obrolan_santai_dapat_dimatikan_pengurus(): void
    {
        app(IntegrationConfigService::class)
            ->set(IntegrationConfigService::KEY_WA_OBROLAN_SANTAI, false);

        $response = $this->askFaq('berapa harga cabe di pasar?');

        $response->assertOk()
            ->assertJsonPath('data.intent', 'fallback')
            ->assertJsonPath('data.obrolan_santai', false);
        $this->assertStringContainsString('Jadwal petugas Jumat', $response->json('data.reply_text'));
    }

    public function test_obrolan_santai_tidak_membocorkan_data_masjid(): void
    {
        KasTransaksi::create([
            'tanggal'    => now()->toDateString(),
            'kategori'   => 'pemasukan',
            'tipe'       => 'pemasukan',
            'nominal'    => 100000,
            'keterangan' => 'Infak',
            'sumber'     => 'manual',
            'created_by' => 1,
        ]);

        $response = $this->askFaq('lagi ngapain kamu?');

        $response->assertOk()->assertJsonPath('data.intent', 'obrolan');

        $balasan = (string) $response->json('data.reply_text');
        $this->assertStringNotContainsString('100.000', $balasan);
        $this->assertStringNotContainsString('7743543577', $balasan);
    }

    public function test_pertanyaan_masjid_tetap_dijawab_data_nyata_saat_obrolan_santai_aktif(): void
    {
        KasTransaksi::create([
            'tanggal'    => now()->toDateString(),
            'kategori'   => 'pemasukan',
            'tipe'       => 'pemasukan',
            'nominal'    => 250000,
            'keterangan' => 'Infak Jumat',
            'sumber'     => 'manual',
            'created_by' => 1,
        ]);

        $response = $this->askFaq('saldo kas masjid sekarang berapa?');

        $response->assertOk()->assertJsonPath('data.intent', 'kas');
        $this->assertStringContainsString('250.000', $response->json('data.reply_text'));
    }

    public function test_parse_inbound_webhook_juga_menjawab(): void
    {
        $response = $this->postJson('/whatsapp/inbound', ['message' => 'nomor rekening zakat?']);

        $response->assertOk()
            ->assertJsonPath('data.handled', true)
            ->assertJsonPath('data.intent', 'rekening');
        $this->assertStringContainsString('7743543577', $response->json('data.reply_text'));
    }

    public function test_parse_inbound_mengirim_sinyal_obrolan_santai(): void
    {
        $response = $this->postJson('/whatsapp/inbound', ['message' => 'lagi sibuk nggak bot?']);

        $response->assertOk()
            ->assertJsonPath('data.intent', 'obrolan')
            ->assertJsonPath('data.obrolan_santai', true);
    }

    /** FR-KRB-09: penerima minta kupon sendiri via nomor WA, dapat QR + info. */
    public function test_faq_kupon_saya_mengirim_qr_untuk_nomor_terdaftar(): void
    {
        $mustahik = \App\Models\Mustahik::create([
            'nama' => 'Budi Penerima',
            'kategori' => 'fakir',
            'kontak' => '081234567890',
            'tanggungan' => 3,
            'alamat' => 'Jl. Uji Coba No. 1',
            'status' => 'terverifikasi',
            'status_penerimaan_kupon' => 'belum_terima',
        ]);
        $mustahik->kode_kupon = \App\Models\Mustahik::generateKodeKupon();
        $mustahik->save();

        $response = $this->postJson('/whatsapp/faq', [
            'question' => 'kupon saya mana ya',
            'kontak'   => '6281234567890',
        ]);

        $response->assertOk()->assertJsonPath('data.intent', 'kurban');
        $balasan = $response->json('data.reply_text');
        $this->assertStringContainsString('Budi Penerima', $balasan);
        // FIX 2026-10-15: balasan WAJIB pakai kode KurbanKupon (KPN-KRB-xxxx),
        // BUKAN Mustahik::kode_kupon (MST-xxx, cuma ID internal pendaftaran).
        $kupon = $mustahik->fresh()->getOrCreateKupon();
        $this->assertStringContainsString($kupon->code, $balasan);
        $this->assertNotEmpty($response->json('data.qr_url'));
        $this->assertStringContainsString('.png', $response->json('data.qr_url'));
    }

    /** FR-KRB-09: nomor tidak terdaftar → ditolak sopan, tidak bocorkan data orang lain. */
    public function test_faq_kupon_saya_nomor_tidak_terdaftar(): void
    {
        $response = $this->postJson('/whatsapp/faq', [
            'question' => 'cek kupon kurban dong',
            'kontak'   => '6289900000000',
        ]);

        $response->assertOk()->assertJsonPath('data.intent', 'kurban');
        $balasan = $response->json('data.reply_text');
        $this->assertStringContainsString('belum terdaftar', $balasan);
        $this->assertNull($response->json('data.qr_url'));
    }

    /** FR-KRB-09: tanpa nomor kontak sama sekali → tetap tidak error. */
    public function test_faq_kupon_saya_tanpa_kontak(): void
    {
        $response = $this->askFaq('kupon kurban saya kapan terbit');

        $response->assertOk()->assertJsonPath('data.intent', 'kurban');
        $this->assertStringContainsString('nomor WhatsApp', $response->json('data.reply_text'));
    }
}
