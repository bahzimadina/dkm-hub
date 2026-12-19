@extends('layouts.app-mobile')

@section('title', 'Laporan Pelaksanaan Acara')
@section('header_title', 'Laporan Acara')

@section('content')
@php
    $namaMasjid = $namaMasjid ?? config('masjid.nama_masjid', 'DKM HUB');
@endphp
<div class="px-4 py-4 space-y-4 pb-28">
    <div class="bg-primary rounded-3xl p-5 text-on-primary shadow-card relative overflow-hidden border border-primary-container">
        <h2 class="text-xl font-extrabold font-sans mb-1">Pelaksanaan Kegiatan</h2>
        <p class="text-xs text-on-primary/90 opacity-90 leading-relaxed mb-3">
            Dokumentasi dan arsip kegiatan yang telah diselenggarakan di {{ $namaMasjid }}.
        </p>
    </div>

    <div class="space-y-3">
        @forelse($pastEvents ?? [] as $event)
            <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100">
                <div class="flex items-center justify-between gap-2 mb-1">
                    <h3 class="font-bold text-on-surface text-sm truncate">{{ $event->nama }}</h3>
                    <span class="text-[10px] bg-surface-container font-semibold px-2 py-0.5 rounded-full text-primary shrink-0">
                        {{ $event->jenis ?: 'Kegiatan' }}
                    </span>
                </div>
                <p class="text-[11px] text-on-surface-variant mb-2">
                    <span class="material-symbols-outlined text-[12px] align-middle text-primary">calendar_month</span>
                    {{ \Carbon\Carbon::parse($event->tanggal_mulai ?? $event->tanggal_selesai)->translatedFormat('d F Y') }}
                    @if($event->lokasi)
                        &bull; {{ $event->lokasi }}
                    @endif
                </p>
                @if($event->deskripsi)
                    <p class="text-xs text-on-surface-variant line-clamp-2 leading-relaxed mb-3">
                        {{ strip_tags($event->deskripsi) }}
                    </p>
                @endif
                @if($event->gambar_url)
                    <div class="w-full h-36 rounded-xl overflow-hidden bg-surface-container border border-outline-variant/30">
                        <img src="{{ asset('storage/' . $event->gambar_url) }}" alt="{{ $event->nama }}" class="w-full h-full object-cover">
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl p-6 text-center border border-dashed border-slate-200">
                <span class="material-symbols-outlined text-3xl text-outline mb-1">event_available</span>
                <p class="text-xs font-semibold text-on-surface">Belum ada arsip acara yang selesai</p>
                <p class="text-[11px] text-on-surface-variant mt-0.5">Dokumentasi kegiatan akan diarsipkan di sini setelah kegiatan usai.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
