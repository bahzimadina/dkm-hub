<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\KasAkun;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\User;
use App\Models\Zakat;
use App\Services\SahabatImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Fase 3 migrasi SAHABAT (2026-09-21) — uji importer tanpa menyentuh MySQL
 * (RefreshDatabase → sqlite :memory:).
 *
 * Yang dikunci di sini:
 *   - tanggal ISO-UTC sumber dikonversi ke tanggal WIB,
 *   - `bankAccountId` "0"/CASH → dompet tunai, nomor lain → dompet rekening,
 *   - `accountId` sumber → kode COA sumber → `kas_akuns.id`,
 *   - idempotensi: menjalankan impor dua kali tidak menggandakan baris,
 *   - `--dry-run` tidak menulis apa pun (termasuk status staging),
 *   - kategori "Transfer Antar Rekening DKM" ditandai `penanda='transfer_internal'`,
 *   - zakat: jumlah jiwa + jenis + status, jemaah: kontak dinormalkan ke 62…,
 *   - activities → events (keputusan owner).
 */
class SahabatImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::create([
            'nama' => 'Uji Super Admin', 'kontak' => '6281111111111', 'role' => 'super_admin',
            'password_hash' => 'x', 'status' => 'aktif',
        ]);
    }

    /** Tulis satu dokumen ke tabel staging. */
    private function staging(string $tabel, string $docId, array $payload): void
    {
        DB::table($tabel)->insert([
            'doc_id'     => $docId,
            'payload'    => json_encode($payload + ['_id' => $docId]),
            'status'     => 'baru',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function fixtureDasar(): void
    {
        $this->staging('migrasi_sahabat_dompet', 'b1', ['rekeningNumber' => '0', 'rekeningName' => 'CASH / OFFLINE', 'isActive' => true]);
        $this->staging('migrasi_sahabat_dompet', 'b2', ['rekeningNumber' => '1990009917', 'rekeningName' => '(BSI) MASJID AL HIKMAH PCV', 'isActive' => true]);
        $this->staging('migrasi_sahabat_akun', 'a1', ['code' => '4210', 'name' => 'Penerimaan Zakat Fitrah', 'type' => 'income']);
        $this->staging('migrasi_sahabat_akun', 'a2', ['code' => '5220', 'name' => 'Beban Kegiatan Dakwah', 'type' => 'expenditure']);
    }

    public function test_impor_membuat_dompet_dan_akun_dari_staging(): void
    {
        $this->fixtureDasar();
        (new SahabatImportService())->jalankan();

        $this->assertDatabaseHas('kas_dompet', ['nama_dompet' => 'Kas Tunai Sahabat', 'tipe_akun' => 'tunai']);
        $this->assertDatabaseHas('kas_dompet', ['nomor_rekening' => '1990009917', 'tipe_akun' => 'rekening']);
        $this->assertDatabaseHas('kas_akuns', ['kode' => '4210', 'kategori' => 'pemasukan']);
        $this->assertDatabaseHas('kas_akuns', ['kode' => '5220', 'kategori' => 'pengeluaran']);
    }

    public function test_kas_pemasukan_dipetakan_lengkap(): void
    {
        $this->fixtureDasar();
        $this->staging('migrasi_sahabat_kas_masuk', 'i1', [
            'date' => '2025-07-03T17:00:00.000Z',   // = 2025-07-04 00:00 WIB
            'amount' => 200000,
            'category' => 'Infaq Kotak Amal Jumat',
            'description' => 'Infak Jumat pekan ini',
            'refNumber' => 'TRX-IN-0001',
            'accountId' => 'a1',
            'bankAccountId' => '0',
            'proofUrl' => 'https://contoh/bukti.jpg',
        ]);

        (new SahabatImportService())->jalankan();

        $kas = KasTransaksi::where('sumber_ref', 'IN:TRX-IN-0001')->firstOrFail();
        $this->assertStringStartsWith('2025-07-04', (string) $kas->tanggal);  // UTC → WIB (+7 jam → ganti hari)
        $this->assertSame('pemasukan', $kas->tipe);
        $this->assertSame('pemasukan', $kas->kategori);
        $this->assertSame(200000.0, (float) $kas->nominal);
        $this->assertSame('migrasi_sahabat', $kas->sumber);
        $this->assertStringContainsString('[SAHABAT]', $kas->keterangan);
        $this->assertSame('https://contoh/bukti.jpg', $kas->lampiran_nota_url);
        $this->assertSame(KasAkun::where('kode', '4210')->value('id'), (int) $kas->akun_id);
        $this->assertSame(KasDompet::where('tipe_akun', 'tunai')->orderBy('id')->value('id'), (int) $kas->dompet_id);
        $this->assertNull($kas->penanda);
    }

    public function test_kas_keluar_ke_dompet_rekening_dan_transfer_internal_ditandai(): void
    {
        $this->fixtureDasar();
        $this->staging('migrasi_sahabat_kas_keluar', 'o1', [
            'date' => '2026-01-09T09:00:00.000Z',
            'amount' => 500000,
            'category' => 'Transfer Antar Rekening DKM',
            'description' => 'Pindah dana ke rekening operasional',
            'accountId' => 'a2',
            'bankAccountId' => '1990009917',
        ]);

        (new SahabatImportService())->jalankan();

        $kas = KasTransaksi::where('sumber', 'migrasi_sahabat')->firstOrFail();
        $this->assertSame('pengeluaran', $kas->tipe);
        $this->assertSame('transfer_internal', $kas->penanda);
        $this->assertSame(KasDompet::where('nomor_rekening', '1990009917')->value('id'), (int) $kas->dompet_id);
    }

    public function test_impor_idempoten_dijalankan_dua_kali(): void
    {
        $this->fixtureDasar();
        $this->staging('migrasi_sahabat_kas_masuk', 'i1', [
            'date' => '2025-01-05T00:00:00.000Z', 'amount' => 100000,
            'category' => 'DONASI', 'accountId' => 'a1', 'bankAccountId' => '0', 'refNumber' => 'TRX-IN-9',
        ]);

        (new SahabatImportService())->jalankan();
        (new SahabatImportService())->jalankan();

        $this->assertSame(1, KasTransaksi::where('sumber_ref', 'IN:TRX-IN-9')->count());
        $this->assertSame('imported', DB::table('migrasi_sahabat_kas_masuk')->value('status'));
        $this->assertSame(1, KasAkun::where('kode', '4210')->count());
    }

    public function test_dry_run_tidak_menulis_apa_pun(): void
    {
        $this->fixtureDasar();
        $this->staging('migrasi_sahabat_kas_masuk', 'i1', [
            'date' => '2025-01-05T00:00:00.000Z', 'amount' => 100000,
            'category' => 'DONASI', 'accountId' => 'a1', 'bankAccountId' => '0',
        ]);

        // Catatan: migrasi kas_dompet memang men-seed 1 dompet ("Kas Utama (Tunai)"),
        // jadi pembandingnya adalah jumlah SEBELUM dry-run (tidak boleh berubah).
        $dompetAwal = KasDompet::count();
        $laporan = (new SahabatImportService())->jalankan(['dry_run' => true]);

        $this->assertSame(0, KasTransaksi::count());
        $this->assertSame(0, KasAkun::count());
        $this->assertSame($dompetAwal, KasDompet::count());
        $this->assertSame('baru', DB::table('migrasi_sahabat_kas_masuk')->value('status'));
        $this->assertSame(1, $laporan['tahap']['kas']['masuk']['dibuat']);
    }

    public function test_zakat_jemaah_dan_kegiatan_dipetakan(): void
    {
        $this->fixtureDasar();
        $this->staging('migrasi_sahabat_zakat', 'z1', [
            'createdAt' => '2026-03-08T03:50:17.767Z', 'muzakkiName' => 'Budi Santoso',
            'totalAmount' => 170000, 'types' => ['fitrah'], 'details' => ['fitrah' => ['count' => 4]],
            'address' => 'Blok A 1', 'status' => 'verified', 'proofUrl' => 'https://contoh/z.jpg',
        ]);
        $this->staging('migrasi_sahabat_jemaah', 'j1', ['fullName' => 'Siti Aminah', 'phone' => '08123456789', 'address' => 'Blok C 2']);
        $this->staging('migrasi_sahabat_kegiatan', 'k1', ['name' => "Idul Adha\r", 'date' => '2025-06-04T17:00:00.000Z', 'description' => 'Pemotongan hewan kurban', 'budget' => 0]);

        (new SahabatImportService())->jalankan();

        $zakat = Zakat::firstOrFail();
        $this->assertSame('fitrah', $zakat->jenis);
        $this->assertSame(170000.0, (float) $zakat->nominal);
        $this->assertSame(4, (int) $zakat->jumlah_jiwa);
        $this->assertSame('terverifikasi', $zakat->status_verifikasi);
        $this->assertStringStartsWith('2026-03-08', (string) $zakat->tanggal);
        $this->assertSame('https://contoh/z.jpg', $zakat->bukti_transfer_url);

        $this->assertDatabaseHas('jemaah', ['nama' => 'Siti Aminah', 'kontak' => '628123456789']);

        $event = Event::firstOrFail();
        $this->assertSame('Idul Adha', $event->nama);          // \r dibersihkan
        $this->assertSame('Kegiatan', $event->jenis);
        $this->assertSame('2025-06-05', $event->tanggal_mulai->toDateString());
        $this->assertTrue((bool) $event->tampil_di_publik);
    }

    public function test_nominal_nol_dilewati_tanpa_menghentikan_impor(): void
    {
        $this->fixtureDasar();
        $this->staging('migrasi_sahabat_kas_masuk', 'i0', [
            'date' => '2025-01-01T00:00:00.000Z', 'amount' => 0, 'category' => 'SALDO AWAL', 'bankAccountId' => '0',
        ]);
        $this->staging('migrasi_sahabat_kas_masuk', 'i1', [
            'date' => '2025-01-02T00:00:00.000Z', 'amount' => 50000, 'category' => 'DONASI',
            'accountId' => 'a1', 'bankAccountId' => '0',
        ]);

        $laporan = (new SahabatImportService())->jalankan();

        $this->assertSame(1, KasTransaksi::count());
        $this->assertSame(1, $laporan['tahap']['kas']['masuk']['dilewati']);
        $this->assertSame('dilewati', DB::table('migrasi_sahabat_kas_masuk')->where('doc_id', 'i0')->value('status'));
    }
}
