@props(['judul' => null, 'penjelasan' => null, 'pesan' => null, 'ikon' => 'error'])

@php
    $judulTampil = $judul ?: 'Ada yang tidak berjalan';
    $isiTampil = $penjelasan ?: $pesan;
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center py-8 px-6 text-center rounded-2xl border border-error/30 bg-error-container text-on-error-container']) }}>
    <div class="w-12 h-12 rounded-2xl bg-white/60 flex items-center justify-center mb-3 text-error">
        <span class="material-symbols-outlined text-[26px]" aria-hidden="true">{{ $ikon }}</span>
    </div>
    <h3 class="text-base font-serif font-bold text-error mb-1">{{ $judulTampil }}</h3>
    @if ($isiTampil)
        <p class="text-sm font-sans max-w-md leading-relaxed mb-4 text-on-error-container/90">{{ $isiTampil }}</p>
    @endif
    @if (isset($aksi))
        <div class="mt-2">{{ $aksi }}</div>
    @elseif ($slot->isNotEmpty())
        <div class="mt-2">{{ $slot }}</div>
    @endif
</div>
