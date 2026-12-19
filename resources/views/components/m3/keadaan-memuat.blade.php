@props(['baris' => 3])

<div {{ $attributes->merge(['class' => 'animate-pulse flex flex-col gap-3.5 w-full p-6 rounded-2xl border border-outline-variant/60 bg-surface-container-lowest']) }} role="status" aria-label="Memuat data">
    <div class="h-5 rounded-md bg-surface-container-highest w-1/3 mb-1"></div>
    @for ($i = 0; $i < $baris; $i++)
        <div class="h-4 rounded-md bg-surface-container-highest w-full {{ $i === $baris - 1 ? 'w-4/5' : '' }}"></div>
    @endfor
    <span class="sr-only">Sedang memuat data...</span>
</div>
