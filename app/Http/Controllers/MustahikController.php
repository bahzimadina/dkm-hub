<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Mustahik;
use App\Models\KategoriMustahik;

class MustahikController extends Controller
{
    /**
     * FR-KRB-06: Menampilkan Halaman Pendataan Mustahik dengan Kategori Dinamis
     */
    public function index()
    {
        $daftarMustahik = Mustahik::with(['kategoriMustahik', 'kupons.kurban'])->orderBy('id', 'desc')->get();
        
        // Pastikan setiap mustahik memiliki kupon penukaran kurban (KPN-KRB-...)
        $needsReload = false;
        foreach ($daftarMustahik as $mst) {
            if ($mst->kupons->isEmpty()) {
                $mst->getOrCreateKupon();
                $needsReload = true;
            }
        }

        if ($needsReload) {
            $daftarMustahik->load(['kategoriMustahik', 'kupons.kurban']);
        }

        $kategoriAktif = KategoriMustahik::aktif()->orderBy('nama')->get();

        return view('admin.kurban.mustahik', compact('daftarMustahik', 'kategoriAktif'));
    }

    /**
     * FR-KRB-06: Simpan Data Mustahik Baru dengan Kategori Dinamis
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'kategori_mustahik_id' => 'required|exists:kategori_mustahik,id',
            'tanggungan' => 'nullable|integer|min:1|max:50',
            'kontak' => 'nullable|string|max:30',
            'alamat' => 'required|string',
            'status_penerimaan_kupon' => 'nullable|in:belum_terima,sudah_terima,menunggu_verifikasi',
        ]);

        // Validasi kategori harus aktif
        $kategori = KategoriMustahik::find($validated['kategori_mustahik_id']);
        if (!$kategori || $kategori->status !== 'aktif') {
            return redirect()->back()
                ->withErrors(['kategori_mustahik_id' => 'Kategori yang dipilih tidak aktif atau tidak tersedia.'])
                ->withInput();
        }

        $userId = auth()->id() ?? 1;

        Mustahik::create([
            'nama' => $validated['nama'],
            'kategori_mustahik_id' => $validated['kategori_mustahik_id'],
            'tanggungan' => (int) ($validated['tanggungan'] ?? 1),
            'kontak' => $validated['kontak'] ?? null,
            'alamat' => $validated['alamat'],
            'status' => 'terverifikasi',
            'status_penerimaan_kupon' => $validated['status_penerimaan_kupon'] ?? 'belum_terima',
            'created_by' => $userId,
            // kode_kupon akan digenerate otomatis oleh model
        ]);

        return redirect()->back()->with('success', 'Data penerima kurban berhasil ditambahkan!');
    }

    /**
     * FR-KRB-06: Update Data Mustahik
     */
    public function update(Request $request, $id)
    {
        $mustahik = Mustahik::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'kategori_mustahik_id' => 'required|exists:kategori_mustahik,id',
            'tanggungan' => 'nullable|integer|min:1|max:50',
            'kontak' => 'nullable|string|max:30',
            'alamat' => 'required|string',
            'status_penerimaan_kupon' => 'nullable|in:belum_terima,sudah_terima,menunggu_verifikasi',
        ]);

        // Validasi kategori harus aktif
        $kategori = KategoriMustahik::find($validated['kategori_mustahik_id']);
        if (!$kategori || $kategori->status !== 'aktif') {
            return redirect()->back()
                ->withErrors(['kategori_mustahik_id' => 'Kategori yang dipilih tidak aktif atau tidak tersedia.'])
                ->withInput();
        }

        $mustahik->update($validated);

        return redirect()->back()->with('success', 'Data penerima berhasil diperbarui!');
    }

    /**
     * FR-KRB-06: Hapus Data Mustahik
     */
    public function destroy($id)
    {
        $mustahik = Mustahik::findOrFail($id);
        $mustahik->delete();

        return redirect()->back()->with('success', 'Data penerima berhasil dihapus!');
    }

    /**
     * FR-KRB-06: Cetak Kupon Mustahik
     */
    public function cetakKupon($id)
    {
        $mustahik = Mustahik::with(['kategoriMustahik', 'kupons.kurban'])->findOrFail($id);
        $kuponKurban = $mustahik->getOrCreateKupon();

        // Generate barcode Code 39
        $barcodeGenerator = new \App\Services\Code39BarcodeGenerator();
        $barcodeSvg = $barcodeGenerator->generate($mustahik->kode_kupon, 60, 2, 5);

        return view('admin.kurban.cetak-kupon', compact('mustahik', 'barcodeSvg', 'kuponKurban'));
    }
}