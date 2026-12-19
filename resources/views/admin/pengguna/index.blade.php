@extends('layouts.panel')

@section('title', 'Manajemen Pengguna: DKM Hub Admin')
@section('page-title', 'Manajemen Pengguna')
@section('page-subtitle', 'Kelola akun pengurus, peran sistem, dan hak akses masjid.')

@section('content')

{{-- Header & Aksi --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <div class="flex items-center gap-2 text-xs text-on-surface-variant mb-1">
            <a href="{{ url('admin/dashboard') }}" class="hover:text-primary transition-colors">Beranda</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <span class="text-on-surface font-medium">Manajemen Pengguna</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-bold text-primary">Manajemen Pengguna</h1>
        <p class="text-sm text-on-surface-variant mt-0.5">Total <strong class="text-on-surface">{{ $users->total() }} pengguna</strong> terdaftar dalam sistem</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <x-m3.tombol jenis="utama" ukuran="aksi" href="{{ route('admin.pengguna.create') }}" ikon="person_add">
            Tambah Pengguna
        </x-m3.tombol>
    </div>
</div>

{{-- Search & Filter Bar --}}
<form action="{{ route('admin.pengguna.index') }}" method="GET" class="bg-surface rounded-2xl border border-outline-variant/60 p-4 mb-6 shadow-xs flex flex-col sm:flex-row gap-3">
    <div class="flex-1 flex items-center gap-2 bg-surface-container-low border border-outline-variant/60 rounded-xl px-3.5 py-2 focus-within:border-primary focus-within:ring-2 focus-within:ring-primary/20 transition-all">
        <span class="material-symbols-outlined text-on-surface-variant text-[20px]">search</span>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama atau kontak pengguna..." class="bg-transparent text-sm text-on-surface placeholder:text-on-surface-variant/60 w-full focus:outline-none">
    </div>
    <div class="flex items-center gap-2">
        <div class="relative">
            <select name="role" onchange="this.form.submit()" class="bg-surface-container-low border border-outline-variant/60 rounded-xl pl-3.5 pr-8 py-2.5 text-sm text-on-surface focus:outline-none focus:border-primary appearance-none">
                <option value="">Semua Role</option>
                <option value="super_admin" {{ request('role') == 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                <option value="marbot" {{ request('role') == 'marbot' ? 'selected' : '' }}>Marbot</option>
            </select>
            <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[18px]">expand_more</span>
        </div>
        <div class="relative">
            <select name="status" onchange="this.form.submit()" class="bg-surface-container-low border border-outline-variant/60 rounded-xl pl-3.5 pr-8 py-2.5 text-sm text-on-surface focus:outline-none focus:border-primary appearance-none">
                <option value="">Semua Status</option>
                <option value="aktif" {{ request('status') == 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="nonaktif" {{ request('status') == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
            </select>
            <span class="material-symbols-outlined absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[18px]">expand_more</span>
        </div>
    </div>
</form>

{{-- Users Table --}}
<x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-surface-container-low border-b border-outline-variant/60">
                    <th class="px-5 py-3.5 text-left text-xs font-bold text-on-surface-variant uppercase tracking-wider">Pengguna</th>
                    <th class="px-5 py-3.5 text-right text-xs font-bold text-on-surface-variant uppercase tracking-wider hidden sm:table-cell">Kontak / WhatsApp</th>
                    <th class="px-5 py-3.5 text-left text-xs font-bold text-on-surface-variant uppercase tracking-wider">Role</th>
                    <th class="px-5 py-3.5 text-left text-xs font-bold text-on-surface-variant uppercase tracking-wider hidden md:table-cell">Status</th>
                    <th class="px-5 py-3.5 text-left text-xs font-bold text-on-surface-variant uppercase tracking-wider hidden lg:table-cell">Bergabung</th>
                    <th class="px-5 py-3.5 text-right text-xs font-bold text-on-surface-variant uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/60 bg-surface">
                @forelse($users as $user)
                <tr class="hover:bg-surface-container-low transition-colors">
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-primary-container/30 text-primary border border-primary/20 flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden">
                                @if($user->foto_profil_url)
                                    <img src="{{ $user->foto_profil_url }}" class="w-full h-full object-cover" alt="Foto {{ $user->nama }}">
                                @else
                                    {{ strtoupper(substr($user->nama, 0, 2)) }}
                                @endif
                            </div>
                            <div>
                                <p class="font-semibold text-on-surface text-sm">{{ $user->nama }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-3.5 hidden sm:table-cell text-right font-mono text-on-surface-variant">
                        <span>{{ $user->kontak }}</span>
                    </td>
                    <td class="px-5 py-3.5">
                        <!-- MD3 Tonal Badges for Roles -->
                        @if($user->role === 'super_admin')
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-secondary-container text-on-secondary-container">
                                <span class="material-symbols-outlined text-[14px]">admin_panel_settings</span>
                                Super Admin
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-secondary-container text-on-secondary-container">
                                <span class="material-symbols-outlined text-[14px]">person</span>
                                Marbot
                            </span>
                        @endif
                    </td>
                    <td class="px-5 py-3.5 hidden md:table-cell">
                        @if($user->status === 'aktif')
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-success">
                                <span class="w-2 h-2 rounded-full bg-success"></span>
                                Aktif
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-error">
                                <span class="w-2 h-2 rounded-full bg-error"></span>
                                Nonaktif
                            </span>
                        @endif
                    </td>
                    <td class="px-5 py-3.5 hidden lg:table-cell">
                        <span class="text-xs text-on-surface-variant">{{ $user->created_at->format('d M Y') }}</span>
                    </td>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center justify-end gap-1">
                            <a href="{{ route('admin.pengguna.edit', $user->id) }}" class="w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container-high transition-colors" title="Edit">
                                <span class="material-symbols-outlined text-[18px]">edit</span>
                            </a>
                            <form action="{{ route('admin.pengguna.destroy', $user->id) }}" method="POST" class="inline-block" onsubmit="return konfirmasiHapusForm(this, 'Apakah Anda yakin ingin menghapus pengguna ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-8 h-8 rounded-full flex items-center justify-center text-error hover:bg-error-container/40 transition-colors" title="Hapus">
                                    <span class="material-symbols-outlined text-[18px]">delete</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-8 text-center text-on-surface-variant">
                        Tidak ada data pengguna ditemukan.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Table Footer --}}
    @if($users->hasPages())
    <div class="px-5 py-3.5 border-t border-outline-variant/60 bg-surface-container-low">
        {{ $users->links() }}
    </div>
    @endif
</x-m3.kartu>

@endsection
