<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk - DKM Hub')</title>
    <meta name="robots" content="noindex, nofollow">

    <!-- Fonts & ikon: berkas LOKAL (tanpa CDN), sama seperti layout lain -->
    <link rel="stylesheet" href="{{ asset('fonts/noto-serif.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/plus-jakarta-sans.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/material-symbols.css') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- FR-TEMA-01: Dynamic Color -- sama persis pola layouts.panel/portal.
         Halaman login tetap boleh ikut warna brand masjid, kill switch sama. --}}
    @if (app(\App\Services\DynamicThemeService::class)->aktif())
        <link rel="stylesheet" href="{{ asset(\App\Services\DynamicThemeService::CSS_PUBLIK) }}?v={{ \App\Models\Setting::get('tema.dinamis.diperbarui_pada', '0') }}">
    @endif
</head>

<body class="h-full min-h-screen bg-surface text-on-surface antialiased flex items-center justify-center px-4 py-10">

    {{-- Shell login murni: tanpa app-bar, tanpa navigasi, tanpa footer.
         Satu-satunya tugas halaman ini adalah memverifikasi identitas,
         jadi tidak ada jalan keluar yang mengalihkan perhatian. --}}
    <main class="w-full max-w-md">
        <div class="text-center mb-6">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-primary font-bold text-lg">
                <span class="material-symbols-outlined text-[28px]">mosque</span>
                <span>DKM Hub</span>
            </a>
        </div>

        @yield('content')
    </main>

</body>

</html>
