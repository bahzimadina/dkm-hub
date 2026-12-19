<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\KasTransaksi;
use App\Services\KasService;
use Illuminate\Support\Facades\Validator;

class HermesKasApiController extends Controller
{
    protected $kasService;

    public function __construct(KasService $kasService)
    {
        $this->kasService = $kasService;
    }

    /**
     * GET: Ambil daftar transaksi kas
     */
    public function index()
    {
        $transaksi = KasTransaksi::with('creator')->orderBy('tanggal', 'desc')->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar transaksi kas berhasil diambil.',
            'total_saldo' => $this->kasService->hitungTotalSaldo(),
            'data' => $transaksi
        ], 200);
    }

    /**
     * POST: Tambah transaksi kas baru oleh Hermes Agent
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tanggal'    => 'required|date',
            'tipe'       => 'required|in:pemasukan,pengeluaran',
            'kategori'   => 'required|string',
            'nominal'    => 'required|numeric|min:1000',
            'keterangan' => 'required|string|max:255',
            'sumber'     => 'nullable|string',
            'dompet_id'  => 'nullable|exists:kas_dompet,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $tipe = strtolower($request->tipe);
        $dompetId = (int) ($request->dompet_id ?? $this->kasService->defaultDompetId());

        // Cegah saldo dompet jadi negatif (revisi 2026-10-16, laporan owner):
        // pengeluaran lewat jalur Hermes Agent/API juga tidak boleh melebihi saldo.
        if ($tipe === 'pengeluaran') {
            $pesan = $this->kasService->pesanJikaPengeluaranMelebihiSaldo($dompetId, (float) $request->nominal);
            if ($pesan) {
                return response()->json([
                    'success' => false,
                    'message' => $pesan,
                ], 422);
            }
        }

        $transaksi = KasTransaksi::create([
            'tanggal'    => $request->tanggal,
            'tipe'       => $tipe,
            'kategori'   => $request->kategori,
            'nominal'    => $request->nominal,
            'keterangan' => $request->keterangan,
            'sumber'     => $request->sumber ?? 'hermes_agent',
            'created_by' => 1, // Default ID User Hermes Agent / System
            'dompet_id'  => $dompetId,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Transaksi kas berhasil dicatat oleh Hermes Agent.',
            'data'    => $transaksi
        ], 201);
    }

    /**
     * POST: Auto-entry transaksi kas (FR-KAS-02) — dipakai sistem untuk
     * infak Jumat / transfer tervalidasi agar langsung masuk Kas Utama.
     * Wajib kunci admin (kas.write) karena merupakan operasi tulis.
     */
    public function autoEntry(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tanggal'    => 'required|date',
            'nominal'    => 'required|numeric|min:1',
            'keterangan' => 'required|string|max:255',
            'sumber'     => 'required|string|max:50',
            'tipe'       => 'sometimes|required|in:pemasukan,pengeluaran',
            'user_id'    => 'nullable|integer',
            'dompet_id'  => 'nullable|exists:kas_dompet,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $transaksi = $this->kasService->autoEntry(
            $request->tanggal,
            (float) $request->nominal,
            $request->keterangan,
            $request->sumber,
            (int) ($request->user_id ?? 1),
            $request->tipe ?? 'pemasukan',
            $request->dompet_id
        );

        return response()->json([
            'success' => true,
            'message' => 'Auto-entry kas berhasil dicatat.',
            'data'    => $transaksi
        ], 201);
    }

    /**
     * GET: Detail 1 transaksi kas
     */
    public function show($id)
    {
        $transaksi = KasTransaksi::with('creator')->find($id);

        if (!$transaksi) {
            return response()->json([
                'success' => false,
                'message' => 'Data transaksi kas tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $transaksi
        ], 200);
    }

    /**
     * PUT: Update transaksi kas
     */
    public function update(Request $request, $id)
    {
        $transaksi = KasTransaksi::find($id);

        if (!$transaksi) {
            return response()->json([
                'success' => false,
                'message' => 'Data transaksi kas tidak ditemukan.'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'tanggal'    => 'sometimes|required|date',
            'tipe'       => 'sometimes|required|in:pemasukan,pengeluaran',
            'nominal'    => 'sometimes|required|numeric|min:1000',
            'keterangan' => 'sometimes|required|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        if ($request->has('tipe')) {
            $request->merge(['kategori' => strtolower($request->tipe)]);
        }

        // Cegah saldo dompet jadi negatif akibat UPDATE (revisi 2026-10-16,
        // laporan owner): pakai nilai baru kalau dikirim, atau nilai lama kalau tidak.
        $tipeFinal = strtolower($request->tipe ?? $transaksi->tipe);
        if ($tipeFinal === 'pengeluaran') {
            $nominalFinal = (float) ($request->nominal ?? $transaksi->nominal);
            $pesan = $this->kasService->pesanJikaPengeluaranMelebihiSaldo(
                (int) $transaksi->dompet_id,
                $nominalFinal,
                (int) $transaksi->id
            );
            if ($pesan) {
                return response()->json([
                    'success' => false,
                    'message' => $pesan,
                ], 422);
            }
        }

        $transaksi->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Data transaksi kas berhasil diperbarui oleh Hermes Agent.',
            'data'    => $transaksi
        ], 200);
    }

    /**
     * DELETE: Hapus transaksi kas
     */
    public function destroy($id)
    {
        $transaksi = KasTransaksi::find($id);

        if (!$transaksi) {
            return response()->json([
                'success' => false,
                'message' => 'Data transaksi kas tidak ditemukan.'
            ], 404);
        }

        // BUG audit bot 2026-09-17: baris rekap infak Jumat yang menempel ke
        // transaksi ini dulu membuat penghapusan GAGAL (FK RESTRICT). Lepas dulu.
        $infakService = app(\App\Services\InfakJumatService::class);
        $tanggal = $transaksi->tanggal instanceof \Carbon\Carbon
            ? $transaksi->tanggal->toDateString()
            : (string) $transaksi->tanggal;

        $infakService->lepasTautan((int) $transaksi->id);

        $transaksi->delete();

        $infakService->setelahKasBerubah($tanggal);

        return response()->json([
            'success' => true,
            'message' => 'Transaksi kas berhasil dihapus dari sistem.'
        ], 200);
    }
}