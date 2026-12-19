<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->query('search');
        $role = $request->query('role');
        $status = $request->query('status');

        $query = User::query();

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kontak', 'like', "%{$search}%");
            });
        }
        if ($role) {
            $query->where('role', $role);
        }
        if ($status) {
            $query->where('status', $status);
        }

        $users = $query->latest()->paginate(10);

        return view('admin.pengguna.index', compact('users'));
    }

    public function create()
    {
        return view('admin.pengguna.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'kontak' => 'required|string|unique:users,kontak',
            'role' => 'required|in:super_admin,marbot',
            'foto_profil' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        // Format kontak: remove non-digits, replace leading 0 with 62
        $kontak = preg_replace('/\D/', '', $request->kontak);
        if (str_starts_with($kontak, '0')) {
            $kontak = '62' . substr($kontak, 1);
        }

        $fotoPath = null;
        if ($request->hasFile('foto_profil')) {
            $fotoPath = $request->file('foto_profil')->store('pengguna', 'public');
        }

        $user = User::create([
            'nama' => $request->nama,
            'kontak' => $kontak,
            'role' => $request->role,
            'status' => 'aktif',
            'password_hash' => Hash::make('password'),
            'foto_profil' => $fotoPath,
        ]);

        $role = Role::firstOrCreate(['name' => $request->role, 'guard_name' => 'web']);
        $user->syncRoles([$role]);

        return redirect()->route('admin.pengguna.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $pengguna)
    {
        return view('admin.pengguna.edit', compact('pengguna'));
    }

    public function update(Request $request, User $pengguna)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'kontak' => 'required|string|unique:users,kontak,' . $pengguna->id,
            'role' => 'required|in:super_admin,marbot',
            'status' => 'required|in:aktif,nonaktif',
            'foto_profil' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $kontak = preg_replace('/\D/', '', $request->kontak);
        if (str_starts_with($kontak, '0')) {
            $kontak = '62' . substr($kontak, 1);
        }

        $data = [
            'nama' => $request->nama,
            'kontak' => $kontak,
            'role' => $request->role,
            'status' => $request->status,
        ];

        if ($request->hasFile('foto_profil')) {
            if ($pengguna->foto_profil && Storage::disk('public')->exists($pengguna->foto_profil)) {
                Storage::disk('public')->delete($pengguna->foto_profil);
            }
            $data['foto_profil'] = $request->file('foto_profil')->store('pengguna', 'public');
        }

        $pengguna->update($data);

        $role = Role::firstOrCreate(['name' => $request->role, 'guard_name' => 'web']);
        $pengguna->syncRoles([$role]);

        return redirect()->route('admin.pengguna.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(User $pengguna)
    {
        $pengguna->delete();
        return redirect()->route('admin.pengguna.index')->with('success', 'Pengguna berhasil dihapus.');
    }
}
