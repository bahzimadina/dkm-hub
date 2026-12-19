@props(['id'])

<div id="{{ $id }}" aria-live="polite" class="fixed bottom-4 left-1/2 -translate-x-1/2 z-50 flex items-center gap-4 px-4 py-3 rounded-[8px] shadow-lg opacity-0 pointer-events-none transition-opacity duration-300 font-sans" style="background-color: var(--md-sys-color-on-surface); color: var(--md-sys-color-surface-container-lowest); min-width: 300px; max-width: 90vw;">
    <div class="flex-1 text-sm font-medium">
        {{ $slot }}
    </div>
    @if (isset($aksi))
        <div class="flex-shrink-0 font-bold" style="color: var(--md-sys-color-surface);">
            {{ $aksi }}
        </div>
    @endif
</div>
