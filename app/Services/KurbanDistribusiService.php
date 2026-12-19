<?php

namespace App\Services;

use App\Models\Kurban;
use App\Models\KurbanKupon;
use App\Models\Mustahik;
use App\Models\Jemaah;
use App\Models\DistribusiDaging;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KurbanDistribusiService
{
    /**
     * Generate & distribusikan kupon kurban.
     *
     * Penerima bisa dari MUSTAHIK, JEMAAH MUKIM, atau keduanya:
     *  - `mustahik_ids` / `jemaah_ids`  → pilih penerima tertentu
     *  - `sumber_penerima` = mustahik|jemaah|semua (default: mustahik)
     * Tanpa parameter penerima, perilaku lama dipertahankan (semua mustahik
     * berstatus terverifikasi).
     */
    public function distributeCoupons(array $data): array
    {
        $masaBerlakuHari = (int) ($data['masa_berlaku_hari'] ?? 7);
        if ($masaBerlakuHari < 1) {
            $masaBerlakuHari = 7;
        }

        $expiredAt = isset($data['expired_at'])
            ? Carbon::parse($data['expired_at'])
            : Carbon::now()->addDays($masaBerlakuHari);

        // 1. Simpan atau ambil Kurban
        $kurban = null;
        if (!empty($data['kurban_id'])) {
            $kurban = Kurban::find($data['kurban_id']);
        } elseif (!empty($data['kurban_data'])) {
            $kurbanData = $data['kurban_data'];
            $trackingCode = 'KRB-' . date('Y') . '-' . strtoupper(Str::random(6));
            $kurban = Kurban::create([
                'tracking_code' => $trackingCode,
                'jenis_hewan' => $kurbanData['jenis_hewan'] ?? 'kambing',
                'tipe_paket' => $kurbanData['tipe_paket'] ?? 'standar',
                'nominal' => $kurbanData['nominal'] ?? 0,
                'atas_nama' => $kurbanData['atas_nama'] ?? 'Hamba Allah',
                'opsi_daging' => $kurbanData['opsi_daging'] ?? 'diserahkan',
                'status' => 'pendaftaran',
                'waktu_pendaftaran' => Carbon::now(),
                'berat_bersih' => $kurbanData['berat_bersih'] ?? null,
                'created_by' => $data['user_id'] ?? 1,
            ]);
        }

        // 2. Susun daftar PENERIMA (mustahik dan/atau jemaah mukim)
        $daftarPenerima = $this->susunDaftarPenerima($data);

        if (empty($daftarPenerima)) {
            return $this->responsWarning('Tidak ada penerima (mustahik / jemaah mukim) yang ditemukan.', $kurban, 0);
        }

        $beratBersihInput = (float) ($kurban?->berat_bersih ?? 0);
        $jumlahPenerima = count($daftarPenerima);

        if ($beratBersihInput <= 0) {
            return $this->responsWarning('Berat bersih daging kurban belum diisi.', $kurban, $jumlahPenerima);
        }

        if ($jumlahPenerima <= 0) {
            return $this->responsWarning('Jumlah penerima tidak valid.', $kurban, 0);
        }

        // Jika berat_bersih diisi dalam KG (misal: 100), konversi ke Gram (x 1000). 
        // Jika sudah diisi ribuan (misal: 100000 gram), gunakan langsung.
        $totalBeratGram = $beratBersihInput > 1000 ? $beratBersihInput : ($beratBersihInput * 1000);
        $jatahPerPenerimaGram = (int) round($totalBeratGram / $jumlahPenerima);

        // Override "jatah per JIWA" milik kurban ini (diisi di halaman kurban, 2026-09-23).
        // Kalau ada: jatah kupon = nilai ini × jumlah tanggungan penerima (min 1 jiwa).
        $jatahPerJiwa = (int) ($kurban?->jatah_per_jiwa_gram ?? 0);
        $modeJatah = $jatahPerJiwa > 0 ? 'per_jiwa' : 'rata';

        $kuponList = [];
        $whatsappBroadcast = [];

        // 3. Buat 1 kupon unik per penerima dengan Database Transaction
        foreach ($daftarPenerima as $penerima) {
            $kupon = DB::transaction(function () use ($penerima, $kurban, $expiredAt, $data, $jatahPerPenerimaGram, $modeJatah, $jatahPerJiwa) {
                // Jatah kupon ini: mode per-jiwa (override) atau dibagi rata.
                $jatahKupon = $modeJatah === 'per_jiwa'
                    ? $jatahPerJiwa * max(1, (int) $penerima['tanggungan'])
                    : $jatahPerPenerimaGram;

                $existingKupon = $this->kuponAktifPenerima($penerima);

                if ($existingKupon && empty($data['force_regenerate'])) {
                    if ($kurban && (empty($existingKupon->kurban_id) || $existingKupon->kurban_id !== $kurban->id)) {
                        $existingKupon->update([
                            'kurban_id' => $kurban->id,
                            'berat_daging_gram' => $jatahKupon,
                        ]);
                    }
                    return $existingKupon;
                }

                $maxRetries = 5;
                for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
                    try {
                        $uniqueCode = $penerima['prefix'] . '-' . date('Y') . '-' . str_pad($penerima['id'], 4, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(6));

                        return KurbanKupon::create([
                            'kurban_id' => $kurban?->id,
                            'mustahik_id' => $penerima['tipe'] === 'mustahik' ? $penerima['id'] : null,
                            'jemaah_id' => $penerima['tipe'] === 'jemaah' ? $penerima['id'] : null,
                            'berat_daging_gram' => $jatahKupon,
                            'code' => $uniqueCode,
                            'expired_at' => $expiredAt,
                            'status' => 'aktif',
                            'sent_at' => Carbon::now(),
                        ]);
                    } catch (QueryException $e) {
                        if ($attempt === $maxRetries) {
                            throw $e;
                        }
                    }
                }
            });

            $waMessage = $this->formatWhatsAppPenerima($penerima, $kupon, $kurban);

            $kuponList[] = [
                'id' => $kupon->id,
                'code' => $kupon->code,
                'tipe_penerima' => $penerima['tipe'],
                'penerima_id' => $penerima['id'],
                'mustahik_id' => $penerima['tipe'] === 'mustahik' ? $penerima['id'] : null,
                'jemaah_id' => $penerima['tipe'] === 'jemaah' ? $penerima['id'] : null,
                'berat_daging_gram' => (float) $kupon->berat_daging_gram,
                'nama' => $penerima['nama'],
                'kontak' => $penerima['kontak'],
                'status' => $kupon->status,
                'expired_at' => $kupon->expired_at?->toIso8601String(),
                'is_expired' => $kupon->isExpired(),
            ];

            $whatsappBroadcast[] = [
                'tipe_penerima' => $penerima['tipe'],
                'penerima_id' => $penerima['id'],
                'mustahik_id' => $penerima['tipe'] === 'mustahik' ? $penerima['id'] : null,
                'jemaah_id' => $penerima['tipe'] === 'jemaah' ? $penerima['id'] : null,
                'nama' => $penerima['nama'],
                'kontak' => $penerima['kontak'],
                'kupon_code' => $kupon->code,
                'expired_at' => $kupon->expired_at?->translatedFormat('d F Y H:i'),
                'wa_reply' => $waMessage,
            ];
        }

        $jumlahMustahik = collect($daftarPenerima)->where('tipe', 'mustahik')->count();
        $jumlahJemaah = collect($daftarPenerima)->where('tipe', 'jemaah')->count();

        return [
            'status' => 'success',
            'message' => 'Kupon kurban berhasil digenerate untuk ' . count($kuponList) . ' penerima'
                . ' (' . $jumlahMustahik . ' mustahik + ' . $jumlahJemaah . ' jemaah mukim).',
            'kurban' => $kurban,
            'total_penerima' => count($kuponList),
            'total_mustahik' => $jumlahMustahik,
            'total_jemaah' => $jumlahJemaah,
            'jatah_per_penerima_gram' => $jatahPerPenerimaGram,
            'mode_jatah' => $modeJatah,
            'jatah_per_jiwa_gram' => $jatahPerJiwa > 0 ? $jatahPerJiwa : null,
            'total_kupon' => count($kuponList),
            'expired_at' => $expiredAt->toIso8601String(),
            'kupon_list' => $kuponList,
            'whatsapp_broadcast' => $whatsappBroadcast,
        ];
    }

    /**
     * Susun daftar penerima kupon dari mustahik dan/atau jemaah mukim.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function susunDaftarPenerima(array $data): array
    {
        $sumber = $data['sumber_penerima'] ?? null;

        if (!in_array($sumber, ['mustahik', 'jemaah', 'semua'], true)) {
            $adaMustahik = !empty($data['mustahik_ids']) && is_array($data['mustahik_ids']);
            $adaJemaah = !empty($data['jemaah_ids']) && is_array($data['jemaah_ids']);

            $sumber = match (true) {
                $adaMustahik && $adaJemaah => 'semua',
                $adaJemaah                 => 'jemaah',
                default                    => 'mustahik',
            };
        }

        $hasil = [];

        if (in_array($sumber, ['mustahik', 'semua'], true)) {
            $query = Mustahik::query();

            if (!empty($data['mustahik_ids']) && is_array($data['mustahik_ids'])) {
                $query->whereIn('id', $data['mustahik_ids']);
            } else {
                $query->where('status', 'terverifikasi');
            }

            foreach ($query->get() as $mustahik) {
                $hasil[] = [
                    'tipe'       => 'mustahik',
                    'id'         => (int) $mustahik->id,
                    'nama'       => $mustahik->nama,
                    'kontak'     => $mustahik->kontak,
                    'alamat'     => $mustahik->alamat,
                    'tanggungan' => (int) ($mustahik->tanggungan ?: 1),
                    'prefix'     => 'KPN-KRB',
                ];
            }
        }

        if (in_array($sumber, ['jemaah', 'semua'], true)) {
            $query = Jemaah::query()->where('status_mukim', 'mukim');

            if (!empty($data['jemaah_ids']) && is_array($data['jemaah_ids'])) {
                $query->whereIn('id', $data['jemaah_ids']);
            }

            foreach ($query->get() as $jemaah) {
                $hasil[] = [
                    'tipe'       => 'jemaah',
                    'id'         => (int) $jemaah->id,
                    'nama'       => $jemaah->nama,
                    'kontak'     => $jemaah->kontak,
                    'alamat'     => $jemaah->alamat,
                    'tanggungan' => (int) ($jemaah->tanggungan ?: 1),
                    'prefix'     => 'KPN-JMH',
                ];
            }
        }

        return $hasil;
    }

    /** Kupon aktif milik penerima (mustahik atau jemaah mukim). */
    protected function kuponAktifPenerima(array $penerima): ?KurbanKupon
    {
        $query = KurbanKupon::where('status', 'aktif')
            ->where('expired_at', '>', Carbon::now());

        return $penerima['tipe'] === 'jemaah'
            ? $query->where('jemaah_id', $penerima['id'])->first()
            : $query->where('mustahik_id', $penerima['id'])->first();
    }

    /**
     * Validasi status kupon kurban berdasarkan kode unik.
     * Penerima bisa mustahik atau jemaah mukim — respons selalu menyertakan
     * kunci `penerima` (seragam) di samping `kupon` + `mustahik` (kompatibel).
     */
    public function validateCoupon(string $code): array
    {
        $kupon = KurbanKupon::with(['mustahik', 'jemaah', 'kurban'])->where('code', trim($code))->first();

        if (!$kupon) {
            return [
                'valid' => false,
                'status' => 'not_found',
                'message' => 'Kode kupon kurban tidak ditemukan dalam sistem.',
                'kupon' => null,
                'penerima' => null,
            ];
        }

        $currentStatus = $kupon->checkAndUpdateStatus();

        if ($currentStatus === 'hangus' || $kupon->isExpired()) {
            return [
                'valid' => false,
                'status' => 'hangus',
                'message' => 'Kupon kurban ini sudah HANGUS / kedaluwarsa pada ' . $kupon->expired_at?->translatedFormat('d F Y H:i'),
                'kupon' => $kupon,
                'penerima' => $kupon->penerima(),
                'expired_at' => $kupon->expired_at?->toIso8601String(),
            ];
        }

        if ($currentStatus === 'digunakan') {
            return [
                'valid' => false,
                'status' => 'digunakan',
                'message' => 'Kupon kurban ini sudah pernah digunakan sebelumnya.',
                'kupon' => $kupon,
                'penerima' => $kupon->penerima(),
            ];
        }

        return [
            'valid' => true,
            'status' => 'aktif',
            'message' => 'Kupon kurban VALID dan aktif. Silakan serahkan jatah daging kurban.',
            'kupon' => $kupon,
            'penerima' => $kupon->penerima(),
        ];
    }

    /**
     * Klaim / gunakan kupon kurban saat mustahik mengambil daging.
     */
    public function redeemCoupon(string $code): array
    {
        $validation = $this->validateCoupon($code);

        if (!$validation['valid']) {
            return $validation;
        }

        /** @var KurbanKupon $kupon */
        $kupon = $validation['kupon'];

        // Penerima kupon bisa mustahik ATAU jemaah mukim.
        $penerima = $kupon->penerima();

        if (!$penerima) {
            return [
                'valid' => false,
                'status' => 'invalid_penerima',
                'message' => 'Gagal menukar kupon: data penerima kupon ini tidak ditemukan (mustahik id: '
                    . ($kupon->mustahik_id ?? '-') . ', jemaah id: ' . ($kupon->jemaah_id ?? '-') . ').',
                'penerima' => null,
            ];
        }

        // Berat jatah: kalau kupon belum diatur beratnya, catat 0 (JANGAN gagalkan
        // penukaran — dulu kolom NOT NULL membuat penukaran berujung error SQLSTATE 23000).
        $beratGram = (float) ($kupon->berat_daging_gram ?? 0);

        DB::transaction(function () use ($kupon, $penerima, $beratGram) {
            // Tandai kupon sudah digunakan
            $kupon->update([
                'status' => 'digunakan',
            ]);

            // Tandai penerima sudah menerima (mustahik / jemaah mukim)
            if ($kupon->mustahik_id) {
                Mustahik::where('id', $kupon->mustahik_id)->update([
                    'status_penerimaan_kupon' => 'sudah_terima',
                ]);
            } elseif ($kupon->jemaah_id) {
                Jemaah::where('id', $kupon->jemaah_id)->update([
                    'status_penerimaan_kupon' => 'sudah_terima',
                ]);
            }

            // Catat pembagian daging (penerima mustahik atau jemaah mukim)
            DistribusiDaging::create([
                'kurban_id' => $kupon->kurban_id,
                'mustahik_id' => $kupon->mustahik_id,
                'jemaah_id' => $kupon->jemaah_id,
                'berat_daging_gram' => $beratGram,
                'waktu_distribusi' => now(),
                'keterangan' => 'Penukaran kupon ' . $kupon->code . ' (' . $penerima['label'] . ')',
            ]);
        });

        return [
            'valid' => true,
            'status' => 'digunakan',
            'message' => 'Kupon kurban ' . $kupon->code . ' berhasil ditukarkan dan distribusi daging untuk '
                . $penerima['nama'] . ' (' . $penerima['label'] . ') berhasil dicatat.',
            'kupon' => $kupon->fresh(['mustahik', 'jemaah', 'kurban']),
            'penerima' => $penerima,
        ];
    }

    public function formatWhatsAppMessage(Mustahik|Jemaah $penerima, KurbanKupon $kupon, ?Kurban $kurban = null): string
    {
        return $this->formatWhatsAppPenerima([
            'nama'       => $penerima->nama,
            'tanggungan' => (int) ($penerima->tanggungan ?: 1),
            'tipe'       => $penerima instanceof Jemaah ? 'jemaah' : 'mustahik',
        ], $kupon, $kurban);
    }

    /**
     * Versi pesan WhatsApp dari data penerima berbentuk array
     * (dipakai alur distribusi kupon untuk mustahik maupun jemaah mukim).
     *
     * @param array<string, mixed> $penerima
     */
    public function formatWhatsAppPenerima(array $penerima, KurbanKupon $kupon, ?Kurban $kurban = null): string
    {
        $expiredFormatted = $kupon->expired_at ? $kupon->expired_at->translatedFormat('d F Y H:i') : '-';
        $infoHewan = $kurban ? " ({$kurban->jenis_hewan} - {$kurban->tipe_paket})" : "";
        $sebutanPenerima = (($penerima['tipe'] ?? 'mustahik') === 'jemaah') ? 'Jemaah Mukim' : 'Penerima Manfaat';

        return "*DKM Hub — Kupon Pembagian Daging Kurban*\n\n"
            . "Assalamu'alaikum Wr. Wb.\n"
            . "Kepada Yth. Bpk/Ibu *{$penerima['nama']}*\n\n"
            . "Alhamdulillah, panitia kurban DKM Masjid telah menerbitkan kupon digital untuk pengambilan daging kurban{$infoHewan}.\n\n"
            . "*KODE KUPON:* `{$kupon->code}`\n"
            . "*Kategori Penerima:* {$sebutanPenerima}\n"
            . "*Tanggungan:* " . ($penerima['tanggungan'] ?? 1) . " Jiwa\n"
            . "⏰ *Berlaku Sampai:* {$expiredFormatted} WIB\n"
            . "*Lokasi:* Posko Distribusi Kurban Masjid\n\n"
            . "*Catatan:* Tunjukkan pesan WhatsApp dan kode kupon di atas kepada panitia kurban saat pengambilan. Kupon otomatis *hangus* jika melewati batas waktu di atas.\n\n"
            . "Jazakumullah Khairan Katsiran.";
    }

    public function getKurbanSummary(): array
    {
        $allCoupons = KurbanKupon::where('status', 'aktif')->get();
        foreach ($allCoupons as $kupon) {
            $kupon->checkAndUpdateStatus();
        }

        $daftarKurban = Kurban::all();
        $kalkulasi = app(\App\Services\KurbanService::class)->hitungKalkulasiDaging();

        $totalHewan = $daftarKurban->count();
        $totalKambing = $daftarKurban->where('jenis_hewan', 'kambing')->count();
        $totalSapi = $daftarKurban->where('jenis_hewan', 'sapi')->count();
        $totalDanaKurban = (float) $daftarKurban->sum('nominal');

        $daftarMustahik = Mustahik::where('status', 'terverifikasi')->get();
        $totalMustahik = $daftarMustahik->count();
        $totalTanggungan = (int) $daftarMustahik->sum('tanggungan');

        // Penerima dari kalangan JAMA'AH MUKIM (tabel `jemaah`, hasil migrasi CMS).
        // Sejak 2026-09-22 penerima kurban bukan hanya mustahik.
        $daftarMukim = Jemaah::where('status_mukim', 'mukim')->get();
        $totalMukim = $daftarMukim->count();
        // Tanggungan jemaah hasil migrasi sering NULL → hitung minimal 1 jiwa per KK.
        $totalTanggunganMukim = (int) $daftarMukim->sum(fn ($jemaah) => (int) ($jemaah->tanggungan ?: 1));

        $totalPenerima = $totalMustahik + $totalMukim;
        $totalJiwaSemua = $totalTanggungan + $totalTanggunganMukim;

        $totalKupon = KurbanKupon::count();
        $kuponAktif = KurbanKupon::where('status', 'aktif')
            ->where('expired_at', '>', Carbon::now())
            ->count();
        $kuponDigunakan = KurbanKupon::where('status', 'digunakan')->count();
        $kuponHangus = KurbanKupon::where('status', 'hangus')
            ->orWhere(function ($q) {
                $q->where('status', 'aktif')
                    ->where('expired_at', '<=', Carbon::now());
            })
            ->count();

        $persentasePengambilan = $totalKupon > 0 ? round(($kuponDigunakan / $totalKupon) * 100, 1) : 0;

        $waReply = "*REKAPITULASI PROGRAM KURBAN — DKM HUB*\n\n"
            . "*Data Hewan Kurban:*\n"
            . "• Total Hewan: *{$totalHewan} Ekor* (Sapi: {$totalSapi}, Kambing: {$totalKambing})\n"
            . "• Total Dana: *Rp " . number_format($totalDanaKurban, 0, ',', '.') . "*\n"
            . "• Estimasi Karkas: *{$kalkulasi['total_daging_karkas_kg']} kg*\n"
            . "• Hak Pekurban: *{$kalkulasi['total_hak_pekurban_kg']} kg*\n"
            . "• Daging Bersih Mustahik: *{$kalkulasi['total_daging_mustahik_kg']} kg*\n"
            . "• Estimasi Jatah/Jiwa: *{$kalkulasi['jatah_per_poin_gram']} gram*\n\n"
            . "*Status Distribusi Kupon:*\n"
            . "• Penerima Terdaftar: *{$totalPenerima} KK ({$totalJiwaSemua} Jiwa)*\n"
            . "  – Mustahik: {$totalMustahik} KK ({$totalTanggungan} Jiwa)\n"
            . "  – Jamaah Mukim: {$totalMukim} KK ({$totalTanggunganMukim} Jiwa)\n"
            . "• Kupon Diterbitkan: *{$totalKupon}*\n"
            . "• Sudah Diambil (Digunakan): *{$kuponDigunakan} ({$persentasePengambilan}%)*\n"
            . "• Belum Diambil (Aktif): *{$kuponAktif}*\n"
            . "• Kedaluwarsa (Hangus): *{$kuponHangus}*\n\n"
            . "*Status Posko:* " . ($kuponAktif > 0 ? "Pembagian Masih Berlangsung" : "Distribusi Selesai / Belum Ada Kupon Aktif");

        return [
            'hewan' => [
                'total_hewan' => $totalHewan,
                'sapi' => $totalSapi,
                'kambing' => $totalKambing,
                'total_dana' => $totalDanaKurban,
                'total_dana_rp' => 'Rp ' . number_format($totalDanaKurban, 0, ',', '.'),
            ],
            'daging' => $kalkulasi,
            'mustahik' => [
                'total_kk' => $totalMustahik,
                'total_tanggungan' => $totalTanggungan,
            ],
            'jemaah_mukim' => [
                'total_kk' => $totalMukim,
                'total_tanggungan' => $totalTanggunganMukim,
            ],
            'penerima' => [
                'total_kk' => $totalPenerima,
                'total_jiwa' => $totalJiwaSemua,
            ],
            'kupon' => [
                'total_kupon' => $totalKupon,
                'aktif' => $kuponAktif,
                'digunakan' => $kuponDigunakan,
                'hangus' => $kuponHangus,
                'persentase_pengambilan' => $persentasePengambilan . '%',
            ],
            'wa_reply' => $waReply,
        ];
    }

    protected function responsWarning(string $pesan, ?Kurban $kurban, int $jumlahMustahik): array
    {
        return [
            'status' => 'warning',
            'message' => $pesan,
            'kurban' => $kurban,
            'total_mustahik' => $jumlahMustahik,
            'total_kupon' => 0,
            'expired_at' => null,
            'kupon_list' => [],
            'whatsapp_broadcast' => [],
        ];
    }
}
