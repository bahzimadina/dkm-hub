<?php

namespace App\Http\Controllers;

use App\Models\KasAkun;
use App\Models\KasAuditLog;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Setting;
use App\Services\KasExportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminKasController extends Controller
{
    protected function isMarbotContext(Request $request): bool
    {
        return !$request->is('admin*') || (auth()->check() && auth()->user()->hasRole('marbot'));
    }

    protected function getTunaiDompetId(): int
    {
        // Sumber tunggal ada di KasDompet::dompetTunai() — dipakai juga oleh
        // endpoint chat marbot (FR-WA-05) supaya dompetnya identik.
        return (int) KasDompet::dompetTunai()->id;
    }

    /**
     * Menampilkan dashboard Kas Admin/Marbot (Form Input, Statistik, Grafik, Tabel, Dompet)
     */
    public function index(Request $request)
    {
        $isMarbot = $this->isMarbotContext($request);
        $tunaiId = $this->getTunaiDompetId();

        // 1. Ambil data dompet & hitung total saldo
        if ($isMarbot) {
            $dompets = KasDompet::where('id', $tunaiId)->get();
            $totalSaldo = $dompets->first()?->saldo ?? 0;
        } else {
            $dompets = KasDompet::where('is_active', true)->get();
            $totalSaldo = 0;
            foreach ($dompets as $dompet) {
                $totalSaldo += $dompet->saldo;
            }
        }

        $pemasukanQuery = KasTransaksi::where('tipe', 'pemasukan')
            ->whereMonth('tanggal', Carbon::now()->month)
            ->whereYear('tanggal', Carbon::now()->year);

        $pengeluaranQuery = KasTransaksi::where('tipe', 'pengeluaran')
            ->whereMonth('tanggal', Carbon::now()->month)
            ->whereYear('tanggal', Carbon::now()->year);

        if ($isMarbot) {
            $pemasukanQuery->where('dompet_id', $tunaiId);
            $pengeluaranQuery->where('dompet_id', $tunaiId);
        }

        $pemasukanBulanIni = $pemasukanQuery->sum('nominal');
        $pengeluaranBulanIni = $pengeluaranQuery->sum('nominal');

        // 2. Data Grafik (Arus Kas 30 Hari Terakhir)
        $startDate = Carbon::now()->subDays(29)->startOfDay();
        $endDate = Carbon::now()->endOfDay();

        $dailyStatsQuery = KasTransaksi::select(
            DB::raw('DATE(tanggal) as date'),
            DB::raw("SUM(CASE WHEN tipe = 'pemasukan' THEN nominal ELSE 0 END) as pemasukan"),
            DB::raw("SUM(CASE WHEN tipe = 'pengeluaran' THEN nominal ELSE 0 END) as pengeluaran")
        )->whereBetween('tanggal', [$startDate, $endDate]);

        if ($isMarbot) {
            $dailyStatsQuery->where('dompet_id', $tunaiId);
        } elseif ($request->filled('dompet_id')) {
            $dailyStatsQuery->where('dompet_id', $request->dompet_id);
        }

        $dailyStats = $dailyStatsQuery->groupBy('date')->orderBy('date')->get()->keyBy('date');

        $chartLabels = [];
        $chartPemasukan = [];
        $chartPengeluaran = [];

        for ($i = 0; $i < 30; $i++) {
            $dateStr = $startDate->copy()->addDays($i)->format('Y-m-d');
            $label = $startDate->copy()->addDays($i)->format('d M');
            $chartLabels[] = $label;
            $chartPemasukan[] = $dailyStats->has($dateStr) ? $dailyStats[$dateStr]->pemasukan : 0;
            $chartPengeluaran[] = $dailyStats->has($dateStr) ? $dailyStats[$dateStr]->pengeluaran : 0;
        }

        // 3. Tabel Riwayat Transaksi dengan Filter
        $query = KasTransaksi::with([
            'creator',
            'dompet',
            'akun',
            'auditLogs' => function ($q) {
                $q->orderBy('created_at', 'desc')->with('pelaku');
            }
        ]);

        if ($isMarbot) {
            $query->where('dompet_id', $tunaiId);
        } elseif ($request->filled('dompet_id')) {
            $query->where('dompet_id', $request->dompet_id);
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }
        if ($request->filled('akun_id')) {
            $query->where('akun_id', $request->akun_id);
        }
        if ($request->filled('keterangan')) {
            $query->where('keterangan', 'like', '%' . $request->keterangan . '%');
        }
        if ($request->filled('tanggal_mulai') && $request->filled('tanggal_selesai')) {
            $query->whereBetween('tanggal', [$request->tanggal_mulai, $request->tanggal_selesai]);
        } elseif ($request->filled('tanggal_mulai')) {
            $query->where('tanggal', '>=', $request->tanggal_mulai);
        } elseif ($request->filled('tanggal_selesai')) {
            $query->where('tanggal', '<=', $request->tanggal_selesai);
        }

        // Filter tahun/bulan — data migrasi SAHABAT memuat 2 tahun (2025 & 2026).
        if ($request->filled('tahun')) {
            $query->whereYear('tanggal', (int) $request->tahun);
        }
        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal', (int) $request->bulan);
        }

        $riwayatTransaksi = $query->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->paginate(15)->withQueryString();

        $akuns = KasAkun::orderBy('kode')->get();

        // Daftar tahun yang tersedia untuk dropdown filter (data migrasi: 2025 & 2026).
        $daftarTahun = KasTransaksi::daftarTahun();

        // Daftar agenda untuk pilihan pada form input transaksi (laporan per event otomatis).
        $daftarAgenda = \App\Models\Event::query()
            ->orderByDesc('tanggal_mulai')
            ->limit(300)
            ->get(['id', 'nama']);

        return view('admin.kas.index', compact(
            'dompets',
            'totalSaldo',
            'pemasukanBulanIni',
            'pengeluaranBulanIni',
            'chartLabels',
            'chartPemasukan',
            'chartPengeluaran',
            'riwayatTransaksi',
            'akuns',
            'daftarTahun',
            'daftarAgenda',
            'isMarbot'
        ));
    }

    /**
     * FR-KAS-03: Export Excel laporan kas dari panel admin.
     * Dipisah dari KasController supaya filter dompet/kategori panel admin
     * ikut terbawa (route `/admin/kas/export/excel` sebelumnya menunjuk method
     * yang TIDAK ADA → 500).
     */
    public function exportExcel(Request $request, KasExportService $export)
    {
        $isMarbot = $this->isMarbotContext($request);
        $tunaiId = $this->getTunaiDompetId();

        $dompetId = $isMarbot
            ? $tunaiId
            : ($request->filled('dompet_id') ? (int) $request->dompet_id : null);

        $period = $request->query('period');
        $startDate = $request->query('tanggal_mulai') ?: $request->query('start_date');
        $endDate = $request->query('tanggal_selesai') ?: $request->query('end_date');
        $tahun = $request->query('tahun') ? (int) $request->query('tahun') : null;
        $bulan = $request->query('bulan') ? (int) $request->query('bulan') : null;

        $riwayatKas = $export->transaksi($period, $startDate, $endDate, $dompetId, $tahun, $bulan);
        $ringkasan = $export->ringkasan($riwayatKas, (float) $this->totalSaldoUntuk($isMarbot, $tunaiId));
        $labelPeriode = $export->labelPeriode($period, $startDate, $endDate, $tahun, $bulan);

        // Excel ASLI (.xlsx) — revisi 2026-09-17; fallback .xls HTML bila
        // ekstensi zip PHP tidak aktif.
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

    /**
     * Saldo acuan laporan: marbot = dompet tunai, admin = seluruh dompet aktif.
     */
    protected function totalSaldoUntuk(bool $isMarbot, int $tunaiId): float
    {
        if ($isMarbot) {
            return (float) (KasDompet::where('id', $tunaiId)->first()?->saldo ?? 0);
        }

        return (float) KasDompet::where('is_active', true)->get()->sum('saldo');
    }

    /**
     * Menyimpan transaksi kas dengan dompet_id
     */
    public function store(Request $request, \App\Services\KasService $kasService)
    {
        $isMarbot = $this->isMarbotContext($request);
        if ($isMarbot) {
            $request->merge(['dompet_id' => $this->getTunaiDompetId()]);
        }

        $request->validate([
            'dompet_id' => 'required|exists:kas_dompet,id',
            'akun_id' => 'nullable|exists:kas_akuns,id',
            'tanggal' => 'required|date',
            'kategori' => 'required|in:pemasukan,pengeluaran',
            'nominal' => 'required|numeric|min:1',
            'keterangan' => 'required|string|max:255',
            'sumber' => 'nullable|string|max:50',
            // Agenda/event opsional: kalau dipilih, transaksi ini OTOMATIS masuk
            // ke laporan keuangan agenda tsb (kas_transaksi.event_id).
            'event_id' => 'nullable|exists:events,id',
            'lampiran_nota' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'dompet_id.required' => 'Wajib memilih dompet/rekening.',
            'lampiran_nota.required' => 'Foto nota / bukti transaksi WAJIB diunggah.',
            'lampiran_nota.image' => 'File harus berupa gambar.',
        ]);

        // Cegah saldo dompet jadi negatif (revisi 2026-10-16, laporan owner):
        // pengeluaran tidak boleh melebihi saldo yang tersedia. Pesan ditampilkan
        // lewat dialog overlay Alpine (lihat admin.kas.index), transaksi DITOLAK total.
        if ($request->kategori === 'pengeluaran') {
            $pesan = $kasService->pesanJikaPengeluaranMelebihiSaldo((int) $request->dompet_id, (float) $request->nominal);
            if ($pesan) {
                return redirect()->back()->withInput()->with('dialog_saldo_kurang', $pesan);
            }
        }

        $pathNota = null;
        if ($request->hasFile('lampiran_nota')) {
            $file = $request->file('lampiran_nota');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $pathNota = $file->storeAs('kas/nota', $filename, 'public');
        }

        $transaksi = KasTransaksi::create([
            'dompet_id' => $request->dompet_id,
            'akun_id' => $request->akun_id,
            'tanggal' => $request->tanggal,
            'kategori' => $request->kategori,
            'nominal' => $request->nominal,
            'keterangan' => $request->keterangan,
            'tipe' => $request->kategori,
            'sumber' => $request->sumber ?? 'Kas Umum',
            'event_id' => $request->filled('event_id') ? (int) $request->event_id : null,
            'status_audit' => 'normal',
            'lampiran_nota_url' => $pathNota,
            'created_by' => auth()->id() ?? 1,
        ]);

        KasAuditLog::create([
            'kas_transaksi_id' => $transaksi->id,
            'aksi' => 'created',
            'keterangan_log' => 'Transaksi dicatat.',
            'dilakukan_oleh' => auth()->id() ?? 1,
        ]);

        return redirect()->back()->with('success', 'Transaksi Kas berhasil dicatat.');
    }

    /**
     * DOMPET CRUD: Simpan Dompet Baru (Admin only)
     */
    public function storeDompet(Request $request)
    {
        if ($this->isMarbotContext($request)) {
            abort(403, 'Marbot tidak diizinkan membuat dompet baru.');
        }

        $request->validate([
            'nama_dompet' => 'required|string|max:255',
            'tipe_akun' => 'required|in:tunai,rekening,kencleng,digital,lainnya',
            'nomor_rekening' => 'nullable|string|max:50',
            'atas_nama' => 'nullable|string|max:150',
            'keterangan' => 'nullable|string',
        ]);

        KasDompet::create([
            'nama_dompet' => $request->nama_dompet,
            'tipe_akun' => $request->tipe_akun,
            // Nomor identitas bank (nomor rekening): hanya angka, spasi/tanda hubung dibersihkan.
            'nomor_rekening' => $this->bersihkanNomorRekening($request->nomor_rekening),
            'atas_nama' => $request->atas_nama,
            'keterangan' => $request->keterangan,
            'is_active' => true,
        ]);

        return redirect()->back()->with('success', 'Dompet/Rekening baru berhasil ditambahkan.');
    }

    /**
     * DOMPET CRUD: Update Dompet (Admin only)
     */
    public function updateDompet(Request $request, $id)
    {
        if ($this->isMarbotContext($request)) {
            abort(403, 'Marbot tidak diizinkan mengedit dompet.');
        }

        $dompet = KasDompet::findOrFail($id);

        $request->validate([
            'nama_dompet' => 'required|string|max:255',
            'tipe_akun' => 'required|in:tunai,rekening,kencleng,digital,lainnya',
            'nomor_rekening' => 'nullable|string|max:50',
            'atas_nama' => 'nullable|string|max:150',
            'keterangan' => 'nullable|string',
        ]);

        $dompet->update([
            'nama_dompet' => $request->nama_dompet,
            'tipe_akun' => $request->tipe_akun,
            'nomor_rekening' => $this->bersihkanNomorRekening($request->nomor_rekening),
            'atas_nama' => $request->atas_nama,
            'keterangan' => $request->keterangan,
        ]);

        return redirect()->back()->with('success', 'Dompet/Rekening berhasil diperbarui.');
    }

    /**
     * DOMPET CRUD: Hapus Dompet (Admin only)
     */
    public function destroyDompet(Request $request, $id)
    {
        if ($this->isMarbotContext($request)) {
            abort(403, 'Marbot tidak diizinkan menghapus dompet.');
        }

        $dompet = KasDompet::findOrFail($id);

        // Pengaman (2026-09-22): dompet tidak boleh dihapus sembarangan.
        // 1) Masih ada transaksi → riwayat kas harus utuh (nonaktifkan saja).
        $jumlahTransaksi = KasTransaksi::where('dompet_id', $dompet->id)->count();
        if ($jumlahTransaksi > 0) {
            return redirect()->back()->withErrors([
                'dompet' => "Dompet tidak bisa dihapus: masih ada {$jumlahTransaksi} transaksi di dalamnya. "
                    . 'Gunakan tombol nonaktifkan agar riwayat kas dan laporan tetap utuh.',
            ]);
        }

        // 2) Dompet rekening RESMI (dipakai halaman zakat) → jangan dihapus diam-diam.
        $nomorResmi = trim((string) Setting::get('masjid.rekening_no', ''));
        if ($nomorResmi !== '' && (string) $dompet->nomor_rekening === $nomorResmi) {
            return redirect()->back()->withErrors([
                'dompet' => 'Dompet ini adalah REKENING RESMI yang dipakai halaman zakat. '
                    . 'Ubah dulu rekening resminya di Pengaturan Sistem bila memang ingin diganti.',
            ]);
        }

        // 3) Dompet kas tunai dipakai input marbot & rekap infak Jumat.
        if ($dompet->tipe_akun === 'tunai') {
            return redirect()->back()->withErrors([
                'dompet' => 'Dompet kas tunai tidak boleh dihapus (dipakai input marbot & rekap infak Jumat).',
            ]);
        }

        $dompet->delete();

        return redirect()->back()->with('success', 'Dompet/Rekening berhasil dihapus.');
    }
    /**
     * FR-KAS-03: Export PDF laporan kas dari panel admin.
     */
    public function exportPdf(Request $request, KasExportService $export)
    {
        $isMarbot = $this->isMarbotContext($request);
        $tunaiId = $this->getTunaiDompetId();

        $dompetId = $isMarbot
            ? $tunaiId
            : ($request->filled('dompet_id') ? (int) $request->dompet_id : null);

        $period = $request->query('period');
        $startDate = $request->query('tanggal_mulai') ?: $request->query('start_date');
        $endDate = $request->query('tanggal_selesai') ?: $request->query('end_date');
        $tahun = $request->query('tahun') ? (int) $request->query('tahun') : null;
        $bulan = $request->query('bulan') ? (int) $request->query('bulan') : null;

        $riwayatKas = $export->transaksi($period, $startDate, $endDate, $dompetId, $tahun, $bulan);
        $ringkasan = $export->ringkasan($riwayatKas, (float) $this->totalSaldoUntuk($isMarbot, $tunaiId));
        $labelPeriode = $export->labelPeriode($period, $startDate, $endDate, $tahun, $bulan);

        $pdf = $export->pdf($riwayatKas, $ringkasan, ['periode' => $labelPeriode]);
        $fileName = 'Laporan-Kas-DKM-Hub-' . date('Y-m-d') . '.pdf';

        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $fileName . '"');
    }

    /**
     * Bersihkan "Nomor Identitas Bank" (nomor rekening) sebelum disimpan:
     * hanya angka, spasi/tanda hubung/titik dibuang. Kosong → null.
     */
    private function bersihkanNomorRekening(?string $nomor): ?string
    {
        if ($nomor === null) {
            return null;
        }

        $angka = preg_replace('/[^0-9]/', '', $nomor);

        return $angka === '' ? null : $angka;
    }
}
