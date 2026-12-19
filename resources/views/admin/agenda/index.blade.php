@extends('layouts.panel')

@section('title', 'Manajemen Agenda & Event - DKM Hub')

@section('content')

@php
    $agenda = app(\App\Services\AgendaSettingsService::class)->catalog();
    $isMarbot = !request()->is('admin*') || (auth()->check() && auth()->user()->hasRole('marbot'));
@endphp

<div class="max-w-6xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 text-primary text-xs font-semibold mb-2">
                <span class="material-symbols-outlined text-[16px] text-current leading-none shrink-0">event</span>
                <span>Modul {{ $isMarbot ? 'Marbot (Read Only)' : 'Admin' }}</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold text-primary">Manajemen Agenda &amp; Event</h1>
            <p class="text-on-surface-variant text-sm mt-1">Daftar kegiatan masjid yang tampil untuk jemaah.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <x-m3.tombol jenis="secondary" ukuran="aksi" href="{{ route('public.events.index') }}" target="_blank" ikon="visibility">
                Lihat Halaman Publik
            </x-m3.tombol>
        </div>
    </div>

    @if(session('success'))
        <x-m3.kartu class="bg-success-container border-success text-success mb-6 flex items-center gap-3 p-4">
            <span class="material-symbols-outlined text-[20px]">check_circle</span>
            <span class="text-sm font-semibold">{{ session('success') }}</span>
        </x-m3.kartu>
    @endif

    @if(session('error'))
        <x-m3.keadaan-galat judul="Ada yang belum berhasil" penjelasan="{{ session('error') }}" ikon="error" class="mb-6" />
    @endif

    @if(isset($errors) && $errors->any())
        <x-m3.keadaan-galat judul="Periksa kembali isian" penjelasan="Terdapat isian yang tidak sesuai." ikon="error" class="mb-6">
            <div class="mt-2 text-sm text-on-surface-variant text-left">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </x-m3.keadaan-galat>
    @endif

    @if($isMarbot)
    <div class="bg-surface-container border border-outline-variant text-on-surface-variant px-4 py-3 rounded-xl flex items-center gap-2 mb-6 text-xs font-semibold">
        <span class="material-symbols-outlined text-cobalt text-[18px]">info</span>
        <span>Akses Marbot bersifat Read-Only. Perubahan agenda hanya dapat dilakukan oleh Super Admin.</span>
    </div>
    @endif

    <!-- Stat Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-8">
        <div class="bg-surface rounded-2xl border border-outline-variant p-4 text-center shadow-sm">
            <p class="text-2xl font-bold text-primary">{{ count($agenda) }}</p>
            <p class="text-xs text-on-surface-variant mt-0.5 font-medium">Total Agenda</p>
        </div>
        <div class="bg-surface rounded-2xl border border-outline-variant p-4 text-center shadow-sm">
            <p class="text-2xl font-bold text-success">{{ collect($agenda)->where('status', 'tampil')->count() }}</p>
            <p class="text-xs text-on-surface-variant mt-0.5 font-medium">Tampil di Publik</p>
        </div>
        <div class="bg-surface rounded-2xl border border-outline-variant p-4 text-center shadow-sm">
            <p class="text-2xl font-bold text-warning">{{ collect($agenda)->where('status', 'draft')->count() }}</p>
            <p class="text-xs text-on-surface-variant mt-0.5 font-medium">Draft (Disembunyikan)</p>
        </div>
        <div class="bg-surface rounded-2xl border border-outline-variant p-4 text-center shadow-sm">
            <p class="text-2xl font-bold text-primary">{{ now()->translatedFormat('d M') }}</p>
            <p class="text-xs text-on-surface-variant mt-0.5 font-medium">Hari Ini</p>
        </div>
    </div>

    <!-- Form Edit Agenda -->
    <form method="POST" action="{{ route('admin.modul.agenda.update') }}" class="space-y-6">
        @csrf

        @forelse($agenda as $item)
            <div class="bg-surface rounded-2xl border border-outline-variant shadow-sm overflow-hidden transition-all hover:border-primary/30">
                <div class="px-6 py-4 bg-surface-container-lowest border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">
                            <span class="material-symbols-outlined text-[18px]">calendar_today</span>
                        </span>
                        <div>
                            <h3 class="font-bold text-primary text-sm sm:text-base">{{ $item['title'] }}</h3>
                            <p class="text-xs text-on-surface-variant font-mono">{{ $item['slug'] }}</p>
                        </div>
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-primary min-h-[44px] {{ $isMarbot ? 'opacity-70 pointer-events-none' : 'cursor-pointer bg-surface px-3 py-1.5 rounded-lg border border-outline-variant hover:bg-surface-container-low transition-colors' }}">
                        <input type="hidden" name="agenda[{{ $item['slug'] }}][status]" value="draft">
                        <input type="checkbox" name="agenda[{{ $item['slug'] }}][status]" value="tampil" {{ strtolower((string) ($item['status'] ?? 'draft')) === 'tampil' ? 'checked' : '' }} {{ $isMarbot ? 'disabled' : '' }} class="h-4 w-4 rounded border-outline-variant text-primary focus:ring-primary">
                        <span>Tampilkan di Halaman Publik</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-6">
                    <div>
                        <x-m3.isian class="w-full" nama="agenda[{{ $item['slug'] }}][title]" label="Judul Agenda" nilai="{{ $item['title'] }}" :readonly="$isMarbot" />
                    </div>
                    <div>
                        <x-m3.isian class="w-full" nama="agenda[{{ $item['slug'] }}][category]" label="Kategori" nilai="{{ $item['category'] }}" :readonly="$isMarbot" />
                    </div>
                    <div>
                        <x-m3.isian class="w-full" nama="agenda[{{ $item['slug'] }}][label]" label="Label Badge" nilai="{{ $item['label'] }}" :readonly="$isMarbot" />
                    </div>
                    <div>
                        <x-m3.isian class="w-full" jenis="date" nama="agenda[{{ $item['slug'] }}][date]" label="Tanggal Pelaksanaan" nilai="{{ $item['date'] }}" :readonly="$isMarbot" />
                    </div>
                    <div>
                        <x-m3.isian class="w-full" nama="agenda[{{ $item['slug'] }}][time]" label="Waktu" nilai="{{ $item['time'] }}" :readonly="$isMarbot" />
                    </div>
                    <div>
                        <x-m3.isian class="w-full" nama="agenda[{{ $item['slug'] }}][lokasi]" label="Lokasi" nilai="{{ $item['lokasi'] }}" :readonly="$isMarbot" />
                    </div>
                    <div class="md:col-span-2">
                        <x-m3.isian class="w-full" nama="agenda[{{ $item['slug'] }}][highlight]" label="Highlight" nilai="{{ $item['highlight'] }}" :readonly="$isMarbot" />
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Ringkasan</label>
                        <textarea name="agenda[{{ $item['slug'] }}][summary]" rows="2" {{ $isMarbot ? 'readonly' : '' }} class="w-full min-h-[44px] px-3 py-2 rounded-[12px] border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">{{ $item['summary'] }}</textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Deskripsi Lengkap</label>
                        <textarea name="agenda[{{ $item['slug'] }}][description]" rows="3" {{ $isMarbot ? 'readonly' : '' }} class="w-full min-h-[44px] px-3 py-2 rounded-[12px] border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">{{ $item['description'] }}</textarea>
                    </div>
                </div>
            </div>
        @empty
        <x-m3.keadaan-kosong judul="Belum Ada Agenda" penjelasan="Daftar kegiatan belum tersedia.">
            <x-m3.tombol jenis="kedua" type="button" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })">Tambah Agenda</x-m3.tombol>
        </x-m3.keadaan-kosong>
        @endforelse

        @if(!$isMarbot)
        <div class="flex justify-end pt-2 pb-10">
            <x-m3.tombol jenis="utama" type="submit">
                <span class="material-symbols-outlined text-[20px]">save</span>
                Simpan Perubahan Agenda
            </x-m3.tombol>
        </div>
        @endif
    </form>
</div>

@endsection
