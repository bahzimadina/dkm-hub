<?php

namespace Tests\Feature;

use App\Models\InfakJumat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Gap fitur bot (revisi 2026-09-17):
 *  - intent baru `zakat_tunai` ("zakat tunai"/"infak tunai"/tatap muka)
 *  - intent baru `ramadhan` ("kapan ramadhan") yang dulu dijawab
 *    "tidak ada hari besar dalam 90 hari"
 *  - rekap infak Jumat memakai data TERBARU bila tanggalnya sama
 */
class FaqGapFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Tabel `infak_jumat` sudah punya migration (2026_09_17_110000 +
        // 2026_09_18_130000). Pembuatan manual di bawah hanya jaring pengaman
        // untuk environment lama yang belum menjalankan migrasi tersebut.
        if (! Schema::hasTable('infak_jumat')) {
            Schema::create('infak_jumat', function ($table) {
                $table->id();
                $table->date('tanggal');
                $table->decimal('jumlah_tunai', 15, 2)->default(0);
                $table->decimal('jumlah_transfer', 15, 2)->default(0);
                $table->unsignedBigInteger('kas_transaksi_id')->default(1);
                $table->unsignedBigInteger('created_by')->default(1);
            });
        }
    }

    /** Lepas kunci "satu baris per tanggal" untuk meniru data lama yang kembar. */
    protected function lepasKunciTanggal(): void
    {
        try {
            Schema::table('infak_jumat', function ($table) {
                $table->dropUnique('infak_jumat_tanggal_unique');
            });
        } catch (\Throwable $e) {
            // Kunci tidak ada (driver/test lama) — tidak masalah.
        }
    }

    protected function ask(string $question): array
    {
        $response = $this->postJson('/whatsapp/faq', ['question' => $question]);

        return [
            'intent'     => $response->json('data.intent'),
            'reply_text' => (string) $response->json('data.reply_text'),
        ];
    }

    public function test_zakat_tunai_dikenali(): void
    {
        $hasil = $this->ask('kalau zakat tunai gimana caranya?');

        $this->assertSame('zakat_tunai', $hasil['intent']);
        $this->assertStringContainsString('Tunai', $hasil['reply_text']);
        $this->assertStringNotContainsString('belum paham', strtolower($hasil['reply_text']));
    }

    public function test_infak_tunai_dan_tatap_muka_dikenali(): void
    {
        foreach (['infak tunai', 'mau bayar infak langsung di masjid', 'zakat tatap muka'] as $tanya) {
            $this->assertSame('zakat_tunai', $this->ask($tanya)['intent'], "Gagal untuk: {$tanya}");
        }
    }

    public function test_ramadhan_dijawab_bukan_kosong(): void
    {
        foreach (['kapan ramadhan', 'info ramadhan dong', 'jadwal tarawih'] as $tanya) {
            $hasil = $this->ask($tanya);

            $this->assertSame('ramadhan', $hasil['intent'], "Gagal untuk: {$tanya}");
            $this->assertStringContainsString('Ramadhan', $hasil['reply_text']);
            $this->assertStringNotContainsString('90 hari', $hasil['reply_text']);
        }
    }

    public function test_hari_besar_lain_tetap_ke_intent_hari_besar(): void
    {
        $this->assertSame('hari_besar', $this->ask('kapan idul adha')['intent']);
        $this->assertSame('hari_besar', $this->ask('hari besar islam berikutnya')['intent']);
    }

    public function test_hari_besar_yang_disebut_dijawab_tanggalnya(): void
    {
        // Revisi 2026-09-17: tanggal dikoreksi ke kalender Umm al-Qura
        $idulFitri = $this->ask('kapan idul fitri tahun ini?');

        $this->assertSame('hari_besar', $idulFitri['intent']);
        $this->assertStringContainsString('Idul Fitri 1448 H', $idulFitri['reply_text']);
        $this->assertStringContainsString('09 Maret 2027', $idulFitri['reply_text']);

        $idulAdha = $this->ask('idul adha kapan?');
        $this->assertStringContainsString('Idul Adha 1448 H', $idulAdha['reply_text']);
        $this->assertStringContainsString('16 Mei 2027', $idulAdha['reply_text']);

        // Tanggal lama yang salah tidak boleh muncul lagi
        $this->assertStringNotContainsString('29 April 2027', $idulAdha['reply_text']);
        $this->assertStringNotContainsString('20 Februari 2027', $idulFitri['reply_text']);
    }

    public function test_rekap_infak_jumat_menjumlahkan_semua_baris_pada_tanggal_sama(): void
    {
        // Perbaikan 2026-09-18: dulu bot hanya membaca baris TERAKHIR pada tanggal
        // itu → angka yang dilaporkan lebih kecil dari kenyataan (111.000 padahal
        // 1.110.000). Sekarang seluruh baris tanggal tersebut dijumlahkan.
        // Data lama seperti ini masih mungkin ada → kunci tanggal dilepas dulu.
        $this->lepasKunciTanggal();

        InfakJumat::create([
            'tanggal'        => '2026-08-21',
            'jumlah_tunai'   => 111000,
            'jumlah_transfer' => 0,
        ]);
        InfakJumat::create([
            'tanggal'        => '2026-08-21',
            'jumlah_tunai'   => 999000,
            'jumlah_transfer' => 0,
        ]);

        $hasil = $this->ask('rekap infak jumat terakhir berapa?');

        $this->assertSame('infak_jumat', $hasil['intent']);
        // Jumlah gabungan 111.000 + 999.000
        $this->assertStringContainsString('1.110.000', $hasil['reply_text']);
        $this->assertStringNotContainsString('999.000', $hasil['reply_text']);
        $this->assertStringNotContainsString('111.000', str_replace('1.110.000', '', $hasil['reply_text']));
        // Bahasa Indonesia untuk teks tanggal (APP_LOCALE=id + Carbon::setLocale)
        $this->assertStringContainsString('Agustus', $hasil['reply_text']);
    }

    public function test_kunci_satu_baris_per_tanggal_menolak_baris_kembar(): void
    {
        InfakJumat::create([
            'tanggal'         => '2026-08-21',
            'jumlah_tunai'    => 100000,
            'jumlah_transfer' => 0,
        ]);

        // Pencegahan baris kembar di level database (migrasi 2026_09_18_130000).
        $this->expectException(\Illuminate\Database\QueryException::class);

        InfakJumat::create([
            'tanggal'         => '2026-08-21',
            'jumlah_tunai'    => 50000,
            'jumlah_transfer' => 0,
        ]);
    }
}
