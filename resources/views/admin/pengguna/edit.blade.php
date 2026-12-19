@extends('layouts.panel')

@section('title', 'Edit Pengguna: DKM Hub Admin')
@section('page-title', 'Edit Pengguna')
@section('page-subtitle', 'Perbarui data atau ubah status pengguna')

@section('content')

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <nav class="flex items-center gap-2 text-xs text-on-surface-variant mb-1">
            <a href="{{ url('admin/dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <a href="{{ route('admin.pengguna.index') }}" class="hover:text-primary transition-colors">Manajemen Pengguna</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <span class="text-on-surface font-medium">Edit Pengguna</span>
        </nav>
        <h1 class="text-2xl font-bold text-on-surface">Edit Pengguna: {{ $pengguna->nama }}</h1>
    </div>
    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ route('admin.pengguna.index') }}" ikon="arrow_back">
            Kembali
        </x-m3.tombol>
    </div>
</div>

<div class="bg-surface-container-lowest rounded-2xl border border-outline-variant overflow-hidden max-w-2xl shadow-xs">
    <div class="p-6">
        @if ($errors->any())
        <div class="bg-error-container border border-error-container text-error px-4 py-3 rounded-xl mb-6 shadow-xs">
            <ul class="list-disc list-inside text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <form action="{{ route('admin.pengguna.update', $pengguna->id) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')
            
            <div>
                <label class="block text-sm font-semibold text-on-surface mb-1.5">Foto Profil</label>
                <div class="flex items-center gap-4" x-data="{ preview: {{ $pengguna->foto_profil_url ? \Illuminate\Support\Js::from($pengguna->foto_profil_url) : 'null' }} }">
                    <div class="w-16 h-16 rounded-full bg-primary-container border border-outline-variant overflow-hidden flex items-center justify-center shrink-0">
                        <img x-show="preview" :src="preview" class="w-full h-full object-cover" alt="Preview foto profil">
                        <span class="material-symbols-outlined text-on-primary-container text-3xl" x-show="!preview">person</span>
                    </div>
                    <div class="flex-1">
                        <input type="file" id="foto_profil" name="foto_profil" accept="image/png,image/jpeg,image/webp"
                               @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                               class="w-full text-sm text-on-surface-variant file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary-container file:text-on-primary-container hover:file:bg-primary-container/80 file:cursor-pointer cursor-pointer">
                        <p class="text-xs text-on-surface-variant mt-1">Opsional. Kosongkan jika tidak ingin mengubah foto. Maks 2MB.</p>
                        @error('foto_profil')
                            <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
            
            <div>
                <label for="nama" class="block text-sm font-semibold text-on-surface mb-1.5">Nama Lengkap <span class="text-error">*</span></label>
                <input type="text" id="nama" name="nama" value="{{ old('nama', $pengguna->nama) }}" required placeholder="Contoh: Budi Santoso"
                       class="w-full bg-surface border border-outline-variant rounded-xl px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/60 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-shadow">
            </div>

            <div>
                <label for="kontak" class="block text-sm font-semibold text-on-surface mb-1.5">Nomor WhatsApp <span class="text-error">*</span></label>
                <input type="text" id="kontak" name="kontak" value="{{ old('kontak', $pengguna->kontak) }}" required placeholder="Contoh: 081234567890"
                       class="w-full bg-surface border border-outline-variant rounded-xl px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/60 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-shadow">
                <p class="text-xs text-on-surface-variant mt-1.5">Digunakan untuk login menggunakan Magic Link WhatsApp.</p>
            </div>

            <div>
                <label for="role" class="block text-sm font-semibold text-on-surface mb-1.5">Role (Peran) <span class="text-error">*</span></label>
                <select id="role" name="role" required class="w-full bg-surface border border-outline-variant rounded-xl px-4 py-2.5 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-shadow">
                    <option value="" disabled>Pilih role...</option>
                    <option value="super_admin" {{ old('role', $pengguna->role) == 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                    <option value="marbot" {{ old('role', $pengguna->role) == 'marbot' ? 'selected' : '' }}>Marbot</option>
                </select>
            </div>

            <div>
                <label for="status" class="block text-sm font-semibold text-on-surface mb-1.5">Status Akun <span class="text-error">*</span></label>
                <select id="status" name="status" required class="w-full bg-surface border border-outline-variant rounded-xl px-4 py-2.5 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-shadow">
                    <option value="" disabled>Pilih status...</option>
                    <option value="aktif" {{ old('status', $pengguna->status) == 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ old('status', $pengguna->status) == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <div class="pt-4 flex flex-wrap items-center gap-2.5 border-t border-outline-variant">
                <x-m3.tombol jenis="utama" ukuran="aksi" type="submit">
                    Simpan Perubahan
                </x-m3.tombol>
                <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ route('admin.pengguna.index') }}">
                    Batal
                </x-m3.tombol>
            </div>
        </form>
    </div>
</div>

@endsection