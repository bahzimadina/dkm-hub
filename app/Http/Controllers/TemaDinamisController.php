<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\DynamicThemeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Tema Warna Dinamis (Material You / M3 Dynamic Color) — FR-TEMA-01.
 *
 * Semua aksi di sini HANYA dipanggil dari halaman Pengaturan Sistem lewat
 * fetch() JSON (lihat admin/pengaturan/sistem.blade.php bagian "Tema Warna
 * Dinamis") — bukan form biasa, supaya tidak tercampur dengan submit form
 * profil masjid yang sudah ada. Gerbang akses: route group `role:super_admin`
 * di routes/web.php (bukan dicek manual di sini).
 */
class TemaDinamisController extends Controller
{
    public function __construct(protected DynamicThemeService $tema)
    {
    }

    /** Status terkini (dipakai render awal halaman & refresh client). */
    public function status(): JsonResponse
    {
        return response()->json($this->payloadStatus());
    }

    /**
     * Generate DRAFT dari gambar sumber. Default pakai logo masjid yang
     * sudah tersimpan di Pengaturan (masjid.logo) -- opsi upload gambar
     * KHUSUS warna terpisah dari logo resmi disediakan lewat parameter
     * file `gambar_sumber` kalau logo institusi kurang kaya warna.
     */
    public function generate(Request $request): JsonResponse
    {
        $request->validate([
            'gambar_sumber' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        if ($request->hasFile('gambar_sumber')) {
            $relatif = $request->file('gambar_sumber')->store('tema-dinamis', 'public');
            $absolut = storage_path('app/public/' . $relatif);
        } else {
            $relatif = Setting::get('masjid.logo') ?? Setting::get('logo_masjid');

            if (! $relatif) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Belum ada logo masjid tersimpan. Upload logo dulu di bagian Profil Masjid di atas, atau unggah gambar sumber warna terpisah.',
                ], 422);
            }

            $absolut = storage_path('app/public/' . $relatif);
        }

        try {
            $draft = $this->tema->generateDraft($absolut, $relatif);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json(array_merge(['status' => 'success'], $this->payloadStatus()));
    }

    /**
     * Generate DRAFT dari warna pilihan admin langsung (color picker), tanpa
     * baca gambar sama sekali. Dipakai saat logo monokrom (auto-detect dari
     * gambar jatuh ke warna brand default) atau admin ingin override manual.
     */
    public function generateManual(Request $request): JsonResponse
    {
        $request->validate([
            'hex' => 'required|string|regex:/^#?[0-9a-fA-F]{6}$/',
        ]);

        try {
            $this->tema->generateDraftManual($request->input('hex'));
        } catch (\Throwable $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json(array_merge(['status' => 'success'], $this->payloadStatus()));
    }

    public function terapkan(): JsonResponse
    {
        try {
            $this->tema->terapkanDraft();
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json(array_merge([
            'status' => 'success',
            'message' => 'Tema diterapkan. Nyalakan saklar di bawah supaya aktif ke tampilan.',
        ], $this->payloadStatus()));
    }

    public function buang(): JsonResponse
    {
        $this->tema->buangDraft();

        return response()->json(array_merge(['status' => 'success'], $this->payloadStatus()));
    }

    public function aktifkan(): JsonResponse
    {
        try {
            $this->tema->aktifkan();
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        return response()->json(array_merge(['status' => 'success'], $this->payloadStatus()));
    }

    public function nonaktifkan(): JsonResponse
    {
        $this->tema->nonaktifkan();

        return response()->json(array_merge(['status' => 'success'], $this->payloadStatus()));
    }

    protected function payloadStatus(): array
    {
        return [
            'aktif' => $this->tema->aktif(),
            'draft' => $this->tema->draft(),
            'palet_aktif' => $this->tema->paletAktif(),
            'sumber_gambar' => $this->tema->sumberGambar(),
        ];
    }
}
