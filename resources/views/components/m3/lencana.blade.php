@props(['nada' => 'netral'])

@php
    $styleClasses = match($nada) {
        'berhasil', 'success' => 'bg-success-container text-on-success-container border-success/30',
        'menunggu', 'warning' => 'bg-secondary-container text-on-secondary-container border-secondary/30',
        'galat', 'danger', 'error' => 'bg-error-container text-on-error-container border-error/30',
        'info', 'primary' => 'bg-primary-container text-on-primary-container border-primary-container',
        default => 'bg-surface-container-high text-on-surface-variant border-outline-variant',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-semibold font-sans border tracking-wide $styleClasses"]) }}>
    {{ $slot }}
</span>
