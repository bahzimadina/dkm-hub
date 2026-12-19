@extends('layouts.panel')

@section('title', 'Edit Master Akun: DKM Hub Admin')
@section('page-title', 'Edit Master Akun')
@section('page-subtitle', 'Perbarui data master akun untuk pencatatan kas')

@section('content')

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <nav class="flex items-center gap-2 text-xs text-on-surface-variant mb-1">
            <a href="{{ url('admin/dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <a href="{{ route('admin.kas.index') }}" class="hover:text-primary transition-colors">Keuangan Kas</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <a href="{{ route('admin.kas_akun.index') }}" class="hover:text-primary transition-colors">Master Akun</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <span class="text-on-surface font-medium">Edit Akun</span>
        </nav>
        <h1 class="text-2xl font-bold text-on-surface">Edit Master Akun: {{ ($kas_akun ?? $akun)->kode }}</h1>
    </div>
    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ route('admin.kas_akun.index') }}" ikon="arrow_back">
            Kembali ke Master Akun
        </x-m3.tombol>
    </div>
</div>

@if (session('error'))
    <x-m3.keadaan-galat judul="Ada yang belum berhasil" penjelasan="{{ session('error') }}" ikon="error" class="mb-6 max-w-2xl" />
@endif

@if (isset($errors) && $errors->any())
    <x-m3.keadaan-galat judul="Periksa kembali isian" penjelasan="Terdapat isian yang tidak sesuai." ikon="error" class="mb-6 max-w-2xl">
        <div class="mt-2 text-sm text-on-surface-variant text-left">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </x-m3.keadaan-galat>
@endif

<x-m3.kartu judul="Informasi Akun" class="max-w-2xl">
    <p class="text-sm text-on-surface-variant mb-6">Perbarui detail master akun ini.</p>
    
    <form action="{{ route('admin.kas_akun.update', $kas_akun->id) }}" method="POST" class="space-y-5">
        @csrf
        @method('PUT')
        
        <div>
            @php $errorKode = $errors->first('kode'); @endphp
            <x-m3.isian class="w-full" nama="kode" label="Kode Akun" nilai="{{ old('kode', $kas_akun->kode) }}" petunjuk="Contoh: 1101" galat="{{ $errorKode }}" required />
        </div>
        
        <div>
            @php $errorNama = $errors->first('nama'); @endphp
            <x-m3.isian class="w-full" nama="nama" label="Nama Akun" nilai="{{ old('nama', $kas_akun->nama) }}" petunjuk="Contoh: Kas Masjid" galat="{{ $errorNama }}" required />
        </div>
        
        <div>
            <label for="kategori" class="block text-sm font-semibold text-on-surface mb-1.5">Kategori <span class="text-error">*</span></label>
            <select name="kategori" id="kategori" required
                    class="w-full min-h-[44px] px-3 py-2 rounded-[12px] border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                <option value="">Pilih Kategori</option>
                <option value="pemasukan" {{ old('kategori', $kas_akun->kategori) == 'pemasukan' ? 'selected' : '' }}>Pemasukan</option>
                <option value="pengeluaran" {{ old('kategori', $kas_akun->kategori) == 'pengeluaran' ? 'selected' : '' }}>Pengeluaran</option>
                <option value="aset" {{ old('kategori', $kas_akun->kategori) == 'aset' ? 'selected' : '' }}>Aset</option>
                <option value="kewajiban" {{ old('kategori', $kas_akun->kategori) == 'kewajiban' ? 'selected' : '' }}>Kewajiban</option>
                <option value="ekuitas" {{ old('kategori', $kas_akun->kategori) == 'ekuitas' ? 'selected' : '' }}>Ekuitas</option>
            </select>
            @error('kategori')
                <p class="mt-1 text-xs text-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-8 pt-5 border-t border-outline-variant flex items-center justify-end gap-3">
            <x-m3.tombol jenis="teks" href="{{ route('admin.kas_akun.index') }}">Batal</x-m3.tombol>
            <x-m3.tombol jenis="utama" type="submit" ikon="save">
                Simpan Perubahan
            </x-m3.tombol>
        </div>
    </form>
</x-m3.kartu>

@endsection
