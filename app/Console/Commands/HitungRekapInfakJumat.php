<?php

namespace App\Console\Commands;

use App\Services\InfakJumatService;
use Illuminate\Console\Command;

/**
 * Poin 2 audit bot (2026-09-17): hitung ulang rekap infak Jumat dari kas tunai.
 * Dijalankan penjadwal harian (dan bisa dipicu manual dari halaman Jumatan).
 *
 * Perbaikan 2026-09-18: sekaligus menggabungkan baris kembar pada satu tanggal
 * (satu tanggal = satu baris rekap) supaya angka yang dilaporkan bot tidak
 * pernah lebih kecil dari kenyataan.
 */
class HitungRekapInfakJumat extends Command
{
    protected $signature = 'infak:hitung-rekap {--minggu=5 : Jumlah Jumat terakhir yang dihitung}';

    protected $description = 'Hitung ulang rekap infak Jumat dari kas tunai (idempoten, sekaligus menggabung baris kembar)';

    public function handle(InfakJumatService $service): int
    {
        $hasil = $service->hitungUlangMingguTerakhir((int) $this->option('minggu'));

        $total = 0.0;
        $baris = 0;
        $digabung = 0;

        foreach ($hasil as $h) {
            $total += (float) $h['tambahan'];
            $digabung += (int) ($h['baris_kembar_digabung'] ?? 0);

            if ($h['tambahan'] > 0) {
                $baris++;
                $this->line(sprintf(
                    '  %s → tambahan Rp %s (%d entri kas)%s',
                    $h['tanggal'],
                    number_format($h['tambahan'], 0, ',', '.'),
                    $h['jumlah_kas'],
                    $h['dibuat'] ? ' [baris rekap dibuat]' : ''
                ));
            }
        }

        if ($digabung > 0) {
            $this->warn(sprintf('  %d baris kembar pada tanggal yang sama digabung menjadi satu baris.', $digabung));
        }

        $this->info(sprintf(
            'Rekap infak Jumat: %d/%d Jumat ada tambahan, total Rp %s.',
            $baris,
            count($hasil),
            number_format($total, 0, ',', '.')
        ));

        return self::SUCCESS;
    }
}
