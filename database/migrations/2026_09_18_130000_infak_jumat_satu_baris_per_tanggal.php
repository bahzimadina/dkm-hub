<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PERBAIKAN 2026-09-18 (laporan owner) — rekap infak Jumat: satu baris per tanggal.
 *
 * Masalah: satu tanggal (Jumat) bisa punya BEBERAPA baris di `infak_jumat`
 * (mis. petugas menyetor untuk kedua kalinya lewat halaman Jumatan) — data live
 * 2026-08-21 ada 2 baris, 2026-09-18 ada 2 baris. Bot/panel yang hanya membaca
 * baris terakhir melaporkan angka LEBIH KECIL dari kenyataan.
 *
 * Migrasi ini:
 *   1. Menggabungkan baris kembar yang sudah ada → seluruh angka dijumlahkan ke
 *      baris tertua (id terkecil), tautan kas yang kosong diisi dari baris lain,
 *      baris sisanya dihapus. (Aman dari dobel hitung kas: entri kas "cermin"
 *      buatan halaman Jumatan — sumber `auto_infak_jumat` + keterangan
 *      "Penerimaan Infak Jumat …" — selalu dilewati oleh hitung ulang rekap.)
 *   2. Memasang kunci UNIK pada kolom `tanggal` → satu baris per tanggal
 *      (pencegahan baris kembar di level database).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('infak_jumat')) {
            return;
        }

        $kolomOtomatis = Schema::hasColumn('infak_jumat', 'kas_tunai_otomatis');

        // 1. Gabungkan baris kembar per tanggal
        $tanggalKembar = DB::table('infak_jumat')
            ->select('tanggal')
            ->groupBy('tanggal')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('tanggal');

        foreach ($tanggalKembar as $tgl) {
            $baris = DB::table('infak_jumat')->where('tanggal', $tgl)->orderBy('id')->get();
            $utama = $baris->first();

            $isi = [
                'jumlah_tunai'    => (float) $baris->sum('jumlah_tunai'),
                'jumlah_transfer' => (float) $baris->sum('jumlah_transfer'),
            ];

            if ($kolomOtomatis) {
                $isi['kas_tunai_otomatis'] = (float) $baris->sum('kas_tunai_otomatis');
            }

            if (empty($utama->kas_transaksi_id)) {
                $tautan = $baris->skip(1)->pluck('kas_transaksi_id')->filter()->first();

                if ($tautan) {
                    $isi['kas_transaksi_id'] = $tautan;
                }
            }

            $adaManual = $baris->contains(fn ($b) => ($b->sumber ?? 'manual') !== 'otomatis');

            if ($adaManual && ($utama->sumber ?? 'manual') !== 'manual') {
                $isi['sumber'] = 'manual';
            }

            DB::table('infak_jumat')->where('id', $utama->id)->update($isi);
            DB::table('infak_jumat')->where('tanggal', $tgl)->where('id', '!=', $utama->id)->delete();
        }

        // 2. Kunci satu baris per tanggal
        if (! $this->adaIndexUnikTanggal()) {
            Schema::table('infak_jumat', function (Blueprint $table) {
                $table->unique('tanggal', 'infak_jumat_tanggal_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('infak_jumat')) {
            return;
        }

        try {
            Schema::table('infak_jumat', function (Blueprint $table) {
                $table->dropUnique('infak_jumat_tanggal_unique');
            });
        } catch (\Throwable $e) {
            // Indeks sudah tidak ada — tidak apa-apa.
        }
    }

    protected function adaIndexUnikTanggal(): bool
    {
        try {
            foreach (Schema::getIndexes('infak_jumat') as $index) {
                if (! empty($index['unique']) && in_array('tanggal', $index['columns'], true)) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            // getIndexes tidak tersedia di driver ini → biarkan CREATE UNIQUE
            // yang menentukan (kalau sudah ada, up() tidak dipanggil lagi).
        }

        return false;
    }
};
