{{--
    Dispatcher ikon M3: render ligature Material Symbols seperti biasa,
    KECUALI nama="sapi" -> pakai SVG khusus (lihat m3/ikon-sapi.blade.php,
    Material Symbols tidak punya glyph sapi/ternak). Satu titik kendali
    supaya semua tempat (tombol, keadaan-kosong, sidebar, dashboard, dst)
    otomatis konsisten saat ikon kurban berubah di masa depan.
--}}
@props(['nama', 'filled' => false])

@if ($nama === 'sapi')
    <x-m3.ikon-sapi {{ $attributes }} />
@else
    <span {{ $attributes->merge(['class' => 'material-symbols-outlined' . ($filled ? ' filled' : '')]) }} aria-hidden="true">{{ $nama }}</span>
@endif
