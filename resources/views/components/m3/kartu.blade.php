@props([
    'judul' => null,
    'subjudul' => null,
    'ikon' => null,
    'varian' => 'default',
])

@php
    // Migrasi ke Web Component ASLI @material/web/labs/card (audit produksi
    // 2026-10-16): M3 resmi cuma punya 3 jenis kartu -- elevated, filled,
    // outlined -- TIDAK ADA konsep "kartu warna brand" (primary/container)
    // sebagai Card asli. Dipetakan:
    //   - default/tonal TANPA override bg-* custom -> md-elevated-card,
    //     padanan paling dekat dgn tampilan lama (shadow-sm + permukaan).
    //   - varian "container" ATAU call site kirim class bg-*-container/
    //     bg-primary/secondary/tertiary/success/error/warning sendiri ->
    //     TETAP <div> custom (BUKAN Card asli). WAJIB -- md-elevated-card
    //     shadow DOM punya elemen <div class="background"> SENDIRI yang
    //     dicat pakai token warna default-nya DI ATAS/DI DALAM host,
    //     jadi class bg-tertiary-container dkk yg ditaruh di host SAMA
    //     SEKALI TIDAK KELIHATAN -- ketahuan dari bug nyata: kartu "Jatah
    //     Per Tanggungan" di kalkulator kurban teksnya gelap/pudar krn
    //     background custom-nya ketiban warna default card, bukan warna
    //     tertiary-container yang dimaksud.
    $classOverride = (string) ($attributes->get('class') ?? '');
    $punyaWarnaBrandCustom = (bool) preg_match('/\bbg-(primary|secondary|tertiary|success|error|warning)(-container)?\b/', $classOverride);
    $useRealCard = in_array($varian, ['default', 'tonal']) && ! $punyaWarnaBrandCustom;
    $tanpaPadding = (bool) preg_match('/\bp-0\b/', $classOverride);
    $innerPad = $tanpaPadding ? '' : 'p-4 sm:p-5';

    $bgBorder = match ($varian) {
        'primary' => 'bg-primary text-on-primary border-primary',
        'container' => 'bg-primary-container text-on-primary-container border-primary-container',
        'secondary-container' => 'bg-secondary-container text-on-secondary-container border-secondary/20',
        default => '',
    };
@endphp

@if ($useRealCard)
    <md-elevated-card {{ $attributes->merge(['class' => 'overflow-hidden']) }}>
        @if ($judul)
            <div class="px-4 py-3 sm:px-5 sm:py-3.5 border-b border-outline-variant/60 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    @if ($ikon)
                        <span class="material-symbols-outlined text-[20px] shrink-0 opacity-80" aria-hidden="true">{{ $ikon }}</span>
                    @endif
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-serif font-semibold tracking-tight truncate">{{ $judul }}</h2>
                        @if ($subjudul)
                            <p class="text-xs text-on-surface-variant font-sans mt-0.5">{{ $subjudul }}</p>
                        @endif
                    </div>
                </div>
                @if (isset($aksiHeader))
                    <div class="shrink-0">{{ $aksiHeader }}</div>
                @endif
            </div>
        @endif
        <div class="{{ $innerPad }}">
            {{ $slot }}
        </div>
    </md-elevated-card>
@else
    {{-- Bukan Card M3 asli (lihat komentar di atas) -- tetap div custom. --}}
    <div {{ $attributes->merge(['class' => 'rounded-2xl border overflow-hidden ' . $bgBorder]) }}>
        @if ($judul)
            <div class="px-4 py-3 sm:px-5 sm:py-3.5 border-b border-outline-variant/60 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    @if ($ikon)
                        <span class="material-symbols-outlined text-[20px] shrink-0 opacity-80" aria-hidden="true">{{ $ikon }}</span>
                    @endif
                    <div class="min-w-0">
                        <h2 class="text-base sm:text-lg font-serif font-semibold tracking-tight truncate">{{ $judul }}</h2>
                        @if ($subjudul)
                            <p class="text-xs text-on-surface-variant font-sans mt-0.5">{{ $subjudul }}</p>
                        @endif
                    </div>
                </div>
                @if (isset($aksiHeader))
                    <div class="shrink-0">{{ $aksiHeader }}</div>
                @endif
            </div>
        @endif
        <div class="{{ $innerPad }}">
            {{ $slot }}
        </div>
    </div>
@endif
