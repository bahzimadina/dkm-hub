<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\InfakJumat;
use App\Models\KasAkun;
use App\Models\KasAuditLog;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Setting;
use App\Models\User;
use App\Services\InfakJumatService;
use App\Services\KasService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * BATCH 2 — Paritas fitur panel admin lewat bot WhatsApp / klien MCP (2026-09-23).
 *
 * Modul yang dilayani (cermin halaman web, tanpa mengubah controller web):
 *   - Kas      : daftar transaksi + ringkasan periode, ubah transaksi
 *                (halaman /admin/kas → AdminKasController, /ui/kas-tunai)
 *   - Dompet   : CRUD dompet/rekening + pengaman hapus (AdminKasController)
 *   - Akun/COA : CRUD master akun kas (KasAkunController)
 *   - Jumatan  : rekap infak Jumat, input rekap manual, hitung ulang
 *                (JumatanController + InfakJumatService)
 *   - Rekap Keuangan : rekap per kategori/event/dompet (RekapKeuanganEventController)
 *
 * Semua rute WAJIB lewat middleware `kas.write.admin` (X-Admin-Key +
 * X-Caller-Kontak super_admin terdaftar) — sama dengan grup /admin/mustahik
 * FR-WA-04. Halaman web sumber juga hanya boleh dibuka Super Admin.
 *
 * Bentuk jawaban seragam (lihat kontrak parity MCP):
 *   { status, message, data, wa_reply }
 */
class McpKasApiController extends Controller
{
    public function __construct(
        protected KasService $kasService,
        protected InfakJumatService $infakService,
    ) {
    }

    // =====================================================================
    // KAS — daftar & ubah transaksi
    // =====================================================================

    /**
     * GET /api/v1/masjid/admin/kas
     *
     * Filter: q (alias search), dompet_id, tipe (alias kategori), akun_id,
     *         event_id, start_date, end_date, tahun, bulan, limit, page.
     * Seluruh filter tanggal/tahun/bulan memakai helper portabel Laravel
     * (whereDate/whereYear/whereMonth) — bukan YEAR()/DATE_FORMAT() MySQL —
     * supaya tes SQLite & produksi MySQL sama-sama jalan.
     */
    public function kasIndex(Request $request): JsonResponse
    {
        $query = KasTransaksi::with(['dompet', 'akun']);

        $q = trim((string) ($request->query('q') ?? $request->query('search') ?? ''));
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('keterangan', 'like', '%' . $q . '%')
                    ->orWhere('nominal', 'like', '%' . $q . '%')
                    ->orWhereHas('dompet', function ($d) use ($q) {
                        $d->where('nama_dompet', 'like', '%' . $q . '%')
                            ->orWhere('nomor_rekening', 'like', '%' . $q . '%');
                    })
                    ->orWhereHas('akun', function ($a) use ($q) {
                        $a->where('nama', 'like', '%' . $q . '%')
                            ->orWhere('kode', 'like', '%' . $q . '%');
                    });
            });
        }

        if ($request->filled('dompet_id')) {
            $query->where('dompet_id', (int) $request->query('dompet_id'));
        }

        // `tipe` dan `kategori` di tabel kas_transaksi selalu sama isinya;
        // terima dua-duanya supaya bot tidak perlu tahu nama kolomnya.
        $tipe = strtolower((string) ($request->query('tipe') ?? $request->query('kategori') ?? ''));
        if (in_array($tipe, ['pemasukan', 'pengeluaran'], true)) {
            $query->where('tipe', $tipe);
        }

        if ($request->filled('akun_id')) {
            $query->where('akun_id', (int) $request->query('akun_id'));
        }

        if ($request->filled('event_id')) {
            $query->where('event_id', (int) $request->query('event_id'));
        }

        if ($request->filled('start_date')) {
            $query->whereDate('tanggal', '>=', $request->query('start_date'));
        }

        if ($request->filled('end_date')) {
            $query->whereDate('tanggal', '<=', $request->query('end_date'));
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tanggal', (int) $request->query('tahun'));
        }

        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal', (int) $request->query('bulan'));
        }

        // Ringkasan dihitung dari SELURUH hasil filter (bukan hanya halaman ini).
        $totalTransaksi = (clone $query)->count();
        $totalMasuk = (float) (clone $query)->where('tipe', 'pemasukan')->sum('nominal');
        $totalKeluar = (float) (clone $query)->where('tipe', 'pengeluaran')->sum('nominal');

        $limit = max(1, min((int) $request->query('limit', 50), 200));
        $page = max(1, (int) $request->query('page', 1));

        $halaman = $query->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate($limit, ['*'], 'page', $page);

        $daftar = collect($halaman->items())->map(fn (KasTransaksi $t) => $this->ringkasTransaksi($t))->values();

        $waReply = $totalTransaksi === 0
            ? "*Daftar transaksi kas*\n\nBelum ada transaksi yang cocok dengan filter itu."
            : "*Daftar transaksi kas* ({$totalTransaksi} transaksi)\n\n"
                . 'Masuk: Rp ' . $this->rupiah($totalMasuk) . "\n"
                . 'Keluar: Rp ' . $this->rupiah($totalKeluar) . "\n"
                . 'Saldo periode: *Rp ' . $this->rupiah($totalMasuk - $totalKeluar) . "*\n\n"
                . "Menampilkan {$daftar->count()} transaksi (halaman {$halaman->currentPage()} dari {$halaman->lastPage()}).";

        return response()->json([
            'status'  => 'success',
            'message' => $totalTransaksi === 0
                ? 'Tidak ada transaksi pada filter tersebut.'
                : 'Daftar transaksi kas berhasil diambil.',
            'data'    => [
                'ringkasan' => [
                    'total_pemasukan'   => $totalMasuk,
                    'total_pengeluaran' => $totalKeluar,
                    'saldo_periode'     => $totalMasuk - $totalKeluar,
                    'jumlah_transaksi'  => $totalTransaksi,
                ],
                'transaksi'      => $daftar,
                'halaman'        => [
                    'halaman'       => $halaman->currentPage(),
                    'per_halaman'   => $halaman->perPage(),
                    'total'         => $halaman->total(),
                    'total_halaman' => $halaman->lastPage(),
                ],
                'tahun_tersedia' => KasTransaksi::daftarTahun()->all(),
                'filter'         => [
                    'q'          => $q !== '' ? $q : null,
                    'dompet_id'  => $request->filled('dompet_id') ? (int) $request->query('dompet_id') : null,
                    'tipe'       => in_array($tipe, ['pemasukan', 'pengeluaran'], true) ? $tipe : null,
                    'akun_id'    => $request->filled('akun_id') ? (int) $request->query('akun_id') : null,
                    'event_id'   => $request->filled('event_id') ? (int) $request->query('event_id') : null,
                    'start_date' => $request->query('start_date'),
                    'end_date'   => $request->query('end_date'),
                    'tahun'      => $request->filled('tahun') ? (int) $request->query('tahun') : null,
                    'bulan'      => $request->filled('bulan') ? (int) $request->query('bulan') : null,
                ],
            ],
            'wa_reply' => $waReply,
        ]);
    }

    /**
     * PUT /api/v1/masjid/admin/kas/{id}
     *
     * Ubah transaksi kas. `AdminKasController` hanya punya store (tidak ada
     * method update), jadi validasi di sini mengikuti `AdminKasController@store`
     * (tanggal/tipe/nominal/keterangan/dompet/akun/event) + kebiasaan
     * `MarbotKasController@update` (tipe ⇄ kategori selalu disamakan).
     */
    public function kasUpdate(Request $request, $id): JsonResponse
    {
        $transaksi = KasTransaksi::find($id);

        if (! $transaksi) {
            return response()->json([
                'status'  => 'error',
                'message' => "Transaksi kas #{$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validate([
            'tanggal'    => 'nullable|date',
            'tipe'       => 'nullable|in:pemasukan,pengeluaran',
            'kategori'   => 'nullable|in:pemasukan,pengeluaran',
            'nominal'    => 'nullable|numeric|min:1',
            'keterangan' => 'nullable|string|max:255',
            'dompet_id'  => 'nullable|exists:kas_dompet,id',
            'akun_id'    => 'nullable|exists:kas_akuns,id',
            'event_id'   => 'nullable|exists:events,id',
        ], [
            'nominal.min'          => 'Nominal harus lebih dari 0.',
            'tipe.in'              => 'Tipe harus pemasukan atau pengeluaran.',
            'kategori.in'          => 'Kategori harus pemasukan atau pengeluaran.',
            'dompet_id.exists'     => 'Dompet/rekening yang dipilih tidak dikenal.',
            'akun_id.exists'       => 'Akun (COA) yang dipilih tidak dikenal.',
            'event_id.exists'      => 'Agenda/kegiatan yang dipilih tidak dikenal.',
        ]);

        $isi = array_filter($validated, fn ($v) => $v !== null);

        // tipe & kategori harus sinkron (web selalu menyimpan keduanya sama).
        $tipeBaru = $isi['tipe'] ?? $isi['kategori'] ?? null;

        if ($tipeBaru !== null) {
            $isi['tipe'] = strtolower((string) $tipeBaru);
            $isi['kategori'] = $isi['tipe'];
        }

        if (empty($isi)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tidak ada perubahan yang dikirim. Isi minimal satu: tanggal, tipe, nominal, keterangan, dompet, akun, atau event.',
            ], 422);
        }

        $tanggalLama = $transaksi->tanggal instanceof Carbon
            ? $transaksi->tanggal->toDateString()
            : (string) $transaksi->tanggal;

        $transaksi->fill($isi)->save();

        // Tanggal/nominal berubah → rekap infak Jumat (tanggal lama & baru) segar.
        $this->infakService->setelahKasBerubah($tanggalLama, $isi['tanggal'] ?? null);

        KasAuditLog::create([
            'kas_transaksi_id' => $transaksi->id,
            'aksi'             => 'updated',
            'keterangan_log'   => 'Transaksi kas diubah dari bot WhatsApp/MCP.',
            'dilakukan_oleh'   => $this->callerId($request),
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Transaksi kas berhasil diperbarui.',
            'data'     => $this->ringkasTransaksi($transaksi->fresh(['dompet', 'akun'])),
            'wa_reply' => "*Transaksi kas diperbarui*\n\n"
                . (($transaksi->tipe === 'pemasukan') ? 'Masuk' : 'Keluar') . ': Rp ' . $this->rupiah($transaksi->nominal) . "\n"
                . "{$transaksi->keterangan}\n"
                . $this->tanggalIndo($transaksi->tanggal) . "\n"
                . 'Dompet: ' . ($transaksi->dompet->nama_dompet ?? '-'),
        ]);
    }

    // =====================================================================
    // DOMPET / REKENING
    // =====================================================================

    /** GET /api/v1/masjid/admin/dompet?q=&is_active= */
    public function dompetIndex(Request $request): JsonResponse
    {
        $query = KasDompet::query();

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('nama_dompet', 'like', '%' . $q . '%')
                    ->orWhere('nomor_rekening', 'like', '%' . $q . '%')
                    ->orWhere('atas_nama', 'like', '%' . $q . '%');
            });
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $daftar = $query->orderBy('id')->get()
            ->map(fn (KasDompet $d) => $this->ringkasDompet($d));

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar dompet/rekening berhasil diambil.',
            'data'    => [
                'total'   => $daftar->count(),
                'saldo_total' => (float) $daftar->where('is_active', true)->sum('saldo'),
                'daftar'  => $daftar->values(),
            ],
            'wa_reply' => $daftar->isEmpty()
                ? "*Dompet & rekening*\n\nBelum ada dompet yang terdaftar."
                : "*Dompet & rekening* ({$daftar->count()})\n\n"
                    . $daftar->map(fn ($d) => '• ' . $d['nama_dompet']
                        . ' — saldo Rp ' . $this->rupiah($d['saldo'])
                        . ($d['is_active'] ? '' : ' (nonaktif)'))->implode("\n"),
        ]);
    }

    /** POST /api/v1/masjid/admin/dompet */
    public function dompetStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_dompet'    => 'nullable|string|max:255',
            'bank'           => 'nullable|string|max:255',
            'tipe_akun'      => 'required|in:tunai,rekening,kencleng,digital,lainnya',
            'nomor_rekening' => 'nullable|string|max:50',
            'atas_nama'      => 'nullable|string|max:150',
            'keterangan'     => 'nullable|string',
            'is_active'      => 'nullable|boolean',
        ], [
            'tipe_akun.required' => 'Tipe dompet wajib diisi (tunai, rekening, kencleng, digital, lainnya).',
            'tipe_akun.in'       => 'Tipe dompet harus salah satu: tunai, rekening, kencleng, digital, lainnya.',
        ]);

        // `bank` diterima sebagai alias `nama_dompet` (kontrak parity memakai
        // sebutan "bank"; kolom nyatanya `nama_dompet`).
        $nama = trim((string) ($validated['nama_dompet'] ?? $validated['bank'] ?? ''));

        if ($nama === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Nama dompet wajib diisi.',
            ], 422);
        }

        $dompet = KasDompet::create([
            'nama_dompet'    => $nama,
            'tipe_akun'      => $validated['tipe_akun'],
            'nomor_rekening' => $this->bersihkanNomorRekening($validated['nomor_rekening'] ?? null),
            'atas_nama'      => $validated['atas_nama'] ?? null,
            'keterangan'     => $validated['keterangan'] ?? null,
            'is_active'      => (bool) ($validated['is_active'] ?? true),
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Dompet/rekening baru berhasil ditambahkan.',
            'data'     => $this->ringkasDompet($dompet->fresh()),
            'wa_reply' => "*Dompet ditambahkan*\n\n"
                . "{$dompet->nama_dompet}\n"
                . 'Tipe: ' . ucfirst((string) $dompet->tipe_akun) . "\n"
                . ($dompet->nomor_rekening ? "No. rekening: {$dompet->nomor_rekening}\n" : '')
                . ($dompet->atas_nama ? "a.n. {$dompet->atas_nama}" : ''),
        ], 201);
    }

    /** PUT /api/v1/masjid/admin/dompet/{id} */
    public function dompetUpdate(Request $request, $id): JsonResponse
    {
        $dompet = KasDompet::find($id);

        if (! $dompet) {
            return response()->json([
                'status'  => 'error',
                'message' => "Dompet #{$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validate([
            'nama_dompet'    => 'nullable|string|max:255',
            'bank'           => 'nullable|string|max:255',
            'tipe_akun'      => 'nullable|in:tunai,rekening,kencleng,digital,lainnya',
            'nomor_rekening' => 'nullable|string|max:50',
            'atas_nama'      => 'nullable|string|max:150',
            'keterangan'     => 'nullable|string',
            'is_active'      => 'nullable|boolean',
        ], [
            'tipe_akun.in' => 'Tipe dompet harus salah satu: tunai, rekening, kencleng, digital, lainnya.',
        ]);

        $nama = trim((string) ($validated['nama_dompet'] ?? $validated['bank'] ?? ''));

        $isi = [];

        if ($nama !== '') {
            $isi['nama_dompet'] = $nama;
        }
        if (array_key_exists('tipe_akun', $validated) && $validated['tipe_akun'] !== null) {
            $isi['tipe_akun'] = $validated['tipe_akun'];
        }
        // Nomor rekening dikirim (walau kosong) → dibersihkan & disimpan
        // (kosong = dihapus), sama seperti perilaku panel admin.
        if ($request->has('nomor_rekening')) {
            $isi['nomor_rekening'] = $this->bersihkanNomorRekening($validated['nomor_rekening'] ?? null);
        }
        if (array_key_exists('atas_nama', $validated) && $validated['atas_nama'] !== null) {
            $isi['atas_nama'] = $validated['atas_nama'];
        }
        if (array_key_exists('keterangan', $validated) && $validated['keterangan'] !== null) {
            $isi['keterangan'] = $validated['keterangan'];
        }
        if (array_key_exists('is_active', $validated) && $validated['is_active'] !== null) {
            $isi['is_active'] = (bool) $validated['is_active'];
        }

        if (empty($isi)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tidak ada perubahan yang dikirim.',
            ], 422);
        }

        $dompet->fill($isi)->save();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Dompet/rekening berhasil diperbarui.',
            'data'     => $this->ringkasDompet($dompet->fresh()),
            'wa_reply' => "*Dompet diperbarui*\n\n"
                . "{$dompet->nama_dompet}\n"
                . 'Tipe: ' . ucfirst((string) $dompet->tipe_akun) . "\n"
                . 'Status: ' . ($dompet->is_active ? 'Aktif' : 'Nonaktif'),
        ]);
    }

    /**
     * DELETE /api/v1/masjid/admin/dompet/{id}
     *
     * Pengaman dipertahankan persis seperti `AdminKasController@destroyDompet`:
     *  1. masih punya transaksi → tidak boleh dihapus (riwayat kas harus utuh),
     *  2. nomor rekeningnya = rekening resmi masjid → tidak boleh dihapus,
     *  3. dompet kas tunai (dipakai marbot & rekap infak Jumat) → tidak boleh dihapus.
     */
    public function dompetDestroy($id): JsonResponse
    {
        $dompet = KasDompet::find($id);

        if (! $dompet) {
            return response()->json([
                'status'  => 'error',
                'message' => "Dompet #{$id} tidak ditemukan.",
            ], 404);
        }

        $jumlahTransaksi = KasTransaksi::where('dompet_id', $dompet->id)->count();

        if ($jumlahTransaksi > 0) {
            return response()->json([
                'status'  => 'error',
                'message' => "Dompet tidak bisa dihapus: masih ada {$jumlahTransaksi} transaksi di dalamnya. "
                    . 'Nonaktifkan saja agar riwayat kas dan laporan tetap utuh.',
            ], 422);
        }

        $nomorResmi = trim((string) Setting::get('masjid.rekening_no', ''));

        if ($nomorResmi !== '' && (string) $dompet->nomor_rekening === $nomorResmi) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Dompet ini adalah rekening resmi yang dipakai halaman zakat. '
                    . 'Ubah dulu rekening resminya di Pengaturan Sistem bila memang ingin diganti.',
            ], 422);
        }

        if ($dompet->tipe_akun === 'tunai') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Dompet kas tunai tidak boleh dihapus (dipakai input marbot & rekap infak Jumat).',
            ], 422);
        }

        $nama = $dompet->nama_dompet;
        $dompet->delete();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Dompet/rekening berhasil dihapus.',
            'data'     => ['id' => (int) $id, 'nama_dompet' => $nama],
            'wa_reply' => "*Dompet dihapus*\n\n{$nama}",
        ]);
    }

    // =====================================================================
    // AKUN / COA
    // =====================================================================

    /** GET /api/v1/masjid/admin/akun?q= */
    public function akunIndex(Request $request): JsonResponse
    {
        $query = KasAkun::query();

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('kode', 'like', '%' . $q . '%')
                    ->orWhere('nama', 'like', '%' . $q . '%')
                    ->orWhere('kategori', 'like', '%' . $q . '%');
            });
        }

        $daftar = $query->withCount('transaksi')->orderBy('kode')->get()
            ->map(fn (KasAkun $a) => $this->ringkasAkun($a));

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar akun kas (COA) berhasil diambil.',
            'data'    => [
                'total'  => $daftar->count(),
                'daftar' => $daftar->values(),
            ],
            'wa_reply' => $daftar->isEmpty()
                ? "*Akun kas (COA)*\n\nBelum ada akun kas yang terdaftar."
                : "*Akun kas (COA)* ({$daftar->count()})\n\n"
                    . $daftar->map(fn ($a) => "• {$a['kode']} — {$a['nama']} ({$a['kategori']})")->implode("\n"),
        ]);
    }

    /** POST /api/v1/masjid/admin/akun */
    public function akunStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'kode'     => 'required|string|max:50|unique:kas_akuns,kode',
            'nama'     => 'required|string|max:255',
            'kategori' => 'required|string|max:255',
        ], [
            'kode.required'     => 'Kode akun wajib diisi.',
            'kode.unique'       => 'Kode akun itu sudah dipakai akun lain.',
            'nama.required'     => 'Nama akun wajib diisi.',
            'kategori.required' => 'Kategori akun wajib diisi.',
        ]);

        $akun = KasAkun::create([
            'kode'     => $validated['kode'],
            'nama'     => $validated['nama'],
            'kategori' => $validated['kategori'],
        ]);

        return response()->json([
            'status'   => 'success',
            'message'  => 'Akun kas (COA) berhasil ditambahkan.',
            'data'     => $this->ringkasAkun($akun->fresh()),
            'wa_reply' => "*Akun kas tersimpan*\n\n"
                . "Kode: {$akun->kode}\n"
                . "{$akun->nama}\n"
                . "Kategori: {$akun->kategori}",
        ], 201);
    }

    /** PUT /api/v1/masjid/admin/akun/{id} */
    public function akunUpdate(Request $request, $id): JsonResponse
    {
        $akun = KasAkun::find($id);

        if (! $akun) {
            return response()->json([
                'status'  => 'error',
                'message' => "Akun kas #{$id} tidak ditemukan.",
            ], 404);
        }

        $validated = $request->validate([
            'kode'     => 'nullable|string|max:50|unique:kas_akuns,kode,' . $akun->id,
            'nama'     => 'nullable|string|max:255',
            'kategori' => 'nullable|string|max:255',
        ], [
            'kode.unique' => 'Kode akun itu sudah dipakai akun lain.',
        ]);

        $isi = array_filter($validated, fn ($v) => $v !== null);

        if (empty($isi)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tidak ada perubahan yang dikirim.',
            ], 422);
        }

        $akun->fill($isi)->save();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Akun kas (COA) berhasil diperbarui.',
            'data'     => $this->ringkasAkun($akun->fresh()->loadCount('transaksi')),
            'wa_reply' => "*Akun kas diperbarui*\n\n"
                . "Kode: {$akun->kode}\n"
                . "{$akun->nama}\n"
                . "Kategori: {$akun->kategori}",
        ]);
    }

    /** DELETE /api/v1/masjid/admin/akun/{id} — ditolak bila sudah dipakai transaksi. */
    public function akunDestroy($id): JsonResponse
    {
        $akun = KasAkun::find($id);

        if (! $akun) {
            return response()->json([
                'status'  => 'error',
                'message' => "Akun kas #{$id} tidak ditemukan.",
            ], 404);
        }

        if ($akun->transaksi()->exists()) {
            return response()->json([
                'status'  => 'error',
                'message' => "Akun {$akun->kode} — {$akun->nama} tidak bisa dihapus karena sudah dipakai pada transaksi kas.",
            ], 422);
        }

        $kode = $akun->kode;
        $nama = $akun->nama;
        $akun->delete();

        return response()->json([
            'status'   => 'success',
            'message'  => 'Akun kas (COA) berhasil dihapus.',
            'data'     => ['id' => (int) $id, 'kode' => $kode, 'nama' => $nama],
            'wa_reply' => "*Akun kas dihapus*\n\n{$kode} — {$nama}",
        ]);
    }

    // =====================================================================
    // JUMATAN — rekap infak
    // =====================================================================

    /**
     * GET /api/v1/masjid/admin/jumatan/rekap?tanggal=YYYY-MM-DD
     *
     * Tanpa `tanggal` → rekap Jumat terakhir (yang isinya tidak nol).
     * Angkanya DIGABUNG per tanggal (manual + otomatis dari kas tunai).
     */
    public function jumatanRekap(Request $request): JsonResponse
    {
        $tanggal = null;

        if ($request->filled('tanggal')) {
            try {
                $tanggal = Carbon::parse((string) $request->query('tanggal'))->toDateString();
            } catch (\Throwable $e) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Format tanggal tidak dikenal. Gunakan YYYY-MM-DD.',
                ], 422);
            }
        }

        $rekap = $tanggal !== null
            ? $this->infakService->rekapTanggal($tanggal)
            : $this->infakService->rekapTerakhir();

        $dataRekap = $rekap ? $this->ringkasRekap($rekap) : null;

        if (! $dataRekap) {
            return response()->json([
                'status'  => 'success',
                'message' => $tanggal !== null
                    ? "Belum ada rekap infak Jumat untuk {$tanggal}."
                    : 'Belum ada rekap infak Jumat yang tercatat.',
                'data'    => [
                    'rekap'             => null,
                    'riwayat'           => $this->riwayatInfak(5),
                    'tanggal_diminta'   => $tanggal,
                ],
                'wa_reply' => "*Rekap Infak Jumat*\n\nBelum ada rekap infak yang tercatat"
                    . ($tanggal ? " untuk {$tanggal}." : '.'),
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Rekap infak Jumat berhasil diambil.',
            'data'    => [
                'rekap'           => $dataRekap,
                'riwayat'         => $this->riwayatInfak(5),
                'tanggal_diminta' => $tanggal,
            ],
            'wa_reply' => $this->balasanRekap($dataRekap),
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/jumatan/infak
     *
     * Input rekap infak manual (tanggal, tunai, transfer, catatan). Cermin
     * `JumatanController@storeInfak`: entri kas cermin dibuat lewat
     * `KasService::autoEntry()`, lalu `InfakJumatService::catatManual()`
     * menggabungkan angka ke baris tanggal yang sama (anti baris kembar).
     */
    public function jumatanInfakStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal'         => 'required|date',
            'jumlah_tunai'    => 'required|numeric|min:0',
            'jumlah_transfer' => 'required|numeric|min:0',
            'catatan'         => 'nullable|string|max:255',
        ], [
            'tanggal.required'         => 'Tanggal rekap wajib diisi.',
            'jumlah_tunai.required'    => 'Jumlah infak tunai wajib diisi (boleh 0).',
            'jumlah_transfer.required' => 'Jumlah infak transfer wajib diisi (boleh 0).',
        ]);

        $tunai = (float) $validated['jumlah_tunai'];
        $transfer = (float) $validated['jumlah_transfer'];
        $total = $tunai + $transfer;

        if ($total <= 0) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Total infak harus lebih dari 0 (tunai dan transfer tidak boleh dua-duanya kosong).',
            ], 422);
        }

        $userId = $this->callerId($request);
        $digabung = false;
        $kas = null;

        DB::transaction(function () use ($validated, $total, $userId, &$digabung, &$kas) {
            $kas = $this->kasService->autoEntry(
                $validated['tanggal'],
                $total,
                'Penerimaan Infak Jumat tanggal ' . $validated['tanggal'],
                InfakJumatService::SUMBER_CERMIN,
                $userId
            );

            $hasil = $this->infakService->catatManual(
                $validated['tanggal'],
                (float) $validated['jumlah_tunai'],
                (float) $validated['jumlah_transfer'],
                $kas->id,
                $userId
            );

            $digabung = $hasil['digabung'];
        });

        // Segarkan angka otomatis (entri kas marbot bertanda infak Jumat).
        $this->infakService->setelahKasBerubah(null, $validated['tanggal']);

        $rekap = $this->infakService->rekapTanggal($validated['tanggal']);
        $dataRekap = $rekap ? $this->ringkasRekap($rekap) : null;

        $awalan = $digabung
            ? "*Setoran infak ditambahkan ke rekap yang sudah ada*\n\n"
            : "*Rekap infak Jumat tersimpan*\n\n";

        return response()->json([
            'status'   => 'success',
            'message'  => $digabung
                ? 'Tanggal itu sudah punya rekap — setoran ini ditambahkan ke baris tanggal yang sama dan tetap tercatat ke kas.'
                : 'Rekap infak Jumat berhasil disimpan dan tercatat ke kas.',
            'data'     => [
                'rekap'         => $dataRekap,
                'kas_transaksi_id' => $kas?->id,
                'digabung'      => $digabung,
                'catatan'       => $validated['catatan'] ?? null,
            ],
            'wa_reply' => $awalan
                . $this->tanggalIndo($validated['tanggal']) . "\n"
                . 'Tunai: Rp ' . $this->rupiah($tunai) . "\n"
                . 'Transfer: Rp ' . $this->rupiah($transfer) . "\n"
                . 'Total setoran: *Rp ' . $this->rupiah($total) . "*\n\n"
                . ($dataRekap
                    ? 'Total rekap tanggal itu: *Rp ' . $this->rupiah($dataRekap['total']) . '*'
                    : 'Rekap tanggal itu belum terbentuk.')
                . (! empty($validated['catatan']) ? "\n{$validated['catatan']}" : ''),
        ], 201);
    }

    /**
     * POST /api/v1/masjid/admin/jumatan/hitung-ulang  (opsional `tanggal`)
     *
     * Cermin `JumatanController@hitungUlangRekap`: tanpa tanggal → 5 Jumat terakhir.
     * Idempoten (nilai ditimpa, bukan ditambah).
     */
    public function jumatanHitungUlang(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tanggal' => 'nullable|date',
        ]);

        $hasil = $request->filled('tanggal')
            ? [$this->infakService->hitungUlang(Carbon::parse($validated['tanggal'])->toDateString())]
            : $this->infakService->hitungUlangMingguTerakhir(5);

        $total = array_sum(array_column($hasil, 'tambahan'));
        $adaTambahan = count(array_filter($hasil, fn ($h) => ($h['tambahan'] ?? 0) > 0));
        $digabung = array_sum(array_column($hasil, 'baris_kembar_digabung'));

        $catatanKembar = $digabung > 0
            ? " {$digabung} baris kembar pada tanggal yang sama digabung."
            : '';

        return response()->json([
            'status'   => 'success',
            'message'  => sprintf(
                'Rekap dihitung ulang dari kas tunai: %d dari %d Jumat ada tambahan, total Rp %s.%s',
                $adaTambahan,
                count($hasil),
                $this->rupiah($total),
                $catatanKembar
            ),
            'data'     => [
                'jumlah_diproses'       => count($hasil),
                'jumlah_ada_tambahan'   => $adaTambahan,
                'total_tambahan'        => (float) $total,
                'baris_kembar_digabung' => (int) $digabung,
                'hasil'                 => array_map(fn ($h) => [
                    'tanggal'    => $h['tanggal'] ?? null,
                    'tambahan'   => (float) ($h['tambahan'] ?? 0),
                    'dibuat'     => (bool) ($h['dibuat'] ?? false),
                    'jumlah_kas' => (int) ($h['jumlah_kas'] ?? 0),
                ], $hasil),
            ],
            'wa_reply' => "*Rekap infak Jumat dihitung ulang*\n\n"
                . "Jumat diproses: {$adaTambahan} dari " . count($hasil) . " ada tambahan\n"
                . 'Total tambahan: *Rp ' . $this->rupiah($total) . '*'
                . ($catatanKembar !== '' ? "\nBaris kembar digabung: {$digabung}" : ''),
        ]);
    }

    // =====================================================================
    // REKAP KEUANGAN (per kategori / event / dompet)
    // =====================================================================

    /**
     * GET /api/v1/masjid/admin/rekap-keuangan
     *
     * Parameter sama dengan `RekapKeuanganEventController@index`:
     * search (alias q), dompet_id, event_id, kategori_id, periode
     * (1_bulan|3_bulan|6_bulan|12_bulan), tahun, tanggal_mulai, tanggal_selesai.
     * ATURAN: custom date MENANG atas preset periode (sama seperti web).
     */
    public function rekapKeuangan(Request $request): JsonResponse
    {
        $query = KasTransaksi::with(['akun', 'dompet']);

        $search = trim((string) ($request->query('search') ?? $request->query('q') ?? ''));
        if ($search !== '') {
            $query->where(function ($sub) use ($search) {
                $sub->where('keterangan', 'like', '%' . $search . '%')
                    ->orWhere('kategori', 'like', '%' . $search . '%')
                    ->orWhere('nominal', 'like', '%' . $search . '%')
                    ->orWhereHas('akun', function ($a) use ($search) {
                        $a->where('nama', 'like', '%' . $search . '%')
                            ->orWhere('kode', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('dompet', function ($d) use ($search) {
                        $d->where('nama_dompet', 'like', '%' . $search . '%')
                            ->orWhere('nomor_rekening', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($request->filled('dompet_id')) {
            $query->where('dompet_id', (int) $request->query('dompet_id'));
        }

        $namaEventTerpilih = null;
        if ($request->filled('event_id')) {
            $namaEventTerpilih = Event::find($request->query('event_id'))?->nama;

            $query->where(function ($sub) use ($request, $namaEventTerpilih) {
                $sub->where('kas_transaksi.event_id', (int) $request->query('event_id'));

                if ($namaEventTerpilih) {
                    $sub->orWhere('kas_transaksi.kategori', 'like', '%' . $namaEventTerpilih . '%');
                }
            });
        }

        if ($request->filled('kategori_id')) {
            $query->where('akun_id', (int) $request->query('kategori_id'));
        }

        $periode = $request->query('periode');
        $tahun = $request->query('tahun');
        $pakaiCustomDate = $request->filled('tanggal_mulai') || $request->filled('tanggal_selesai');

        if ($pakaiCustomDate) {
            if ($request->filled('tanggal_mulai')) {
                $query->whereDate('tanggal', '>=', $request->query('tanggal_mulai'));
            }
            if ($request->filled('tanggal_selesai')) {
                $query->whereDate('tanggal', '<=', $request->query('tanggal_selesai'));
            }
        } else {
            $hariMulai = match ($periode) {
                '1_bulan'  => Carbon::now()->subDays(30)->format('Y-m-d'),
                '3_bulan'  => Carbon::now()->subMonths(3)->format('Y-m-d'),
                '6_bulan'  => Carbon::now()->subMonths(6)->format('Y-m-d'),
                '12_bulan' => Carbon::now()->subMonths(12)->format('Y-m-d'),
                default    => null,
            };

            if ($hariMulai !== null) {
                $query->whereDate('tanggal', '>=', $hariMulai);
            }

            if (! empty($tahun)) {
                $query->whereYear('tanggal', (int) $tahun);
            }
        }

        $rekapData = $query->orderByDesc('tanggal')->orderByDesc('id')->get();

        $totalPemasukan = (float) $rekapData->where('tipe', 'pemasukan')->sum('nominal');
        $totalPengeluaran = (float) $rekapData->where('tipe', 'pengeluaran')->sum('nominal');

        // Agregasi di PHP (bukan SUM/CASE SQL) supaya portabel di SQLite & MySQL
        // dan konsisten dengan filter yang sedang dipakai.
        $perKategori = [];
        $perDompet = [];
        $perEvent = [];
        $namaEvent = Event::pluck('nama', 'id');

        foreach ($rekapData as $t) {
            $nominal = (float) $t->nominal;
            $masuk = $t->tipe === 'pemasukan' ? $nominal : 0.0;
            $keluar = $t->tipe === 'pengeluaran' ? $nominal : 0.0;

            $kunciKategori = $t->akun_id ? (string) $t->akun_id : 'tanpa_akun';
            if (! isset($perKategori[$kunciKategori])) {
                $perKategori[$kunciKategori] = [
                    'akun_id' => $t->akun_id ? (int) $t->akun_id : null,
                    'kode'    => $t->akun->kode ?? null,
                    'nama'    => $t->akun->nama ?? 'Tanpa kategori',
                    'jumlah'  => 0,
                    'masuk'   => 0.0,
                    'keluar'  => 0.0,
                ];
            }
            $perKategori[$kunciKategori]['jumlah']++;
            $perKategori[$kunciKategori]['masuk'] += $masuk;
            $perKategori[$kunciKategori]['keluar'] += $keluar;

            $kunciDompet = (string) $t->dompet_id;
            if (! isset($perDompet[$kunciDompet])) {
                $perDompet[$kunciDompet] = [
                    'dompet_id'  => (int) $t->dompet_id,
                    'nama'       => $t->dompet->nama_dompet ?? 'Tanpa dompet',
                    'tipe_akun'  => $t->dompet->tipe_akun ?? null,
                    'jumlah'     => 0,
                    'masuk'      => 0.0,
                    'keluar'     => 0.0,
                ];
            }
            $perDompet[$kunciDompet]['jumlah']++;
            $perDompet[$kunciDompet]['masuk'] += $masuk;
            $perDompet[$kunciDompet]['keluar'] += $keluar;

            $kunciEvent = $t->event_id ? (string) $t->event_id : 'tanpa_event';
            if (! isset($perEvent[$kunciEvent])) {
                $perEvent[$kunciEvent] = [
                    'event_id' => $t->event_id ? (int) $t->event_id : null,
                    'nama'     => $t->event_id ? ($namaEvent[$t->event_id] ?? 'Agenda #' . $t->event_id) : 'Tanpa agenda',
                    'jumlah'   => 0,
                    'masuk'    => 0.0,
                    'keluar'   => 0.0,
                ];
            }
            $perEvent[$kunciEvent]['jumlah']++;
            $perEvent[$kunciEvent]['masuk'] += $masuk;
            $perEvent[$kunciEvent]['keluar'] += $keluar;
        }

        $lengkapi = function (array $baris): array {
            return array_map(function ($b) {
                $b['saldo'] = $b['masuk'] - $b['keluar'];
                return $b;
            }, array_values($baris));
        };

        $perKategori = collect($lengkapi($perKategori))->sortByDesc('masuk')->values();
        $perDompet = collect($lengkapi($perDompet))->sortByDesc('masuk')->values();
        $perEvent = collect($lengkapi($perEvent))->sortByDesc('masuk')->values();

        $limit = max(1, min((int) $request->query('limit', 100), 500));
        $transaksi = $rekapData->take($limit)->map(fn (KasTransaksi $t) => $this->ringkasTransaksi($t))->values();

        $periodeLabel = $pakaiCustomDate
            ? trim(($request->query('tanggal_mulai') ?? '…') . ' s/d ' . ($request->query('tanggal_selesai') ?? '…'))
            : ($periode ? str_replace('_', ' ', (string) $periode) : ($tahun ? 'Tahun ' . $tahun : 'Semua periode'));

        $waReply = $rekapData->isEmpty()
            ? "*Rekap keuangan*\n\nBelum ada transaksi pada periode/filter itu."
            : "*Rekap keuangan* ({$periodeLabel})\n\n"
                . 'Masuk: Rp ' . $this->rupiah($totalPemasukan) . "\n"
                . 'Keluar: Rp ' . $this->rupiah($totalPengeluaran) . "\n"
                . 'Saldo: *Rp ' . $this->rupiah($totalPemasukan - $totalPengeluaran) . "*\n\n"
                . 'Transaksi: ' . $rekapData->count() . "\n"
                . 'Kategori: ' . $perKategori->count() . ' • Dompet: ' . $perDompet->count()
                . ' • Agenda: ' . $perEvent->count();

        return response()->json([
            'status'  => 'success',
            'message' => 'Rekap keuangan berhasil diambil.',
            'data'    => [
                'ringkasan' => [
                    'total_pemasukan'   => $totalPemasukan,
                    'total_pengeluaran' => $totalPengeluaran,
                    'saldo'             => $totalPemasukan - $totalPengeluaran,
                    'jumlah_transaksi'  => $rekapData->count(),
                ],
                'per_kategori'   => $perKategori,
                'per_dompet'     => $perDompet,
                'per_event'      => $perEvent,
                'transaksi'      => $transaksi,
                'tahun_tersedia' => KasTransaksi::daftarTahun()->all(),
                'filter'         => [
                    'search'          => $search !== '' ? $search : null,
                    'dompet_id'       => $request->filled('dompet_id') ? (int) $request->query('dompet_id') : null,
                    'event_id'        => $request->filled('event_id') ? (int) $request->query('event_id') : null,
                    'event_nama'      => $namaEventTerpilih,
                    'kategori_id'     => $request->filled('kategori_id') ? (int) $request->query('kategori_id') : null,
                    'periode'         => $pakaiCustomDate ? null : ($periode ?: null),
                    'tahun'           => (! $pakaiCustomDate && ! empty($tahun)) ? (int) $tahun : null,
                    'tanggal_mulai'   => $request->query('tanggal_mulai'),
                    'tanggal_selesai' => $request->query('tanggal_selesai'),
                    'pakai_custom_date' => $pakaiCustomDate,
                ],
                'periode_label'  => $periodeLabel,
            ],
            'wa_reply' => $waReply,
        ]);
    }

    // =====================================================================
    // Helper
    // =====================================================================

    /** ID user pemanggil (X-Caller-Kontak); fallback auth/1 seperti controller lain. */
    protected function callerId(Request $request): int
    {
        $kontak = preg_replace('/\D+/', '', (string) $request->header('X-Caller-Kontak', '')) ?? '';

        if ($kontak !== '' && str_starts_with($kontak, '0')) {
            $kontak = '62' . substr($kontak, 1);
        }

        $user = $kontak === '' ? null : User::where('kontak', $kontak)->first();

        return (int) ($user?->id ?? auth()->id() ?? 1);
    }

    /** Bersihkan nomor rekening: hanya angka; kosong → null (sama seperti panel). */
    protected function bersihkanNomorRekening(?string $nomor): ?string
    {
        if ($nomor === null) {
            return null;
        }

        $angka = preg_replace('/[^0-9]/', '', $nomor);

        return $angka === '' ? null : $angka;
    }

    protected function ringkasTransaksi(KasTransaksi $t): array
    {
        return [
            'id'         => (int) $t->id,
            'tanggal'    => $t->tanggal instanceof Carbon
                ? $t->tanggal->toDateString()
                : (string) $t->tanggal,
            'tipe'       => $t->tipe,
            'kategori'   => $t->kategori,
            'nominal'    => (float) $t->nominal,
            'keterangan' => $t->keterangan,
            'dompet'     => $t->dompet ? [
                'id'   => (int) $t->dompet->id,
                'nama' => $t->dompet->nama_dompet,
            ] : null,
            'akun'       => $t->akun ? [
                'id'    => (int) $t->akun->id,
                'kode'  => $t->akun->kode,
                'nama'  => $t->akun->nama,
            ] : null,
            'event_id'   => $t->event_id ? (int) $t->event_id : null,
            'sumber'     => $t->sumber,
            'penanda'    => $t->penanda,
        ];
    }

    protected function ringkasDompet(KasDompet $d): array
    {
        return [
            'id'                => (int) $d->id,
            'nama_dompet'       => $d->nama_dompet,
            'tipe_akun'         => $d->tipe_akun,
            'nomor_rekening'    => $d->nomor_rekening,
            'atas_nama'         => $d->atas_nama,
            'keterangan'        => $d->keterangan,
            'is_active'         => (bool) $d->is_active,
            'saldo'             => (float) $d->saldo,
            'jumlah_transaksi'  => KasTransaksi::where('dompet_id', $d->id)->count(),
        ];
    }

    protected function ringkasAkun(KasAkun $a): array
    {
        return [
            'id'               => (int) $a->id,
            'kode'             => $a->kode,
            'nama'             => $a->nama,
            'kategori'         => $a->kategori,
            'jumlah_transaksi' => (int) ($a->transaksi_count ?? $a->transaksi()->count()),
        ];
    }

    /** Bentuk ringkas rekap infak (angka sudah digabung per tanggal). */
    protected function ringkasRekap(array $rekap): array
    {
        return [
            'tanggal'            => $rekap['tanggal'],
            'tunai_manual'       => (float) $rekap['tunai_manual'],
            'kas_tunai_otomatis' => (float) $rekap['kas_tunai_otomatis'],
            'total_tunai'        => (float) $rekap['total_tunai'],
            'jumlah_transfer'    => (float) $rekap['jumlah_transfer'],
            'total'              => (float) $rekap['total'],
            'jumlah_baris'       => (int) $rekap['jumlah_baris'],
        ];
    }

    /** Beberapa rekap Jumat terakhir (urut baru → lama), angka digabung per tanggal. */
    protected function riwayatInfak(int $jumlah = 5): array
    {
        $tanggal = InfakJumat::orderByDesc('tanggal')->limit($jumlah)->pluck('tanggal');

        return $tanggal
            ->map(function ($t) {
                $rekap = $this->infakService->rekapTanggal((string) $t);

                return $rekap ? $this->ringkasRekap($rekap) : null;
            })
            ->filter()
            ->values()
            ->all();
    }

    protected function balasanRekap(array $rekap): string
    {
        return "*Rekap Infak Jumat*\n\n"
            . $this->tanggalIndo($rekap['tanggal']) . "\n"
            . 'Tunai: Rp ' . $this->rupiah($rekap['total_tunai'])
            . ($rekap['kas_tunai_otomatis'] > 0
                ? ' (termasuk Rp ' . $this->rupiah($rekap['kas_tunai_otomatis']) . ' dari kas tunai)'
                : '') . "\n"
            . 'Transfer: Rp ' . $this->rupiah($rekap['jumlah_transfer']) . "\n"
            . 'Total: *Rp ' . $this->rupiah($rekap['total']) . '*';
    }

    protected function tanggalIndo($tanggal): string
    {
        try {
            return Carbon::parse($tanggal)->translatedFormat('d F Y');
        } catch (\Throwable $e) {
            return (string) $tanggal;
        }
    }

    protected function rupiah($angka): string
    {
        return number_format((float) $angka, 0, ',', '.');
    }
}
