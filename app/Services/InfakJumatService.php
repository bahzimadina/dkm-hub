<?php

namespace App\Services;

use App\Models\InfakJumat;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Poin 2 audit bot WhatsApp (2026-09-17) — keputusan owner: rekap infak Jumat
 * OTOMATIS dari kas tunai.
 *
 * Cara kerja:
 *  1. Ambil semua kas masuk di dompet TUNAI pada tanggal Jumat tersebut yang
 *     ditandai infak Jumat — lewat kolom `penanda` = 'infak_jumat' (marbot/chat)
 *     ATAU (untuk data lama) keterangan memuat "infak jumat".
 *  2. Buang baris kas yang SUDAH terwakili rekap manual (id-nya tersimpan di
 *     `infak_jumat.kas_transaksi_id`, atau entri "cermin" buatan halaman Jumatan
 *     dengan sumber `auto_infak_jumat`) → tidak ada dobel hitung.
 *  3. Simpan hasilnya di `infak_jumat.kas_tunai_otomatis` (SET ulang, bukan
 *     tambah) + `dihitung_pada`, jadi hitung ulang berkali-kali aman.
 *
 * Total tunai yang ditampilkan = `jumlah_tunai` (rekap manual) + `kas_tunai_otomatis`.
 *
 * PERBAIKAN 2026-09-18 (laporan owner: bot pernah melaporkan angka LEBIH KECIL
 * dari kenyataan karena satu tanggal bisa punya beberapa baris rekap):
 *  a. Semua pembacaan/penyajian angka lewat AGREGASI PER TANGGAL
 *     (`rekapTanggal()` / `rekapTerakhir()`): seluruh baris pada tanggal itu
 *     dijumlahkan — bukan hanya baris terakhir.
 *  b. Pencegahan baris kembar: `catatManual()` menambahkan setoran kedua ke
 *     baris tanggal yang sama, `gabungKembar()` merapikan data lama, dan
 *     migrasi `..._infak_jumat_satu_baris_per_tanggal` memasang kunci unik
 *     tanggal (satu baris per tanggal).
 */
class InfakJumatService
{
    public const PENANDA = 'infak_jumat';

    /** Sumber kas yang dibuat halaman Jumatan sebagai cermin rekap manual. */
    public const SUMBER_CERMIN = 'auto_infak_jumat';

    /** Apakah kolom-kolom tambahan hasil migrasi 2026-09-17 sudah ada. */
    protected function punyaKolomOtomatis(): bool
    {
        return Schema::hasColumn('infak_jumat', 'kas_tunai_otomatis');
    }

    /**
     * Rekap SATU tanggal sebagai angka GABUNGAN seluruh baris tanggal itu.
     *
     * @return array{tanggal: string, tunai_manual: float, kas_tunai_otomatis: float,
     *               total_tunai: float, jumlah_transfer: float, total: float,
     *               jumlah_baris: int, baris_id: int, model: InfakJumat}|null
     */
    public function rekapTanggal(string|Carbon $tanggal): ?array
    {
        if (! Schema::hasTable('infak_jumat')) {
            return null;
        }

        $tgl = $tanggal instanceof Carbon ? $tanggal->toDateString() : Carbon::parse($tanggal)->toDateString();

        $baris = InfakJumat::whereDate('tanggal', $tgl)->orderBy('id')->get();

        if ($baris->isEmpty()) {
            return null;
        }

        $tunaiManual = (float) $baris->sum('jumlah_tunai');
        $transfer    = (float) $baris->sum('jumlah_transfer');
        $otomatis    = $this->punyaKolomOtomatis() ? (float) $baris->sum('kas_tunai_otomatis') : 0.0;

        // Baris kosong (Rp 0) tidak dilaporkan — dulu bot bisa menjawab "rekap Rp 0".
        if (($tunaiManual + $transfer + $otomatis) <= 0) {
            return null;
        }

        $terakhir = $baris->last();

        return [
            'tanggal'            => $tgl,
            'tunai_manual'       => $tunaiManual,
            'kas_tunai_otomatis' => $otomatis,
            'total_tunai'        => $tunaiManual + $otomatis,
            'jumlah_transfer'    => $transfer,
            'total'              => $tunaiManual + $otomatis + $transfer,
            'jumlah_baris'       => $baris->count(),
            'baris_id'           => (int) $terakhir->id,
            'model'              => $terakhir,
        ];
    }

    /**
     * Rekap tanggal TERAKHIR yang isinya tidak nol, sudah DIGABUNG per tanggal.
     *
     * @return array<string, mixed>|null
     */
    public function rekapTerakhir(): ?array
    {
        if (! Schema::hasTable('infak_jumat')) {
            return null;
        }

        $ekspresi = $this->punyaKolomOtomatis()
            ? '(jumlah_tunai + jumlah_transfer + kas_tunai_otomatis)'
            : '(jumlah_tunai + jumlah_transfer)';

        $tanggal = InfakJumat::query()
            ->whereRaw($ekspresi . ' > 0')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->value('tanggal');

        if (! $tanggal) {
            return null;
        }

        return $this->rekapTanggal($tanggal);
    }

    /**
     * Tanggal yang masih punya lebih dari satu baris rekap (data lama sebelum
     * kunci "satu baris per tanggal" dipasang).
     *
     * @return array<string, int> tanggal => jumlah baris
     */
    public function tanggalKembar(): array
    {
        if (! Schema::hasTable('infak_jumat')) {
            return [];
        }

        return InfakJumat::query()
            ->selectRaw('tanggal, COUNT(*) as jumlah')
            ->groupBy('tanggal')
            ->havingRaw('COUNT(*) > 1')
            ->orderBy('tanggal')
            ->pluck('jumlah', 'tanggal')
            ->map(fn ($jumlah) => (int) $jumlah)
            ->all();
    }

    /**
     * Gabungkan baris kembar (satu tanggal beberapa baris) menjadi SATU baris.
     *
     * Baris tertua (id terkecil) dipertahankan: seluruh angka dijumlahkan ke
     * situ, tautan kas yang masih kosong diisi dari baris lain, sisanya dihapus.
     * Dipanggil otomatis sebelum menghitung ulang rekap + saat rekap manual
     * disimpan, jadi data lama pun ikut rapi.
     *
     * @return array{tanggal: array<int, string>, baris_dihapus: int}
     */
    public function gabungKembar(?string $tanggal = null): array
    {
        if (! Schema::hasTable('infak_jumat')) {
            return ['tanggal' => [], 'baris_dihapus' => 0];
        }

        $daftar = $tanggal !== null
            ? [Carbon::parse($tanggal)->toDateString()]
            : array_keys($this->tanggalKembar());

        $diproses = [];
        $dihapus  = 0;

        foreach ($daftar as $tgl) {
            $baris = InfakJumat::whereDate('tanggal', $tgl)->orderBy('id')->get();

            if ($baris->count() < 2) {
                continue;
            }

            DB::transaction(function () use ($baris, $tgl, &$diproses, &$dihapus) {
                $utama = $baris->first();
                $lain  = $baris->slice(1);

                $isi = [
                    'jumlah_tunai'    => (float) $baris->sum('jumlah_tunai'),
                    'jumlah_transfer' => (float) $baris->sum('jumlah_transfer'),
                ];

                if ($this->punyaKolomOtomatis()) {
                    $isi['kas_tunai_otomatis'] = (float) $baris->sum('kas_tunai_otomatis');
                }

                if (! $utama->kas_transaksi_id) {
                    $tautan = $lain->pluck('kas_transaksi_id')->filter()->first();

                    if ($tautan) {
                        $isi['kas_transaksi_id'] = $tautan;
                    }
                }

                // Baris gabungan yang mengandung isian manual tetap dianggap
                // 'manual' supaya angkanya tidak dihapus oleh aturan bersih-bersih
                // baris otomatis yang kosong.
                if (($utama->sumber ?? 'manual') !== 'manual'
                    && $lain->contains(fn ($b) => ($b->sumber ?? 'manual') !== 'otomatis')) {
                    $isi['sumber'] = 'manual';
                }

                $utama->update($isi);
                $sisa = $lain->count();
                InfakJumat::whereDate('tanggal', $tgl)->where('id', '!=', $utama->id)->delete();

                $diproses[] = $tgl;
                $dihapus += $sisa;
            });
        }

        return ['tanggal' => $diproses, 'baris_dihapus' => $dihapus];
    }

    /**
     * Catat rekap MANUAL (halaman Jumatan).
     *
     * Anti baris kembar (perbaikan 2026-09-18): kalau tanggal itu SUDAH punya
     * baris rekap — mis. petugas menyetor untuk kedua kalinya — nilainya
     * DITAMBAHKAN ke baris yang sama, bukan membuat baris baru.
     *
     * @return array{baris: InfakJumat, digabung: bool, tambahan_tunai: float,
     *               tambahan_transfer: float, total_tunai: float, total_transfer: float, total: float}
     */
    public function catatManual(
        string $tanggal,
        float $jumlahTunai,
        float $jumlahTransfer,
        ?int $kasTransaksiId,
        int $userId
    ): array {
        $tgl = Carbon::parse($tanggal)->toDateString();

        // Rapikan dulu sisa data kembar lama, kalau ada.
        $this->gabungKembar($tgl);

        $baris = InfakJumat::whereDate('tanggal', $tgl)->orderBy('id')->first();

        if ($baris) {
            $isi = [
                'jumlah_tunai'    => (float) $baris->jumlah_tunai + $jumlahTunai,
                'jumlah_transfer' => (float) $baris->jumlah_transfer + $jumlahTransfer,
                'sumber'          => 'manual',
            ];

            if ($this->punyaKolomOtomatis()) {
                $isi['dihitung_pada'] = now();
            }

            // Tautan ke entri kas pertama dipertahankan (satu kolom = satu tautan);
            // entri cermin berikutnya tetap dikenali lewat sumbernya.
            if (! $baris->kas_transaksi_id && $kasTransaksiId) {
                $isi['kas_transaksi_id'] = $kasTransaksiId;
            }

            $baris->update($isi);
            $baris = $baris->fresh();

            $digabung = true;
        } else {
            $baris = InfakJumat::create([
                'tanggal'          => $tgl,
                'jumlah_tunai'     => $jumlahTunai,
                'jumlah_transfer'  => $jumlahTransfer,
                'sumber'           => 'manual',
                'kas_transaksi_id' => $kasTransaksiId,
                'created_by'       => $userId,
            ]);

            $digabung = false;
        }

        return [
            'baris'             => $baris,
            'digabung'          => $digabung,
            'tambahan_tunai'    => $jumlahTunai,
            'tambahan_transfer' => $jumlahTransfer,
            'total_tunai'       => (float) $baris->jumlah_tunai
                + ($this->punyaKolomOtomatis() ? (float) $baris->kas_tunai_otomatis : 0.0),
            'total_transfer'    => (float) $baris->jumlah_transfer,
            'total'             => (float) $baris->jumlah_tunai
                + ($this->punyaKolomOtomatis() ? (float) $baris->kas_tunai_otomatis : 0.0)
                + (float) $baris->jumlah_transfer,
        ];
    }

    /**
     * Hitung ulang rekap untuk satu tanggal (Jumat).
     *
     * @return array{tanggal: string, tambahan: float, dibuat: bool, baris_id: ?int, jumlah_kas: int, baris_kembar_digabung: int} baris_kembar_digabung = jumlah baris berlebih yang dihapus setelah digabung
     */
    public function hitungUlang(string|Carbon $tanggal): array
    {
        $tgl = $tanggal instanceof Carbon ? $tanggal->toDateString() : Carbon::parse($tanggal)->toDateString();

        if (! Schema::hasTable('infak_jumat') || ! $this->punyaKolomOtomatis()) {
            return ['tanggal' => $tgl, 'tambahan' => 0.0, 'dibuat' => false, 'baris_id' => null, 'jumlah_kas' => 0, 'baris_kembar_digabung' => 0];
        }

        // 0. Data lama bisa punya beberapa baris untuk satu tanggal → gabung dulu
        //    supaya tidak ada angka yang terlewat dari perhitungan.
        $digabung = $this->gabungKembar($tgl)['baris_dihapus'];

        // Kas tunai masuk yang bertanda infak Jumat pada tanggal itu
        $kandidat = KasTransaksi::query()
            ->whereDate('tanggal', $tgl)
            ->where('dompet_id', KasDompet::dompetTunai()->id)
            ->where('tipe', 'pemasukan')
            ->where(function ($q) {
                $q->where('penanda', self::PENANDA)
                    ->orWhere(function ($q2) {
                        // Data lama (sebelum ada kolom penanda): cocokkan keterangan.
                        // Menerima dua ejaan sekaligus ("infak" & "infaq").
                        $q2->whereNull('penanda')
                            ->where(function ($q3) {
                                $q3->whereRaw('LOWER(keterangan) LIKE ?', ['%infak%jumat%'])
                                    ->orWhereRaw('LOWER(keterangan) LIKE ?', ['%infaq%jumat%'])
                                    ->orWhereRaw('LOWER(keterangan) LIKE ?', ['%kotak%jumat%']);
                            });
                    });
            })
            ->orderBy('id')
            ->get();

        // Buang yang SUDAH terwakili rekap MANUAL: lewat tautan `kas_transaksi_id`
        // pada baris bersumber 'manual'/lama, atau lewat penanda sumber entri
        // cermin halaman Jumatan (`auto_infak_jumat`). Baris buatan service ini
        // ('otomatis') tidak dianggap pengecualian supaya hitung ulang idempoten.
        $sudahTercatat = InfakJumat::whereNotNull('kas_transaksi_id')
            ->where(function ($q) {
                $q->whereNull('sumber')->orWhere('sumber', '!=', 'otomatis');
            })
            ->pluck('kas_transaksi_id')
            ->all();
        $baru = $kandidat->reject(fn ($k) => in_array($k->id, $sudahTercatat, true) || $this->cerminRekapManual($k));

        $tambahan = (float) $baru->sum('nominal');

        // Setelah gabung: tepat satu baris per tanggal (kalau ada).
        $baris = InfakJumat::whereDate('tanggal', $tgl)->orderByDesc('id')->first();

        if ($baris) {
            // Baris rekap kosong (buatan service, tidak ada isi manual) tidak
            // dibiarkan tertinggal — pernah bikin bot menjawab "rekap Rp 0".
            if (
                $tambahan <= 0
                && (float) $baris->jumlah_tunai <= 0
                && (float) $baris->jumlah_transfer <= 0
                && ($baris->sumber ?? 'manual') === 'otomatis'
            ) {
                $baris->delete();

                return [
                    'tanggal'    => $tgl,
                    'tambahan'   => 0.0,
                    'dibuat'     => false,
                    'baris_id'   => null,
                    'jumlah_kas' => 0,
                    'baris_kembar_digabung' => $digabung,
                ];
            }

            $baris->update([
                'kas_tunai_otomatis' => $tambahan,
                'dihitung_pada'      => now(),
            ]);

            return [
                'tanggal'    => $tgl,
                'tambahan'   => $tambahan,
                'dibuat'     => false,
                'baris_id'   => $baris->id,
                'jumlah_kas' => $baru->count(),
                'baris_kembar_digabung' => $digabung,
            ];
        }

        if ($tambahan <= 0) {
            return ['tanggal' => $tgl, 'tambahan' => 0.0, 'dibuat' => false, 'baris_id' => null, 'jumlah_kas' => 0, 'baris_kembar_digabung' => $digabung];
        }

        $pertama = $baru->first();

        $dibuat = InfakJumat::create([
            'tanggal'            => $tgl,
            'jumlah_tunai'       => 0,
            'jumlah_transfer'    => 0,
            'kas_tunai_otomatis' => $tambahan,
            'sumber'             => 'otomatis',
            'dihitung_pada'      => now(),
            'kas_transaksi_id'   => $pertama->id,
            'created_by'         => $pertama->created_by ?? 1,
        ]);

        return [
            'tanggal'    => $tgl,
            'tambahan'   => $tambahan,
            'dibuat'     => true,
            'baris_id'   => $dibuat->id,
            'jumlah_kas' => $baru->count(),
            'baris_kembar_digabung' => $digabung,
        ];
    }

    /**
     * Hitung ulang seluruh tanggal Jumat yang memiliki entri kas atau rekap,
     * ditambah 5 Jumat terakhir (idempoten).
     *
     * @return array<int, array<string, mixed>>
     */
    public function hitungUlangSemua(): array
    {
        $dompetTunaiId = KasDompet::dompetTunai()->id;

        // Ambil semua tanggal kas tunai yang bertanda atau berketerangan infak jumat
        $tanggalKas = KasTransaksi::query()
            ->where('dompet_id', $dompetTunaiId)
            ->where('tipe', 'pemasukan')
            ->where(function ($q) {
                $q->where('penanda', self::PENANDA)
                    ->orWhere(function ($q2) {
                        $q2->whereNull('penanda')
                            ->where(function ($q3) {
                                $q3->whereRaw('LOWER(keterangan) LIKE ?', ['%infak%jumat%'])
                                    ->orWhereRaw('LOWER(keterangan) LIKE ?', ['%infaq%jumat%'])
                                    ->orWhereRaw('LOWER(keterangan) LIKE ?', ['%kotak%jumat%']);
                            });
                    });
            })
            ->distinct()
            ->pluck('tanggal')
            ->map(fn ($t) => Carbon::parse($t)->toDateString())
            ->all();

        $tanggalInfak = InfakJumat::query()
            ->distinct()
            ->pluck('tanggal')
            ->map(fn ($t) => Carbon::parse($t)->toDateString())
            ->all();

        $jumatTerakhir = $this->daftarJumat(5);

        $semuaTanggal = array_unique(array_merge($tanggalKas, $tanggalInfak, $jumatTerakhir));
        sort($semuaTanggal);

        $hasil = [];
        foreach ($semuaTanggal as $tgl) {
            $hasil[] = $this->hitungUlang($tgl);
        }

        return $hasil;
    }

    /**
     * Hitung ulang beberapa Jumat terakhir (termasuk hari ini bila Jumat).
     *
     * @return array<int, array<string, mixed>>
     */
    public function hitungUlangMingguTerakhir(int $jumlah = 5, ?Carbon $acuan = null): array
    {
        $hasil = [];

        foreach ($this->daftarJumat($jumlah, $acuan) as $tanggal) {
            $hasil[] = $this->hitungUlang($tanggal);
        }

        return $hasil;
    }

    /**
     * Daftar tanggal Jumat terakhir (urut lama → baru).
     *
     * @return array<int, string>
     */
    public function daftarJumat(int $jumlah = 5, ?Carbon $acuan = null): array
    {
        $hariIni = ($acuan ?? Carbon::today())->copy()->startOfDay();
        $jumat = $hariIni->copy()->startOfWeek(Carbon::MONDAY)->addDays(4);

        if ($jumat->greaterThan($hariIni)) {
            $jumat->subWeek(); // Jumat minggu ini belum lewat → mulai dari minggu lalu
        }

        $daftar = [];

        for ($i = $jumlah - 1; $i >= 0; $i--) {
            $daftar[] = $jumat->copy()->subWeeks($i)->toDateString();
        }

        return $daftar;
    }

    /**
     * Total infak tunai satu baris rekap (manual + tambahan otomatis dari kas).
     */
    public function totalTunai(?InfakJumat $baris): float
    {
        if (! $baris) {
            return 0.0;
        }

        return (float) $baris->jumlah_tunai + (float) ($baris->kas_tunai_otomatis ?? 0);
    }

    /**
     * Tambahan tunai yang belum masuk rekap manual (0 bila tidak ada).
     */
    public function tambahanOtomatis(?InfakJumat $baris): float
    {
        return (float) ($baris->kas_tunai_otomatis ?? 0);
    }

    /**
     * Lepaskan tautan baris rekap yang menunjuk transaksi kas tertentu.
     * Dipanggil SEBELUM transaksi kas dihapus (selain FK ON DELETE SET NULL)
     * supaya tidak ada penghapusan yang gagal, termasuk di DB tanpa FK.
     */
    public function lepasTautan(int $kasTransaksiId): int
    {
        if (! Schema::hasTable('infak_jumat')) {
            return 0;
        }

        return InfakJumat::where('kas_transaksi_id', $kasTransaksiId)
            ->update(['kas_transaksi_id' => null]);
    }

    /**
     * Setelah kas tunai ditambah/diubah/dihapus: bersihkan tautan (opsional) dan
     * hitung ulang rekap untuk tanggal lama & baru supaya angka bot selalu segar.
     */
    public function setelahKasBerubah(?string $tanggalLama = null, ?string $tanggalBaru = null, ?int $kasTerhapus = null): void
    {
        if ($kasTerhapus !== null) {
            $this->lepasTautan($kasTerhapus);
        }

        foreach (array_unique(array_filter([$tanggalLama, $tanggalBaru])) as $tanggal) {
            try {
                $this->hitungUlang($tanggal);
            } catch (\Throwable $e) {
                // Rekap tidak boleh menggagalkan pencatatan kas.
                report($e);
            }
        }
    }

    /**
     * Ambil baris rekap terakhir yang ISINYA tidak nol (bot tidak boleh menjawab Rp 0).
     * Dipertahankan untuk pemanggil lama; angka gabungan ada di `rekapTerakhir()`.
     */
    public function terakhirAdaIsi(): ?InfakJumat
    {
        $rekap = $this->rekapTerakhir();

        return $rekap['model'] ?? null;
    }

    /**
     * True kalau entri kas ini adalah entri "cermin" yang dibuat halaman Jumatan
     * saat menyimpan rekap manual (sumber `auto_infak_jumat`). Nilainya SUDAH
     * tercatat di kolom `jumlah_tunai`/`jumlah_transfer` baris rekap, jadi tidak
     * boleh dihitung dua kali oleh perhitungan otomatis.
     */
    protected function cerminRekapManual(KasTransaksi $kas): bool
    {
        if (($kas->sumber ?? '') !== self::SUMBER_CERMIN) {
            return false;
        }

        return str_contains(mb_strtolower((string) $kas->keterangan), 'penerimaan infak jumat');
    }
}
