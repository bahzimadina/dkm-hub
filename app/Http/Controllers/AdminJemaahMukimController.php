<?php

namespace App\Http\Controllers;

use App\Models\Jemaah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Manajemen Pengguna — halaman khusus data JAMAHAH MUKIM.
 *
 * Hanya super_admin (dijaga middleware role di routes/web.php).
 */
class AdminJemaahMukimController extends Controller
{
    public function index(Request $request)
    {
        $query = Jemaah::query();

        if ($request->filled('q')) {
            $cari = $request->q;
            $query->where(function ($q) use ($cari) {
                $q->where('nama', 'like', "%{$cari}%")
                    ->orWhere('kontak', 'like', "%{$cari}%")
                    ->orWhere('alamat', 'like', "%{$cari}%");
            });
        }

        if ($request->filled('status_mukim')) {
            $query->where('status_mukim', $request->status_mukim);
        }

        if ($request->filled('jenis_kelamin')) {
            $query->where('jenis_kelamin', $request->jenis_kelamin);
        }

        $jemaah = $query->orderBy('nama')->paginate(20)->withQueryString();

        $statistik = [
            'total'       => Jemaah::count(),
            'mukim'       => Jemaah::where('status_mukim', 'mukim')->count(),
            'non_mukim'   => Jemaah::where('status_mukim', 'non_mukim')->count(),
            'ada_kontak'  => Jemaah::whereNotNull('kontak')->where('kontak', '!=', '')->count(),
            'tanggungan'  => (int) Jemaah::sum('tanggungan'),
        ];

        return view('admin.pengguna.mukim', compact('jemaah', 'statistik'));
    }

    public function create()
    {
        return view('admin.pengguna.mukim-form', ['jemaah' => new Jemaah(['status_mukim' => 'mukim'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        Jemaah::create($data + ['sumber' => 'manual']);

        return redirect()->route('admin.mukim.index')->with('success', 'Data jemaah mukim berhasil ditambahkan.');
    }

    public function edit(Jemaah $jemaah)
    {
        return view('admin.pengguna.mukim-form', compact('jemaah'));
    }

    public function update(Request $request, Jemaah $jemaah)
    {
        $jemaah->update($this->validasi($request, $jemaah));

        return redirect()->route('admin.mukim.index')->with('success', 'Data jemaah mukim berhasil diperbarui.');
    }

    public function destroy(Jemaah $jemaah)
    {
        $nama = $jemaah->nama;
        $jemaah->delete();

        return redirect()->route('admin.mukim.index')->with('success', "Data jemaah \"{$nama}\" dihapus.");
    }

    /** Aturan validasi bersama untuk simpan & ubah. */
    private function validasi(Request $request, ?Jemaah $jemaah = null): array
    {
        $data = $request->validate([
            'nama'          => ['required', 'string', 'max:150'],
            'status_mukim'  => ['required', Rule::in(array_keys(Jemaah::STATUS))],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'tanggungan'    => ['nullable', 'integer', 'min:0', 'max:50'],
            'kontak'        => [
                'nullable', 'string', 'max:30',
                Rule::unique('jemaah', 'kontak')->ignore($jemaah?->id),
            ],
            'alamat'        => ['nullable', 'string'],
            'catatan'       => ['nullable', 'string'],
        ], [
            'kontak.unique' => 'Nomor kontak ini sudah terdaftar pada jemaah lain.',
        ]);

        // Normalisasi nomor: 08xx → 628xx agar seragam dengan data lain.
        if (! empty($data['kontak'])) {
            $angka = preg_replace('/[^0-9]/', '', $data['kontak']);
            if (str_starts_with($angka, '0')) {
                $angka = '62' . substr($angka, 1);
            }
            $data['kontak'] = $angka;
        } else {
            $data['kontak'] = null;
        }

        return $data;
    }
}
