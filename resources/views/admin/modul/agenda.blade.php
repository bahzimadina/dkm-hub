@extends('layouts.panel')

@section('title', 'Kegiatan Publik: DKM Hub Admin')
@section('page-title', 'Kegiatan Publik')
@section('page-subtitle', 'Kelola semua kegiatan yang tampil di halaman agenda jamaah')

@section('content')

@php
    $agendaService = app(\App\Services\AgendaSettingsService::class);
    $agenda = $agendaService->catalog();
    $pageVisibility = $agendaService->pageVisibility();
    $jenisOptions = $jenisOptions ?? collect();
@endphp

@if(session('success'))
    <x-m3.kartu class="bg-success-container border-success text-success mb-4 flex items-center gap-3 p-4">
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

<x-m3.kartu class="mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-on-surface-variant">AGENDA TERDAFTAR</p>
            <h2 class="mt-1 text-xl font-bold text-on-surface">Daftar Kegiatan</h2>
            <p class="text-xs text-on-surface-variant mt-0.5">Kelola kegiatan yang tersimpan dan ditampilkan kepada jamaah</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <x-m3.tombol href="{{ route('events.index') }}" jenis="secondary" ukuran="aksi" ikon="visibility">
                Lihat Semua
            </x-m3.tombol>
            <x-m3.tombol href="{{ route('events.create') }}" jenis="utama" ukuran="aksi" ikon="add">
                Tambah Kegiatan
            </x-m3.tombol>
        </div>
    </div>

    <!-- Filter Section -->
    <form method="GET" action="{{ route('admin.modul.agenda') }}" class="mb-4 p-4 bg-surface-container-low rounded-xl border border-outline-variant">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3.5 mb-3.5">
            <!-- Search -->
            <div class="lg:col-span-2">
                <label for="filter_search" class="block text-xs font-semibold text-on-surface-variant mb-1.5">Cari Kegiatan</label>
                <div class="relative">
                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant/70 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none select-none">search</span>
                    <input type="text" id="filter_search" name="search" value="{{ request('search') }}" placeholder="Cari nama atau judul..." class="w-full min-h-[44px] pl-10 pr-3.5 rounded-xl border border-outline-variant bg-surface text-on-surface text-xs sm:text-sm placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all shadow-2xs" />
                </div>
            </div>

            <!-- Jenis -->
            <div>
                <label for="filter_jenis" class="block text-xs font-semibold text-on-surface-variant mb-1.5">Jenis Kegiatan</label>
                <select id="filter_jenis" name="jenis" class="w-full min-h-[44px] pl-3.5 pr-10 py-2 rounded-xl border border-outline-variant bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all shadow-2xs cursor-pointer">
                    <option value="semua">Semua Jenis</option>
                    @foreach($jenisOptions as $jenis)
                        <option value="{{ $jenis }}" {{ request('jenis') === $jenis ? 'selected' : '' }}>{{ $jenis }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Status -->
            <div>
                <label for="filter_status" class="block text-xs font-semibold text-on-surface-variant mb-1.5">Status</label>
                <select id="filter_status" name="status_filter" class="w-full min-h-[44px] pl-3.5 pr-10 py-2 rounded-xl border border-outline-variant bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all shadow-2xs cursor-pointer">
                    <option value="semua">Semua Status</option>
                    <option value="aktif" {{ request('status_filter') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ request('status_filter') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <!-- Publik -->
            <div>
                <label for="filter_publik" class="block text-xs font-semibold text-on-surface-variant mb-1.5">Publik</label>
                <select id="filter_publik" name="publik" class="w-full min-h-[44px] pl-3.5 pr-10 py-2 rounded-xl border border-outline-variant bg-surface text-on-surface text-xs sm:text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all shadow-2xs cursor-pointer">
                    <option value="semua">Semua</option>
                    <option value="ya" {{ request('publik') === 'ya' ? 'selected' : '' }}>Tampil di Publik</option>
                    <option value="tidak" {{ request('publik') === 'tidak' ? 'selected' : '' }}>Tidak Ditampilkan</option>
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 items-end mb-3">
            <!-- Tanggal Dari -->
            <div>
                <label for="tanggal_dari_display" class="block text-xs font-semibold text-on-surface-variant mb-1.5">Tanggal Dari</label>
                <div class="relative">
                    <input type="text"
                        id="tanggal_dari_display"
                        name="tanggal_dari"
                        placeholder="dd/mm/yyyy"
                        value="{{ request('tanggal_dari') ? (str_contains(request('tanggal_dari'), '-') ? \Carbon\Carbon::parse(request('tanggal_dari'))->format('d/m/Y') : request('tanggal_dari')) : '' }}"
                        class="w-full min-h-[44px] pl-3.5 pr-11 rounded-xl border border-outline-variant bg-surface text-on-surface text-xs sm:text-sm placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all shadow-2xs cursor-pointer"
                        readonly
                        onclick="document.getElementById('tanggal_dari').showPicker?.() || document.getElementById('tanggal_dari').click()"
                    />
                    <button type="button" aria-label="Pilih Tanggal Mulai"
                        class="absolute right-1.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                        onclick="document.getElementById('tanggal_dari').showPicker?.() || document.getElementById('tanggal_dari').click()">
                        <span class="material-symbols-outlined text-[20px]">calendar_month</span>
                    </button>
                    <input type="date"
                        id="tanggal_dari"
                        tabindex="-1"
                        aria-hidden="true"
                        value="{{ request('tanggal_dari') ? (str_contains(request('tanggal_dari'), '/') ? \Carbon\Carbon::createFromFormat('d/m/Y', request('tanggal_dari'))->format('Y-m-d') : request('tanggal_dari')) : '' }}"
                        class="absolute opacity-0 pointer-events-none w-0 h-0"
                        onchange="updateDateDisplay('tanggal_dari')"
                    />
                </div>
            </div>

            <!-- Tanggal Sampai -->
            <div>
                <label for="tanggal_sampai_display" class="block text-xs font-semibold text-on-surface-variant mb-1.5">Tanggal Sampai</label>
                <div class="relative">
                    <input type="text"
                        id="tanggal_sampai_display"
                        name="tanggal_sampai"
                        placeholder="dd/mm/yyyy"
                        value="{{ request('tanggal_sampai') ? (str_contains(request('tanggal_sampai'), '-') ? \Carbon\Carbon::parse(request('tanggal_sampai'))->format('d/m/Y') : request('tanggal_sampai')) : '' }}"
                        class="w-full min-h-[44px] pl-3.5 pr-11 rounded-xl border border-outline-variant bg-surface text-on-surface text-xs sm:text-sm placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all shadow-2xs cursor-pointer"
                        readonly
                        onclick="document.getElementById('tanggal_sampai').showPicker?.() || document.getElementById('tanggal_sampai').click()"
                    />
                    <button type="button" aria-label="Pilih Tanggal Selesai"
                        class="absolute right-1.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                        onclick="document.getElementById('tanggal_sampai').showPicker?.() || document.getElementById('tanggal_sampai').click()">
                        <span class="material-symbols-outlined text-[20px]">calendar_month</span>
                    </button>
                    <input type="date"
                        id="tanggal_sampai"
                        tabindex="-1"
                        aria-hidden="true"
                        value="{{ request('tanggal_sampai') ? (str_contains(request('tanggal_sampai'), '/') ? \Carbon\Carbon::createFromFormat('d/m/Y', request('tanggal_sampai'))->format('Y-m-d') : request('tanggal_sampai')) : '' }}"
                        class="absolute opacity-0 pointer-events-none w-0 h-0"
                        onchange="updateDateDisplay('tanggal_sampai')"
                    />
                </div>
            </div>

            <!-- Buttons -->
            <div class="flex items-center gap-2">
                <x-m3.tombol type="submit" jenis="kedua" ukuran="standar" ikon="filter_list" class="flex-1 justify-center min-h-[44px]">
                    Filter
                </x-m3.tombol>
                <x-m3.tombol href="{{ route('admin.modul.agenda') }}" jenis="teks" ukuran="standar" ikon="refresh" class="min-h-[44px]">
                    Reset
                </x-m3.tombol>
            </div>
        </div>

        @if(request()->hasAny(['search', 'jenis', 'status_filter', 'publik', 'tanggal_dari', 'tanggal_sampai']) && (request('search') || (request('jenis') !== 'semua' && request('jenis')) || (request('status_filter') !== 'semua' && request('status_filter')) || (request('publik') !== 'semua' && request('publik')) || request('tanggal_dari') || request('tanggal_sampai')))
            <div class="flex items-center gap-2 text-xs text-on-surface-variant mt-3">
                <span class="material-symbols-outlined text-[16px]">info</span>
                <span>Menampilkan hasil filter - Total: <strong class="text-on-surface">{{ $events->total() }}</strong> kegiatan</span>
            </div>
        @endif
    </form>

    <!-- Mobile Card View -->
    <div class="md:hidden space-y-3">
        @forelse($events as $event)
            <x-m3.kartu class="p-4">
                <div class="flex items-center gap-3 mb-3">
                    @if($event->gambar_url)
                        <img src="{{ asset('storage/' . $event->gambar_url) }}" alt=""
                             class="h-10 w-10 shrink-0 rounded-lg border border-outline-variant object-cover">
                    @endif
                    <div>
                        <h3 class="font-medium text-on-surface text-sm">{{ $event->nama }}</h3>
                        <p class="text-xs text-on-surface-variant">{{ $event->jenis }}</p>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 gap-2 mb-4 text-sm">
                    <div>
                        <p class="text-xs text-on-surface-variant mb-0.5">Tanggal</p>
                        <p class="text-on-surface">{{ $event->tanggal_mulai ? $event->tanggal_mulai->format('d/m/Y') : '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-on-surface-variant mb-0.5">Status</p>
                        <x-m3.lencana nada="{{ $event->status === 'aktif' ? 'berhasil' : 'netral' }}">
                            {{ $event->status }}
                        </x-m3.lencana>
                    </div>
                    <div>
                        <p class="text-xs text-on-surface-variant mb-0.5">Publik</p>
                        @if($event->tampil_di_publik)
                            <span class="inline-flex items-center gap-1 text-success">
                                <span class="material-symbols-outlined text-[16px]">check_circle</span>
                                <span class="text-xs font-semibold">Ya</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 text-outline">
                                <span class="material-symbols-outlined text-[16px]">cancel</span>
                                <span class="text-xs font-semibold">Tidak</span>
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <x-m3.tombol href="{{ route('admin.modul.agenda.show', $event) }}" jenis="kedua" class="flex-1 text-center justify-center">
                        Rincian
                    </x-m3.tombol>
                    
                    @php $__slug = $event->slug ?? \Illuminate\Support\Str::slug($event->nama ?? '') ?: ('event-' . $event->id); @endphp
                    @if($event->tampil_di_publik)
                        <x-m3.tombol href="{{ route('public.events.show', ['slug' => $__slug]) }}" target="_blank" jenis="teks" class="flex-1 text-center justify-center">
                            Publik
                        </x-m3.tombol>
                    @endif
                    
                    <x-m3.tombol href="{{ route('events.edit', $event) }}" jenis="teks" class="flex-1 text-center justify-center text-warning">
                        Edit
                    </x-m3.tombol>
                    
                    <form action="{{ route('events.destroy', $event) }}" method="POST" class="flex-1 min-w-full">
                        @csrf
                        @method('DELETE')
                        <x-m3.tombol type="button" jenis="bahaya" class="w-full justify-center" onclick="mintaHapusAgenda({{ \Illuminate\Support\Js::from($event->nama) }}, this.form)">
                            Hapus
                        </x-m3.tombol>
                    </form>
                </div>
            </x-m3.kartu>
        @empty
            <x-m3.keadaan-kosong 
                ikon="event_busy" 
                judul="Belum ada kegiatan" 
                penjelasan="Tidak ada kegiatan yang sesuai dengan filter pencarian Anda."
            >
                @if(request()->hasAny(['search', 'jenis', 'status_filter', 'publik', 'tanggal_dari', 'tanggal_sampai']))
                    <x-m3.tombol href="{{ route('admin.modul.agenda') }}" jenis="kedua">Reset Filter</x-m3.tombol>
                @else
                    <x-m3.tombol href="{{ route('events.create') }}" jenis="kedua">Tambah Kegiatan</x-m3.tombol>
                @endif
            </x-m3.keadaan-kosong>
        @endforelse
    </div>

    <!-- Desktop Table View -->
    <div class="hidden md:block overflow-hidden rounded-xl border border-outline-variant">
        <table class="min-w-full divide-y divide-outline-variant text-sm">
            <thead class="bg-surface-container-low text-left text-on-surface-variant">
                <tr>
                    <th class="px-4 py-3 font-semibold">Nama / Judul</th>
                    <th class="px-4 py-3 font-semibold hidden lg:table-cell">Jenis</th>
                    <th class="px-4 py-3 font-semibold">Tanggal</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3 font-semibold text-center hidden lg:table-cell">Publik</th>
                    <th class="px-4 py-3 font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant bg-surface">
                @forelse($events as $event)
                    <tr>
                        <td class="px-4 py-3 font-medium text-on-surface">
                            <div class="flex items-center gap-3">
                                @if($event->gambar_url)
                                    <img src="{{ asset('storage/' . $event->gambar_url) }}" alt=""
                                         class="h-9 w-9 shrink-0 rounded-lg border border-outline-variant object-cover">
                                @endif
                                <span>{{ $event->nama }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-on-surface hidden lg:table-cell">{{ $event->jenis }}</td>
                        <td class="px-4 py-3 text-on-surface">
                            {{ $event->tanggal_mulai ? $event->tanggal_mulai->format('d/m/Y') : '-' }}
                        </td>
                        <td class="px-4 py-3">
                            <x-m3.lencana nada="{{ $event->status === 'aktif' ? 'berhasil' : 'netral' }}">
                                {{ $event->status }}
                            </x-m3.lencana>
                        </td>
                        <td class="px-4 py-3 text-center hidden lg:table-cell">
                            @if($event->tampil_di_publik)
                                <span class="inline-flex items-center gap-1 text-success">
                                    <span class="material-symbols-outlined text-[16px]">check_circle</span>
                                    <span class="text-xs font-semibold">Ya</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-outline">
                                    <span class="material-symbols-outlined text-[16px]">cancel</span>
                                    <span class="text-xs font-semibold">Tidak</span>
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('admin.modul.agenda.show', $event) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-secondary-container text-on-secondary-container hover:bg-secondary-container/80 transition-colors shadow-xs">
                                    <span class="material-symbols-outlined text-[16px]">account_balance_wallet</span>
                                    Keuangan &amp; Dokumentasi
                                </a>
                                
                                @php $__slug = $event->slug ?? \Illuminate\Support\Str::slug($event->nama ?? '') ?: ('event-' . $event->id); @endphp
                                @if($event->tampil_di_publik)
                                    <x-m3.tombol href="{{ route('public.events.show', ['slug' => $__slug]) }}" target="_blank" jenis="teks">
                                        Detail Publik
                                    </x-m3.tombol>
                                @else
                                    <span class="rounded-lg border border-outline-variant bg-surface px-2.5 py-1.5 text-xs font-semibold text-outline cursor-not-allowed">
                                        Belum Publik
                                    </span>
                                @endif
                                
                                <x-m3.tombol href="{{ route('events.edit', $event) }}" jenis="teks" class="text-warning">
                                    Edit
                                </x-m3.tombol>
                                
                                <form action="{{ route('events.destroy', $event) }}" method="POST" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button" aria-label="Hapus kegiatan" title="Hapus kegiatan"
                                            class="w-9 h-9 rounded-full hover:bg-error-container text-error flex items-center justify-center transition-colors focus:outline-none focus:ring-2 focus:ring-error/20"
                                            onclick="mintaHapusAgenda({{ \Illuminate\Support\Js::from($event->nama) }}, this.form)">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center">
                            <x-m3.keadaan-kosong 
                                ikon="event_busy" 
                                judul="Belum ada kegiatan" 
                                penjelasan="Tidak ada kegiatan yang sesuai dengan filter pencarian Anda."
                            >
                                @if(request()->hasAny(['search', 'jenis', 'status_filter', 'publik', 'tanggal_dari', 'tanggal_sampai']))
                                    <x-m3.tombol href="{{ route('admin.modul.agenda') }}" jenis="kedua">Reset Filter</x-m3.tombol>
                                @else
                                    <x-m3.tombol href="{{ route('events.create') }}" jenis="kedua">Tambah Kegiatan</x-m3.tombol>
                                @endif
                            </x-m3.keadaan-kosong>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    @if($events->hasPages())
        <div class="mt-4">
            {{ $events->links() }}
        </div>
    @endif
</x-m3.kartu>

<div class="flex items-center gap-2 text-xs text-on-surface-variant mb-6">
    <a href="{{ url('admin/dashboard') }}" class="hover:text-primary">Beranda</a>
    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
    <span class="text-on-surface font-medium">Modul Pengelolaan</span>
    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
    <span class="text-on-surface font-medium">Kegiatan Publik</span>
</div>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
    <x-m3.kartu class="p-4 text-center">
        <p class="text-2xl font-bold text-on-surface">{{ count($agenda) }}</p>
        <p class="text-xs text-on-surface-variant mt-0.5">Total Kegiatan</p>
    </x-m3.kartu>
    <x-m3.kartu class="p-4 text-center">
        <p class="text-2xl font-bold text-success">{{ collect($agenda)->where('status', 'tampil')->count() }}</p>
        <p class="text-xs text-on-surface-variant mt-0.5">Tampil di Publik</p>
    </x-m3.kartu>
    <x-m3.kartu class="p-4 text-center">
        <p class="text-2xl font-bold text-on-surface">{{ collect($agenda)->where('status', 'draft')->count() }}</p>
        <p class="text-xs text-on-surface-variant mt-0.5">Draft</p>
    </x-m3.kartu>
    <x-m3.kartu class="p-4 text-center">
        <p class="text-2xl font-bold text-on-surface">{{ now()->format('d') }}</p>
        <p class="text-xs text-on-surface-variant mt-0.5">Hari Ini</p>
    </x-m3.kartu>
</div>

<form method="POST" action="{{ route('admin.modul.agenda.update') }}" class="space-y-6">
    @csrf

    <x-m3.kartu class="mb-6 p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-on-surface-variant">Switch Halaman Publik</p>
                <h2 class="mt-1 text-xl font-bold text-on-surface">Kontrol tombol page Kurban &amp; Zakat</h2>
            </div>
        </div>

        <div class="mt-4 grid gap-4 md:grid-cols-2 lg:grid-cols-4">
            <label class="flex flex-col gap-3 rounded-2xl border border-outline-variant bg-surface-container-low p-4 sm:flex-row sm:items-center sm:justify-between cursor-pointer min-h-[44px]">
                <div class="flex-1">
                    <div class="font-semibold text-on-surface">Tombol Page Zakat</div>
                    <div class="text-xs text-on-surface-variant">Tampilkan tombol menuju halaman zakat di navigasi publik</div>
                </div>
                <div class="flex items-center justify-end min-w-[44px] min-h-[44px]">
                    <input type="hidden" name="page_visibility[zakat]" value="0">
                    <input type="checkbox" name="page_visibility[zakat]" value="1" {{ $pageVisibility['zakat'] ? 'checked' : '' }} class="h-5 w-5 shrink-0 rounded border-outline-variant text-primary focus:ring-primary">
                </div>
            </label>

            <label class="flex flex-col gap-3 rounded-2xl border border-outline-variant bg-surface-container-low p-4 sm:flex-row sm:items-center sm:justify-between cursor-pointer min-h-[44px]">
                <div class="flex-1">
                    <div class="font-semibold text-on-surface">Tombol Page Kurban</div>
                    <div class="text-xs text-on-surface-variant">Tampilkan tombol menuju halaman kurban di navigasi publik</div>
                </div>
                <div class="flex items-center justify-end min-w-[44px] min-h-[44px]">
                    <input type="hidden" name="page_visibility[kurban]" value="0">
                    <input type="checkbox" name="page_visibility[kurban]" value="1" {{ $pageVisibility['kurban'] ? 'checked' : '' }} class="h-5 w-5 shrink-0 rounded border-outline-variant text-primary focus:ring-primary">
                </div>
            </label>

            <label class="flex flex-col gap-3 rounded-2xl border border-outline-variant bg-surface-container-low p-4 sm:flex-row sm:items-center sm:justify-between cursor-pointer min-h-[44px]">
                <div class="flex-1">
                    <div class="font-semibold text-on-surface">Tombol Page Idul Fitri</div>
                    <div class="text-xs text-on-surface-variant">Tampilkan tombol menuju halaman Idul Fitri di navigasi publik</div>
                </div>
                <div class="flex items-center justify-end min-w-[44px] min-h-[44px]">
                    <input type="hidden" name="page_visibility[idul_fitri]" value="0">
                    <input type="checkbox" name="page_visibility[idul_fitri]" value="1" {{ $pageVisibility['idul_fitri'] ? 'checked' : '' }} class="h-5 w-5 shrink-0 rounded border-outline-variant text-primary focus:ring-primary">
                </div>
            </label>

            <label class="flex flex-col gap-3 rounded-2xl border border-outline-variant bg-surface-container-low p-4 sm:flex-row sm:items-center sm:justify-between cursor-pointer min-h-[44px]">
                <div class="flex-1">
                    <div class="font-semibold text-on-surface">Tombol Page Ramadhan</div>
                    <div class="text-xs text-on-surface-variant">Tampilkan tombol menuju halaman Ramadhan di navigasi publik</div>
                </div>
                <div class="flex items-center justify-end min-w-[44px] min-h-[44px]">
                    <input type="hidden" name="page_visibility[ramadhan]" value="0">
                    <input type="checkbox" name="page_visibility[ramadhan]" value="1" {{ $pageVisibility['ramadhan'] ? 'checked' : '' }} class="h-5 w-5 shrink-0 rounded border-outline-variant text-primary focus:ring-primary">
                </div>
            </label>
        </div>
    </x-m3.kartu>

    {{-- ====================================================
         AGENDA DATABASE YANG TAMPIL DI PUBLIK
    ==================================================== --}}
    <x-m3.kartu class="mb-6 p-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-on-surface-variant">AGENDA DATABASE PUBLIK</p>
                <h2 class="mt-1 text-xl font-bold text-on-surface">Kegiatan yang Tampil di Publik</h2>
                <p class="text-xs text-on-surface-variant mt-0.5">Kegiatan dari database yang saat ini aktif dan ditampilkan kepada jamaah</p>
            </div>
        </div>

        @forelse($publicEvents as $event)
            <div class="bg-surface rounded-2xl border border-outline-variant overflow-hidden mb-4">
                <div class="px-5 py-4 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="font-bold text-on-surface text-sm">{{ $event->nama }}</h3>
                    </div>
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-success">
                        <span class="material-symbols-outlined text-[16px]">check_circle</span>
                        Tampil di publik
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-5">
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Judul</label>
                        <div class="text-sm text-on-surface font-medium">{{ $event->nama }}</div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Jenis</label>
                        <div class="text-sm text-on-surface">{{ $event->jenis ?? '-' }}</div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Kategori</label>
                        <div class="text-sm text-on-surface">{{ $event->kategori ?? '-' }}</div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Label</label>
                        <div class="text-sm text-on-surface">{{ $event->label ?? '-' }}</div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Tanggal</label>
                        <div class="text-sm text-on-surface flex items-center gap-1">
                            <span>{{ $event->tanggal_mulai ? $event->tanggal_mulai->format('d/m/Y') : '-' }}</span>
                            <span class="material-symbols-outlined text-[16px] text-on-surface-variant">calendar_month</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Waktu</label>
                        <div class="text-sm text-on-surface">
                            @if($event->tanggal_mulai && $event->tanggal_selesai)
                                {{ $event->tanggal_mulai->format('H:i') }} - {{ $event->tanggal_selesai->format('H:i') }}
                            @else
                                -
                            @endif
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Lokasi</label>
                        <div class="text-sm text-on-surface">{{ $event->lokasi ?? '-' }}</div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Highlight</label>
                        <div class="text-sm text-on-surface">{{ $event->highlight ?? '-' }}</div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Ringkasan</label>
                        <div class="text-sm text-on-surface">{{ $event->ringkasan ?? '-' }}</div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Deskripsi</label>
                        <div class="text-sm text-on-surface whitespace-pre-line">{{ $event->deskripsi ?? '-' }}</div>
                    </div>
                    <div class="md:col-span-2">
                        <div class="flex flex-wrap gap-2">
                            <x-m3.tombol href="{{ route('events.edit', $event) }}" jenis="kedua" ikon="edit">
                                Edit Kegiatan
                            </x-m3.tombol>
                            @php $__slug = $event->slug ?? \Illuminate\Support\Str::slug($event->nama ?? '') ?: ('event-' . $event->id); @endphp
                            <x-m3.tombol href="{{ route('public.events.show', ['slug' => $__slug]) }}" target="_blank" jenis="teks" ikon="visibility">
                                Detail Publik
                            </x-m3.tombol>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <x-m3.keadaan-kosong 
                ikon="event_busy" 
                judul="Belum ada kegiatan publik" 
                penjelasan="Belum ada kegiatan database yang ditampilkan ke publik."
            >
                <x-m3.tombol jenis="kedua" href="{{ route('events.create') }}">Tambah Kegiatan</x-m3.tombol>
            </x-m3.keadaan-kosong>
        @endforelse

        @if($publicEvents->hasPages())
            <div class="mt-4">
                {{ $publicEvents->links() }}
            </div>
        @endif
    </x-m3.kartu>

    {{-- ====================================================
         AGENDA SISTEM / TEMPLATE
    ==================================================== --}}
    @foreach($agenda as $item)
        <div class="bg-surface rounded-2xl border border-outline-variant overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-outline-variant flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-on-surface text-sm">{{ $item['title'] }}</h3>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-on-surface cursor-pointer min-h-[44px]">
                    <input type="hidden" name="agenda[{{ $item['slug'] }}][status]" value="draft">
                    <input type="checkbox" name="agenda[{{ $item['slug'] }}][status]" value="tampil" {{ strtolower((string) ($item['status'] ?? 'draft')) === 'tampil' ? 'checked' : '' }} class="h-5 w-5 rounded border-outline-variant text-primary focus:ring-primary">
                    Tampil di publik
                </label>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-5">
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1">Judul</label>
                    <x-m3.isian label="Judul Kegiatan" type="text" name="agenda[{{ $item['slug'] }}][title]" value="{{ $item['title'] }}" class="w-full" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1">Kategori</label>
                    <x-m3.isian label="Kategori" type="text" name="agenda[{{ $item['slug'] }}][category]" value="{{ $item['category'] }}" class="w-full" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1">Label</label>
                    <x-m3.isian label="Label" type="text" name="agenda[{{ $item['slug'] }}][label]" value="{{ $item['label'] }}" class="w-full" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Tanggal</label>
                    <div class="relative">
                        <input type="text"
                            id="agenda_date_{{ $item['slug'] }}"
                            placeholder="dd/mm/yyyy"
                            value="{{ $item['date'] ? \Carbon\Carbon::parse($item['date'])->format('d/m/Y') : '' }}"
                            class="w-full min-h-[44px] pl-3.5 pr-11 rounded-xl border border-outline-variant bg-surface text-on-surface text-xs sm:text-sm placeholder:text-on-surface-variant/50 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all shadow-2xs cursor-pointer"
                            pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}"
                            readonly="readonly"
                            onclick="openAgendaDatePicker('{{ $item['slug'] }}')"
                        />
                        <button type="button" aria-label="Pilih Tanggal"
                            class="absolute right-1.5 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-primary transition-colors flex items-center justify-center w-8 h-8 rounded-lg hover:bg-surface-container"
                            onclick="openAgendaDatePicker('{{ $item['slug'] }}')">
                            <span class="material-symbols-outlined text-[20px]">calendar_month</span>
                        </button>
                        <input type="date"
                            id="agenda_native_date_{{ $item['slug'] }}"
                            name="agenda[{{ $item['slug'] }}][date]"
                            value="{{ $item['date'] }}"
                            class="absolute opacity-0 pointer-events-none w-0 h-0"
                            onchange="updateAgendaDateDisplay('{{ $item['slug'] }}')">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1">Waktu</label>
                    <x-m3.isian label="Waktu" type="text" name="agenda[{{ $item['slug'] }}][time]" value="{{ $item['time'] }}" class="w-full" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1">Lokasi</label>
                    <x-m3.isian label="Lokasi" type="text" name="agenda[{{ $item['slug'] }}][lokasi]" value="{{ $item['lokasi'] }}" class="w-full" />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1">Highlight</label>
                    <x-m3.isian label="Highlight" type="text" name="agenda[{{ $item['slug'] }}][highlight]" value="{{ $item['highlight'] }}" class="w-full" />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1">Ringkasan</label>
                    <textarea name="agenda[{{ $item['slug'] }}][summary]" rows="2" class="w-full min-h-[44px] pl-3.5 pr-10 py-2 rounded-[12px] border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">{{ $item['summary'] }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1">Deskripsi</label>
                    <textarea name="agenda[{{ $item['slug'] }}][description]" rows="4" class="w-full min-h-[44px] pl-3.5 pr-10 py-2 rounded-[12px] border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">{{ $item['description'] }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1">Text CTA</label>
                    <x-m3.isian label="Teks Tombol Aksi" type="text" name="agenda[{{ $item['slug'] }}][cta]" value="{{ $item['cta'] }}" class="w-full" />
                </div>
            </div>
        </div>
    @endforeach

    <div class="flex justify-end">
        <x-m3.tombol type="submit" jenis="utama" ikon="save">
            Simpan Semua Kegiatan
        </x-m3.tombol>
    </div>
</form>

<!-- Modal Hapus Kegiatan (Alpine.js) -->
<div
    x-data="{ show: false, nama: '', formEl: null }"
    @buka-hapus-agenda.window="nama = $event.detail.nama; formEl = $event.detail.formEl; show = true"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @click.self="show = false"
    @keydown.escape.window="show = false"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modalHapusAgendaTitle"
>
    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="bg-surface-container-lowest rounded-3xl shadow-2xl border border-outline-variant/60 w-full max-w-md overflow-hidden my-auto"
        @click.stop
    >
        <div class="px-6 py-5 flex items-center gap-3.5 border-b border-outline-variant/60 bg-surface-container-lowest">
            <div class="w-10 h-10 rounded-2xl bg-error-container text-error flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">delete</span>
            </div>
            <div>
                <h3 id="modalHapusAgendaTitle" class="font-serif font-bold text-lg text-on-surface">Hapus Kegiatan</h3>
                <p class="text-xs text-on-surface-variant">Tindakan ini tidak dapat dibatalkan</p>
            </div>
        </div>
        <div class="p-6">
            <p class="text-sm text-on-surface-variant leading-relaxed">
                Apakah Anda yakin ingin menghapus kegiatan <span class="font-bold text-on-surface" x-text="nama"></span>?
            </p>
        </div>
        <div class="px-6 py-4 border-t border-outline-variant/60 bg-surface-container-low flex items-center justify-end gap-2.5">
            <x-m3.tombol type="button" jenis="teks" @click="show = false">
                Batal
            </x-m3.tombol>
            <x-m3.tombol type="button" jenis="bahaya" ikon="delete" @click="show = false; if (formEl) formEl.submit();">
                Hapus
            </x-m3.tombol>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Fungsi untuk delete dialog
function mintaHapusAgenda(nama, formEl) {
    window.dispatchEvent(new CustomEvent('buka-hapus-agenda', {
        detail: { nama, formEl }
    }));
}

// Fungsi untuk update display tanggal filter
function updateDateDisplay(fieldName) {
    const displayInput = document.getElementById(fieldName + '_display');
    const nativeInput = document.getElementById(fieldName);

    if (nativeInput.value) {
        const date = new Date(nativeInput.value);
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const year = date.getFullYear();
        displayInput.value = `${day}/${month}/${year}`;
    } else {
        displayInput.value = '';
    }
}

// Fungsi untuk membuka date picker agenda
function openAgendaDatePicker(slug) {
    const nativeInput = document.getElementById('agenda_native_date_' + slug);
    if (nativeInput && nativeInput.showPicker) {
        nativeInput.showPicker();
    } else {
        nativeInput.click();
    }
}

// Fungsi untuk update display tanggal agenda
function updateAgendaDateDisplay(slug) {
    const displayInput = document.getElementById('agenda_date_' + slug);
    const nativeInput = document.getElementById('agenda_native_date_' + slug);

    if (nativeInput.value) {
        const date = new Date(nativeInput.value);
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const year = date.getFullYear();
        displayInput.value = `${day}/${month}/${year}`;
    } else {
        displayInput.value = '';
    }
}

// Setup date pickers when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Click handler for display inputs
    document.querySelectorAll('[id^="agenda_date_"]').forEach(function(input) {
        input.addEventListener('click', function() {
            const slug = this.id.replace('agenda_date_', '');
            openAgendaDatePicker(slug);
        });
    });

    // Init filter date displays
    ['tanggal_dari', 'tanggal_sampai'].forEach(function(fieldName) {
        updateDateDisplay(fieldName);
    });
});
</script>
@endpush

<style>
.toggle-switch-track {
    background-color: var(--md-sys-color-surface-container-high, #e2e8f0);
    transition: background-color 0.2s ease;
}
.toggle-switch-input:checked + .toggle-switch-track {
    background-color: var(--md-sys-color-primary, #003626);
}
.toggle-switch-thumb {
    top: 2px;
    left: 2px;
    background-color: var(--md-sys-color-surface, #ffffff);
    border: 1px solid var(--md-sys-color-outline-variant, #cbd5e1);
    transition: transform 0.2s ease;
}
.toggle-switch-input:checked + .toggle-switch-track .toggle-switch-thumb {
    transform: translateX(16px);
}
</style>