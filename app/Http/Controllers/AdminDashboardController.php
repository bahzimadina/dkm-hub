<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\KasTransaksi;
use App\Models\Zakat;
use App\Models\PetugasJumatan;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->route('tab') ?? $request->query('tab', 'ringkasan');

        // Total Pengguna
        $totalPengguna = User::count();
        $penggunaAktif = User::where('status', 'aktif')->count();
        $penggunaNonaktif = User::where('status', 'nonaktif')->count();
        $penggunaBaruBulanIni = User::whereMonth('created_at', Carbon::now()->month)
                                    ->whereYear('created_at', Carbon::now()->year)
                                    ->count();

        // Kas Masuk Bulan Ini
        $kasBulanIni = KasTransaksi::where('tipe', 'pemasukan')
                                   ->whereMonth('tanggal', Carbon::now()->month)
                                   ->whereYear('tanggal', Carbon::now()->year)
                                   ->sum('nominal');
        $kasBulanLalu = KasTransaksi::where('tipe', 'pemasukan')
                                    ->whereMonth('tanggal', Carbon::now()->subMonth()->month)
                                    ->whereYear('tanggal', Carbon::now()->subMonth()->year)
                                    ->sum('nominal');
        
        $persentaseKas = 100;
        if ($kasBulanLalu > 0) {
            $persentaseKas = (($kasBulanIni - $kasBulanLalu) / $kasBulanLalu) * 100;
        } elseif ($kasBulanIni == 0 && $kasBulanLalu == 0) {
            $persentaseKas = 0;
        }

        // Pengeluaran Kas Bulan Ini & Bulan Lalu
        $pengeluaranBulanIni = KasTransaksi::where('tipe', 'pengeluaran')
                                           ->whereMonth('tanggal', Carbon::now()->month)
                                           ->whereYear('tanggal', Carbon::now()->year)
                                           ->sum('nominal');
        $pengeluaranBulanLalu = KasTransaksi::where('tipe', 'pengeluaran')
                                            ->whereMonth('tanggal', Carbon::now()->subMonth()->month)
                                            ->whereYear('tanggal', Carbon::now()->subMonth()->year)
                                            ->sum('nominal');

        $persentasePengeluaran = 100;
        if ($pengeluaranBulanLalu > 0) {
            $persentasePengeluaran = (($pengeluaranBulanIni - $pengeluaranBulanLalu) / $pengeluaranBulanLalu) * 100;
        } elseif ($pengeluaranBulanIni == 0 && $pengeluaranBulanLalu == 0) {
            $persentasePengeluaran = 0;
        }

        // Rasio Persentase Pengeluaran terhadap Pemasukan Bulan Ini
        $persentasePengeluaranDariPemasukan = 0;
        if ($kasBulanIni > 0) {
            $persentasePengeluaranDariPemasukan = ($pengeluaranBulanIni / $kasBulanIni) * 100;
        }

        // Pendaftaran Zakat
        $totalZakat = Zakat::count();
        // Zakat ditautkan dengan TransaksiTransfer untuk status verifikasinya
        // F-BUG (crosscheck owner 2026-10-16): konsisten dgn perbaikan di
        // AdminIntegrasiController/AdminZakatController -- "pending" cuma
        // yg sudah ada bukti upload, biar angka di dashboard match dgn apa
        // yg benar2 muncul begitu diklik ke halaman verifikasi.
        $zakatPending = Zakat::whereHas('transaksiTransfer', function ($q) {
            $q->where('status_verifikasi', 'pending')->whereNotNull('bukti_transfer_url');
        })->count();

        // Jumatan Minggu Ini
        // F-BUG (crosscheck owner 2026-10-16): Carbon::next(FRIDAY) SELALU
        // skip hari ini walau hari ini sudah Jumat -- bikin kartu dashboard
        // nampilin Jumat MINGGU DEPAN padahal "hari ini" sendiri Jumat.
        // Pola fix yg benar SUDAH ada di MasjidApiController & FaqService,
        // cuma kelewatan di sini.
        $now = Carbon::now();
        $nextFriday = ($now->isFriday() ? $now->copy() : $now->next(Carbon::FRIDAY))->format('Y-m-d');
        $khatibMingguIni = PetugasJumatan::where('tanggal_jadwal', $nextFriday)
                                         ->where('jabatan', 'khatib')
                                         ->first();

        // Aktivitas Terbaru (Simulasi menyatukan dari berbagai tabel)
        // KasTransaksi tidak pakai created_at, jadi pakai tanggal
        $recentKas = KasTransaksi::latest('tanggal')->take(2)->get()->map(function($item) {
            return [
                'icon' => 'account_balance_wallet',
                'color' => $item->tipe === 'pemasukan' ? 'text-emerald-600 bg-emerald-50' : 'text-rose-600 bg-rose-50',
                'title' => 'Input Kas ' . ucfirst($item->tipe),
                'desc' => $item->keterangan . ' — Rp ' . number_format($item->nominal, 0, ',', '.'),
                'time' => Carbon::parse($item->tanggal)->diffForHumans(),
                'created_at' => Carbon::parse($item->tanggal)
            ];
        });

        // Zakat juga menggunakan tanggal
        $recentZakat = Zakat::latest('tanggal')->take(2)->get()->map(function($item) {
            return [
                'icon' => 'volunteer_activism',
                'color' => 'text-violet-600 bg-violet-50',
                'title' => 'Pendaftaran Zakat Baru',
                'desc' => ucfirst($item->jenis) . ' — ' . $item->nama_jiwa_keluarga . ' • Rp ' . number_format($item->nominal, 0, ',', '.'),
                'time' => Carbon::parse($item->tanggal)->diffForHumans(),
                'created_at' => Carbon::parse($item->tanggal)
            ];
        });

        // User pakai created_at
        $recentUsers = User::latest('created_at')->take(1)->get()->map(function($item) {
            return [
                'icon' => 'person_add',
                'color' => 'text-blue-600 bg-blue-50',
                'title' => 'Pengguna baru ditambahkan',
                'desc' => ucfirst($item->role) . ' — ' . $item->nama . ' (' . $item->kontak . ')',
                'time' => $item->created_at->diffForHumans(),
                'created_at' => clone $item->created_at
            ];
        });

        $recentActivities = $recentKas->concat($recentZakat)->concat($recentUsers)
                                      ->sortByDesc('created_at')
                                      ->values();

        return view('admin.dashboard', compact(
            'tab',
            'totalPengguna', 'penggunaAktif', 'penggunaNonaktif', 'penggunaBaruBulanIni',
            'kasBulanIni', 'persentaseKas',
            'pengeluaranBulanIni', 'persentasePengeluaran', 'persentasePengeluaranDariPemasukan',
            'totalZakat', 'zakatPending',
            'khatibMingguIni', 'nextFriday',
            'recentActivities'
        ));
    }

    public function getChartData(Request $request)
    {
        $filter = $request->query('filter', 'bulanan'); // harian, mingguan, bulanan
        
        $labels = [];
        $masuk = [];
        $keluar = [];

        if ($filter === 'harian') {
            // 7 Hari Terakhir
            for ($i = 6; $i >= 0; $i--) {
                $date = Carbon::today()->subDays($i);
                $labels[] = $date->translatedFormat('d M');
                
                $masuk[] = KasTransaksi::where('tipe', 'pemasukan')
                            ->whereDate('tanggal', $date)
                            ->sum('nominal');
                $keluar[] = KasTransaksi::where('tipe', 'pengeluaran')
                            ->whereDate('tanggal', $date)
                            ->sum('nominal');
            }
        } elseif ($filter === 'mingguan') {
            // 4 Minggu Terakhir (Bulan Ini)
            for ($i = 3; $i >= 0; $i--) {
                $startOfWeek = Carbon::today()->startOfWeek()->subWeeks($i);
                $endOfWeek = $startOfWeek->copy()->endOfWeek();
                $labels[] = 'Mg ' . (4 - $i);
                
                $masuk[] = KasTransaksi::where('tipe', 'pemasukan')
                            ->whereBetween('tanggal', [$startOfWeek, $endOfWeek])
                            ->sum('nominal');
                $keluar[] = KasTransaksi::where('tipe', 'pengeluaran')
                            ->whereBetween('tanggal', [$startOfWeek, $endOfWeek])
                            ->sum('nominal');
            }
        } else {
            // Bulanan (6 Bulan Terakhir)
            for ($i = 5; $i >= 0; $i--) {
                $month = Carbon::now()->subMonths($i);
                $labels[] = $month->translatedFormat('M Y');
                
                $masuk[] = KasTransaksi::where('tipe', 'pemasukan')
                            ->whereMonth('tanggal', $month->month)
                            ->whereYear('tanggal', $month->year)
                            ->sum('nominal');
                $keluar[] = KasTransaksi::where('tipe', 'pengeluaran')
                            ->whereMonth('tanggal', $month->month)
                            ->whereYear('tanggal', $month->year)
                            ->sum('nominal');
            }
        }

        return response()->json([
            'labels' => $labels,
            'masuk' => $masuk,
            'keluar' => $keluar
        ]);
    }
}
