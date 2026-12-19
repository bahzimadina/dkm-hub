<?php

namespace App\Http\Controllers;

use App\Models\KategoriMustahik;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KategoriMustahikController extends Controller
{
    // Default kategori pilihan yang tersedia
    const DEFAULT_CATEGORIES = [
        'Fakir',
        'Miskin',
        'Yatim',
        'Organisasi',
        'Dhuafa',
        'Lainnya / Warga Sekitar',
    ];

    public function index()
    {
        $kategori = KategoriMustahik::orderBy('nama')->get();
        $defaultCategories = self::DEFAULT_CATEGORIES;

        return view('admin.kategori-mustahik.index', compact('kategori', 'defaultCategories'));
    }

    public function store(Request $request)
    {
        // Support kedua cara: legacy 'nama' OR new 'kategori_pilihan' + 'kategori_baru'
        $kategoriPilihan = $request->input('kategori_pilihan') ?? $request->input('nama');
        $finalNama = null;

        if ($kategoriPilihan === 'custom') {
            $finalNama = $request->input('kategori_baru');
        } else {
            $finalNama = $kategoriPilihan;
        }

        $validated = $request->validate([
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ], [
            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',
            'status.in' => 'Status hanya boleh aktif atau nonaktif.',
        ]);

        // Validate final nama
        if (empty($finalNama)) {
            return redirect()
                ->route('admin.kategori-mustahik.index')
                ->withErrors(['nama' => 'Nama kategori wajib diisi.'])
                ->withInput();
        }

        if (strlen($finalNama) > 100) {
            return redirect()
                ->route('admin.kategori-mustahik.index')
                ->withErrors(['nama' => 'Nama kategori maksimal 100 karakter.'])
                ->withInput();
        }

        // Validate final nama tidak duplicate
        $exists = KategoriMustahik::where('nama', $finalNama)->exists();
        if ($exists) {
            return redirect()
                ->route('admin.kategori-mustahik.index')
                ->withErrors(['nama' => "Kategori '{$finalNama}' sudah terdaftar."])
                ->withInput();
        }

        $validated['nama'] = $finalNama;
        KategoriMustahik::create($validated);

        return redirect()->route('admin.kategori-mustahik.index')->with('success', "Kategori Mustahik '{$finalNama}' berhasil ditambahkan.");
    }

    public function update(Request $request, KategoriMustahik $kategoriMustahik)
    {
        // Support kedua cara: legacy 'nama' OR new 'kategori_pilihan' + 'kategori_baru'
        $kategoriPilihan = $request->input('kategori_pilihan') ?? $request->input('nama');
        $finalNama = null;

        if ($kategoriPilihan === 'custom') {
            $finalNama = $request->input('kategori_baru');
        } else {
            $finalNama = $kategoriPilihan;
        }

        $validated = $request->validate([
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ], [
            'deskripsi.max' => 'Deskripsi maksimal 500 karakter.',
            'status.in' => 'Status hanya boleh aktif atau nonaktif.',
        ]);

        // Validate final nama
        if (empty($finalNama)) {
            return redirect()
                ->route('admin.kategori-mustahik.index')
                ->withErrors(['nama' => 'Nama kategori wajib diisi.'])
                ->withInput();
        }

        if (strlen($finalNama) > 100) {
            return redirect()
                ->route('admin.kategori-mustahik.index')
                ->withErrors(['nama' => 'Nama kategori maksimal 100 karakter.'])
                ->withInput();
        }

        // Validate final nama tidak duplicate (except self)
        $exists = KategoriMustahik::where('nama', $finalNama)
            ->where('id', '!=', $kategoriMustahik->id)
            ->exists();

        if ($exists) {
            return redirect()
                ->route('admin.kategori-mustahik.index')
                ->withErrors(['nama' => "Kategori '{$finalNama}' sudah terdaftar."])
                ->withInput();
        }

        $validated['nama'] = $finalNama;
        $kategoriMustahik->update($validated);

        return redirect()->route('admin.kategori-mustahik.index')->with('success', "Kategori Mustahik '{$finalNama}' berhasil diperbarui.");
    }

    public function destroy(KategoriMustahik $kategoriMustahik)
    {
        // FR-KRB-06: Cegah penghapusan kategori yang sedang digunakan
        $jumlahMustahik = $kategoriMustahik->mustahiks()->count();

        if ($jumlahMustahik > 0) {
            return redirect()
                ->route('admin.kategori-mustahik.index')
                ->with('error', "Kategori '{$kategoriMustahik->nama}' tidak dapat dihapus karena masih digunakan oleh {$jumlahMustahik} penerima.");
        }

        $kategoriMustahik->delete();

        return redirect()->route('admin.kategori-mustahik.index')->with('success', 'Kategori Mustahik berhasil dihapus.');
    }
}
