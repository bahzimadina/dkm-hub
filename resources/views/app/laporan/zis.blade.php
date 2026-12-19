@extends('layouts.app-mobile')

@section('title', 'Laporan Penyaluran ZIS')
@section('header_title', 'Penyaluran ZISWAF')

@section('content')
@php
    $rupiah = function ($value) {
        $val = (float) $value;
        $decimals = (fmod($val, 1) != 0.0) ? 2 : 0;
        return 'Rp ' . number_format($val, $decimals, ',', '.');
    };
@endphp

<div class="px-4 py-4 space-y-4 pb-28">
    <div class="bg-primary rounded-3xl p-5 text-on-primary shadow-card relative overflow-hidden border border-primary-container">
        <h2 class="text-xl font-extrabold font-sans mb-1">Penerimaan & Penyaluran ZIS</h2>
        <p class="text-xs text-on-primary/90 opacity-90 leading-relaxed mb-3">
            Rekapitulasi resmi Zakat, Infaq, dan Sedekah yang terkelola pada sistem DKM-HUB.
        </p>
        <div class="mt-4 p-3 bg-white/15 rounded-2xl">
            <p class="text-[10px] uppercase font-bold text-amber-200 tracking-wider">Total Zakat Terverifikasi</p>
            <p class="text-2xl font-bold font-sans">{{ $rupiah($totalZakat ?? 0) }}</p>
            @if(($totalFitrahBeras ?? 0) > 0)
                <p class="text-[11px] text-on-primary/90 mt-1 font-medium">
                    + {{ number_format($totalFitrahBeras, 1, ',', '.') }} kg Beras Fitrah
                </p>
            @endif
        </div>
    </div>

    <h3 class="font-extrabold text-on-surface text-xs uppercase tracking-wider flex items-center gap-2 mt-2">
        <span class="material-symbols-outlined text-primary text-base">receipt_long</span>
        <span>Riwayat Transaksi ZIS Terakhir</span>
    </h3>

    <div class="space-y-2.5">
        @forelse($recentZakat ?? [] as $item)
            <div class="bg-white rounded-2xl p-3.5 shadow-sm border border-slate-100 flex justify-between items-center">
                <div>
                    <p class="text-xs font-bold text-on-surface capitalize">
                        Zakat {{ $item->jenis }}
                        @if(($item->nama_jiwa_keluarga ?: $item->nama_muzakki))
                            <span class="text-on-surface-variant font-normal">&bull; {{ ($item->nama_jiwa_keluarga ?: $item->nama_muzakki) }}</span>
                        @endif
                    </p>
                    <p class="text-[11px] text-outline mt-0.5">
                        {{ \Carbon\Carbon::parse($item->tanggal)->translatedFormat('d M Y') }}
                        @if(($item->berat_beras_kg ?: $item->berat_beras) > 0)
                            &bull; {{ number_format(($item->berat_beras_kg ?: $item->berat_beras), 1, ',', '.') }} kg
                        @endif
                    </p>
                </div>
                <p class="text-xs font-bold font-sans text-primary">
                    {{ $item->nominal > 0 ? $rupiah($item->nominal) : number_format(($item->berat_beras_kg ?: $item->berat_beras), 1, ',', '.') . ' kg' }}
                </p>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-6 text-center border border-dashed border-slate-200">
                <span class="material-symbols-outlined text-3xl text-outline mb-1">volunteer_activism</span>
                <p class="text-xs font-semibold text-on-surface">Belum ada catatan ZIS yang diverifikasi</p>
                <p class="text-[11px] text-on-surface-variant mt-0.5">Data akan muncul otomatis setelah amil DKM memverifikasi pengajuan.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
