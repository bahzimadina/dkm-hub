<?php

namespace Tests\Feature;

use App\Models\TransaksiTransfer;
use App\Services\KasService;
use App\Services\VerifikasiTransferService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\TestCase;

/**
 * Feature Tests untuk OCR Verification Logic
 * 
 * TIDAK menggunakan RefreshDatabase karena:
 * - kas_transaksi pre-existing production table tanpa migration
 * - Migrations lain (kas_dompet, kas_audit_log) depend on kas_transaksi
 * - Test ini hanya perlu transaksi_transfer schema minimal
 */
class OcrVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        
        // Drop and recreate transaksi_transfer table for clean test state
        Schema::dropIfExists('transaksi_transfer');
        
        Schema::create('transaksi_transfer', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis_pembayaran', ['zakat', 'infak', 'kurban']);
            $table->decimal('nominal', 15, 2);
            $table->char('kode_unik', 3);
            $table->string('rekening_tujuan', 100);
            $table->enum('status_verifikasi', ['pending', 'terverifikasi', 'ditolak'])->default('pending');
            $table->text('catatan_verifikasi')->nullable();
            $table->string('nomor_referensi', 50)->nullable()->unique();
            $table->dateTime('waktu_transaksi')->nullable();
            $table->timestamps();
        });
    }
    
    protected function tearDown(): void
    {
        // Clean up test data
        if (Schema::hasTable('transaksi_transfer')) {
            DB::table('transaksi_transfer')->truncate();
        }
        
        Mockery::close();
        parent::tearDown();
    }
    
    /**
     * Helper: Create transaksi dengan timezone yang benar untuk testing
     * Timezone critical: created_at harus disimpan dalam UTC di database
     */
    private function createTransaksi(array $attributes, Carbon $jakartaTime): TransaksiTransfer
    {
        $transaksi = new TransaksiTransfer($attributes);
        // Convert Jakarta time to UTC for database storage
        $transaksi->created_at = $jakartaTime->copy()->utc();
        $transaksi->save();
        
        return $transaksi->fresh();
    }

    /** #83: 1. Nominal final valid */
    public function test_validation_nominal_final_valid(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 752,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        // OCR timestamp: 5 menit setelah created_at (12:35 WIB)
        $ocrWaktu = $createdTime->copy()->addMinutes(5);
        
        $ocrData = [
            'nominal' => 500000,
            'rekening' => '1234567890',
            'waktu' => $ocrWaktu->format('d/m/Y H:i:s'),
            'referensi' => 'REF' . time() . '01',
        ];

        $forensicsData = ['decision' => 'passed', 'anomaly_score' => 0.1, 'anomaly_details' => []];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('terverifikasi', $result['status']);
        $this->assertTrue($result['should_auto_entry']);
    }

    /** #83: 2. Nominal mismatch rejected */
    public function test_validation_nominal_mismatch_rejected(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 752,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        $ocrData = [
            'nominal' => 505000, // Wrong: nominal berbeda dari pengajuan 500.000
            'rekening' => '1234567890',
            'waktu' => $createdTime->format('d/m/Y H:i:s'),
            'referensi' => 'REF' . time() . '02',
        ];

        $forensicsData = ['decision' => 'passed', 'anomaly_score' => 0.1, 'anomaly_details' => []];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('ditolak', $result['status']);
        $this->assertStringContainsString('Nominal tidak cocok', $result['catatan']);
    }

    /** #83: 3. Rekening valid */
    public function test_validation_rekening_valid(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 111,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        $ocrData = [
            'nominal' => 500000,
            'rekening' => '1234567890',
            'waktu' => $createdTime->format('d/m/Y H:i:s'),
            'referensi' => 'REF' . time() . '03',
        ];

        $forensicsData = ['decision' => 'passed', 'anomaly_score' => 0.1, 'anomaly_details' => []];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('terverifikasi', $result['status']);
    }

    /** #83: 4. Rekening mismatch rejected */
    public function test_validation_rekening_mismatch_rejected(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 123,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        $ocrData = [
            'nominal' => 500000,
            'rekening' => '9999999999', // Wrong rekening
            'waktu' => $createdTime->format('d/m/Y H:i:s'),
            'referensi' => 'REF' . time() . '04',
        ];

        $forensicsData = ['decision' => 'passed', 'anomaly_score' => 0.1, 'anomaly_details' => []];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('ditolak', $result['status']);
        $this->assertStringContainsString('Rekening tujuan tidak cocok', $result['catatan']);
    }

    /** #83: 5. Earlier time rejected */
    public function test_validation_earlier_time_rejected(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 456,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        // OCR time 2 jam lebih awal: DITOLAK
        $ocrWaktu = $createdTime->copy()->subHours(2);
        
        $ocrData = [
            'nominal' => 500000,
            'rekening' => '1234567890',
            'waktu' => $ocrWaktu->format('d/m/Y H:i:s'),
            'referensi' => 'REF' . time() . '05',
        ];

        $forensicsData = ['decision' => 'passed', 'anomaly_score' => 0.1, 'anomaly_details' => []];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('ditolak', $result['status']);
        $this->assertStringContainsString('lebih awal', $result['catatan']);
    }

    /** #83: 6. Equal time accepted */
    public function test_validation_equal_time_accepted(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 222,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        // OCR time sama persis: DITERIMA
        $ocrData = [
            'nominal' => 500000,
            'rekening' => '1234567890',
            'waktu' => $createdTime->format('d/m/Y H:i:s'),
            'referensi' => 'REF' . time() . '06',
        ];

        $forensicsData = ['decision' => 'passed', 'anomaly_score' => 0.1, 'anomaly_details' => []];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('terverifikasi', $result['status']);
    }

    /** #83: 7. Later time accepted */
    public function test_validation_later_time_accepted(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 333,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        // OCR time 3 jam lebih lambat: DITERIMA
        $ocrWaktu = $createdTime->copy()->addHours(3);
        
        $ocrData = [
            'nominal' => 500000,
            'rekening' => '1234567890',
            'waktu' => $ocrWaktu->format('d/m/Y H:i:s'),
            'referensi' => 'REF' . time() . '07',
        ];

        $forensicsData = ['decision' => 'passed', 'anomaly_score' => 0.1, 'anomaly_details' => []];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('terverifikasi', $result['status']);
    }

    /** #83: 8. Duplicate reference rejected */
    public function test_validation_duplicate_reference_rejected(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        // Create existing transaksi dengan referensi yang akan di-duplicate
        $dupRef = 'DUPREF' . time();
        $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 111,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'terverifikasi',
            'nomor_referensi' => $dupRef,
        ], $createdTime->copy()->subHour());

        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 222,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        $ocrData = [
            'nominal' => 500000,
            'rekening' => '1234567890',
            'waktu' => $createdTime->format('d/m/Y H:i:s'),
            'referensi' => $dupRef, // Duplicate!
        ];

        $forensicsData = ['decision' => 'passed', 'anomaly_score' => 0.1, 'anomaly_details' => []];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('ditolak', $result['status']);
        $this->assertStringContainsString('sudah pernah digunakan', $result['catatan']);
    }

    /** #83: 9. Unique reference accepted */
    public function test_validation_unique_reference_accepted(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 555,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        $ocrData = [
            'nominal' => 500000,
            'rekening' => '1234567890',
            'waktu' => $createdTime->format('d/m/Y H:i:s'),
            'referensi' => 'UNIQUE' . time() . rand(100, 999),
        ];

        $forensicsData = ['decision' => 'passed', 'anomaly_score' => 0.1, 'anomaly_details' => []];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('terverifikasi', $result['status']);
    }

    /** #83: 10. Screenshot normal accepted */
    public function test_validation_screenshot_normal_accepted(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 111,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        $ocrData = [
            'nominal' => 500000,
            'rekening' => '1234567890',
            'waktu' => $createdTime->format('d/m/Y H:i:s'),
            'referensi' => 'SCRN' . time(),
        ];

        // Low anomaly score: screenshot normal diterima
        $forensicsData = ['decision' => 'passed', 'anomaly_score' => 0.25, 'anomaly_details' => ['Screenshot detected']];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('terverifikasi', $result['status']);
    }

    /** #83: 11. Anomaly warning pending */
    public function test_validation_anomaly_warning_pending(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 1,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        $ocrData = [
            'nominal' => 500000,
            'rekening' => '1234567890',
            'waktu' => $createdTime->format('d/m/Y H:i:s'),
            'referensi' => 'TRX' . time(),
        ];

        // Decision warning: butuh review manual
        $forensicsData = ['decision' => 'warning', 'anomaly_score' => 0.6, 'anomaly_details' => ['ELA score tinggi']];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('pending', $result['status']);
        $this->assertStringContainsString('Anomali visual terdeteksi', $result['catatan']);
    }

    /** #83: 12. Strong manipulation rejected */
    public function test_validation_strong_manipulation_rejected(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 999,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        $ocrData = [
            'nominal' => 500000,
            'rekening' => '1234567890',
            'waktu' => $createdTime->format('d/m/Y H:i:s'),
            'referensi' => 'MANIP' . time(),
        ];

        // Decision strong_manipulation: ditolak
        $forensicsData = ['decision' => 'strong_manipulation', 'anomaly_score' => 0.95, 'anomaly_details' => ['Strong manipulation']];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('ditolak', $result['status']);
        $this->assertStringContainsString('Indikasi manipulasi visual', $result['catatan']);
    }

    /** #83: 16. Validation success returns verified decision */
    public function test_validation_success_returns_verified_decision(): void
    {
        $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');
        $createdTime = Carbon::create(2026, 9, 4, 12, 30, 0, $transferTimezone);
        
        $transaksi = $this->createTransaksi([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
            'kode_unik' => 888,
            'rekening_tujuan' => '1234567890',
            'status_verifikasi' => 'pending',
        ], $createdTime);

        $ocrWaktu = $createdTime->copy()->addMinutes(10);
        
        $ocrData = [
            'nominal' => 500000,
            'rekening' => '1234567890',
            'waktu' => $ocrWaktu->format('d/m/Y H:i:s'),
            'referensi' => 'VERIFIED' . time(),
        ];

        $forensicsData = ['decision' => 'passed', 'anomaly_score' => 0.1, 'anomaly_details' => []];
        $kasService = Mockery::mock(KasService::class);
        $result = (new VerifikasiTransferService($kasService))->verifikasiOtomatis($transaksi, $ocrData, $forensicsData);

        $this->assertEquals('terverifikasi', $result['status']);
        $this->assertTrue($result['should_auto_entry']);
        $this->assertArrayHasKey('catatan', $result);
    }
}
