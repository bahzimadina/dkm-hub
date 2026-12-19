@props(['id', 'judul'])

<md-dialog id="{{ $id }}" {{ $attributes }}>
    <div slot="headline" class="font-serif font-semibold text-xl">{{ $judul }}</div>
    <div slot="content" class="font-sans">
        {{ $slot }}
    </div>
    @if (isset($aksi))
        <div slot="actions">
            {{ $aksi }}
        </div>
    @endif
</md-dialog>
