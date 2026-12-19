<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\KasAkun;

class KasAkunController extends Controller
{
    public function index()
    {
        $akuns = KasAkun::orderBy('kode', 'asc')->get();
        return view('admin.kas_akun.index', compact('akuns'));
    }

    public function create()
    {
        return view('admin.kas_akun.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode' => 'required|string|unique:kas_akuns,kode',
            'nama' => 'required|string|max:255',
            'kategori' => 'required|string|max:255',
        ]);

        KasAkun::create($request->all());
        return redirect()->route('admin.kas_akun.index')->with('success', 'Akun Kas berhasil ditambahkan');
    }

    public function edit(KasAkun $kas_akun)
    {
        $akun = $kas_akun;
        return view('admin.kas_akun.edit', compact('kas_akun', 'akun'));
    }

    public function update(Request $request, KasAkun $kas_akun)
    {
        $request->validate([
            'kode' => 'required|string|unique:kas_akuns,kode,' . $kas_akun->id,
            'nama' => 'required|string|max:255',
            'kategori' => 'required|string|max:255',
        ]);

        $kas_akun->update($request->all());
        return redirect()->route('admin.kas_akun.index')->with('success', 'Akun Kas berhasil diperbarui');
    }

    public function destroy(KasAkun $kas_akun)
    {
        if ($kas_akun->transaksi()->exists()) {
            return redirect()->route('admin.kas_akun.index')->with('error', 'Akun tidak bisa dihapus karena sudah digunakan pada transaksi');
        }
        $kas_akun->delete();
        return redirect()->route('admin.kas_akun.index')->with('success', 'Akun Kas berhasil dihapus');
    }
}
