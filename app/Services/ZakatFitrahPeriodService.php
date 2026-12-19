<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\Carbon;

/**
 * FR-ZKT-07 #86: Zakat Fitrah Period Validation Service
 *
 * Service untuk validasi periode aktif Zakat Fitrah berdasarkan setting database.
 *
 * LOGIC PERIODE (INCLUSIVE):
 * - tanggal_mulai <= hari_ini <= tanggal_selesai
 * - Tanggal mulai DAN selesai sama-sama termasuk dalam periode aktif
 * - Tanggal selesai aktif sampai akhir hari (23:59:59)
 *
 * CONTOH:
 * Mulai: 01/09/2026, Selesai: 08/09/2026
 * - 31/08/2026 → NONAKTIF
 * - 01/09/2026 00:00 → AKTIF
 * - 08/09/2026 23:59 → AKTIF
 * - 09/09/2026 00:00 → NONAKTIF
 */
class ZakatFitrahPeriodService
{
    /**
     * Check apakah periode Zakat Fitrah sedang aktif
     *
     * @return bool
     */
    public function isActive(): bool
    {
        $periodeMulai = Setting::get('zakat_fitrah_periode_mulai');
        $periodeSelesai = Setting::get('zakat_fitrah_periode_selesai');

        // Jika salah satu setting kosong/tidak ada, periode INACTIVE
        if (empty($periodeMulai) || empty($periodeSelesai)) {
            return false;
        }

        try {
            // Parse dengan startOfDay untuk tanggal mulai (00:00:00)
            // Parse dengan endOfDay untuk tanggal selesai (23:59:59)
            $mulai = Carbon::parse($periodeMulai)->startOfDay();
            $selesai = Carbon::parse($periodeSelesai)->endOfDay();
            $now = Carbon::now();

            // Validasi: periode selesai harus >= mulai
            if ($selesai->lt($mulai)) {
                return false;
            }

            // Check inclusive: mulai <= now <= selesai
            // Parameter ketiga true = inclusive boundaries
            return $now->between($mulai, $selesai, true);
        } catch (\Exception $e) {
            // Jika parsing gagal, anggap INACTIVE
            return false;
        }
    }

    /**
     * Get detail periode Zakat Fitrah dengan status dan info lengkap
     *
     * @return array{
     *     active: bool,
     *     periode_mulai: ?string,
     *     periode_selesai: ?string,
     *     periode_mulai_formatted: ?string,
     *     periode_selesai_formatted: ?string,
     *     days_remaining: ?int,
     *     status_label: string,
     *     message: string
     * }
     */
    public function getPeriodInfo(): array
    {
        $periodeMulai = Setting::get('zakat_fitrah_periode_mulai');
        $periodeSelesai = Setting::get('zakat_fitrah_periode_selesai');

        if (empty($periodeMulai) || empty($periodeSelesai)) {
            return [
                'active' => false,
                'periode_mulai' => null,
                'periode_selesai' => null,
                'periode_mulai_formatted' => null,
                'periode_selesai_formatted' => null,
                'days_remaining' => null,
                'status_label' => 'NONAKTIF',
                'message' => 'Periode Zakat Fitrah belum dikonfigurasi'
            ];
        }

        try {
            $mulai = Carbon::parse($periodeMulai)->startOfDay();
            $selesai = Carbon::parse($periodeSelesai)->endOfDay();
            $now = Carbon::now();

            // Validasi: selesai harus >= mulai
            if ($selesai->lt($mulai)) {
                return [
                    'active' => false,
                    'periode_mulai' => $periodeMulai,
                    'periode_selesai' => $periodeSelesai,
                    'periode_mulai_formatted' => $mulai->format('d/m/Y'),
                    'periode_selesai_formatted' => $selesai->format('d/m/Y'),
                    'days_remaining' => null,
                    'status_label' => 'ERROR',
                    'message' => 'Error: Tanggal selesai lebih awal dari tanggal mulai'
                ];
            }

            $active = $this->isActive();

            if ($now->lt($mulai)) {
                $daysUntilStart = $now->diffInDays($mulai);
                $message = "Periode Zakat Fitrah akan dimulai dalam {$daysUntilStart} hari";
                $statusLabel = 'BELUM AKTIF';
            } elseif ($now->gt($selesai)) {
                $message = "Periode Zakat Fitrah telah berakhir";
                $statusLabel = 'BERAKHIR';
            } else {
                $daysRemaining = $now->diffInDays($selesai->startOfDay());
                if ($daysRemaining === 0) {
                    $message = "Hari terakhir periode Zakat Fitrah";
                } else {
                    $message = "Periode Zakat Fitrah aktif ({$daysRemaining} hari lagi)";
                }
                $statusLabel = 'AKTIF';
            }

            return [
                'active' => $active,
                'periode_mulai' => $periodeMulai,
                'periode_selesai' => $periodeSelesai,
                'periode_mulai_formatted' => $mulai->format('d/m/Y'),
                'periode_selesai_formatted' => $selesai->format('d/m/Y'),
                'days_remaining' => $active ? $now->diffInDays($selesai->startOfDay()) : null,
                'status_label' => $statusLabel,
                'message' => $message
            ];
        } catch (\Exception $e) {
            return [
                'active' => false,
                'periode_mulai' => null,
                'periode_selesai' => null,
                'periode_mulai_formatted' => null,
                'periode_selesai_formatted' => null,
                'days_remaining' => null,
                'status_label' => 'ERROR',
                'message' => 'Error: Format tanggal periode tidak valid'
            ];
        }
    }

    /**
     * Validate periode setting values
     *
     * @param string $periodeMulai Format: YYYY-MM-DD atau DD/MM/YYYY
     * @param string $periodeSelesai Format: YYYY-MM-DD atau DD/MM/YYYY
     * @return array{valid: bool, errors: array}
     */
    public function validatePeriodeSetting(string $periodeMulai, string $periodeSelesai): array
    {
        $errors = [];

        if (empty($periodeMulai) || empty($periodeSelesai)) {
            $errors[] = 'Kedua tanggal periode harus diisi';
            return [
                'valid' => false,
                'errors' => $errors
            ];
        }

        try {
            $mulai = Carbon::parse($periodeMulai)->startOfDay();
            $selesai = Carbon::parse($periodeSelesai)->endOfDay();

            // Tanggal selesai harus >= tanggal mulai (boleh sama)
            if ($selesai->lt($mulai)) {
                $errors[] = 'Tanggal selesai harus sama dengan atau setelah tanggal mulai';
            }
        } catch (\Exception $e) {
            $errors[] = 'Format tanggal tidak valid. Gunakan format DD/MM/YYYY atau YYYY-MM-DD';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Convert DD/MM/YYYY to YYYY-MM-DD for database storage
     *
     * @param string $date Format: DD/MM/YYYY
     * @return string|null Format: YYYY-MM-DD atau null jika invalid
     */
    public function convertToDbFormat(string $date): ?string
    {
        try {
            // Support both DD/MM/YYYY and YYYY-MM-DD
            if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $date)) {
                // DD/MM/YYYY - validate and convert
                $parsed = Carbon::createFromFormat('d/m/Y', $date);
                // Double-check format to prevent invalid dates like 32/13/2026
                if (!$parsed || $parsed->format('d/m/Y') !== $date) {
                    return null;
                }
                return $parsed->format('Y-m-d');
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                // YYYY-MM-DD - validate before passthrough
                $parsed = Carbon::parse($date);
                if (!$parsed || $parsed->format('Y-m-d') !== $date) {
                    return null;
                }
                return $date;
            }
            return null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Convert YYYY-MM-DD to DD/MM/YYYY for UI display
     *
     * @param string|null $date Format: YYYY-MM-DD
     * @return string|null Format: DD/MM/YYYY atau null jika invalid
     */
    public function convertToDisplayFormat(?string $date): ?string
    {
        if (empty($date)) {
            return null;
        }

        try {
            return Carbon::parse($date)->format('d/m/Y');
        } catch (\Exception $e) {
            return null;
        }
    }
}
