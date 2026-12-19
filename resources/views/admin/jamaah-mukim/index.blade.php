@extends('layouts.panel')

@section('title', 'Jamaah Mukim: DKM Hub Admin')
@section('page-title', 'Jamaah Mukim')
@section('page-subtitle', 'Data jemaah yang bermukim di lingkungan masjid')

@section('content')

@if (session('success'))
<x-m3.kartu class="mb-5 flex items-center gap-2 border-success-container bg-success-container p-4 text-success shadow-xs">
    <span class="material-symbols-outlined text-success text-[20px]">check_circle</span>
    <span class="text-sm font-semibold">{{ session('success') }}</span>
</x-m3.kartu>
@endif

{{-- Header Halaman --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <nav class="flex items-center gap-2 text-xs text-on-surface-variant mb-1">
            <a href="{{ url('admin/dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <a href="{{ url('admin/pengguna') }}" class="hover:text-primary transition-colors">Manajemen Pengguna</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <span class="font-medium text-on-surface">Jamaah Mukim</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl font-bold text-primary">Jamaah Mukim</h1>
        <p class="text-sm text-on-surface-variant mt-0.5">Data jemaah yang bermukim di lingkungan masjid</p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <x-m3.tombol jenis="utama" ukuran="aksi" href="{{ route('admin.mukim.create') }}" ikon="person_add">
            Tambah Jamaah
        </x-m3.tombol>
    </div>
</div>

{{-- Statistik --}}
<div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <x-m3.kartu class="p-5 border border-outline-variant/60 shadow-xs">
        <p class="text-xs font-bold uppercase tracking-wider text-on-surface-variant">Total Jemaah</p>
        <p class="mt-2 text-2xl font-bold text-primary">{{ number_format($statistik['total'], 0, ',', '.') }}</p>
    </x-m3.kartu>
    <x-m3.kartu class="p-5 border border-success/30 bg-success-container/30 shadow-xs">
        <p class="text-xs font-bold uppercase tracking-wider text-success">Mukim</p>
        <p class="mt-2 text-2xl font-bold text-success">{{ number_format($statistik['mukim'], 0, ',', '.') }}</p>
    </x-m3.kartu>
    <x-m3.kartu class="p-5 border border-warning/30 bg-warning-container/30 shadow-xs">
        <p class="text-xs font-bold uppercase tracking-wider text-warning">Non Mukim</p>
        <p class="mt-2 text-2xl font-bold text-warning">{{ number_format($statistik['non_mukim'], 0, ',', '.') }}</p>
    </x-m3.kartu>
    <x-m3.kartu class="p-5 border border-outline-variant/60 shadow-xs">
        <p class="text-xs font-bold uppercase tracking-wider text-on-surface-variant">Punya Kontak / Tanggungan</p>
        <p class="mt-2 text-2xl font-bold text-on-surface">
            {{ number_format($statistik['ada_kontak'], 0, ',', '.') }}
            <span class="text-sm font-semibold text-on-surface-variant">/ {{ number_format($statistik['tanggungan'], 0, ',', '.') }} jiwa</span>
        </p>
    </x-m3.kartu>
</div>

{{-- Filter + tambah data --}}
<x-m3.kartu class="mb-6 p-5 border border-outline-variant/60 shadow-xs">
    <form method="GET" action="{{ route('admin.mukim.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end">
        <div class="lg:col-span-2">
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Cari</label>
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Nama, kontak, atau alamat…"
                   class="w-full min-h-[44px] rounded-xl border border-outline bg-surface px-3.5 py-2.5 text-sm text-on-surface focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
        </div>
        <div>
            <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Status</label>
            <div class="relative">
                <select name="status_mukim" class="w-full min-h-[44px] rounded-xl border border-outline bg-surface pl-3.5 pr-10 py-2.5 text-sm text-on-surface focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none appearance-none">
                    <option value="">Semua status</option>
                    @foreach(\App\Models\Jemaah::STATUS as $nilai => $label)
                        <option value="{{ $nilai }}" {{ request('status_mukim') === $nilai ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]">expand_more</span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-m3.tombol jenis="utama" ukuran="aksi" type="submit">Filter</x-m3.tombol>
            <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ route('admin.mukim.index') }}">Reset</x-m3.tombol>
            <x-m3.tombol jenis="utama" ukuran="aksi" href="{{ route('admin.mukim.create') }}" ikon="person_add" class="ml-auto">
                Tambah Jamaah
            </x-m3.tombol>
        </div>
    </form>
</x-m3.kartu>

{{-- Tabel data --}}
<x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-outline-variant/60 px-5 py-4 bg-surface-container-low">
        <h2 class="text-base font-bold text-primary">Daftar Jamaah Mukim</h2>
        <span class="text-xs text-on-surface-variant font-medium">Menampilkan {{ $jemaah->count() }} dari {{ $jemaah->total() }} jemaah</span>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-surface-container-low text-left text-xs font-semibold uppercase tracking-wider text-on-surface-variant border-b border-outline-variant/60">
                <tr>
                    <th class="px-5 py-3.5">Nama</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">L/P</th>
                    <th class="px-5 py-3.5 text-right">Tanggungan</th>
                    <th class="px-5 py-3.5 text-right">Kontak</th>
                    <th class="px-5 py-3.5">Alamat</th>
                    <th class="px-5 py-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/60 bg-surface">
                @forelse($jemaah as $orang)
                    <tr class="hover:bg-surface-container-low transition-colors">
                        <td class="px-5 py-3.5 font-medium text-on-surface">{{ $orang->nama }}</td>
                        <td class="px-5 py-3.5">
                            <!-- MD3 Tonal Assist Badge -->
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $orang->status_mukim === 'mukim' ? 'bg-secondary-container text-on-secondary-container' : 'bg-surface-container-high text-on-surface-variant' }}">
                                {{ \App\Models\Jemaah::STATUS[$orang->status_mukim] ?? $orang->status_mukim }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-on-surface-variant">{{ $orang->jenis_kelamin ?: '-' }}</td>
                        <td class="px-5 py-3.5 text-on-surface text-right font-mono">{{ $orang->tanggungan !== null ? $orang->tanggungan : '-' }}</td>
                        <td class="px-5 py-3.5 text-on-surface-variant text-right font-mono">{{ $orang->kontak_tampil }}</td>
                        <td class="px-5 py-3.5 text-on-surface-variant">{{ \Illuminate\Support\Str::limit($orang->alamat, 45) ?: '-' }}</td>
                        <td class="px-5 py-3.5">
                            <!-- MD3 Icon Buttons (Replaced blocky yellow Ubah and pink Hapus) -->
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('admin.mukim.edit', $orang) }}"
                                   class="w-8 h-8 rounded-full flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container-high transition-colors"
                                   title="Ubah Data">
                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                </a>
                                <form action="{{ route('admin.mukim.destroy', $orang) }}" method="POST" class="inline">
                                    @csrf @method('DELETE')
                                    <button type="submit" onclick="return konfirmasiHapusForm(this, 'Hapus data jemaah {{ $orang->nama }}?')"
                                            class="w-8 h-8 rounded-full flex items-center justify-center text-error hover:bg-error-container/40 transition-colors"
                                            title="Hapus Data">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-5 py-10 text-center text-sm text-on-surface-variant">
                            Belum ada data jemaah yang cocok.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($jemaah->hasPages())
        {{ $jemaah->links() }}
    @endif
</x-m3.kartu>
@endsection
