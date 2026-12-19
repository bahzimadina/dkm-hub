<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\KasTransaksi;
use App\Models\KasAuditLog;
use App\Services\KasService;
use App\Services\KasExportService;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class KasController extends Controller
{
    protected $kasService;

    public function __construct(KasService $kasService)
    {
        $this->kasService = $kasService;
    }

    /**
     * Menampilkan Halaman Transparansi Kas (Laporan + Ringkasan + Riwayat)
     */
    public function index(Request $request)
    {
        // 1. Hitung Total Saldo Keseluruhan
        //    HANYA dompet AKTIF -- konsisten dengan landing page
        //    (PublicMasjidService::financeReport). Dompet nonaktif (keranjang
        //    migrasi) dikecualikan dari total publik (bug QA 2026-10-23:
        //    sebelumnya ikut terhitung, selisih Rp 1.164.000 vs landing page).
        $totalPemasukan = KasTransaksi::dompetAktif()->where('tipe', 'pemasukan')->sum('nominal');
        $totalPengeluaran = KasTransaksi::dompetAktif()->where('tipe', 'pengeluaran')->sum('nominal');
        $totalSaldo = $totalPemasukan - $totalPengeluaran;

        // 2. Hitung Pemasukan dan Pengeluaran Bulan Ini (dompet aktif saja, sama alasannya)
        $bulanIni = Carbon::now()->month;
        $tahunIni = Carbon::now()->year;

        $pemasukanBulanIni = KasTransaksi::dompetAktif()->where('tipe', 'pemasukan')
            ->whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->sum('nominal');

        $pengeluaranBulanIni = KasTransaksi::dompetAktif()->where('tipe', 'pengeluaran')
            ->whereMonth('tanggal', $bulanIni)
            ->whereYear('tanggal', $tahunIni)
            ->sum('nominal');

        // 3. Ambil Riwayat Transaksi (Eager Loading 'creator' & 'auditLogs.pelaku')
        //    Filter tahun/bulan + pagination: data migrasi SAHABAT memuat 2 tahun
        //    (2025 & 2026) dan 1.423 baris, jadi tidak lagi ditampilkan sekaligus.
        $daftarTahun = KasTransaksi::daftarTahun();

        $tahunDipilih = $request->query('tahun') ? (int) $request->query('tahun') : null;
        $bulanDipilih = $request->query('bulan') ? (int) $request->query('bulan') : null;

        $queryRiwayat = KasTransaksi::with(['creator', 'auditLogs.pelaku'])
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc');

        if ($tahunDipilih) {
            $queryRiwayat->whereYear('tanggal', $tahunDipilih);
        }
        if ($bulanDipilih) {
            $queryRiwayat->whereMonth('tanggal', $bulanDipilih);
        }

        $riwayatTransaksi = $queryRiwayat->paginate(20)->withQueryString();

        return view('public.kas.index', compact(
            'totalSaldo',
            'pemasukanBulanIni',
            'pengeluaranBulanIni',
            'riwayatTransaksi',
            'daftarTahun',
            'tahunDipilih',
            'bulanDipilih'
        ));
    }

    /**
     * FR-KAS-01: Simpan Transaksi Kas Manual (Pemasukan/Pengeluaran)
     * Hak Akses: Hanya Super Admin yang diizinkan mencatat transaksi kas.
     */
    public function store(Request $request)
    {
        // Otorisasi: hanya super_admin yang boleh input kas
        if (!auth()->check() || auth()->user()->role !== 'super_admin') {
            abort(403, 'Akses ditolak. Hanya Super Admin yang dapat mencatat transaksi kas.');
        }

        $validated = $request->validate([
            'tanggal'       => 'required|date',
            'tipe'          => 'required|in:pemasukan,pengeluaran',
            'nominal'       => 'required|numeric|min:1000',
            'keterangan'    => 'required|string|max:255',
            'lampiran_nota' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'lampiran_nota.required' => 'Foto nota wajib diunggah untuk setiap transaksi.',
            'lampiran_nota.image'    => 'File harus berupa gambar.',
            'lampiran_nota.mimes'    => 'Format gambar harus JPG, PNG, atau WebP.',
            'lampiran_nota.max'      => 'Ukuran gambar maksimal 2MB.',
        ]);

        $userId    = auth()->id();
        $nilaiTipe = strtolower($validated['tipe']);

        // Upload foto nota ke storage/app/public/kas/nota/
        $notaPath = $request->file('lampiran_nota')
            ->store('kas/nota', 'public');

        $transaksi = KasTransaksi::create([
            'tanggal'           => $validated['tanggal'],
            'tipe'              => $nilaiTipe,
            'kategori'          => $nilaiTipe,
            'nominal'           => $validated['nominal'],
            'keterangan'        => $validated['keterangan'],
            'lampiran_nota_url' => $notaPath,
            'sumber'            => 'manual',
            'status_audit'      => 'normal',
            'created_by'        => $userId,
        ]);

        // Catat audit log: transaksi baru dibuat
        KasAuditLog::create([
            'kas_transaksi_id' => $transaksi->id,
            'aksi'             => 'created',
            'keterangan_log'   => 'Transaksi ' . ucfirst($nilaiTipe) . ' dicatat oleh Super Admin.',
            'dilakukan_oleh'   => $userId,
        ]);

        return redirect()->back()->with('success', 'Transaksi Kas (' . ucfirst($nilaiTipe) . ') berhasil dicatat!');
    }

    /**
     * FR-KAS-03: Export Laporan Keuangan Kas ke Format PDF
     */
    public function exportPdf(Request $request, KasExportService $export)
    {
        // Delegasi ke KasExportService (jalur yang sama dengan panel admin):
        // mendukung filter periode/tahun/bulan dan default tahun berjalan.
        // SEBELUMNYA memuat SELURUH riwayat (1.400+ baris) ke dompdf sehingga
        // server kehabisan memori → HTTP 500 dengan badan kosong.
        $period = $request->query('period');
        $startDate = $request->query('tanggal_mulai') ?: $request->query('start_date');
        $endDate = $request->query('tanggal_selesai') ?: $request->query('end_date');
        $tahun = $request->query('tahun') ? (int) $request->query('tahun') : null;
        $bulan = $request->query('bulan') ? (int) $request->query('bulan') : null;

        $riwayatKas = $export->transaksi($period, $startDate, $endDate, null, $tahun, $bulan);
        $ringkasan = $export->ringkasan($riwayatKas, (float) $this->kasService->hitungTotalSaldo());
        $labelPeriode = $export->labelPeriode($period, $startDate, $endDate, $tahun, $bulan);

        $pdf = $export->pdf($riwayatKas, $ringkasan, ['periode' => $labelPeriode]);
        $fileName = 'Laporan-Kas-DKM-Hub-' . date('Y-m-d') . '.pdf';

        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
    }

    /**
     * FR-KAS-03: Export Laporan Keuangan Kas ke Format Excel (XLS)
     * Filter opsional: ?period=monthly|yearly atau ?start_date=&end_date=
     * (lihat KasExportService — dipakai bersama panel admin & endpoint bot).
     */
    public function exportExcel(Request $request, KasExportService $export)
    {
        $period = $request->query('period');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $tahun = $request->query('tahun') ? (int) $request->query('tahun') : null;
        $bulan = $request->query('bulan') ? (int) $request->query('bulan') : null;

        $riwayatKas = $export->transaksi($period, $startDate, $endDate, null, $tahun, $bulan);
        $ringkasan = $export->ringkasan($riwayatKas, (float) $this->kasService->hitungTotalSaldo());
        $labelPeriode = $export->labelPeriode($period, $startDate, $endDate, $tahun, $bulan);

        // Excel ASLI (.xlsx) dengan fallback .xls HTML (revisi 2026-09-17)
        $xlsx = $export->xlsx($riwayatKas, $ringkasan, ['periode' => $labelPeriode]);

        if ($xlsx !== null) {
            $fileName = 'Laporan-Kas-DKM-Hub-' . date('Y-m-d') . '.xlsx';

            return response($xlsx)
                ->header('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"');
        }

        $html = $export->html($riwayatKas, $ringkasan, ['periode' => $labelPeriode]);
        $fileName = 'Laporan-Kas-DKM-Hub-' . date('Y-m-d') . '.xls';

        return response($html)
            ->header('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
}