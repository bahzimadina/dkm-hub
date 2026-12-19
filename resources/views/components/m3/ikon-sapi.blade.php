{{--
    Ikon sapi (kurban/Idul Adha) untuk konteks admin/posko (M3 dispatcher,
    lihat m3/ikon.blade.php).

    SENGAJA memakai ulang <x-icon-sapi> (resources/views/components/icon-sapi.blade.php)
    -- SVG yang sama persis dipakai di halaman publik (resources/views/public/home.blade.php,
    kartu layanan "Kurban"). Satu sumber SVG, dua titik pakai (publik & admin),
    supaya logo sapi konsisten di seluruh sistem, bukan dua gambar beda gaya.
--}}
@props(['class' => 'text-[20px]'])
{{-- width/height: 1em supaya ukuran ikut mengikuti kelas Tailwind
     "text-[Npx]" yang dipakai di semua pemanggil (konvensi ikon
     ligature Material Symbols), walau SVG ini bukan font ligature. --}}
<x-icon-sapi {{ $attributes->merge(['class' => $class . ' inline-block shrink-0', 'width' => '1em', 'height' => '1em']) }} />
