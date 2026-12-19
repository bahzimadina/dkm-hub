@props([
    'nama' => null,
    'label' => null,
    'nilai' => '',
    'petunjuk' => '',
    'galat' => '',
    'jenis' => 'text',
])

@php
    // Komponen menerima dua gaya penulisan supaya tidak memicu galat 500:
    //   <x-m3.isian nama="tanggal" label="Tanggal" />
    //   <x-m3.isian name="tanggal" label="Tanggal" />
    $namaIsian = $nama ?: ($attributes->get('name') ?: 'isian');
    $labelIsian = $label ?: ($attributes->get('label') ?: ucfirst(str_replace(['_', '-'], ' ', (string) $namaIsian)));
    // 'name'/'label' yang dikirim sebagai atribut diserap di sini agar tidak dobel
    $sisa = $attributes->except(['name', 'label']);
@endphp

<md-outlined-text-field
    name="{{ $namaIsian }}"
    label="{{ $labelIsian }}"
    type="{{ $jenis }}"
    value="{{ $nilai }}"
    @if ($petunjuk) supporting-text="{{ $petunjuk }}" @endif
    @if ($galat) error error-text="{{ $galat }}" @endif
    {{ $sisa }}
></md-outlined-text-field>
