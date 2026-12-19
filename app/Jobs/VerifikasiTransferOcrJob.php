<?php

namespace App\Jobs;

use App\Models\TransaksiTransfer;
use App\Services\OcrService;
use App\Services\ImageForensicsService;
use App\Services\VerifikasiTransferService;
use App\Services\KasService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Queue Job: Verifikasi Transfer dengan OCR + Image Forensics
 * 
 * Flow:
 * 1. OCR extraction dari bukti transfer
 * 2. Parse nominal, rekening, waktu, referensi
 * 3. Image forensics analysis
 * 4. 5 parameter validation
 * 5. Update transaksi dengan hasil verifikasi
 * 6. Auto-entry Kas jika terverifikasi
 * 
 * Performance Target: < 3 detik (end-to-end)
 * 
 * @package App\Jobs
 */
class VerifikasiTransferOcrJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 60; // 1 minute timeout
    public $tries = 1; // No retry for OCR jobs (manual review if failed)

    protected $transaksiId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $transaksiId)
    {
        $this->transaksiId = $transaksiId;
    }

    /**
     * Execute the job.
     */
    public function handle(
        OcrService $ocrService,
        ImageForensicsService $forensicsService,
        VerifikasiTransferService $verifikasiService,
        KasService $kasService
    ): void {
        $jobStartTime = microtime(true);
        
        Log::info('VerifikasiTransferOcrJob started', ['transaksi_id' => $this->transaksiId]);

        try {
            // Load transaksi
            $transaksi = TransaksiTransfer::findOrFail($this->transaksiId);

            // Validate transaksi status
            if ($transaksi->status_verifikasi !== 'pending') {
                Log::warning('Transaksi already processed', [
                    'transaksi_id' => $this->transaksiId,
                    'current_status' => $transaksi->status_verifikasi,
                ]);
                return;
            }

            // Validate bukti_transfer_url exists
            if (!$transaksi->bukti_transfer_url) {
                $this->failWithError($transaksi, 'Bukti transfer tidak ditemukan');
                return;
            }

            // Get full path to bukti transfer
            $buktiPath = Storage::disk('public')->path($transaksi->bukti_transfer_url);
            
            if (!file_exists($buktiPath)) {
                $this->failWithError($transaksi, 'File bukti transfer tidak dapat diakses: ' . $transaksi->bukti_transfer_url);
                return;
            }

            // ============================================
            // STEP 1: OCR EXTRACTION
            // ============================================
            $ocrStartTime = microtime(true);
            
            $ocrResult = $ocrService->extractText($buktiPath);
            
            if (!$ocrResult['success']) {
                $this->failWithError($transaksi, 'OCR gagal: ' . ($ocrResult['error'] ?? 'Unknown error'));
                return;
            }

            $ocrText = $ocrResult['text'];
            $ocrProcessingTime = $ocrResult['processing_time'];

            Log::info('OCR extraction completed', [
                'transaksi_id' => $this->transaksiId,
                'text_length' => strlen($ocrText),
                'processing_time' => $ocrProcessingTime,
            ]);

            // ============================================
            // STEP 2: PARSE TRANSFER DETAILS
            // ============================================
            $parseStartTime = microtime(true);
            
            $ocrData = $ocrService->parseTransferDetails($ocrText);
            
            $parseTime = microtime(true) - $parseStartTime;

            Log::info('OCR data parsed', [
                'transaksi_id' => $this->transaksiId,
                'nominal' => $ocrData['nominal'],
                'rekening' => $ocrData['rekening'],
                'waktu' => $ocrData['waktu'],
                'referensi' => $ocrData['referensi'],
                'parse_time' => $parseTime,
            ]);

            // ============================================
            // STEP 3: IMAGE FORENSICS ANALYSIS
            // ============================================
            $forensicsStartTime = microtime(true);
            
            $forensicsResult = $forensicsService->analyzeImage($buktiPath);
            
            $forensicsTime = $forensicsResult['processing_time'];

            Log::info('Image forensics completed', [
                'transaksi_id' => $this->transaksiId,
                'decision' => $forensicsResult['decision'],
                'anomaly_score' => $forensicsResult['anomaly_score'],
                'is_screenshot' => $forensicsResult['is_screenshot'],
                'processing_time' => $forensicsTime,
            ]);

            // ============================================
            // STEP 4: 5 PARAMETER VALIDATION
            // ============================================
            $validationStartTime = microtime(true);
            
            $validationResult = $verifikasiService->verifikasiOtomatis(
                $transaksi,
                $ocrData,
                $forensicsResult
            );
            
            $validationTime = microtime(true) - $validationStartTime;

            Log::info('Validation completed', [
                'transaksi_id' => $this->transaksiId,
                'status' => $validationResult['status'],
                'validation_time' => $validationTime,
            ]);

            // ============================================
            // STEP 5: UPDATE TRANSAKSI + AUTO-ENTRY KAS
            // ============================================
            DB::transaction(function () use (
                $transaksi,
                $ocrData,
                $validationResult,
                $kasService
            ) {
                // Update waktu_transaksi dan nomor_referensi dari OCR
                $updateData = [
                    'status_verifikasi' => $validationResult['status'],
                    'catatan_verifikasi' => $validationResult['catatan'],
                ];

                if ($ocrData['waktu']) {
                    $updateData['waktu_transaksi'] = $ocrData['waktu'];
                }

                if ($ocrData['referensi']) {
                    $updateData['nomor_referensi'] = $ocrData['referensi'];
                }

                $transaksi->update($updateData);

                // Auto-entry Kas HANYA jika terverifikasi
                if ($validationResult['should_auto_entry']) {
                    try {
                        // Find the rekening dompet that received this transfer
                        $rekeningDompet = \App\Models\KasDompet::where('tipe_akun', 'rekening')
                            ->where('nomor_rekening', $transaksi->rekening_tujuan)
                            ->where('is_active', true)
                            ->first();

                        if (!$rekeningDompet) {
                            throw new \RuntimeException(
                                'Rekening dompet tidak ditemukan untuk ' . $transaksi->rekening_tujuan
                            );
                        }

                        $kasService->autoEntry(
                            now()->toDateString(),
                            $transaksi->nominal, // Nominal dasar (tanpa kode unik)
                            sprintf(
                                'Penerimaan Transfer %s (Ref: %s)',
                                ucfirst($transaksi->jenis_pembayaran),
                                $ocrData['referensi'] ?? 'N/A'
                            ),
                            'auto_transfer',
                            1, // System user ID
                            $rekeningDompet->id // Dompet ID untuk rekening penerima
                        );

                        Log::info('Auto-entry Kas completed', [
                            'transaksi_id' => $transaksi->id,
                            'nominal' => $transaksi->nominal,
                            'dompet_id' => $rekeningDompet->id,
                        ]);
                    } catch (\Exception $e) {
                        // Auto-entry failed - this is a CRITICAL error
                        // Don't mark as terverifikasi if Kas entry fails
                        Log::error('Auto-entry Kas FAILED', [
                            'transaksi_id' => $transaksi->id,
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]);

                        // Update to pending with error message for manual review
                        $transaksi->update([
                            'status_verifikasi' => 'pending',
                            'catatan_verifikasi' => sprintf(
                                "Verifikasi OCR berhasil, namun auto-entry Kas gagal:\n%s\n\nMemerlukan input manual ke Kas.\n\nDetail OCR:\nNominal: Rp%s\nRekening: %s\nWaktu: %s\nReferensi: %s",
                                $e->getMessage(),
                                number_format($ocrData['nominal'] ?? 0, 0, ',', '.'),
                                $ocrData['rekening'] ?? 'N/A',
                                $ocrData['waktu'] ?? 'N/A',
                                $ocrData['referensi'] ?? 'N/A'
                            ),
                        ]);

                        // Don't throw - job should complete successfully
                        // Admin will see pending status and catatan for manual Kas entry
                        return;
                    }
                }
            });

            // ============================================
            // PERFORMANCE METRICS
            // ============================================
            $endToEndTime = microtime(true) - $jobStartTime;

            Log::info('VerifikasiTransferOcrJob completed', [
                'transaksi_id' => $this->transaksiId,
                'final_status' => $validationResult['status'],
                'performance' => [
                    'ocr_time' => round($ocrProcessingTime, 3),
                    'parse_time' => round($parseTime, 3),
                    'forensics_time' => round($forensicsTime, 3),
                    'validation_time' => round($validationTime, 3),
                    'end_to_end_time' => round($endToEndTime, 3),
                ],
            ]);

            // TODO: Benchmark assertion setelah Tesseract tersedia
            // Target: end_to_end_time < 3 seconds
            if ($endToEndTime > 3) {
                Log::warning('Performance target not met', [
                    'transaksi_id' => $this->transaksiId,
                    'end_to_end_time' => $endToEndTime,
                    'target' => 3,
                ]);
            }

        } catch (\Exception $e) {
            Log::error('VerifikasiTransferOcrJob failed', [
                'transaksi_id' => $this->transaksiId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Update transaksi to require manual review
            try {
                $transaksi = TransaksiTransfer::find($this->transaksiId);
                if ($transaksi) {
                    $this->failWithError(
                        $transaksi,
                        'Verifikasi otomatis gagal (system error): ' . $e->getMessage()
                    );
                }
            } catch (\Exception $updateError) {
                Log::error('Failed to update transaksi after job failure', [
                    'transaksi_id' => $this->transaksiId,
                    'error' => $updateError->getMessage(),
                ]);
            }

            // Don't rethrow - job should not retry for OCR failures
        }
    }

    /**
     * Handle job failure dengan update transaksi status
     */
    private function failWithError(TransaksiTransfer $transaksi, string $errorMessage): void
    {
        $transaksi->update([
            'status_verifikasi' => 'pending',
            'catatan_verifikasi' => "Memerlukan review manual:\n" . $errorMessage,
        ]);

        Log::warning('Transaksi requires manual review', [
            'transaksi_id' => $transaksi->id,
            'reason' => $errorMessage,
        ]);
    }

    /**
     * Handle a job failure (called by Laravel if job fails)
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('VerifikasiTransferOcrJob permanently failed', [
            'transaksi_id' => $this->transaksiId,
            'error' => $exception->getMessage(),
        ]);

        try {
            $transaksi = TransaksiTransfer::find($this->transaksiId);
            if ($transaksi && $transaksi->status_verifikasi === 'pending') {
                $this->failWithError(
                    $transaksi,
                    'Verifikasi otomatis gagal permanen. Silakan lakukan review manual.'
                );
            }
        } catch (\Exception $e) {
            // Silently fail - already logged
        }
    }
}
