<?php

namespace App\Services;

use App\Models\KasTransaksi;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * FR-KAS-03: Laporan Kas → berkas Excel.
 *
 * Berkas dibuat sebagai HTML-spreadsheet (ekstensi .xls) supaya tidak butuh
 * dependensi tambahan (maatwebsite/excel / phpoffice) dan tetap terbuka rapi
 * di Excel, LibreOffice, maupun Google Sheets. Dipakai oleh:
 *   - tombol "Export Excel" panel admin  (AdminKasController::exportExcel)
 *   - halaman kas marbot                 (KasController::exportExcel)
 *   - endpoint bot WhatsApp              (MasjidApiController::exportKasExcel)
 */
class KasExportService
{
    /**
     * Ambil transaksi kas sesuai filter.
     *
     * @param  string|null  $period     monthly|yearly (prioritas pertama)
     * @param  string|null  $startDate  YYYY-MM-DD
     * @param  string|null  $endDate    YYYY-MM-DD
     * @param  int|null     $dompetId   filter dompet/rekening
     */
    public function transaksi(
        ?string $period = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $dompetId = null,
        ?int $tahun = null,
        ?int $bulan = null
    ): Collection {
        $query = KasTransaksi::with(['creator', 'dompet']);

        // Tahun & bulan bisa dipilih (data migrasi SAHABAT mencakup 2025 & 2026);
        // kalau tidak dikirim, jatuh ke periode berjalan seperti sebelumnya.
        $tahun = $tahun ?: (int) Carbon::now()->year;
        $bulan = $bulan ?: (int) Carbon::now()->month;

        if ($period === 'monthly') {
            $query->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun);
        } elseif ($period === 'yearly') {
            $query->whereYear('tanggal', $tahun);
        } elseif ($startDate && $endDate) {
            $query->whereBetween('tanggal', [$startDate, $endDate]);
        } elseif ($startDate) {
            $query->where('tanggal', '>=', $startDate);
        } elseif ($endDate) {
            $query->where('tanggal', '<=', $endDate);
        } else {
            // F-PERF-3 (audit UI): sebelum fix ini, kalau tidak ada filter
            // SAMA SEKALI (period/tanggal kosong), query jatuh ke sini tanpa
            // batas apa pun — ambil SEMUA transaksi sejak awal sistem. Untuk
            // kas yang sudah 1000+ transaksi (termasuk hasil migrasi SAHABAT),
            // itu bikin render PDF dompdf 15-18 detik. Default ke bulan
            // berjalan (sesuai komentar di atas yang memang menjanjikan ini),
            // bukan diam-diam ambil semuanya. Pengguna yang mau riwayat
            // lengkap tetap bisa, tinggal pilih rentang tanggal eksplisit.
            $query->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun);
        }

        if (! empty($dompetId)) {
            $query->where('dompet_id', $dompetId);
        }

        return $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->get();
    }

    /**
     * Ringkasan angka untuk header laporan.
     */
    public function ringkasan(Collection $transaksi, ?float $saldoKeseluruhan = null): array
    {
        $pemasukan = (float) $transaksi->where('tipe', 'pemasukan')->sum('nominal');
        $pengeluaran = (float) $transaksi->where('tipe', 'pengeluaran')->sum('nominal');

        return [
            'jumlah_transaksi'  => $transaksi->count(),
            'total_pemasukan'   => $pemasukan,
            'total_pengeluaran' => $pengeluaran,
            'selisih_periode'   => $pemasukan - $pengeluaran,
            'total_saldo'       => $saldoKeseluruhan,
        ];
    }

    /**
     * Susun isi berkas Excel ASLI (.xlsx) — revisi 2026-09-17.
     * Mengembalikan string biner, atau null bila ekstensi zip tidak aktif
     * (pemanggil bisa jatuh kembali ke berkas .xls HTML lama).
     */
    public function xlsx(Collection $transaksi, array $ringkasan, array $meta = []): ?string
    {
        if (! XlsxService::tersedia()) {
            return null;
        }

        $namaMasjid = $meta['nama_masjid']
            ?? (\App\Models\Setting::get('masjid.nama') ?: config('masjid.nama_masjid', 'DKM Hub'));
        $periode = $meta['periode'] ?? 'Seluruh Periode';
        $dicetak = $meta['dicetak'] ?? Carbon::now()->translatedFormat('d F Y H:i');

        $baris = [];
        $baris[] = ['LAPORAN KAS — ' . $namaMasjid];
        $baris[] = ['Periode: ' . $periode];
        $baris[] = ['Dicetak: ' . $dicetak];
        $baris[] = [];
        $baris[] = ['Total Pemasukan (periode)', null, null, null, null, null, (float) $ringkasan['total_pemasukan']];
        $baris[] = ['Total Pengeluaran (periode)', null, null, null, null, null, (float) $ringkasan['total_pengeluaran']];
        if ($ringkasan['total_saldo'] !== null) {
            $baris[] = ['Saldo Kas Keseluruhan', null, null, null, null, null, (float) $ringkasan['total_saldo']];
        }
        $baris[] = [];
        $baris[] = ['Kode', 'Tanggal', 'Keterangan', 'Kategori', 'Dompet / Rekening', 'Sumber', 'Tipe', 'Nominal (Rp)', 'Pencatat'];

        $barisJudul = count($baris); // 1-based: baris header tabel

        foreach ($transaksi as $kas) {
            $baris[] = [
                '#KAS-' . str_pad((string) $kas->id, 3, '0', STR_PAD_LEFT),
                optional($kas->tanggal)->format('Y-m-d') ?? (string) $kas->tanggal,
                (string) $kas->keterangan,
                (string) $kas->kategori,
                (string) ($kas->dompet->nama_dompet ?? '-'),
                strtoupper((string) $kas->sumber),
                ucfirst((string) $kas->tipe),
                (float) $kas->nominal,
                (string) ($kas->creator->name ?? 'Marbot Masjid'),
            ];
        }

        if ($transaksi->isEmpty()) {
            $baris[] = ['Belum ada transaksi pada periode ini.'];
        }

        return app(XlsxService::class)->buat(
            $baris,
            'Laporan Kas',
            [14, 12, 42, 14, 22, 16, 14, 16, 20],
            [$barisJudul]
        );
    }

    /**
     * Susun isi spreadsheet (HTML-as-XLS) — dipakai hanya bila ekstensi zip
     * tiak tersedia (fallback agar Export Excel tetap bisa diunduh).
     */
    public function html(Collection $transaksi, array $ringkasan, array $meta = []): string
    {
        $namaMasjid = $meta['nama_masjid']
            ?? (\App\Models\Setting::get('masjid.nama') ?: config('masjid.nama_masjid', 'DKM Hub'));
        $periode = $meta['periode'] ?? 'Seluruh Periode';
        $dicetak = $meta['dicetak'] ?? Carbon::now()->translatedFormat('d F Y H:i');

        $rp = fn ($angka) => 'Rp ' . number_format((float) $angka, 0, ',', '.');

        $html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" '
            . 'xmlns:x="urn:schemas-microsoft-com:office:excel" '
            . 'xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8">'
            . '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet>'
            . '<x:Name>Laporan Kas</x:Name><x:WorksheetOptions><x:DisplayGridlines/>'
            . '</x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->'
            . '</head><body>';

        $html .= '<table border="1" cellspacing="0" cellpadding="4">';
        $html .= '<tr><td colspan="9" style="font-weight:bold;font-size:14px">LAPORAN KAS — ' . e($namaMasjid) . '</td></tr>';
        $html .= '<tr><td colspan="9">Periode: ' . e($periode) . '</td></tr>';
        $html .= '<tr><td colspan="9">Dicetak: ' . e($dicetak) . '</td></tr>';

        $html .= '<tr><td colspan="3">Total Pemasukan (periode)</td><td colspan="6" style="mso-number-format:\'#,##0\'">'
            . (float) $ringkasan['total_pemasukan'] . '</td></tr>';
        $html .= '<tr><td colspan="3">Total Pengeluaran (periode)</td><td colspan="6" style="mso-number-format:\'#,##0\'">'
            . (float) $ringkasan['total_pengeluaran'] . '</td></tr>';
        if ($ringkasan['total_saldo'] !== null) {
            $html .= '<tr><td colspan="3">Saldo Kas Keseluruhan</td><td colspan="6" style="mso-number-format:\'#,##0\'">'
                . (float) $ringkasan['total_saldo'] . '</td></tr>';
        }
        $html .= '<tr><td colspan="9"></td></tr>';

        $html .= '<thead><tr style="background-color:#003626;color:#ffffff;font-weight:bold">'
            . '<th>Kode</th><th>Tanggal</th><th>Keterangan</th><th>Kategori</th>'
            . '<th>Dompet / Rekening</th><th>Sumber</th><th>Tipe</th><th>Nominal (Rp)</th><th>Pencatat</th>'
            . '</tr></thead><tbody>';

        foreach ($transaksi as $kas) {
            $html .= '<tr>';
            $html .= '<td>#KAS-' . str_pad((string) $kas->id, 3, '0', STR_PAD_LEFT) . '</td>';
            $html .= '<td>' . e(optional($kas->tanggal)->format('Y-m-d') ?? (string) $kas->tanggal) . '</td>';
            $html .= '<td>' . e((string) $kas->keterangan) . '</td>';
            $html .= '<td>' . e((string) $kas->kategori) . '</td>';
            $html .= '<td>' . e((string) ($kas->dompet->nama_dompet ?? '-')) . '</td>';
            $html .= '<td>' . e(strtoupper((string) $kas->sumber)) . '</td>';
            $html .= '<td>' . e(ucfirst((string) $kas->tipe)) . '</td>';
            $html .= '<td style="mso-number-format:\'#,##0\'">' . (float) $kas->nominal . '</td>';
            $html .= '<td>' . e((string) ($kas->creator->name ?? 'Marbot Masjid')) . '</td>';
            $html .= '</tr>';
        }

        if ($transaksi->isEmpty()) {
            $html .= '<tr><td colspan="9">Belum ada transaksi pada periode ini.</td></tr>';
        }

        $html .= '</tbody></table></body></html>';

        return $html;
    }

    /**
     * Tulis berkas laporan (.xls/.xlsx) ke penyimpanan PRIVAT (bukan
     * public/exports) dan kembalikan NAMA berkasnya.
     *
     * SECURITY FIX (2026-10-23, temuan audit t_ae3f6152): sebelumnya ditulis
     * ke `public_path('exports/...')` dengan nama predictable
     * (`laporan_kas_YYYYMMDD_HHMMSS`) — disajikan statis oleh webserver TANPA
     * middleware auth apa pun, dan ikut ter-commit ke git. Sekarang disimpan
     * di `storage/app/private/exports/kas` (disk `local`, tidak diserve
     * webserver) dengan nama acak kriptografis, lalu disajikan lewat signed
     * URL berumur pendek — lihat MasjidApiController::exportKasExcel &
     * downloadKasExport (pola sama dengan /login/magic).
     */
    public function simpan(string $html, ?string $namaBerkas = null): string
    {
        $ekstensi = 'xls';
        if ($namaBerkas && preg_match('/\.([a-zA-Z0-9]+)$/', $namaBerkas, $m)) {
            $ekstensi = strtolower($m[1]);
        }

        $namaBerkas = 'laporan-kas-' . bin2hex(random_bytes(16)) . '.' . $ekstensi;

        Storage::disk('local')->put('exports/kas/' . $namaBerkas, $html);

        return $namaBerkas;
    }

    /**
     * Label periode manusiawi untuk header laporan.
     */
    public function labelPeriode(?string $period, ?string $startDate, ?string $endDate, ?int $tahun = null, ?int $bulan = null): string
    {
        if ($period === 'monthly') {
            $acuan = Carbon::create($tahun ?: Carbon::now()->year, $bulan ?: Carbon::now()->month, 1);

            return 'Bulanan — ' . $acuan->translatedFormat('F Y');
        }

        if ($period === 'yearly') {
            return 'Tahunan — ' . ($tahun ?: Carbon::now()->year);
        }

        if ($startDate && $endDate) {
            return 'Range — ' . $startDate . ' s.d. ' . $endDate;
        }

        return 'Seluruh Periode';
    }

    public function pdf(Collection $transaksi, array $ringkasan, array $meta = []): string
    {
        $namaMasjid = $meta['nama_masjid']
            ?? (\App\Models\Setting::get('masjid.nama') ?: config('masjid.nama_masjid', 'DKM Hub'));
        $periode = $meta['periode'] ?? 'Seluruh Periode';
        $dicetak = $meta['dicetak'] ?? Carbon::now()->translatedFormat('d F Y H:i');

        // Dompdf kehabisan memori kalau tabelnya memuat ribuan baris (HTTP 500,
        // badan kosong). Batasi baris per berkas — data lengkap tetap tersedia
        // lewat ekspor Excel — dan sediakan ruang memori tambahan untuk cetak ini.
        $maksBaris = (int) ($meta['maks_baris'] ?? 500);
        $totalBaris = $transaksi->count();
        $dipotong = $totalBaris > $maksBaris;
        if ($dipotong) {
            $transaksi = $transaksi->take($maksBaris);
        }

        @ini_set('memory_limit', '1024M');

        $pdf = Pdf::loadView('pdf.laporan_kas', [
            'transaksi'  => $transaksi,
            'riwayatKas' => $transaksi,
            'summary'    => $ringkasan,
            'namaMasjid' => $namaMasjid,
            'periode'    => $periode,
            'dicetak'    => $dicetak,
            'dipotong'   => $dipotong,
            'totalBaris' => $totalBaris,
            'maksBaris'  => $maksBaris,
            'warnaPdf'   => app(\App\Services\DynamicThemeService::class)->warnaUntukPdf(),
        ]);

        return $pdf->output();
    }
}
