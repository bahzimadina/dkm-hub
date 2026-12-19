<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;
use App\Models\KasAkun;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use Carbon\Carbon;

class RekapKeuanganEventController extends Controller
{
    /**
     * FR-EVT-03: Menampilkan Rekap Keuangan per Event & Kategori
     *
     * Menerima parameter filter dari query string dan mengirimkan
     * data yang sudah difilter ke view rekap-keuangan.index.
     */
    public function index(Request $request)
    {
        // 1. Ambil data dropdown untuk form filter
        $events = Event::orderBy('nama', 'asc')->get();
        $kategoriList = KasAkun::orderBy('nama', 'asc')->get();
        $dompetList = KasDompet::orderBy('nama_dompet', 'asc')->get();

        // Ambil daftar tahun unik dari transaksi kas.
        $tahunList = KasTransaksi::daftarTahun()->all();

        if (empty($tahunList)) {
            $currentYear = (int) date('Y');
            $tahunList = range($currentYear, $currentYear - 4);
        }

        // 2. Build query transaksi kas berdasarkan filter
        $query = KasTransaksi::with(['akun', 'dompet']);

        // Filter Search Transaksi (Keterangan, Kategori, Nominal, Akun, Dompet)
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('keterangan', 'like', '%' . $search . '%')
                  ->orWhere('kategori', 'like', '%' . $search . '%')
                  ->orWhere('nominal', 'like', '%' . $search . '%')
                  ->orWhereHas('akun', function ($qAkun) use ($search) {
                      $qAkun->where('nama', 'like', '%' . $search . '%')
                            ->orWhere('kode', 'like', '%' . $search . '%');
                  })
                  ->orWhereHas('dompet', function ($qDompet) use ($search) {
                      $qDompet->where('nama_dompet', 'like', '%' . $search . '%')
                            ->orWhere('nomor_rekening', 'like', '%' . $search . '%');
                  });
            });
        }

        // Filter Rekening / Dompet
        if ($request->filled('dompet_id')) {
            $query->where('dompet_id', $request->dompet_id);
        }

        // Filter berdasarkan Event — kaitan eksplisit `event_id` atau nama event pada `sumber`
        if ($request->filled('event_id')) {
            $targetEvent = Event::find($request->event_id);
            $namaEvent = $targetEvent?->nama;
            $query->where(function ($q) use ($request, $namaEvent) {
                $q->where('kas_transaksi.event_id', (int) $request->event_id);
                if ($namaEvent) {
                    $q->orWhere('kas_transaksi.sumber', $namaEvent)
                      ->orWhere('kas_transaksi.sumber', 'like', '%' . $namaEvent . '%');
                }
            });
        }

        // Filter berdasarkan Kategori / Akun Kas (COA)
        if ($request->filled('kategori_id')) {
            $query->where('akun_id', $request->kategori_id);
        }

        // Filter Periode (1/3/6/12 Bulan, Pilih Tahun) + Custom Date.
        $periode = $request->query('periode');
        $tahun = $request->query('tahun');
        $pakaiCustomDate = $request->filled('tanggal_mulai') || $request->filled('tanggal_selesai');

        if ($pakaiCustomDate) {
            // Filter Tanggal Mulai (Custom Date)
            if ($request->filled('tanggal_mulai')) {
                $query->whereDate('tanggal', '>=', $request->tanggal_mulai);
            }
            // Filter Tanggal Selesai (Custom Date)
            if ($request->filled('tanggal_selesai')) {
                $query->whereDate('tanggal', '<=', $request->tanggal_selesai);
            }
        } else {
            if ($periode === '1_bulan') {
                $query->whereDate('tanggal', '>=', Carbon::now()->subDays(30)->format('Y-m-d'));
            } elseif ($periode === '3_bulan') {
                $query->whereDate('tanggal', '>=', Carbon::now()->subMonths(3)->format('Y-m-d'));
            } elseif ($periode === '6_bulan') {
                $query->whereDate('tanggal', '>=', Carbon::now()->subMonths(6)->format('Y-m-d'));
            } elseif ($periode === '12_bulan') {
                $query->whereDate('tanggal', '>=', Carbon::now()->subMonths(12)->format('Y-m-d'));
            }

            // Tahun: dari preset 'tahun' maupun dropdown tahun yang diisi mandiri
            if (!empty($tahun)) {
                $query->whereYear('tanggal', $tahun);
            }
        }

        $rekapData = $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->get();

        // 3. Hitung ringkasan
        $totalPemasukan = $rekapData->where('tipe', 'pemasukan')->sum('nominal');
        $totalPengeluaran = $rekapData->where('tipe', 'pengeluaran')->sum('nominal');
        $saldoAkhir = $totalPemasukan - $totalPengeluaran;

        // 4. Laporan per EVENT dengan agregasi fleksibel:
        // Menghubungkan kas_transaksi melalui event_id ATAU pencocokan string case-insensitive pada sumber / nama event
        $allEvents = Event::orderBy('nama', 'asc')->get();
        $allKas = KasTransaksi::all();

        $perEvent = $allEvents->map(function ($event) use ($allKas) {
            $namaClean = trim(strtolower($event->nama));
            $eventKey = 'event_' . $event->id;
            
            $transaksiEvent = $allKas->filter(function ($t) use ($event, $namaClean, $eventKey) {
                // 1. Foreign Key eksplisit
                if (!empty($t->event_id) && (int) $t->event_id === (int) $event->id) {
                    return true;
                }

                // 2. Pencocokan string case-insensitive pada 'sumber'
                if (!empty($t->sumber)) {
                    $sumberClean = trim(strtolower($t->sumber));
                    if (!in_array($sumberClean, ['kas_umum', 'manual', 'otomatis', 'kotak_amal', 'kencleng', 'transfer', 'tunai'])) {
                        $sumberNorm = str_replace(['_', '-'], ' ', $sumberClean);
                        $namaNorm = str_replace(['_', '-'], ' ', $namaClean);
                        if ($sumberClean === $namaClean
                            || $sumberNorm === $namaNorm
                            || $sumberClean === $eventKey
                            || $sumberClean === (string) $event->id
                            || (strlen($namaNorm) > 3 && str_contains($sumberNorm, $namaNorm))
                            || (strlen($sumberNorm) > 3 && str_contains($namaNorm, $sumberNorm))) {
                            return true;
                        }
                    }
                }

                // 3. Pencocokan nama event pada keterangan (jika nama event cukup spesifik >= 5 karakter)
                if (!empty($t->keterangan) && strlen($namaClean) >= 5) {
                    $ketClean = trim(strtolower($t->keterangan));
                    if (str_contains($ketClean, $namaClean)) {
                        return true;
                    }
                }

                return false;
            });

            $totalMasuk = (float) $transaksiEvent->where('tipe', 'pemasukan')->sum('nominal');
            $totalKeluar = (float) $transaksiEvent->where('tipe', 'pengeluaran')->sum('nominal');
            $saldo = $totalMasuk - $totalKeluar;
            $jumlahTransaksi = $transaksiEvent->count();

            $event->jumlah_transaksi = $jumlahTransaksi;
            $event->jumlah = $jumlahTransaksi;
            $event->total_masuk = $totalMasuk;
            $event->masuk = $totalMasuk;
            $event->total_keluar = $totalKeluar;
            $event->keluar = $totalKeluar;
            $event->saldo = $saldo;

            return $event;
        })->sortByDesc('jumlah_transaksi')->values();

        $activeEventCount = $perEvent->where('jumlah_transaksi', '>', 0)->count();
        $totalEventCount = $perEvent->count();

        return view('rekap-keuangan.index', compact(
            'events',
            'kategoriList',
            'dompetList',
            'tahunList',
            'rekapData',
            'totalPemasukan',
            'totalPengeluaran',
            'saldoAkhir',
            'perEvent',
            'activeEventCount',
            'totalEventCount'
        ));
    }
}
