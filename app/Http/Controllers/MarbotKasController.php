<?php

namespace App\Http\Controllers;

use App\Models\KasDompet;
use App\Models\KasTransaksi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Kas TUNAI untuk Marbot (revisi 2026-09-16).
 *
 * Aturan yang dipegang modul ini:
 * - Marbot hanya mengelola dompet TUNAI (uang fisik, termasuk infak Jumatan).
 * - Dompet lain (rekening/bank/kencleng/digital) TIDAK pernah ditampilkan —
 *   marbot tidak boleh mengetahui isi dompet lain (kebutuhan revisi marbot #3).
 * - Transaksi otomatis dari sistem (mis. rekap infak Jumatan, sumber
 *   `auto_infak_jumat`) tidak bisa diubah/dihapus dari halaman ini.
 */
class MarbotKasController extends Controller
{
    /** Kolom tipe di kas_transaksi (kompatibel dua nama kolom). */
    protected function kolomTipe(): string
    {
        return Schema::hasColumn('kas_transaksi', 'tipe') ? 'tipe' : 'jenis_transaksi';
    }

    /** Dompet tunai infak Jumatan; dibuat otomatis bila belum ada. */
    protected function dompetTunai(): KasDompet
    {
        $dompet = KasDompet::where('tipe_akun', 'tunai')
            ->orWhere('nama_dompet', 'like', '%tunai%')
            ->orWhere('nama_dompet', 'like', '%infak%')
            ->orderBy('id')
            ->first();

        if (! $dompet) {
            $dompet = KasDompet::firstOrCreate(
                ['nama_dompet' => 'Kas Tunai Infak Jumatan'],
                [
                    'tipe_akun' => 'tunai',
                    'is_active' => true,
                    'keterangan' => 'Dompet tunai infak jumatan untuk marbot',
                ]
            );
        }

        return $dompet;
    }

    /** Query dasar: HANYA transaksi dompet tunai. */
    protected function queryDompetTunai()
    {
        return KasTransaksi::where('dompet_id', $this->dompetTunai()->id);
    }

    public function index(Request $request)
    {
        $dompet = $this->dompetTunai();
        $kolomTipe = $this->kolomTipe();

        $masuk = (float) $this->queryDompetTunai()->where($kolomTipe, 'pemasukan')->sum('nominal');
        $keluar = (float) $this->queryDompetTunai()->where($kolomTipe, 'pengeluaran')->sum('nominal');

        $awalBulan = Carbon::now()->startOfMonth();
        $akhirBulan = Carbon::now()->endOfMonth();

        $pemasukanBulanIni = (float) $this->queryDompetTunai()
            ->where($kolomTipe, 'pemasukan')
            ->whereBetween('tanggal', [$awalBulan, $akhirBulan])
            ->sum('nominal');

        $pengeluaranBulanIni = (float) $this->queryDompetTunai()
            ->where($kolomTipe, 'pengeluaran')
            ->whereBetween('tanggal', [$awalBulan, $akhirBulan])
            ->sum('nominal');

        $query = $this->queryDompetTunai()->orderByDesc('tanggal')->orderByDesc('id');

        if ($request->filled('start_date')) {
            $query->whereDate('tanggal', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('tanggal', '<=', $request->input('end_date'));
        }
        if ($request->filled('q')) {
            $query->where('keterangan', 'like', '%' . $request->input('q') . '%');
        }

        $transaksi = $query->paginate(20)->withQueryString();

        // Transparansi terbatas (revisi 2026-10-13, keputusan owner): marbot BOLEH
        // tahu saldo total tiap rekening bank (buat konteks arus kas), TAPI tidak
        // boleh tahu nomor rekening / atas nama — itu tetap rahasia admin saja.
        // Read-only murni: tidak ada aksi edit/hapus terhadap rekening dari sini.
        $saldoRekeningBank = KasDompet::where('tipe_akun', '!=', 'tunai')
            ->orderBy('id')
            ->get(['id', 'nama_dompet'])
            ->map(fn ($d) => ['nama' => $d->nama_dompet, 'saldo' => (float) $d->saldo]);

        return view('admin.kas.tunai', [
            'dompet'             => $dompet,
            'saldo'              => $masuk - $keluar,
            'pemasukanBulanIni'  => $pemasukanBulanIni,
            'pengeluaranBulanIni' => $pengeluaranBulanIni,
            'transaksi'          => $transaksi,
            'saldoRekeningBank'  => $saldoRekeningBank,
        ]);
    }

    public function store(Request $request, \App\Services\KasService $kasService)
    {
        $dompet = $this->dompetTunai();
        $kolomTipe = $this->kolomTipe();

        $validated = $request->validate([
            'tanggal'    => 'required|date|before_or_equal:today',
            'tipe'       => 'required|in:pemasukan,pengeluaran',
            'nominal'    => 'required|numeric|min:1',
            'keterangan' => 'required|string|max:255',
            // Poin 2 (2026-09-17): penanda opsional supaya entri infak Jumat
            // ikut terhitung otomatis di rekap mingguan.
            'penanda'    => ['nullable', 'in:' . \App\Services\InfakJumatService::PENANDA . ',umum'],
        ], [
            'tanggal.before_or_equal' => 'Tanggal tidak boleh di masa depan.',
            'nominal.min'             => 'Nominal harus lebih dari 0.',
            'keterangan.required'     => 'Keterangan wajib diisi.',
        ]);

        // Cegah saldo kas tunai jadi negatif (revisi 2026-10-16, laporan owner):
        // pengeluaran tidak boleh melebihi saldo yang tersedia, transaksi DITOLAK total.
        if ($validated['tipe'] === 'pengeluaran') {
            $pesan = $kasService->pesanJikaPengeluaranMelebihiSaldo($dompet->id, (float) $validated['nominal']);
            if ($pesan) {
                return redirect()->route('marbot.kas.index')->withInput()->with('dialog_saldo_kurang', $pesan);
            }
        }

        KasTransaksi::create([
            'tanggal'    => $validated['tanggal'],
            'nominal'    => $validated['nominal'],
            'keterangan' => $validated['keterangan'],
            $kolomTipe   => $validated['tipe'],
            'kategori'   => $validated['tipe'],
            'sumber'     => 'manual',
            'penanda'    => ($validated['penanda'] ?? null) === \App\Services\InfakJumatService::PENANDA
                ? \App\Services\InfakJumatService::PENANDA
                : null,
            'created_by' => auth()->id() ?? 1,
            // DIPAKSA dompet tunai — marbot tidak bisa memilih dompet lain.
            'dompet_id'  => $dompet->id,
        ]);

        // Rekap infak Jumat ikut disegarkan (kalau entri ini ditandai infak Jumat).
        app(\App\Services\InfakJumatService::class)->setelahKasBerubah(null, $validated['tanggal']);

        return redirect()->route('marbot.kas.index')
            ->with('success', 'Transaksi kas tunai berhasil dicatat.');
    }

    public function update(Request $request, $id, \App\Services\KasService $kasService)
    {
        $kolomTipe = $this->kolomTipe();
        $trx = $this->transaksiMarbot($id);

        $validated = $request->validate([
            'tanggal'    => 'required|date|before_or_equal:today',
            'tipe'       => 'required|in:pemasukan,pengeluaran',
            'nominal'    => 'required|numeric|min:1',
            'keterangan' => 'required|string|max:255',
        ]);

        // Cegah saldo kas tunai jadi negatif akibat EDIT (revisi 2026-10-16,
        // laporan owner): efek transaksi lama dibalik dulu sebelum dicek.
        if ($validated['tipe'] === 'pengeluaran') {
            $pesan = $kasService->pesanJikaPengeluaranMelebihiSaldo(
                (int) $trx->dompet_id,
                (float) $validated['nominal'],
                (int) $trx->id
            );
            if ($pesan) {
                return redirect()->route('marbot.kas.index')->withInput()->with('dialog_saldo_kurang', $pesan);
            }
        }

        $tanggalLama = $trx->tanggal instanceof \Carbon\Carbon
            ? $trx->tanggal->toDateString()
            : (string) $trx->tanggal;

        $trx->update([
            'tanggal'    => $validated['tanggal'],
            'nominal'    => $validated['nominal'],
            'keterangan' => $validated['keterangan'],
            $kolomTipe   => $validated['tipe'],
            'kategori'   => $validated['tipe'],
        ]);

        // Tanggal/nominal berubah → hitung ulang rekap tanggal lama & baru.
        app(\App\Services\InfakJumatService::class)->setelahKasBerubah($tanggalLama, $validated['tanggal']);

        return redirect()->route('marbot.kas.index')
            ->with('success', 'Transaksi kas tunai berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $trx = $this->transaksiMarbot($id);

        $tanggal = $trx->tanggal instanceof \Carbon\Carbon
            ? $trx->tanggal->toDateString()
            : (string) $trx->tanggal;

        // BUG audit bot 2026-09-17: baris rekap infak Jumat "menempel" ke kas ini
        // dan dulu membuat penghapusan GAGAL (500). Tautan dilepas dulu, baru hapus.
        $infakService = app(\App\Services\InfakJumatService::class);
        $infakService->lepasTautan((int) $trx->id);

        $trx->delete();

        // Rekap dihitung ulang setelah kas benar-benar hilang.
        $infakService->setelahKasBerubah($tanggal);

        return redirect()->route('marbot.kas.index')
            ->with('success', 'Transaksi kas tunai berhasil dihapus.');
    }

    /**
     * Ambil transaksi MILIK dompet tunai & buatan manual (marbot).
     * Transaksi otomatis sistem (rekap infak Jumatan) hanya bisa dilihat.
     */
    protected function transaksiMarbot($id): KasTransaksi
    {
        $trx = $this->queryDompetTunai()->where('id', $id)->first();

        if (! $trx) {
            abort(404, 'Transaksi tidak ditemukan pada dompet tunai.');
        }

        if (($trx->sumber ?? '') !== 'manual') {
            abort(403, 'Transaksi otomatis sistem (mis. rekap infak Jumatan) tidak dapat diubah dari sini.');
        }

        return $trx;
    }
}
