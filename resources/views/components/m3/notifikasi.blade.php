@props([
    'tipe' => 'sukses', // sukses/success, galat/error, peringatan/warning, info
    'judul' => null,
    'ikon' => null,
    'posisi' => 'tengah', // tengah (items-center), atas (items-start untuk multiline)
    'bisaTutup' => true,
])

@php
    $tipeNormal = match(strtolower((string)$tipe)) {
        'sukses', 'success', 'berhasil' => 'success',
        'galat', 'error', 'danger', 'bahaya' => 'error',
        'peringatan', 'warning', 'perhatian' => 'warning',
        'info', 'informasi', 'primary' => 'info',
        default => 'success',
    };

    $ikonDefault = match($tipeNormal) {
        'success' => 'check_circle',
        'error' => 'error',
        'warning' => 'warning',
        'info' => 'info',
    };
    $ikonTampil = $ikon ?: $ikonDefault;

    $posisiAtas = $posisi === 'atas';
    $alignClass = $posisiAtas ? 'items-start' : 'items-center';
    $iconOffset = $posisiAtas ? 'mt-0.5' : '';

    $tema = match($tipeNormal) {
        'success' => [
            'box' => 'bg-success-container/70 border-success/30 text-on-success-container',
            'badge' => 'bg-success/15 text-success',
            'close' => 'text-on-success-container/50 hover:text-on-success-container hover:bg-success/10',
        ],
        'error' => [
            'box' => 'bg-error-container/70 border-error/30 text-on-error-container',
            'badge' => 'bg-error/15 text-error',
            'close' => 'text-on-error-container/50 hover:text-on-error-container hover:bg-error/10',
        ],
        'warning' => [
            'box' => 'bg-warning-container/70 border-warning/30 text-on-warning-container',
            'badge' => 'bg-warning/20 text-warning',
            'close' => 'text-on-warning-container/50 hover:text-on-warning-container hover:bg-warning/10',
        ],
        'info' => [
            'box' => 'bg-primary-container/70 border-primary/30 text-on-primary-container',
            'badge' => 'bg-primary/15 text-primary',
            'close' => 'text-on-primary-container/50 hover:text-on-primary-container hover:bg-primary/10',
        ],
    };
@endphp

<div x-data="{ tampil: true }"
     x-show="tampil"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100 scale-100"
     x-transition:leave-end="opacity-0 scale-95"
     {{ $attributes->merge(['class' => "flex $alignClass gap-3 border rounded-2xl p-3 sm:px-4 sm:py-3 shadow-xs " . $tema['box']]) }}
     role="alert">

    {{-- Icon Badge Presisi (Sejajar sempurna dengan teks) --}}
    <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 {{ $tema['badge'] }} {{ $iconOffset }}">
        <span class="material-symbols-outlined text-[20px] leading-none select-none" aria-hidden="true">{{ $ikonTampil }}</span>
    </div>

    {{-- Konten Teks --}}
    <div class="flex-1 min-w-0">
        @if ($judul)
            <p class="text-sm font-semibold leading-snug mb-0.5">{{ $judul }}</p>
        @endif
        <div class="text-sm font-semibold leading-normal">
            {{ $slot }}
        </div>
    </div>

    {{-- Tombol Tutup --}}
    @if ($bisaTutup)
        <button type="button"
                @click="tampil = false"
                class="p-1 rounded-lg transition-colors shrink-0 {{ $tema['close'] }} {{ $iconOffset }}"
                title="Tutup pemberitahuan"
                aria-label="Tutup pemberitahuan">
            <span class="material-symbols-outlined text-[18px] leading-none block select-none">close</span>
        </button>
    @endif
</div>
