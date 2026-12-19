@extends('layouts.portal')

@section('title', $event['title'] . ' - DKM Hub')
@section('page_header')
    <nav class="pg-crumb" aria-label="Breadcrumb">
        <a href="/">Beranda</a>
        <span class="sep">/</span>
        <a href="{{ route('public.events.index') }}">Agenda & Kegiatan</a>
        <span class="sep">/</span>
        <span>Detail Kegiatan</span>
    </nav>
    <h1 class="pg-title mt-1">Detail Kegiatan</h1>
    <p class="pg-sub">Informasi lengkap kegiatan masjid.</p>
@endsection

@section('content')
<div class="pg-wrap">
<div class="mx-auto max-w-4xl">
    @if(empty($event))
        <x-m3.keadaan-galat judul="Kegiatan tidak ditemukan" penjelasan="Maaf, agenda atau kegiatan yang Anda cari tidak tersedia atau telah dihapus." ikon="event_busy">
            <x-m3.tombol jenis="kedua" href="{{ route('public.events.index') }}" ikon="arrow_back">Kembali ke daftar agenda</x-m3.tombol>
        </x-m3.keadaan-galat>
    @else
    <div class="mb-6">
        <a href="{{ route('public.events.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold {{ $event['type'] === 'event' ? 'text-primary hover:text-primary-container' : 'text-secondary hover:text-secondary-container' }}">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Kembali ke agenda
        </a>
    </div>

    <article class="overflow-hidden rounded-3xl border border-outline-variant bg-white shadow-sm">
        @if($event['type'] === 'event')
            <!-- Event Header (Teal/Emerald) -->
            <div class="bg-primary p-6 text-on-primary sm:p-8">
        @else
            <!-- Reminder Header (Blue/Purple) -->
            <div class="bg-secondary p-6 text-on-secondary sm:p-8">
        @endif
            <div class="flex flex-wrap items-center gap-3">
                <span class="rounded-full {{ $event['type'] === 'event' ? 'bg-primary-fixed' : 'bg-secondary-fixed' }} px-3 py-1 text-[10px] font-bold uppercase tracking-[0.12em] {{ $event['type'] === 'event' ? 'text-on-primary' : 'text-on-secondary' }}">
                    {{ $event['label'] }}
                </span>
                <span class="rounded-full {{ $event['type'] === 'event' ? 'border-primary-fixed' : 'border-secondary-fixed' }} border bg-white/5 px-2.5 py-1 text-[10px] uppercase tracking-[0.12em] {{ $event['type'] === 'event' ? 'text-on-primary' : 'text-on-secondary' }}">
                    {{ $event['category'] }}
                </span>
            </div>
            <h1 class="mt-5 text-3xl font-bold tracking-tight sm:text-4xl">{{ $event['title'] }}</h1>
            <p class="mt-3 max-w-2xl text-sm {{ $event['type'] === 'event' ? 'text-on-primary' : 'text-on-secondary' }}">{{ $event['highlight'] }}</p>
            @if(!empty($event['gambar']))
                <img src="{{ asset('storage/' . $event['gambar']) }}" alt="{{ $event['title'] }}"
                     class="mt-6 w-full max-w-xl rounded-2xl border border-white/20 object-cover shadow-lg">
            @endif
        </div>

        <div class="grid gap-6 p-6 sm:p-8 md:grid-cols-3">
            <div class="rounded-2xl border {{ $event['type'] === 'event' ? 'border-outline-variant bg-surface-container-low' : 'border-outline-variant bg-surface-container-low' }} p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] {{ $event['type'] === 'event' ? 'text-primary' : 'text-secondary' }}">Tanggal</p>
                <p class="mt-2 text-base font-semibold {{ $event['type'] === 'event' ? 'text-on-surface' : 'text-on-surface' }}">{{ \Carbon\Carbon::parse($event['date'])->translatedFormat('d F Y') }}</p>
            </div>
            <div class="rounded-2xl border {{ $event['type'] === 'event' ? 'border-outline-variant bg-surface-container-low' : 'border-outline-variant bg-surface-container-low' }} p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] {{ $event['type'] === 'event' ? 'text-primary' : 'text-secondary' }}">Waktu</p>
                <p class="mt-2 text-base font-semibold {{ $event['type'] === 'event' ? 'text-on-surface' : 'text-on-surface' }}">{{ $event['time'] }}</p>
            </div>
            <div class="rounded-2xl border {{ $event['type'] === 'event' ? 'border-outline-variant bg-surface-container-low' : 'border-outline-variant bg-surface-container-low' }} p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] {{ $event['type'] === 'event' ? 'text-primary' : 'text-secondary' }}">Lokasi</p>
                <p class="mt-2 text-base font-semibold {{ $event['type'] === 'event' ? 'text-on-surface' : 'text-on-surface' }}">{{ $event['lokasi'] }}</p>
            </div>
        </div>

        <div class="px-6 pb-8 sm:px-8">
            <div class="prose prose-slate max-w-none text-on-surface-variant text-base leading-8">
                <p>{{ $event['description'] }}</p>
            </div>

            <div class="mt-6 flex items-center gap-3">
                <a href="{{ route('public.events.index') }}" class="rounded-xl border border-outline-variant bg-white px-4 py-2.5 text-sm font-semibold {{ $event['type'] === 'event' ? 'text-success hover:bg-surface-container' : 'text-cobalt hover:bg-surface-container' }}">
                    Lihat Agenda Lainnya
                </a>
                <span class="rounded-xl {{ $event['type'] === 'event' ? 'bg-success-container text-primary' : 'bg-surface-container text-secondary' }} px-3 py-2 text-sm font-semibold">{{ $event['cta'] }}</span>
            </div>

            {{-- Dokumentasi kegiatan (galeri), dipisah dari informasi utama --}}
            @php
                $__galeri = collect($event['galeri'] ?? [])->reject(fn ($g) => ($event['gambar'] ?? null) === $g)->values();
            @endphp
            @if($__galeri->isNotEmpty())
                <div class="mt-10 border-t border-outline-variant pt-8">
                    <h2 class="text-lg font-bold text-primary">Dokumentasi Kegiatan</h2>
                    <p class="mt-1 text-sm text-on-surface-variant">{{ $__galeri->count() }} foto dari kegiatan ini.</p>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($__galeri as $foto)
                            <a href="{{ asset('storage/' . $foto) }}" target="_blank" class="overflow-hidden rounded-2xl border border-outline-variant bg-white">
                                <img src="{{ asset('storage/' . $foto) }}" alt="Dokumentasi {{ $event['title'] }}" class="h-40 w-full object-cover transition hover:scale-[1.02]">
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </article>
    @endif
</div>
</div>
@endsection
