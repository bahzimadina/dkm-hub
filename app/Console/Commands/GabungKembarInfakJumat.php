<?php

namespace App\Console\Commands;

use App\Services\InfakJumatService;
use Illuminate\Console\Command;

/**
 * Perbaikan 2026-09-18 (laporan owner): rapikan data rekap infak Jumat LAMA yang
 * punya lebih dari satu baris untuk tanggal yang sama.
 *
 * Cara pakai:
 *   php artisan infak:gabung-kembar            → seluruh tanggal (semua data)
 *   php artisan infak:gabung-kembar 2026-08-21 → satu tanggal saja
 *
 * Tidak ada angka yang hilang: seluruh nilai pada tanggal itu dijumlahkan ke
 * baris tertua, lalu baris sisanya dihapus.
 */
class GabungKembarInfakJumat extends Command
{
    protected $signature = 'infak:gabung-kembar {tanggal? : Tanggal (YYYY-MM-DD) yang digabung; kosong = semua}';

    protected $description = 'Gabungkan baris rekap infak Jumat kembar (satu tanggal satu baris)';

    public function handle(InfakJumatService $service): int
    {
        $tanggal = $this->argument('tanggal');

        if ($tanggal === null) {
            $kembar = $service->tanggalKembar();

            if (empty($kembar)) {
                $this->info('Tidak ada baris rekap kembar. Satu tanggal sudah satu baris.');

                return self::SUCCESS;
            }

            $this->line(sprintf('Ditemukan %d tanggal dengan baris kembar: %s', count($kembar), implode(', ', array_keys($kembar))));
        }

        $hasil = $service->gabungKembar($tanggal);

        if (empty($hasil['tanggal'])) {
            $this->info('Tidak ada yang perlu digabung.');

            return self::SUCCESS;
        }

        foreach ($hasil['tanggal'] as $tgl) {
            $this->line(sprintf('  %s → digabung menjadi satu baris', $tgl));
        }

        $this->info(sprintf('%d tanggal digabung, %d baris berlebih dihapus.', count($hasil['tanggal']), $hasil['baris_dihapus']));

        return self::SUCCESS;
    }
}
