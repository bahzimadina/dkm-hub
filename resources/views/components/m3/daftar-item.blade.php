@props(['judul', 'keterangan' => null, 'ikon' => null])

<md-list-item {{ $attributes }}>
    <div slot="headline" class="font-sans font-semibold" style="color: var(--md-sys-color-on-surface);">{{ $judul }}</div>
    @if ($keterangan)
        <div slot="supporting-text" class="font-sans" style="color: var(--md-sys-color-on-surface-variant);">{{ $keterangan }}</div>
    @endif
    @if ($ikon)
        <md-icon slot="start">{{ $ikon }}</md-icon>
    @endif
    {{ $slot }}
</md-list-item>
