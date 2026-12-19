@props([
    'jenis' => 'utama',
    'ukuran' => 'aksi',
    'ikon' => null,
    'href' => null,
    'type' => 'button',
])

@php
    // Migrasi ke Web Component ASLI @material/web (audit produksi 2026-10-16):
    // sebelumnya <button>/<a> Tailwind-mimik, sekarang <md-*-button> resmi
    // Google (shadow DOM, custom element lifecycle) -- lihat resources/js/m3.js
    // untuk import module & resources/css/m3-mapping.css untuk token warna
    // (sudah di-alias ke --color-* dinamis oleh generate-theme.mjs, jadi
    // tombol ini TETAP ikut Dynamic Color seperti sebelumnya).
    //
    // M3 resmi cuma punya 4 jenis tombol warna: filled, filled-tonal,
    // outlined, text (+ elevated, tidak dipakai di sini). "bahaya/error"
    // BUKAN jenis bawaan M3 -- tetap pakai <md-filled-button> tapi warnanya
    // di-override lokal ke token error lewat CSS custom property (bukan
    // style baru, cuma alias token yang sudah ada).
    $tag = match ($jenis) {
        'kedua', 'outline', 'tertiary' => 'md-outlined-button',
        'tonal', 'secondary', 'emas' => 'md-filled-tonal-button',
        'teks' => 'md-text-button',
        default => 'md-filled-button', // utama, bahaya, error
    };

    $isDanger = in_array($jenis, ['bahaya', 'error']);

    // Ukuran: M3 web component tidak punya prop "size" seperti versi
    // Tailwind -- kerapatan diatur lewat custom property container-height.
    // Dipetakan sedekat mungkin ke ukuran lama (disetujui owner: visual
    // boleh sedikit beda mengikuti bentuk asli Material, bukan identik).
    $heightVar = match ($ukuran) {
        'besar', 'lg' => '48px',
        'standar', 'md' => '44px',
        default => '40px', // aksi, sm
    };

    $styleParts = ["--_container-height: {$heightVar}", "--_label-text-font: var(--md-ref-typeface-plain)"];
    if ($ikon) {
        $styleParts[] = '--_leading-space: 16px';
        $styleParts[] = '--_with-leading-icon-leading-space: 16px';
    }
    if ($isDanger) {
        // Alias ke token error yang SUDAH ada di m3-mapping.css/tema-dinamis.css,
        // bukan warna baru dikarang -- tetap ikut tema sistem (error tidak
        // berubah ikut logo, tapi tetap token resmi M3, bukan hex manual).
        $styleParts[] = '--md-filled-button-container-color: var(--md-sys-color-error)';
        $styleParts[] = '--md-filled-button-label-text-color: var(--md-sys-color-on-error)';
        $styleParts[] = '--md-filled-button-with-icon-icon-color: var(--md-sys-color-on-error)';
        $styleParts[] = '--md-filled-button-hover-state-layer-color: var(--md-sys-color-on-error)';
        $styleParts[] = '--md-filled-button-pressed-state-layer-color: var(--md-sys-color-on-error)';
    }
    $inlineStyle = implode('; ', $styleParts) . ';';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @else type="{{ $type }}" @endif
    @if ($ikon) has-icon @endif
    style="{{ $inlineStyle }}"
    {{ $attributes }}
>
    @if ($ikon)
        @if ($ikon === 'sapi')
            <x-m3.ikon-sapi slot="icon" class="w-[18px] h-[18px]" />
        @else
            <md-icon slot="icon">{{ $ikon }}</md-icon>
        @endif
        {!! $slot !!}
    @else
        {{-- Beberapa call site taruh ikon langsung di slot (bukan lewat
             prop ikon), mis. <span class="material-symbols-outlined">...
             -- tanpa pembungkus ini ikon & teks jadi dempet (ga ada jarak)
             karena custom element TIDAK otomatis kasih gap utk default
             slot (beda dgn slot="icon" yg punya gap bawaan Material). --}}
        <span class="inline-flex items-center gap-2 [&>.material-symbols-outlined]:text-[18px] [&>.material-symbols-outlined]:leading-none [&>.material-symbols-outlined]:shrink-0">{!! $slot !!}</span>
    @endif
</{{ $tag }}>
