<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PetugasJumatan;
use App\Models\InfakJumat;
use App\Services\KasService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class JumatanController extends Controller
{
    protected $kasService;

    public function __construct(KasService $kasService)
    {
        $this->kasService = $kasService;
    }

    /**
     * FR-JUM-02: Halaman Publik Jadwal Petugas Shalat Jumat (Minggu Berjalan)
     * Dapat diakses siapa saja tanpa autentikasi, dengan caching mingguan.
     */
    public function publicJadwal()
    {
        $now = Carbon::now();
        $year = $now->year;
        $week = $now->weekOfYear;
        $cacheKey = "jadwal-jumatan-{$year}-{$week}";

        $startOfWeek = $now->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        $endOfWeek = $now->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
        $fridayDate = $now->copy()->startOfWeek(Carbon::MONDAY)->addDays(4);

        // Cache data sampai akhir minggu berjalan
        $cacheExpiry = $now->copy()->endOfWeek(Carbon::SUNDAY);

        $jadwalPetugas = Cache::remember($cacheKey, $cacheExpiry, function () use ($startOfWeek, $endOfWeek) {
            return PetugasJumatan::whereBetween('tanggal_jadwal', [$startOfWeek, $endOfWeek])
                ->get()
                ->sortBy(function ($petugas) {
                    $order = ['khatib' => 1, 'imam' => 2, 'muazin' => 3, 'bilal' => 4];
                    return $order[strtolower($petugas->jabatan)] ?? 99;
                })
                ->values();
        });

        $tanggalJumat = $fridayDate;

        return view('public.jumatan.index', compact('jadwalPetugas', 'tanggalJumat', 'startOfWeek', 'endOfWeek'));
    }

    /**
     * Menampilkan Halaman Manajemen Petugas Jumat (Form + Tabel)
     */
    public function indexPetugas()
    {
        $daftarPetugas = PetugasJumatan::orderBy('tanggal_jadwal', 'desc')->get();
        return view('admin.petugas.index', compact('daftarPetugas'));
    }

    /**
     * FR-JUM-01: Simpan Petugas Jumatan Baru
     */
    public function storePetugas(Request $request)
    {
        $validated = $request->validate([
            'nama'           => 'required|string|max:100',
            'jabatan'        => 'required|in:imam,khatib,muazin,bilal',
            'kontak'         => 'nullable|string|max:30',
            'tanggal_jadwal' => 'required|date',
            'foto'           => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto_url'] = $request->file('foto')->store('petugas_jumatan', 'public');
        }

        PetugasJumatan::create($validated);

        return redirect()->back()->with('success', 'Petugas Jumatan berhasil ditambahkan!');
    }

    /**
     * FR-JUM-02: Update Data Petugas Jumatan
     */
    public function updatePetugas(Request $request, $id)
    {
        $petugas = PetugasJumatan::findOrFail($id);

        $validated = $request->validate([
            'nama'           => 'required|string|max:100',
            'jabatan'        => 'required|in:imam,khatib,muazin,bilal',
            'kontak'         => 'nullable|string|max:30',
            'tanggal_jadwal' => 'required|date',
            'foto'           => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            // Hapus foto lama jika ada
            if ($petugas->foto_url && Storage::disk('public')->exists($petugas->foto_url)) {
                Storage::disk('public')->delete($petugas->foto_url);
            }
            $validated['foto_url'] = $request->file('foto')->store('petugas_jumatan', 'public');
        }

        $petugas->update($validated);

        return redirect()->back()->with('success', 'Data petugas berhasil diperbarui!');
    }

    /**
     * Menghapus Data Petugas Jumatan
     */
    public function destroyPetugas($id)
    {
        $petugas = PetugasJumatan::findOrFail($id);
        if ($petugas->foto_url && Storage::disk('public')->exists($petugas->foto_url)) {
            Storage::disk('public')->delete($petugas->foto_url);
        }
        $petugas->delete();

        return redirect()->back()->with('success', 'Petugas berhasil dihapus!');
    }

    /**
     * FR-JUM-03: Menampilkan Halaman Manajemen Shalat Jumat (Jadwal + Rekap)
     */
    public function indexInfak(Request $request)
    {
        $infakService = app(\App\Services\InfakJumatService::class);

        // Baris rekap kosong (Rp 0) dilewati supaya kartu ringkasan tidak
        // menampilkan "rekap Rp 0" (BUG audit bot 2026-09-17).
        //
        // Perbaikan 2026-09-18: angka kartu DIGABUNG per tanggal (`rekapTerakhir`)
        // — dulu hanya baris terakhir yang dibaca sehingga hasilnya bisa lebih
        // kecil dari kenyataan bila satu tanggal punya beberapa baris rekap.
        $rekapTerakhir = $infakService->rekapTerakhir();

        $infakTerakhir = $rekapTerakhir['model'] ?? null;
        $tambahanOtomatisTerakhir = $rekapTerakhir['kas_tunai_otomatis'] ?? 0.0;
        $totalTunaiTerakhir = $rekapTerakhir['total_tunai'] ?? 0.0;
        $totalTransferTerakhir = $rekapTerakhir['jumlah_transfer'] ?? 0.0;
        $totalRekapTerakhir = $rekapTerakhir['total'] ?? 0.0;
        $jumlahBarisTerakhir = $rekapTerakhir['jumlah_baris'] ?? 0;
        $tanggalKembar = $infakService->tanggalKembar();

        // PRIORITAS 2: Tabel Riwayat Infak Lengkap dengan Pagination
        $riwayatInfak = InfakJumat::orderBy('tanggal', 'desc')->paginate(10);

        $jadwalPetugas = PetugasJumatan::orderBy('tanggal_jadwal', 'desc')->get();

        // PRIORITAS 3: Filter Tanggal Petugas
        $daftarTanggal = PetugasJumatan::select('tanggal_jadwal')
            ->distinct()
            ->orderBy('tanggal_jadwal', 'desc')
            ->pluck('tanggal_jadwal');

        $fridayDate = Carbon::now()->startOfWeek(Carbon::MONDAY)->addDays(4)->toDateString();

        $selectedTanggal = $request->query('tanggal');
        if ($selectedTanggal === null) {
            $selectedTanggal = $daftarTanggal->contains($fridayDate)
                ? $fridayDate
                : ($daftarTanggal->first() ?? $fridayDate);
        }

        return view('admin.jumatan.index', compact(
            'infakTerakhir',
            'riwayatInfak',
            'jadwalPetugas',
            'daftarTanggal',
            'selectedTanggal',
            'fridayDate',
            'tambahanOtomatisTerakhir',
            'totalTunaiTerakhir',
            'totalTransferTerakhir',
            'totalRekapTerakhir',
            'jumlahBarisTerakhir',
            'tanggalKembar'
        ))->with('warnaFlyer', app(\App\Services\DynamicThemeService::class)->warnaUntukFlyer());
    }

    /**
     * Poin 2 audit bot (2026-09-17): hitung ulang rekap infak Jumat dari kas tunai.
     * Idempoten — nilai ditimpa (SET), bukan ditambah, jadi aman ditekan berkali-kali.
     */
    public function hitungUlangRekap()
    {
        if (! auth()->user() || ! auth()->user()->hasRole('super_admin')) {
            abort(403, 'Hanya Super Admin yang diizinkan menghitung ulang rekap infak Jumat.');
        }

        $hasil = app(\App\Services\InfakJumatService::class)->hitungUlangMingguTerakhir(5);

        $total = array_sum(array_column($hasil, 'tambahan'));
        $adaTambahan = count(array_filter($hasil, fn ($h) => $h['tambahan'] > 0));

        // Perbaikan 2026-09-18: baris kembar pada satu tanggal ikut digabung di sini.
        $digabung = array_sum(array_column($hasil, 'baris_kembar_digabung'));
        $catatanKembar = $digabung > 0
            ? sprintf(' %d baris kembar pada tanggal yang sama digabung.', $digabung)
            : '';

        return redirect()->back()->with('success', sprintf(
            'Rekap dihitung ulang dari kas tunai: %d dari %d Jumat ada tambahan, total Rp %s.%s',
            $adaTambahan,
            count($hasil),
            number_format($total, 0, ',', '.'),
            $catatanKembar
        ));
    }

    /**
     * FR-JUM-03 & FR-KAS-02: Simpan Rekap Infak Jumat
     */
    public function storeInfak(Request $request)
    {
        // PRIORITAS 1: Server-side Role Check (Super Admin Only)
        if (!auth()->user() || !auth()->user()->hasRole('super_admin')) {
            abort(403, 'Hanya Super Admin yang diizinkan menginput rekap infak Jumat.');
        }

        $validated = $request->validate([
            'tanggal'         => 'required|date',
            'jumlah_tunai'    => 'required|numeric|min:0',
            'jumlah_transfer' => 'required|numeric|min:0',
        ]);

        $userId = auth()->id() ?? 1;
        $totalInfak = $validated['jumlah_tunai'] + $validated['jumlah_transfer'];

        $infakService = app(\App\Services\InfakJumatService::class);
        $digabung = false;

        DB::transaction(function () use ($validated, $totalInfak, $userId, $infakService, &$digabung) {
            $kas = $this->kasService->autoEntry(
                $validated['tanggal'],
                $totalInfak,
                'Penerimaan Infak Jumat tanggal ' . $validated['tanggal'],
                'auto_infak_jumat',
                $userId
            );

            // Anti baris kembar (perbaikan 2026-09-18): kalau tanggal itu SUDAH
            // punya baris rekap (mis. petugas menyetor kedua kalinya), nilainya
            // ditambahkan ke baris yang sama — bukan membuat baris baru.
            $hasil = $infakService->catatManual(
                $validated['tanggal'],
                (float) $validated['jumlah_tunai'],
                (float) $validated['jumlah_transfer'],
                $kas->id,
                (int) $userId
            );

            $digabung = $hasil['digabung'];
        });

        // Segarkan angka otomatis (entri kas marbot bertanda infak Jumat) untuk
        // tanggal itu, supaya kartu & balasan bot langsung ikut angka terbaru.
        $infakService->setelahKasBerubah(null, $validated['tanggal']);

        if ($digabung) {
            $rekap = $infakService->rekapTanggal($validated['tanggal']);

            return redirect()->back()->with('success', sprintf(
                'Tanggal %s sudah ada rekap — setoran ini DITAMBAHKAN ke baris tanggal tersebut (tidak ada baris kembar) dan tetap tercatat ke Kas. Total tunai sekarang Rp %s, transfer Rp %s.',
                $rekap['tanggal'] ?? $validated['tanggal'],
                number_format($rekap['total_tunai'] ?? 0, 0, ',', '.'),
                number_format($rekap['jumlah_transfer'] ?? 0, 0, ',', '.')
            ));
        }

        return redirect()->back()->with('success', 'Rekap Infak Jumat berhasil disimpan dan tercatat ke Kas!');
    }

    /**
     * FR-JUM-04: Generate & Download PDF Flyer Shalat Jumat (Server-side)
     * Endpoint: GET /ui/jumatan/{tanggal}/flyer
     */
    public function downloadFlyerPdf($tanggal)
    {
        $petugasList = PetugasJumatan::where('tanggal_jadwal', $tanggal)
            ->orderByRaw("CASE jabatan
                WHEN 'khatib' THEN 1
                WHEN 'imam'   THEN 2
                WHEN 'muazin' THEN 3
                WHEN 'bilal'  THEN 4
                ELSE 99 END")
            ->get();

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.flyer-jumat', [
            'tanggal'     => $tanggal,
            'petugasList' => $petugasList,
            'warnaFlyer'  => app(\App\Services\DynamicThemeService::class)->warnaUntukFlyer(),
        ])
        ->setPaper('a5', 'portrait')
        ->setOption(['dpi' => 150, 'isHtml5ParserEnabled' => true, 'isRemoteEnabled' => false]);

        return $pdf->download("Flyer-Jumat-{$tanggal}.pdf");
    }
}