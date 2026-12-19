<?php

require_once __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$service = $app->make(\App\Services\PublicMasjidService::class);
$report = $service->financeReport();

echo "======================================================================\n";
echo "           HASIL AUDIT & REKONSILIASI KEUANGAN DKM HUB                \n";
echo "======================================================================\n";
echo "Periode Laporan       : " . ($report['period']['label'] ?? '-') . "\n";
echo "Total Saldo Kas       : Rp " . number_format($report['totals']['balance'], 2, ',', '.') . "\n";
echo "Target CMS Al-Hikmah  : Rp 9.551.597,86\n";
$selisih = $report['totals']['balance'] - 9551597.86;
echo "Selisih               : Rp " . number_format($selisih, 2, ',', '.') . " (" . (abs($selisih) < 0.01 ? "PAS 100% SAMA!" : "MASIH ADA SELISIH") . ")\n";
echo "Total Pemasukan       : Rp " . number_format($report['totals']['income'], 2, ',', '.') . " (" . $report['totals']['income_count'] . " tx)\n";
echo "Total Pengeluaran     : Rp " . number_format($report['totals']['expense'], 2, ',', '.') . " (" . $report['totals']['expense_count'] . " tx)\n";
echo "Total Dompet Kas      : " . count($report['wallets']) . "\n";
echo "Total Transaksi       : " . $report['status']['transactions'] . "\n";
echo "----------------------------------------------------------------------\n";
echo "DAFTAR 8 DOMPET KAS DKM HUB:\n";
foreach ($report['wallets'] as $w) {
    printf(
        " - %-35s : Rp %14s (Masuk: %14s | Keluar: %14s | %3d tx)\n",
        $w['name'],
        number_format($w['balance'], 2, ',', '.'),
        number_format($w['income'], 2, ',', '.'),
        number_format($w['expense'], 2, ',', '.'),
        $w['transactions']
    );
}
echo "======================================================================\n";
