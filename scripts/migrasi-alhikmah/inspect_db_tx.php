<?php

require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\KasDompet;
use App\Models\KasTransaksi;

$dompets = KasDompet::all();
echo "--- DAFTAR DOMPET & SALDO SAAT INI ---\n";
$totalSemua = 0;

foreach ($dompets as $d) {
    $masuk = KasTransaksi::where('dompet_id', $d->id)->where('tipe', 'pemasukan')->sum('nominal');
    $keluar = KasTransaksi::where('dompet_id', $d->id)->where('tipe', 'pengeluaran')->sum('nominal');
    $saldo = $masuk - $keluar;
    $totalSemua += $saldo;
    $count = KasTransaksi::where('dompet_id', $d->id)->count();

    printf("ID %d: %-32s (tipe: %-8s no_rek: %-14s) -> Masuk: %14s | Keluar: %14s | Saldo: %14s (%d tx)\n",
        $d->id,
        $d->nama_dompet,
        $d->tipe_akun,
        $d->nomor_rekening ?: '-',
        number_format($masuk, 2, ',', '.'),
        number_format($keluar, 2, ',', '.'),
        number_format($saldo, 2, ',', '.'),
        $count
    );
}

echo "------------------------------------------------------------------------------------------------------------------------\n";
printf("TOTAL SALDO SEMUA DOMPET: Rp %s\n", number_format($totalSemua, 2, ',', '.'));

echo "\n--- TRANSAKSI DI 'Tanpa Rekening (Migrasi Sahabat)' ---\n";
$tanpaRek = KasDompet::where('nama_dompet', 'like', '%Tanpa Rekening%')->first();
if ($tanpaRek) {
    $txs = KasTransaksi::where('dompet_id', $tanpaRek->id)->get();
    foreach ($txs as $t) {
        printf("TX #%d | %-11s | Rp %12s | Tgl: %s | Ket: %s\n",
            $t->id,
            $t->tipe,
            number_format($t->nominal, 2, ',', '.'),
            $t->tanggal,
            $t->keterangan
        );
    }
}
