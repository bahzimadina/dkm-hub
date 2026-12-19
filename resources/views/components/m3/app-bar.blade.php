@props(['judul'])

<header class="flex items-center justify-between px-4 md:px-6" style="height: 68px; background-color: var(--md-sys-color-primary); color: var(--md-sys-color-on-primary);">
    <div class="flex items-center gap-4">
        @if (isset($kiri))
            {{ $kiri }}
        @endif
        <h1 class="text-2xl font-semibold font-serif">{{ $judul }}</h1>
    </div>
    @if (isset($kanan))
        <div class="flex items-center gap-4">
            {{ $kanan }}
        </div>
    @endif
</header>
