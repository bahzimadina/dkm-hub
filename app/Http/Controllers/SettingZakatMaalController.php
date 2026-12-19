<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingZakatMaalController extends Controller
{
    /**
     * FR-ZKT-08: Tampilkan halaman pengaturan kalkulator zakat maal
     * FR-ZKT-07: Also show Zakat Fitrah period settings
     */
    public function index()
    {
        $nisabGram = Setting::get('zakat_maal_nisab_gram', 85);
        $hargaEmasPerGram = Setting::get('zakat_maal_harga_emas_per_gram', 1000000);
        $persentase = Setting::get('zakat_maal_persentase', 2.5);

        // FR-ZKT-07: Get Zakat Fitrah period settings
        $fitrahPeriodeMulai = Setting::get('zakat_fitrah_periode_mulai');
        $fitrahPeriodeSelesai = Setting::get('zakat_fitrah_periode_selesai');

        return view('admin.pengaturan.zakat-maal', compact(
            'nisabGram',
            'hargaEmasPerGram',
            'persentase',
            'fitrahPeriodeMulai',
            'fitrahPeriodeSelesai'
        ));
    }

    /**
     * FR-ZKT-08: Simpan pengaturan kalkulator zakat maal
     * FR-ZKT-07: Also save Zakat Fitrah period settings
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            // Zakat Maal settings
            'nisab_gram' => 'required|numeric|min:0.01',
            'harga_emas_per_gram' => 'required|numeric|min:1',
            'persentase' => 'required|numeric|min:0.01|max:100',
            // Zakat Fitrah period settings (FR-ZKT-07)
            'fitrah_periode_mulai' => 'nullable|date_format:Y-m-d',
            'fitrah_periode_selesai' => 'nullable|date_format:Y-m-d',
        ], [
            'nisab_gram.required' => 'Nisab emas harus diisi.',
            'nisab_gram.numeric' => 'Nisab emas harus berupa angka.',
            'nisab_gram.min' => 'Nisab emas harus lebih dari 0.',
            'harga_emas_per_gram.required' => 'Harga emas per gram harus diisi.',
            'harga_emas_per_gram.numeric' => 'Harga emas per gram harus berupa angka.',
            'harga_emas_per_gram.min' => 'Harga emas per gram harus lebih dari 0.',
            'persentase.required' => 'Persentase zakat harus diisi.',
            'persentase.numeric' => 'Persentase zakat harus berupa angka.',
            'persentase.min' => 'Persentase zakat harus lebih dari 0.',
            'persentase.max' => 'Persentase zakat tidak boleh lebih dari 100.',
            'fitrah_periode_mulai.date_format' => 'Format tanggal mulai tidak valid.',
            'fitrah_periode_selesai.date_format' => 'Format tanggal selesai tidak valid.',
            'fitrah_periode_selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
        ]);

        // FR-ZKT-07: Validate period dates if both provided
        if (!empty($validated['fitrah_periode_mulai']) && !empty($validated['fitrah_periode_selesai'])) {
            if (strtotime($validated['fitrah_periode_selesai']) < strtotime($validated['fitrah_periode_mulai'])) {
                return redirect()->back()
                    ->withErrors(['fitrah_periode_selesai' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.'])
                    ->withInput();
            }
        }

        try {
            DB::transaction(function () use ($validated, $request) {
                $userId = auth()->id() ?? 1;

                // Save Zakat Maal settings
                Setting::set('zakat_maal_nisab_gram', $validated['nisab_gram'], 'zakat_maal', $userId);
                Setting::set('zakat_maal_harga_emas_per_gram', $validated['harga_emas_per_gram'], 'zakat_maal', $userId);
                Setting::set('zakat_maal_persentase', $validated['persentase'], 'zakat_maal', $userId);

                // Save Zakat Fitrah period settings (FR-ZKT-07)
                if (!empty($validated['fitrah_periode_mulai'])) {
                    Setting::set('zakat_fitrah_periode_mulai', $validated['fitrah_periode_mulai'], 'zakat_fitrah', $userId);
                }
                if (!empty($validated['fitrah_periode_selesai'])) {
                    Setting::set('zakat_fitrah_periode_selesai', $validated['fitrah_periode_selesai'], 'zakat_fitrah', $userId);
                }
            });

            return redirect()->back()->with('success', 'Pengaturan zakat berhasil disimpan!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal menyimpan pengaturan: ' . $e->getMessage())
                ->withInput();
        }
    }
}
