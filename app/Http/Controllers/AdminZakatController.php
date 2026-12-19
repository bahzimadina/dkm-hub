<?php

namespace App\Http\Controllers;

use App\Models\Zakat;
use App\Models\TransaksiTransfer;
use Illuminate\Http\Request;

class AdminZakatController extends Controller
{
    /**
     * Dashboard Zakat - Statistik & Overview
     */
    public function index()
    {
        // Statistik Zakat Fitrah & Maal (dari tabel zakat)
        $totalFitrah = Zakat::where('jenis', 'fitrah')->count();
        $totalMaal = Zakat::where('jenis', 'maal')->count();

        // Statistik Infak (dari transaksi_transfer, bukan zakat)
        // Infak TIDAK membuat entry di tabel zakat
        $totalInfak = TransaksiTransfer::where('jenis_pembayaran', 'infak')->count();

        // Status Verifikasi (pending, terverifikasi, ditolak)
        // F-BUG (crosscheck owner 2026-10-16): "pending" HARUS cuma hitung
        // transfer yg sudah ada bukti upload -- konsisten dgn verifikasi()
        // di bawah yg cuma nampilkan whereNotNull('bukti_transfer_url').
        $pending = TransaksiTransfer::where('status_verifikasi', 'pending')->whereNotNull('bukti_transfer_url')->count();
        $verified = TransaksiTransfer::where('status_verifikasi', 'terverifikasi')->count();
        $rejected = TransaksiTransfer::where('status_verifikasi', 'ditolak')->count();

        // Transaksi Terbaru (Zakat only, 10 records dengan eager loading)
        $recentTransactions = Zakat::with('transaksiTransfer', 'creator')
            ->latest('tanggal')
            ->limit(10)
            ->get();

        // Chart Data: 6 bulan terakhir
        $chartData = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $label = $month->format('M Y');

            // Zakat Fitrah & Maal per bulan (dari tabel zakat)
            $fitrah = Zakat::where('jenis', 'fitrah')
                ->whereMonth('tanggal', $month->month)
                ->whereYear('tanggal', $month->year)
                ->count();

            $maal = Zakat::where('jenis', 'maal')
                ->whereMonth('tanggal', $month->month)
                ->whereYear('tanggal', $month->year)
                ->count();

            // Infak per bulan (dari transaksi_transfer)
            $infak = TransaksiTransfer::where('jenis_pembayaran', 'infak')
                ->whereMonth('created_at', $month->month)
                ->whereYear('created_at', $month->year)
                ->count();

            $chartData[] = [
                'label' => $label,
                'fitrah' => $fitrah,
                'maal' => $maal,
                'infak' => $infak,
            ];
        }

        return view('admin.zakat.index', compact(
            'totalFitrah',
            'totalMaal',
            'totalInfak',
            'pending',
            'verified',
            'rejected',
            'recentTransactions',
            'chartData'
        ));
    }

    /**
     * Data Zakat - List dengan Filter & Pagination
     * Include Infak dari TransaksiTransfer
     */
    public function data(Request $request)
    {
        $jenisFilter = $request->filled('jenis') ? $request->jenis : null;

        if ($jenisFilter === 'infak') {
            // Query Infak from TransaksiTransfer only
            $query = TransaksiTransfer::query()->where('jenis_pembayaran', 'infak');

            // Filter: Tanggal Range (use created_at for TransaksiTransfer)
            if ($request->filled('tanggal_dari')) {
                $query->whereDate('created_at', '>=', $request->tanggal_dari);
            }
            if ($request->filled('tanggal_sampai')) {
                $query->whereDate('created_at', '<=', $request->tanggal_sampai);
            }

            // Filter: Status Transfer
            if ($request->filled('status')) {
                $status = $request->status;
                if ($status !== 'no_transfer') {
                    $query->where('status_verifikasi', $status);
                }
                // Note: Infak never has 'no_transfer' since it's always via TransaksiTransfer
            }

            $infakTransfers = $query->latest('created_at')->paginate(15);

            // Transform infak transfers to match zakat structure for view
            $zakats = $infakTransfers;
            $zakats->getCollection()->transform(function ($transfer) {
                $transfer->jenis = 'infak';
                $transfer->nama_jiwa_keluarga = 'Donatur Infak';
                $transfer->alamat = null; // Infak doesn't have alamat
                $transfer->tanggal = $transfer->created_at;
                $transfer->berat_beras = null; // Infak doesn't have beras
                $transfer->transaksiTransfer = $transfer; // Self reference for status
                return $transfer;
            });
        } elseif (in_array($jenisFilter, ['fitrah', 'maal'])) {
            // Query Zakat Fitrah/Maal only
            $query = Zakat::query()->where('jenis', $jenisFilter);

            // Filter: Tanggal Range
            if ($request->filled('tanggal_dari')) {
                $query->whereDate('tanggal', '>=', $request->tanggal_dari);
            }
            if ($request->filled('tanggal_sampai')) {
                $query->whereDate('tanggal', '<=', $request->tanggal_sampai);
            }

            // Filter: Status Transfer
            if ($request->filled('status')) {
                $status = $request->status;

                if ($status === 'no_transfer') {
                    $query->whereNull('transaksi_transfer_id');
                } else {
                    $query->whereHas('transaksiTransfer', function ($q) use ($status) {
                        $q->where('status_verifikasi', $status);
                    });
                }
            }

            $zakats = $query->with('transaksiTransfer', 'creator')
                ->latest('tanggal')
                ->paginate(15);
        } else {
            // "Semua Jenis" - Union Zakat + Infak
            // Get Zakat data first
            $zakatQuery = Zakat::query();
            
            // Filter: Tanggal Range for Zakat
            if ($request->filled('tanggal_dari')) {
                $zakatQuery->whereDate('tanggal', '>=', $request->tanggal_dari);
            }
            if ($request->filled('tanggal_sampai')) {
                $zakatQuery->whereDate('tanggal', '<=', $request->tanggal_sampai);
            }

            // Filter: Status Transfer for Zakat
            if ($request->filled('status')) {
                $status = $request->status;

                if ($status === 'no_transfer') {
                    $zakatQuery->whereNull('transaksi_transfer_id');
                } else {
                    $zakatQuery->whereHas('transaksiTransfer', function ($q) use ($status) {
                        $q->where('status_verifikasi', $status);
                    });
                }
            }

            $zakatData = $zakatQuery->with('transaksiTransfer', 'creator')->get();

            // Get Infak data
            $infakQuery = TransaksiTransfer::where('jenis_pembayaran', 'infak');

            // Filter: Tanggal Range for Infak
            if ($request->filled('tanggal_dari')) {
                $infakQuery->whereDate('created_at', '>=', $request->tanggal_dari);
            }
            if ($request->filled('tanggal_sampai')) {
                $infakQuery->whereDate('created_at', '<=', $request->tanggal_sampai);
            }

            // Filter: Status Transfer for Infak
            if ($request->filled('status') && $request->status !== 'no_transfer') {
                $infakQuery->where('status_verifikasi', $request->status);
            }

            $infakData = $infakQuery->get();

            // Transform infak to match zakat structure
            $infakData->transform(function ($transfer) {
                $transfer->jenis = 'infak';
                $transfer->nama_jiwa_keluarga = 'Donatur Infak';
                $transfer->alamat = null;
                $transfer->tanggal = $transfer->created_at;
                $transfer->berat_beras = null;
                $transfer->transaksiTransfer = $transfer;
                return $transfer;
            });

            // Combine and sort by ID descending (konsisten dengan verifikasi page)
            // Use ID untuk sort agar konsisten, karena tanggal bisa sama
            $allData = $zakatData->concat($infakData)->sortByDesc('id');

            // Manual pagination
            $perPage = 15;
            $currentPage = request('page', 1);
            $currentPageData = $allData->slice(($currentPage - 1) * $perPage, $perPage);

            $zakats = new \Illuminate\Pagination\LengthAwarePaginator(
                $currentPageData,
                $allData->count(),
                $perPage,
                $currentPage,
                ['path' => request()->url(), 'pageName' => 'page']
            );
            $zakats->appends(request()->query());
        }

        return view('admin.zakat.data', compact('zakats'));
    }

    /**
     * Verifikasi Transfer - Reuse existing view
     * Contract: daftarTransfer, alamatZakat
     */
    public function verifikasi()
    {
        // Ambil HANYA transaksi transfer yang sudah upload bukti (ready untuk review)
        // Filter whereNotNull('bukti_transfer_url') untuk konsistensi dengan data page
        $daftarTransfer = TransaksiTransfer::with('zakat')
            ->whereNotNull('bukti_transfer_url')  // Hanya yang sudah upload bukti
            ->orderBy('id', 'desc')
            ->get();

        // Ambil alamat dari tabel zakat untuk TransaksiTransfer yang terkait zakat
        $alamatZakat = Zakat::whereIn('transaksi_transfer_id', $daftarTransfer->pluck('id'))
            ->pluck('alamat', 'transaksi_transfer_id');

        // Transform untuk menambahkan jenis_display dan nama muzakki
        $daftarTransfer->transform(function ($tf) use ($alamatZakat) {
            // Determine jenis_display based on jenis_pembayaran and related zakat
            if ($tf->jenis_pembayaran === 'infak') {
                $tf->jenis_display = 'INFAK';
                $tf->nama_muzakki = 'Donatur Infak';
                $tf->alamat_muzakki = null;
            } elseif ($tf->zakat) {
                // jenis_pembayaran === 'zakat' AND has related Zakat record
                $tf->jenis_display = strtoupper($tf->zakat->jenis); // FITRAH or MAAL
                $tf->nama_muzakki = $tf->zakat->nama_jiwa_keluarga;
                $tf->alamat_muzakki = $alamatZakat[$tf->id] ?? null;
            } else {
                // Fallback for legacy data without Zakat record
                $tf->jenis_display = 'ZAKAT';
                $tf->nama_muzakki = 'Tidak Diketahui';
                $tf->alamat_muzakki = null;
            }
            return $tf;
        });

        // Reuse existing view
        return view('admin.zakat.verifikasi', compact('daftarTransfer', 'alamatZakat'));
    }

    /**
     * Store Direct (Cash/Rice) Zakat by Marbot / Admin
     */
    public function storeDirect(Request $request)
    {
        $validated = $request->validate([
            'jenis' => 'required|in:fitrah,maal,infak',
            'nama_jiwa_keluarga' => 'required|string|max:150',
            'alamat' => 'nullable|string|max:500',
            'nominal' => 'nullable|numeric|min:0',
            'berat_beras_kg' => 'nullable|numeric|min:0',
            'harga_beras_per_kg' => 'nullable|numeric|min:0',
            'tanggal' => 'required|date',
            'status_verifikasi' => 'nullable|in:menunggu,terverifikasi',
        ]);

        $statusVerifikasi = $validated['status_verifikasi'] ?? 'menunggu';

        // Nilai beras per transaksi (2026-09-23)
        $hargaBeras = (float) ($validated['harga_beras_per_kg'] ?? 0);
        $beratBeras = (float) ($validated['berat_beras_kg'] ?? 0);

        $zakat = Zakat::create([
            'jenis' => $validated['jenis'],
            'nama_jiwa_keluarga' => $validated['nama_jiwa_keluarga'],
            'alamat' => $validated['alamat'] ?? '-',
            'nominal' => $validated['nominal'] ?? 0,
            'berat_beras_kg' => $validated['berat_beras_kg'] ?? null,
            'harga_beras_per_kg' => $hargaBeras > 0 ? $hargaBeras : null,
            'nilai_beras' => ($hargaBeras > 0 && $beratBeras > 0) ? round($hargaBeras * $beratBeras, 2) : null,
            'tanggal' => $validated['tanggal'],
            'created_by' => auth()->id() ?? 1,
            'status_verifikasi' => $statusVerifikasi,
        ]);

        if ($statusVerifikasi === 'terverifikasi' && ($validated['nominal'] ?? 0) > 0) {
            $kasService = app(\App\Services\KasService::class);
            $dompetId = \App\Models\KasDompet::where('tipe_akun', 'tunai')->value('id');
            $kasService->autoEntry(
                $validated['tanggal'],
                (float) $validated['nominal'],
                'Penerimaan Zakat ' . ucfirst($validated['jenis']) . ' Tunai dari ' . $validated['nama_jiwa_keluarga'],
                'marbot_direct_' . $zakat->id,
                auth()->id() ?? 1,
                'pemasukan',
                $dompetId
            );
        }

        $msg = $statusVerifikasi === 'menunggu'
            ? 'Penerimaan Zakat/Infak berhasil didaftarkan dengan status Menunggu Verifikasi. Uang/beras belum dimasukkan ke kas sampai Anda menekan tombol Verifikasi.'
            : 'Penerimaan Zakat/Infak Tunai langsung berhasil dicatat dan diverifikasi ke Kas Dompet!';

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Verifikasi Zakat/Infak Tatap Muka oleh Admin/Marbot
     */
    public function verifikasiTatapMuka($id)
    {
        $zakat = Zakat::findOrFail($id);

        if ($zakat->status_verifikasi === 'terverifikasi') {
            return redirect()->back()->with('error', 'Transaksi zakat ini sudah diverifikasi sebelumnya.');
        }

        $zakat->status_verifikasi = 'terverifikasi';
        $zakat->save();

        // Jika ada uang tunai, baru dimasukkan ke Kas Dompet Tunai sekarang
        if (($zakat->nominal ?? 0) > 0) {
            $kasService = app(\App\Services\KasService::class);
            $dompetId = \App\Models\KasDompet::where('tipe_akun', 'tunai')->value('id');
            $kasService->autoEntry(
                $zakat->tanggal ?? now()->toDateString(),
                (float) $zakat->nominal,
                'Penerimaan Zakat/Infak ' . ucfirst($zakat->jenis) . ' Tunai dari ' . $zakat->nama_jiwa_keluarga,
                'zakat_tatapmuka',
                auth()->id() ?? 1,
                'pemasukan',
                $dompetId
            );
        }

        return redirect()->back()
            ->with('success', 'Zakat/Infak dari ' . $zakat->nama_jiwa_keluarga . ' BERHASIL DIVERIFIKASI! Uang tunai & beras telah resmi dimasukkan ke kas dan terdaftar di gudang.')
            ->with('zakat_id', $zakat->id);
    }

    /**
     * Tolak / Tidak Verifikasi Zakat/Infak Tatap Muka
     */
    public function tolakTatapMuka($id)
    {
        $zakat = Zakat::findOrFail($id);

        $zakat->status_verifikasi = 'ditolak';
        $zakat->save();

        return redirect()->back()->with('success', 'Status pengajuan dari ' . $zakat->nama_jiwa_keluarga . ' diubah menjadi TIDAK TERVERIFIKASI (Ditolak). Data tidak masuk ke kas/beras.');
    }

    /**
     * Halaman Admin & Marbot: Zakat / Infak TATAP MUKA
     */
    public function formTatapMuka()
    {
        $dompetTunai = \App\Models\KasDompet::where('tipe_akun', 'tunai')
            ->orWhere('nama_dompet', 'like', '%tunai%')
            ->orWhere('nama_dompet', 'like', '%infak%')
            ->orderBy('id')
            ->first();

        // Catatan yang dibuat marbot/admin hari ini atau pengajuan tatap muka publik.
        $catatanHariIni = Zakat::whereDate('tanggal', now()->toDateString())
            ->whereNull('transaksi_transfer_id')
            ->orderByRaw("CASE WHEN status_verifikasi = 'menunggu' THEN 1 ELSE 2 END")
            ->orderByDesc('id')
            ->get();

        // Standardisasi legacy (null/empty disamakan terverifikasi)
        $totalNominalHariIni = $catatanHariIni
            ->filter(fn($z) => in_array($z->status_verifikasi, ['terverifikasi', null, '']))
            ->sum('nominal');

        $totalBerasHariIni = $catatanHariIni
            ->filter(fn($z) => in_array($z->status_verifikasi, ['terverifikasi', null, '']))
            ->sum('berat_beras_kg');

        $totalTransaksiHariIni = $catatanHariIni->count();
        $totalMenungguHariIni = $catatanHariIni->where('status_verifikasi', 'menunggu')->count();

        return view('admin.zakat.tatap-muka', compact(
            'dompetTunai',
            'catatanHariIni',
            'totalNominalHariIni',
            'totalBerasHariIni',
            'totalTransaksiHariIni',
            'totalMenungguHariIni'
        ));
    }
}
