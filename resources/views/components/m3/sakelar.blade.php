@props([
    'name' => null,
    'value' => '1',
    'checked' => false,
    'disabled' => false,
    'id' => null,
])

@php
    // Migrasi ke Web Component ASLI <md-switch> (audit produksi 2026-10-16):
    // sebelumnya checkbox + label Tailwind-mimik. md-switch adalah
    // form-associated custom element (ElementInternals) -- `name`/`value`
    // tetap ikut submit form native seperti checkbox biasa, `onchange` tetap
    // jalan, dan `this.form` di call site (lihat admin/integrasi/index.blade.php)
    // tetap bekerja karena custom element ini form-associated. SATU beda
    // penting: atributnya `selected`, BUKAN `checked`.
    $inputName = $name ?: $attributes->get('name');
    $isChecked = (bool) ($checked || old($inputName) == $value);
@endphp

<md-switch
    name="{{ $inputName }}"
    value="{{ $value }}"
    @if ($id) id="{{ $id }}" @endif
    @selected($isChecked)
    @disabled($disabled)
    {{ $attributes->except(['name', 'value', 'checked', 'disabled', 'id']) }}
></md-switch>
