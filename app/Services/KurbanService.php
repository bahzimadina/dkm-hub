<?php

namespace App\Services;

use App\Models\Kurban;
use App\Models\Mustahik;
use App\Models\Jemaah;
use App\Models\Event;
use Carbon\Carbon;

class KurbanService
{
    protected SettingsService $settings;

    public function __construct(SettingsService $settings)
    {
        $this->settings = $settings;
    }

    /**
     * FR-KRB-03: Math Engine Kalkulasi Daging Kurban
     *
     * Aturan:
     * - Sapi patungan = 1 bagian/orang
     * - Sapi utuh = jumlah bagian sesuai setting alokasi sapi
     * - Kambing = jumlah orang sesuai setting alokasi kambing
     * - Hak pekurban mengikuti opsi daging:
     *   - sepertiga
     *   - paha
     *   - diserahkan
     */
    public function hitungKalkulasiDaging()
    {
        $daftarKurban = Kurban::all();
        $daftarMustahik = Mustahik::where('status', 'terverifikasi')->get();

        // Penerima juga mencakup JAMA'AH MUKIM (sejak 2026-09-22) → jatah per jiwa
        // dihitung dari seluruh penerima, bukan hanya mustahik.
        $daftarMukim = Jemaah::where('status_mukim', 'mukim')->get();

        // =========================================================
        // 1. AMBIL SETTING DARI DATABASE
        // =========================================================

        // Default sapi = 7 orang
        $alokasiSapi = (int) $this->settings->get(
            'kurban.alokasi.sapi',
            7
        );

        // Default kambing = 1 orang
        $alokasiKambing = (int) $this->settings->get(
            'kurban.alokasi.kambing',
            1
        );

        // Pastikan minimal 1
        $alokasiSapi = max(1, $alokasiSapi);
        $alokasiKambing = max(1, $alokasiKambing);

        // =========================================================
        // 2. AMBIL ESTIMASI BERAT DARI DATABASE
        // =========================================================

        $estimasiKambingBiasa = (float) $this->settings->get(
            'kurban.estimasi.kambing_biasa',
            10.0
        );

        $estimasiKambingPremium = (float) $this->settings->get(
            'kurban.estimasi.kambing_premium',
            14.0
        );

        // Ini dianggap sebagai estimasi daging untuk 1 bagian sapi
        $estimasiSapiPatungan = (float) $this->settings->get(
            'kurban.estimasi.sapi_patungan',
            17.5
        );

        // Tetap dibaca sebagai fallback
        $estimasiSapiPerorangan = (float) $this->settings->get(
            'kurban.estimasi.sapi_perorangan',
            122.5
        );

        // =========================================================
        // 3. SETTING HAK PEKURBAN
        // =========================================================

        $persenSepertiga = (float) $this->settings->get(
            'kurban.hak.sepertiga_persen',
            $this->settings->get('kurban.sepertiga_persen', 33.33)
        );

        $maksimalPaha = (float) $this->settings->get(
            'kurban.hak.paha_cap_kg',
            $this->settings->get('kurban.paha_cap_kg', 3.0)
        );

        // =========================================================
        // 4. VARIABEL TOTAL
        // =========================================================

        $totalDagingKarkas = 0;
        $totalHakPekurban = 0;

        // =========================================================
        // 5. HITUNG SETIAP DATA KURBAN
        // =========================================================

        foreach ($daftarKurban as $kurban) {

            $estimasiDaging = 0;
            $hakPekurban = 0;

            // -----------------------------------------------------
            // KAMBING
            // -----------------------------------------------------

            if ($kurban->jenis_hewan === 'kambing') {

                if ($kurban->tipe_paket === 'premium') {

                    $estimasiDaging = $estimasiKambingPremium;

                } else {

                    $estimasiDaging = $estimasiKambingBiasa;
                }

                /*
                 * Kambing pada setting normal:
                 *
                 * 1 kambing = 1 orang
                 *
                 * Jadi alokasi kambing tidak mengalikan berat.
                 *
                 * Contoh:
                 * estimasi kambing = 10 kg
                 * alokasi = 1 orang
                 *
                 * total = 10 kg
                 */

            }

            // -----------------------------------------------------
            // SAPI
            // -----------------------------------------------------

            elseif ($kurban->jenis_hewan === 'sapi') {

                if ($kurban->tipe_paket === 'patungan') {

                    /*
                     * Sapi patungan = 1 bagian/orang.
                     *
                     * Contoh:
                     * 1 bagian = 17.5 kg
                     */

                    $estimasiDaging = $estimasiSapiPatungan;

                } else {

                    /*
                     * Sapi utuh mengikuti jumlah alokasi orang
                     * yang diatur di Settings.
                     *
                     * Contoh setting:
                     *
                     * alokasi sapi = 7
                     * 1 bagian = 17.5 kg
                     *
                     * 17.5 × 7 = 122.5 kg
                     *
                     * Jika diubah menjadi 6:
                     *
                     * 17.5 × 6 = 105 kg
                     */

                    $estimasiDaging =
                        $estimasiSapiPatungan * $alokasiSapi;

                    /*
                     * Kalau nilai estimasi sapi patungan tidak tersedia
                     * atau 0, gunakan nilai estimasi sapi perorangan
                     * sebagai fallback.
                     */

                    if ($estimasiSapiPatungan <= 0) {
                        $estimasiDaging = $estimasiSapiPerorangan;
                    }
                }
            }

            // =====================================================
            // 6. HITUNG HAK PEKURBAN
            // =====================================================

            // Override PER EKOR (kolom kurban) bila diisi, kalau tidak pakai setelan global.
            $persenKurban = $kurban->hak_persen !== null ? (float) $kurban->hak_persen : $persenSepertiga;
            $pahaKurban   = $kurban->hak_paha_cap_kg !== null ? (float) $kurban->hak_paha_cap_kg : $maksimalPaha;

            if ($kurban->opsi_daging === 'sepertiga') {

                $hakPekurban =
                    $estimasiDaging * ($persenKurban / 100);

            } elseif ($kurban->opsi_daging === 'paha') {

                $hakPekurban = min(
                    $pahaKurban,
                    $estimasiDaging
                );

            } else {

                // Opsi diserahkan = seluruh hak diberikan
                // untuk distribusi mustahik
                $hakPekurban = 0;
            }

            // =====================================================
            // 7. TAMBAHKAN KE TOTAL
            // =====================================================

            $totalDagingKarkas += $estimasiDaging;
            $totalHakPekurban += $hakPekurban;
        }

        // =========================================================
        // 8. HITUNG DAGING UNTUK MUSTAHIK
        // =========================================================

        $totalDagingMustahik = max(
            0,
            $totalDagingKarkas - $totalHakPekurban
        );

        // =========================================================
        // 9. HITUNG TOTAL TANGGUNGAN PENERIMA (mustahik + jemaah mukim)
        // =========================================================

        $totalTanggunganMustahik =
            (int) $daftarMustahik->sum('tanggungan');

        // Tanggungan mukim hasil migrasi sering NULL → hitung minimal 1 jiwa/KK.
        $totalJiwaMukim = (int) $daftarMukim->sum(fn ($jemaah) => (int) ($jemaah->tanggungan ?: 1));

        $totalJiwaPenerima = $totalTanggunganMustahik + $totalJiwaMukim;

        // =========================================================
        // 10. HITUNG JATAH PER JIWA
        // =========================================================

        $jatahPerPoinGram = $totalJiwaPenerima > 0
            ? ($totalDagingMustahik / $totalJiwaPenerima) * 1000
            : 0;

        // Override jatah per jiwa PER EKOR (kalau diisi di halaman kurban).
        $jatahManualPerKurban = $daftarKurban
            ->filter(fn ($kurban) => (int) $kurban->jatah_per_jiwa_gram > 0)
            ->mapWithKeys(fn ($kurban) => [$kurban->id => (int) $kurban->jatah_per_jiwa_gram])
            ->all();

        // =========================================================
        // 11. RETURN HASIL
        // =========================================================

        return [

            // Jumlah hewan
            'total_hewan' => $daftarKurban->count(),

            // Total daging sebelum dikurangi hak pekurban
            'total_daging_karkas_kg' => round(
                $totalDagingKarkas,
                2
            ),

            // Total daging yang menjadi hak pekurban
            'total_hak_pekurban_kg' => round(
                $totalHakPekurban,
                2
            ),

            // Daging yang tersedia untuk mustahik
            'total_daging_mustahik_kg' => round(
                $totalDagingMustahik,
                2
            ),

            // Total jiwa tanggungan (mustahik)
            'total_mustahik_jiwa' =>
                $totalTanggunganMustahik,

            // Penerima lain: jemaah mukim (2026-09-22) + total keseluruhan
            'total_mustahik_kk' => $daftarMustahik->count(),
            'total_jemaah_kk' => $daftarMukim->count(),
            'total_jemaah_jiwa' => $totalJiwaMukim,
            'total_penerima_kk' => $daftarMustahik->count() + $daftarMukim->count(),
            'total_penerima_jiwa' => $totalJiwaPenerima,

            // Jatah daging per jiwa
            'jatah_per_poin_gram' => round(
                $jatahPerPoinGram,
                0
            ),

            // Override jatah per jiwa per ekor kurban: [kurban_id => gram]
            'jatah_manual_per_kurban' => $jatahManualPerKurban,

            // Tambahan informasi setting
            // supaya mudah dicek di frontend/debug
            'alokasi_sapi' => $alokasiSapi,
            'alokasi_kambing' => $alokasiKambing,
        ];
    }

    /**
     * Cek apakah pendaftaran kurban sedang aktif dan terbuka untuk umum.
     * Menguji visibilitas modul kurban serta status dan rentang tanggal periode kurban.
     */
    public function isRegistrationAvailable(): bool
    {
        try {
            $visibility = app(\App\Services\AgendaSettingsService::class)->pageVisibility();
            if (!($visibility['kurban'] ?? true)) {
                return false;
            }
        } catch (\Throwable $e) {
            // Lanjutkan jika service belum tersedia
        }

        try {
            $now = now();
            $mulaiSetting = $this->settings->get('kurban.periode_mulai');
            $selesaiSetting = $this->settings->get('kurban.periode_selesai');

            $periodeKurban = Event::whereRaw('LOWER(jenis) = ?', ['kurban'])
                ->orWhereRaw('LOWER(nama) LIKE ?', ['%kurban%'])
                ->first();

            if ($mulaiSetting && $selesaiSetting) {
                $mulai = Carbon::parse($mulaiSetting)->startOfDay();
                $selesai = Carbon::parse($selesaiSetting)->endOfDay();
            } elseif ($periodeKurban && $periodeKurban->tanggal_mulai && $periodeKurban->tanggal_selesai) {
                $mulai = Carbon::parse($periodeKurban->tanggal_mulai)->startOfDay();
                $selesai = Carbon::parse($periodeKurban->tanggal_selesai)->endOfDay();
            } else {
                $mulai = null;
                $selesai = null;
            }

            $statusAktif = !$periodeKurban || $periodeKurban->status === 'aktif';

            if ($statusAktif && $mulai && $selesai) {
                return $now->betweenIncluded($mulai, $selesai);
            }

            if ($periodeKurban && $periodeKurban->status === 'aktif' && !$mulaiSetting) {
                return true;
            }

            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
