<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\KurbanSlotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * API baca-saja slot sapi (FR-KRB-12) — dipakai bot/jemaah untuk cek sisa
 * slot & meminta USULAN penempatan. Semua endpoint di sini READ-ONLY:
 * mutasi slot (alokasi/subsidi/konversi/reshuffle) hanya lewat panel admin
 * (session + role:super_admin), bukan dari WhatsApp.
 */
class KurbanSlotApiController extends Controller
{
    public function __construct(protected KurbanSlotService $service)
    {
    }

    /** GET /api/v1/masjid/kurban/slot-sapi?kelompok=SAPI-2026-01 */
    public function index(Request $request): JsonResponse
    {
        $kelompok = trim((string) $request->query('kelompok', ''));

        if ($kelompok !== '') {
            return response()->json([
                'status' => 'success',
                'data' => $this->service->ringkasan($kelompok),
            ]);
        }

        $daftar = $this->service->daftarSemua();

        return response()->json([
            'status' => 'success',
            'data' => [
                'kuota_per_sapi' => $this->service->kuota(),
                'total_sapi' => $daftar->count(),
                'sapi_gantung' => $daftar->filter(fn (array $r) => $r['is_gantung'])->count(),
                'daftar' => $daftar,
            ],
        ]);
    }

    /** GET /api/v1/masjid/kurban/slot-sapi/gantung — daftar sapi belum penuh. */
    public function gantung(): JsonResponse
    {
        $gantung = $this->service->daftarSapiGantung();

        return response()->json([
            'status' => 'success',
            'data' => [
                'kuota_per_sapi' => $this->service->kuota(),
                'total' => $gantung->count(),
                'daftar' => $gantung,
            ],
        ]);
    }

    /**
     * GET /api/v1/masjid/kurban/slot-sapi/usulan?jumlah_slot=2
     * Usulan penempatan (best-fit) — deterministik & menjelaskan alasannya.
     */
    public function usulan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jumlah_slot' => 'required|integer|min:1',
        ]);

        try {
            $usulan = $this->service->usulanPenempatan((int) $validated['jumlah_slot']);
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => collect($e->errors())->flatten()->first(),
            ], 422);
        }

        return response()->json([
            'status' => 'success',
            'data' => $usulan,
        ]);
    }
}
