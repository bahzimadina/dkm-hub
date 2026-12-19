<?php

namespace App\Services;

use App\Models\TransaksiTransfer;
use Carbon\Carbon;

/**
 * Verifikasi bukti transfer — SATU jalur (bot WhatsApp / AI, FR-ZKT-04).
 * Tidak lagi memakai OCR lokal/Tesseract: data struk dibaca AI bot lalu
 * endpoint verify-payment memanggil verifikasiOtomatis() di bawah ini.
 */
class VerifikasiTransferService
{
    public function __construct(?KasService $kasService = null)
    {
        // Dipertahankan agar pemanggil lama tetap kompatibel; verifikasiOtomatis
        // tidak memakai kasService (auto-entry kas dilakukan oleh pemanggil).
    }

    /**
     * FR-ZKT-04: Verifikasi Otomatis dengan 5 Parameter Validasi
     *
     * 5 Parameter Validasi:
     * 1. Nominal FINAL (nominal dasar + kode unik) harus match dengan struk
     * 2. Rekening tujuan harus match dengan rekening DKM yang digunakan
     * 3. Waktu transaksi bank tidak boleh lebih awal dari created_at pengajuan
     * 4. Nomor referensi bank harus unique (tidak duplikat ANY status)
     * 5. Visual manipulation check (keputusan AI bot; screenshot normal bukan fraud)
     *
     * @param TransaksiTransfer $transaksi
     * @param array $ocrData Data terbaca struk: [nominal, rekening, waktu, referensi]
     * @param array $forensicsData Hasil cek keaslian: [decision, anomaly_score, details]
     * @return array [status: string, catatan: string]
     */
    public function verifikasiOtomatis(TransaksiTransfer $transaksi, array $ocrData, array $forensicsData): array
    {
        $errors = [];
        $warnings = [];

        // ============================================
        // VALIDASI 1: NOMINAL — harus PERSIS nominal pengajuan (pas).
        // Tidak ada lagi skema "nominal + kode unik" yang dilebihkan.
        // ============================================
        $nominalFinal = (float) $transaksi->nominal;
        $ocrNominal = $ocrData['nominal'] ?? null;

        if ($ocrNominal === null) {
            $errors[] = 'Nominal tidak dapat dibaca dari bukti transfer';
        } elseif (abs($ocrNominal - $nominalFinal) > 1) { // Tolerance 1 rupiah
            $errors[] = sprintf(
                'Nominal tidak cocok. Expected: Rp%s (nominal pengajuan), Bukti: Rp%s',
                number_format($nominalFinal, 0, ',', '.'),
                number_format($ocrNominal, 0, ',', '.')
            );
        }

        // ============================================
        // VALIDASI 2: REKENING TUJUAN
        // ============================================
        $ocrRekening = $ocrData['rekening'] ?? null;

        if ($ocrRekening === null) {
            $errors[] = 'Nomor rekening tidak dapat dibaca dari bukti transfer';
        } else {
            preg_match('/(\d{10,16})/', $transaksi->rekening_tujuan, $matches);
            $expectedRekening = $matches[1] ?? null;

            if ($expectedRekening && $ocrRekening !== $expectedRekening) {
                $errors[] = sprintf(
                    'Rekening tujuan tidak cocok. Expected: %s, Bukti: %s',
                    $expectedRekening,
                    $ocrRekening
                );
            }
        }

        // ============================================
        // VALIDASI 3: WAKTU TRANSAKSI
        // ============================================
        $ocrWaktu = $ocrData['waktu'] ?? null;

        if ($ocrWaktu === null) {
            $warnings[] = 'Waktu transaksi tidak dapat dibaca dari bukti transfer';
        } else {
            try {
                $waktuTransaksi = null;
                $formats = ['d/m/Y H:i:s', 'Y-m-d H:i:s', 'd-m-Y H:i:s', 'd/m/Y H:i', 'Y-m-d H:i', 'd-m-Y H:i'];
                $transferTimezone = config('services.transfer.timezone', 'Asia/Jakarta');

                foreach ($formats as $format) {
                    try {
                        $parsed = Carbon::createFromFormat($format, $ocrWaktu, $transferTimezone);
                        if ($parsed && $parsed->year > 2000) {
                            $waktuTransaksi = $parsed;
                            break;
                        }
                    } catch (\Exception $e) {
                        continue;
                    }
                }

                if (!$waktuTransaksi) {
                    throw new \Exception('Cannot parse date format');
                }

                $waktuTransaksiUTC = $waktuTransaksi->copy()->utc();

                if ($transaksi->created_at instanceof \Carbon\Carbon) {
                    $waktuPengajuanUTC = $transaksi->created_at->copy()->utc();
                } else {
                    $waktuPengajuanUTC = Carbon::parse($transaksi->created_at, 'UTC');
                }

                if ($waktuTransaksiUTC->startOfSecond()->lt($waktuPengajuanUTC->startOfSecond())) {
                    $errors[] = sprintf(
                        'Waktu transaksi (%s) lebih awal dari waktu pengajuan (%s)',
                        $waktuTransaksi->format('d/m/Y H:i:s'),
                        $waktuPengajuanUTC->timezone($transferTimezone)->format('d/m/Y H:i:s')
                    );
                }

                if ($waktuTransaksiUTC->gt(now()->addDays(7))) {
                    $warnings[] = 'Waktu transaksi di masa depan, perlu review';
                }
            } catch (\Exception $e) {
                $warnings[] = 'Format waktu transaksi tidak valid: ' . $ocrWaktu;
            }
        }

        // ============================================
        // VALIDASI 4: NOMOR REFERENSI (UNIQUE ANY STATUS)
        // ============================================
        $ocrReferensi = $ocrData['referensi'] ?? null;

        if ($ocrReferensi === null) {
            $errors[] = 'Nomor referensi tidak dapat dibaca dari bukti transfer';
        } else {
            $duplicate = TransaksiTransfer::where('nomor_referensi', $ocrReferensi)
                ->where('id', '!=', $transaksi->id)
                ->first();

            if ($duplicate) {
                $errors[] = sprintf(
                    'Nomor referensi %s sudah pernah digunakan (ID: %d, Status: %s, Tanggal: %s)',
                    $ocrReferensi,
                    $duplicate->id,
                    $duplicate->status_verifikasi,
                    Carbon::parse($duplicate->created_at)->format('d/m/Y H:i')
                );
            }
        }

        // ============================================
        // VALIDASI 5: VISUAL MANIPULATION CHECK (AI bot)
        // ============================================
        $forensicsDecision = $forensicsData['decision'] ?? 'warning';
        $anomalyScore = $forensicsData['anomaly_score'] ?? 0;

        if ($forensicsDecision === 'strong_manipulation') {
            $errors[] = sprintf(
                'Indikasi manipulasi visual terdeteksi (score: %.2f). Detail: %s',
                $anomalyScore,
                json_encode($forensicsData['anomaly_details'] ?? [])
            );
        } elseif ($forensicsDecision === 'warning') {
            $warnings[] = sprintf(
                'Anomali visual terdeteksi (score: %.2f), memerlukan review manual. Detail: %s',
                $anomalyScore,
                json_encode($forensicsData['anomaly_details'] ?? [])
            );
        }

        // ============================================
        // DECISION LOGIC
        // ============================================

        if (!empty($errors)) {
            return [
                'status' => 'ditolak',
                'catatan' => "Verifikasi otomatis ditolak:\n" . implode("\n", $errors) .
                             (!empty($warnings) ? "\n\nPeringatan:\n" . implode("\n", $warnings) : ''),
                'should_auto_entry' => false,
            ];
        }

        if (!empty($warnings)) {
            return [
                'status' => 'pending',
                'catatan' => "Memerlukan review manual:\n" . implode("\n", $warnings),
                'should_auto_entry' => false,
            ];
        }

        return [
            'status' => 'terverifikasi',
            'catatan' => sprintf(
                "Verifikasi otomatis berhasil.\nNominal: Rp%s\nRekening: %s\nWaktu: %s\nReferensi: %s",
                number_format($nominalFinal, 0, ',', '.'),
                $ocrRekening ?? 'N/A',
                $ocrWaktu ?? 'N/A',
                $ocrReferensi ?? 'N/A'
            ),
            'should_auto_entry' => true,
        ];
    }
}
