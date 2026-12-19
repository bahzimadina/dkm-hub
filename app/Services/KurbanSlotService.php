<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Kurban;
use App\Models\KurbanSapiSlot;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika alokasi MULTI-SLOT SAPI (FR-KRB-12) + skenario darurat sapi gantung.
 *
 * Adaptasi dari `EmergencyAllocationController` branch rekan, dengan
 * penyesuaian wajib:
 *  - kapasitas slot per ekor sapi dibaca dari Settings `kurban.alokasi.sapi`
 *    (FR-KRB-08) — bukan konstanta 7;
 *  - identitas ekor sapi = kolom teks `kelompok` (mis. 'SAPI-2026-01'),
 *    bukan master `shohibul_qurban` kedua;
 *  - "usulan penempatan" bersifat deterministik & dapat dijelaskan
 *    (best-fit terhadap sisa slot) — PRD menyebutnya "usulan AI"; agen/bot
 *    bisa memanggil endpoint usulan ini sebagai alat pengambil keputusan;
 *  - semua operasi tulis divalidasi ketat dan dibungkus transaksi.
 */
class KurbanSlotService
{
    public function __construct(protected SettingsService $settings)
    {
    }

    /** Kapasitas slot per ekor sapi (Settings, FR-KRB-08). */
    public function kuota(): int
    {
        return KurbanSapiSlot::kuota();
    }

    /** Ringkasan satu ekor sapi. */
    public function ringkasan(string $kelompok): array
    {
        $kuota = $this->kuota();
        $terisi = KurbanSapiSlot::terisi($kelompok);

        return [
            'kelompok' => $kelompok,
            'kuota' => $kuota,
            'terisi' => $terisi,
            'sisa' => max(0, $kuota - $terisi),
            'is_full' => $terisi >= $kuota,
            'is_gantung' => $terisi > 0 && $terisi < $kuota,
            'slots' => KurbanSapiSlot::where('kelompok', $kelompok)
                ->orderByRaw('nomor_slot is null, nomor_slot')
                ->orderBy('id')
                ->get(),
        ];
    }

    /** Semua ekor sapi yang punya slot (terpakai > 0), urut kelompok. */
    public function daftarSemua()
    {
        return KurbanSapiSlot::query()
            ->select('kelompok', DB::raw('SUM(jumlah_slot) as total_terpakai'))
            ->whereIn('status', KurbanSapiSlot::STATUS_TERPAKAI)
            ->groupBy('kelompok')
            ->orderBy('kelompok')
            ->get()
            ->map(fn ($row) => $this->ringkasan($row->kelompok))
            ->values();
    }

    /**
     * Sapi gantung = ekor sapi yang sudah terisi sebagian
     * (0 < terpakai < kuota). Inilah daftar yang perlu ditawarkan/ditutup.
     */
    public function daftarSapiGantung()
    {
        return $this->daftarSemua()
            ->filter(fn (array $r) => $r['is_gantung'])
            ->values();
    }

    /** Nama kelompok sapi berikutnya, mis. SAPI-2026-03. */
    public function kelompokBerikutnya(?int $tahun = null): string
    {
        $tahun ??= (int) now()->format('Y');
        $prefix = "SAPI-{$tahun}-";

        $terpakai = KurbanSapiSlot::where('kelompok', 'like', $prefix.'%')
            ->pluck('kelompok')
            ->map(fn ($k) => (int) substr((string) $k, strlen($prefix)))
            ->max() ?? 0;

        return $prefix.str_pad((string) ($terpakai + 1), 2, '0', STR_PAD_LEFT);
    }

    /**
     * FR-KRB-12: USULAN penempatan slot untuk sejumlah slot yang diminta.
     *
     * Strategi (deterministik, dapat dijelaskan ke admin):
     *  1. Best-fit — pilih ekor sapi gantung dengan SISA paling kecil yang
     *     masih cukup untuk permintaan, supaya tidak menyisakan slot
     *     menggantung di banyak ekor.
     *  2. Bila tidak ada yang cukup → usul buka ekor sapi baru.
     *
     * @return array{jenis:string,kelompok:string,jumlah_slot:int,sisa_sebelum:int,sisa_sesudah:int,alasan:string,alternatif:array}
     */
    public function usulanPenempatan(int $jumlahSlot): array
    {
        $kuota = $this->kuota();
        $this->pastikanJumlahSlotValid($jumlahSlot, $kuota);

        $kandidat = $this->daftarSapiGantung()
            ->filter(fn (array $r) => $r['sisa'] >= $jumlahSlot)
            ->sortBy('sisa')
            ->values();

        if ($kandidat->isNotEmpty()) {
            /** @var array $pilih */
            $pilih = $kandidat->first();

            return [
                'jenis' => 'sapi_ada',
                'kelompok' => $pilih['kelompok'],
                'jumlah_slot' => $jumlahSlot,
                'sisa_sebelum' => $pilih['sisa'],
                'sisa_sesudah' => $pilih['sisa'] - $jumlahSlot,
                'alasan' => 'Sapi gantung dengan sisa paling pas (best-fit) — meminimalkan slot kosong menggantung.',
                'alternatif' => $kandidat->slice(1)->take(3)
                    ->map(fn (array $r) => ['kelompok' => $r['kelompok'], 'sisa' => $r['sisa']])
                    ->values()->all(),
            ];
        }

        $kelompokBaru = $this->kelompokBerikutnya();

        return [
            'jenis' => 'sapi_baru',
            'kelompok' => $kelompokBaru,
            'jumlah_slot' => $jumlahSlot,
            'sisa_sebelum' => $kuota,
            'sisa_sesudah' => $kuota - $jumlahSlot,
            'alasan' => 'Tidak ada sapi gantung dengan sisa cukup → usul buka ekor sapi baru.',
            'alternatif' => [],
        ];
    }

    /**
     * Tempatkan slot untuk seorang shohibul (1 shohibul boleh >1 slot).
     */
    public function alokasikan(array $data): KurbanSapiSlot
    {
        $kuota = $this->kuota();

        $kelompok = trim((string) ($data['kelompok'] ?? ''));
        $nama = trim((string) ($data['nama_shohibul'] ?? ''));
        $jumlah = (int) ($data['jumlah_slot'] ?? 1);

        if ($nama === '') {
            throw ValidationException::withMessages(['nama_shohibul' => 'Nama shohibul wajib diisi.']);
        }

        $this->pastikanJumlahSlotValid($jumlah, $kuota);

        if ($kelompok === '') {
            $kelompok = $this->kelompokBerikutnya();
        }

        $sisa = KurbanSapiSlot::sisa($kelompok);
        if ($jumlah > $sisa) {
            throw ValidationException::withMessages([
                'jumlah_slot' => "Sisa slot {$kelompok} hanya {$sisa} dari kuota {$kuota}; permintaan {$jumlah} slot.",
            ]);
        }

        return DB::transaction(function () use ($data, $kelompok, $nama, $jumlah) {
            $terisi = KurbanSapiSlot::terisi($kelompok);

            return KurbanSapiSlot::create([
                'kelompok' => $kelompok,
                'kurban_id' => $data['kurban_id'] ?? null,
                'nama_shohibul' => $nama,
                'nomor_slot' => $terisi + 1,
                'jumlah_slot' => $jumlah,
                'opsi_daging' => $data['opsi_daging'] ?? 'sepertiga',
                'status' => KurbanSapiSlot::STATUS_TERISI,
                'event_id' => $data['event_id'] ?? $this->eventKurbanAktifId(),
                'catatan' => $data['catatan'] ?? null,
            ]);
        });
    }

    /**
     * Skenario A — Reshuffle: pindahkan/pecah slot ke ekor sapi lain.
     */
    public function reshuffle(string $kelompokAsal, string $kelompokTujuan, int $jumlah, ?int $slotId = null): array
    {
        $kuota = $this->kuota();

        if ($kelompokAsal === '' || $kelompokTujuan === '') {
            throw ValidationException::withMessages(['kelompok_tujuan' => 'Kelompok sapi asal dan tujuan wajib diisi.']);
        }
        if ($kelompokAsal === $kelompokTujuan) {
            throw ValidationException::withMessages(['kelompok_tujuan' => 'Sapi asal dan tujuan tidak boleh sama.']);
        }
        $this->pastikanJumlahSlotValid($jumlah, $kuota);

        return DB::transaction(function () use ($kelompokAsal, $kelompokTujuan, $jumlah, $slotId) {
            $query = KurbanSapiSlot::where('kelompok', $kelompokAsal)
                ->where('status', KurbanSapiSlot::STATUS_TERISI);

            if ($slotId) {
                $query->where('id', $slotId);
            }

            $asal = $query->orderBy('id')->lockForUpdate()->first();

            if (! $asal) {
                throw ValidationException::withMessages([
                    'slot_id' => "Tidak ada slot aktif pada {$kelompokAsal} yang bisa dipindahkan.",
                ]);
            }

            if ($jumlah > $asal->jumlah_slot) {
                throw ValidationException::withMessages([
                    'jumlah_slot' => "Slot milik {$asal->nama_shohibul} hanya {$asal->jumlah_slot}; permintaan pindah {$jumlah}.",
                ]);
            }

            $sisaTujuan = KurbanSapiSlot::sisa($kelompokTujuan);
            if ($jumlah > $sisaTujuan) {
                throw ValidationException::withMessages([
                    'kelompok_tujuan' => "Sapi tujuan {$kelompokTujuan} hanya punya sisa {$sisaTujuan} slot.",
                ]);
            }

            if ($asal->jumlah_slot === $jumlah) {
                $asal->update([
                    'kelompok' => $kelompokTujuan,
                    'nomor_slot' => KurbanSapiSlot::terisi($kelompokTujuan) + 1,
                    'status' => KurbanSapiSlot::STATUS_TERISI,
                    'catatan' => trim(($asal->catatan ?? '')." [Dipindahkan dari {$kelompokAsal}]"),
                ]);
                $pindah = $asal;
            } else {
                $asal->update([
                    'jumlah_slot' => $asal->jumlah_slot - $jumlah,
                    'catatan' => trim(($asal->catatan ?? '')." [{$jumlah} slot dipecah ke {$kelompokTujuan}]"),
                ]);

                $pindah = KurbanSapiSlot::create([
                    'kelompok' => $kelompokTujuan,
                    'kurban_id' => $asal->kurban_id,
                    'nama_shohibul' => $asal->nama_shohibul,
                    'nomor_slot' => KurbanSapiSlot::terisi($kelompokTujuan) + 1,
                    'jumlah_slot' => $jumlah,
                    'opsi_daging' => $asal->opsi_daging,
                    'status' => KurbanSapiSlot::STATUS_TERISI,
                    'event_id' => $asal->event_id,
                    'catatan' => "Hasil pemecahan {$jumlah} slot dari {$kelompokAsal}",
                ]);
            }

            return [
                'slot' => $pindah,
                'asal' => $this->ringkasan($kelompokAsal),
                'tujuan' => $this->ringkasan($kelompokTujuan),
            ];
        });
    }

    /**
     * Skenario C — Subsidi: tutup sisa slot kosong sebagai "Hamba Allah"
     * (hak daging diserahkan penuh ke mustahik) agar sapi tidak menggantung.
     */
    public function subsidi(string $kelompok, string $namaDonatur = 'Hamba Allah', ?string $catatan = null): KurbanSapiSlot
    {
        $sisa = KurbanSapiSlot::sisa($kelompok);

        if ($sisa <= 0) {
            throw ValidationException::withMessages([
                'kelompok' => "Sapi {$kelompok} sudah penuh ({$this->kuota()}/{$this->kuota()}) — tidak perlu subsidi.",
            ]);
        }

        return DB::transaction(function () use ($kelompok, $namaDonatur, $catatan, $sisa) {
            return KurbanSapiSlot::create([
                'kelompok' => $kelompok,
                'kurban_id' => null,
                'nama_shohibul' => $namaDonatur,
                'nomor_slot' => KurbanSapiSlot::terisi($kelompok) + 1,
                'jumlah_slot' => $sisa,
                'opsi_daging' => 'diserahkan',
                'status' => KurbanSapiSlot::STATUS_SUBSIDI,
                'event_id' => $this->eventKurbanAktifId(),
                'catatan' => $catatan ?? 'Subsidi darurat slot sapi gantung oleh DKM/Donatur',
            ]);
        });
    }

    /**
     * Skenario B — Konversi: ubah X slot sapi milik shohibul menjadi
     * X baris pendaftaran KAMBING (1 slot sapi = 1 ekor kambing).
     *
     * Nominal memakai Settings `kurban.harga.kambing_standar|premium`
     * (default mengikuti paket di form pendaftaran) supaya tidak menambah
     * angka hardcode baru (FR-KRB-01 Revisi: katalog dinamis).
     */
    public function konversiKeKambing(
        string $kelompok,
        int $jumlahSlot,
        ?int $slotId = null,
        string $tipePaket = 'standar',
        string $statusPembayaran = 'belum_bayar',
        ?int $createdBy = null
    ): array {
        $kuota = $this->kuota();
        $this->pastikanJumlahSlotValid($jumlahSlot, $kuota);

        if (! in_array($tipePaket, ['standar', 'premium'], true)) {
            throw ValidationException::withMessages(['tipe_paket' => 'Tipe paket kambing harus standar atau premium.']);
        }

        if (! in_array($statusPembayaran, ['belum_bayar', 'menunggu_verifikasi', 'lunas'], true)) {
            throw ValidationException::withMessages(['status_pembayaran' => 'Status pembayaran tidak dikenal.']);
        }

        $nominal = (float) $this->settings->get(
            $tipePaket === 'premium' ? 'kurban.harga.kambing_premium' : 'kurban.harga.kambing_standar',
            $tipePaket === 'premium' ? 3500000 : 3000000
        );

        return DB::transaction(function () use ($kelompok, $jumlahSlot, $slotId, $tipePaket, $nominal, $statusPembayaran, $createdBy) {
            $query = KurbanSapiSlot::where('kelompok', $kelompok)
                ->where('status', KurbanSapiSlot::STATUS_TERISI);

            if ($slotId) {
                $query->where('id', $slotId);
            }

            $slot = $query->orderBy('id')->lockForUpdate()->first();

            if (! $slot) {
                throw ValidationException::withMessages([
                    'slot_id' => "Tidak ada slot aktif milik shohibul pada {$kelompok}.",
                ]);
            }

            if ($jumlahSlot > $slot->jumlah_slot) {
                throw ValidationException::withMessages([
                    'jumlah_slot' => "Slot {$slot->nama_shohibul} hanya {$slot->jumlah_slot}; permintaan konversi {$jumlahSlot}.",
                ]);
            }

            $kambingList = [];
            for ($i = 1; $i <= $jumlahSlot; $i++) {
                $kambingList[] = Kurban::create([
                    'tracking_code' => $this->trackingCodeKambing(),
                    'jenis_hewan' => 'kambing',
                    'tipe_paket' => $tipePaket,
                    'nominal' => $nominal,
                    'status_pembayaran' => $statusPembayaran,
                    'atas_nama' => $slot->nama_shohibul,
                    'opsi_daging' => $slot->opsi_daging ?: 'sepertiga',
                    'status' => 'pendaftaran',
                    'waktu_pendaftaran' => now(),
                    'created_by' => $createdBy ?? (\Illuminate\Support\Facades\Auth::id() ?? 1),
                ]);
            }

            if ($slot->jumlah_slot === $jumlahSlot) {
                $slot->update([
                    'status' => KurbanSapiSlot::STATUS_DIKONVERSI,
                    'catatan' => trim(($slot->catatan ?? '')." [Dikonversi menjadi {$jumlahSlot} ekor kambing]"),
                ]);
            } else {
                $slot->update([
                    'jumlah_slot' => $slot->jumlah_slot - $jumlahSlot,
                    'catatan' => trim(($slot->catatan ?? '')." [{$jumlahSlot} slot dikonversi menjadi kambing]"),
                ]);
            }

            return [
                'kambing' => $kambingList,
                'slot' => $slot->fresh(),
                'ringkasan' => $this->ringkasan($kelompok),
            ];
        });
    }

    /** Id Event Kurban yang sedang aktif (untuk penautan musim, FR-KRB-09). */
    public function eventKurbanAktifId(): ?int
    {
        return Event::whereRaw('LOWER(jenis) = ?', ['kurban'])
            ->where('status', 'aktif')
            ->where('tanggal_mulai', '<=', now())
            ->where(function ($q) {
                $q->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', now());
            })
            ->orderByDesc('tanggal_mulai')
            ->value('id');
    }

    protected function pastikanJumlahSlotValid(int $jumlah, int $kuota): void
    {
        if ($jumlah < 1) {
            throw ValidationException::withMessages(['jumlah_slot' => 'Jumlah slot minimal 1.']);
        }

        if ($jumlah > $kuota) {
            throw ValidationException::withMessages([
                'jumlah_slot' => "Jumlah slot maksimal {$kuota} per ekor sapi (setting alokasi sapi).",
            ]);
        }
    }

    protected function trackingCodeKambing(): string
    {
        do {
            $code = 'KRB-'.date('Y').'-KMB-'.str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (Kurban::where('tracking_code', $code)->exists());

        return $code;
    }
}
