<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Setting;
use App\Models\Zakat;
use App\Services\PublicMasjidService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MobileAppController extends Controller
{
    public function __construct(
        protected PublicMasjidService $masjid
    ) {}

    public function index(): View
    {
        // Ambil agenda aktif dan terdokumentasi yang sinkron dengan query PublicMasjidService
        $events = $this->masjid->upcomingEvents(5);

        // Ringkasan keuangan kas secara realtime langsung dari database
        $finance = $this->masjid->financeReport();

        return view('app.home', compact('events', 'finance'));
    }

    public function agenda(): View
    {
        // Seluruh agenda aktif dan arsip kegiatan untuk tampilan PWA agenda
        $events = $this->masjid->upcomingEvents(50);

        return view('app.agenda', compact('events'));
    }

    public function quran(): View
    {
        return view('app.quran.index');
    }

    public function quranSurah(int|string $id): View
    {
        return view('app.quran.surah', compact('id'));
    }

    public function quranJuz(int|string $id): View
    {
        return view('app.quran.juz', compact('id'));
    }

    public function kiblat(): View
    {
        return view('app.kiblat');
    }

    public function tasbih(): View
    {
        return view('app.tasbih');
    }

    public function doa(): View
    {
        return view('app.doa');
    }

    public function donasi(): View
    {
        // Rekening bank aktif dari kas dompet yang tersimpan di database
        $bankAccounts = KasDompet::where('is_active', true)
            ->whereNotNull('nomor_rekening')
            ->where('nomor_rekening', '!=', '')
            ->get();

        return view('app.donasi', compact('bankAccounts'));
    }

    public function jadwalSholat(Request $request): View
    {
        $now = now();
        $selectedYear = (int) $request->input('year', $now->year);
        $selectedMonth = (int) $request->input('month', $now->month);

        $monthOptions = [];
        for ($i = 0; $i < 6; $i++) {
            $dt = $now->copy()->addMonths($i);
            $monthOptions[] = [
                'month' => $dt->month,
                'year' => $dt->year,
                'label' => $dt->locale('id')->translatedFormat('F Y'),
                'short_label' => $dt->locale('id')->translatedFormat('M Y'),
                'is_current' => $dt->isCurrentMonth(),
            ];
        }

        return view('app.jadwal-sholat', compact('selectedYear', 'selectedMonth', 'monthOptions'));
    }

    public function laporanAcara(): View
    {
        $pastEvents = Event::where('status', 'aktif')
            ->where('tampil_di_publik', true)
            ->where(function ($q) {
                $q->where('tanggal_mulai', '<', now())
                    ->orWhere('tanggal_selesai', '<', now());
            })
            ->latest('tanggal_mulai')
            ->limit(10)
            ->get();

        return view('app.laporan.acara', compact('pastEvents'));
    }

    public function laporanKas(): View
    {
        // Laporan kas dinamis langsung dari database
        $finance = $this->masjid->financeReport();

        $recentTransactions = KasTransaksi::with('dompet')
            ->latest('tanggal')
            ->latest('id')
            ->limit(20)
            ->get();

        return view('app.laporan.kas', compact('finance', 'recentTransactions'));
    }

    public function laporanZis(): View
    {
        // Rekapitulasi ZIS dinamis langsung dari database
        // Transaksi valid: pembayaran tunai/tatap muka (transaksi_transfer_id is null) ATAU transfer terverifikasi
        $validQuery = Zakat::query()->where(function ($q) {
            $q->whereNull('transaksi_transfer_id')
                ->orWhereHas('transaksiTransfer', function ($sub) {
                    $sub->where('status_verifikasi', 'terverifikasi');
                });
        });

        $totalZakat = (float) (clone $validQuery)->sum('nominal');
        $totalFitrahBeras = (float) (clone $validQuery)->where('jenis', 'fitrah')->sum('berat_beras_kg');
        $recentZakat = (clone $validQuery)
            ->latest('tanggal')
            ->limit(10)
            ->get();

        return view('app.laporan.zis', compact('totalZakat', 'totalFitrahBeras', 'recentZakat'));
    }
}
