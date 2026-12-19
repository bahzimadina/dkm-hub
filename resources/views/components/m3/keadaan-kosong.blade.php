@props(['judul', 'penjelasan', 'ikon' => 'inbox'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center py-12 px-6 text-center rounded-2xl border border-outline-variant/80 bg-surface-container-low']) }}>
    @if ($ikon)
        <div class="w-14 h-14 rounded-2xl bg-surface-container flex items-center justify-center mb-4 border border-outline-variant/60">
            <x-m3.ikon :nama="$ikon" class="text-[28px] text-outline" />
        </div>
    @endif
    <h3 class="text-base sm:text-lg font-serif font-semibold text-on-surface mb-1.5">{{ $judul }}</h3>
    <p class="text-sm text-on-surface-variant font-sans max-w-md leading-relaxed mb-6">{{ $penjelasan }}</p>
    @if (isset($aksi))
        <div>{{ $aksi }}</div>
    @elseif ($slot->isNotEmpty())
        <div>{{ $slot }}</div>
    @endif
</div>
