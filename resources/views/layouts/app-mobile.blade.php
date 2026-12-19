<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>@yield('title', 'DKM HUB: Aplikasi Masjid & Ibadah')</title>

    <!-- PWA -->
    @include('partials.pwa-meta')

    <!-- Fonts & Ikon: Berkas LOKAL (tanpa CDN) -->
    <link rel="stylesheet" href="{{ asset('fonts/plus-jakarta-sans.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/amiri.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/material-symbols.css') }}">

    <!-- Alpine.js -->
    <script defer src="{{ asset('vendor/alpinejs-3.13.3.min.js') }}"></script>

    @include('partials.pwa-register')

    <style>
        [x-cloak] {
            display: none !important;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #FCF9F2;
            -webkit-tap-highlight-color: transparent;
        }

        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .material-symbols-outlined.filled {
            font-variation-settings: 'FILL' 1;
        }

        .pb-safe {
            padding-bottom: max(env(safe-area-inset-bottom, 0px), 0.75rem);
        }

        .pt-safe {
            padding-top: env(safe-area-inset-top, 0px);
        }

        /* Smooth scrollbar */
        ::-webkit-scrollbar {
            width: 4px;
            height: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(0, 54, 38, 0.2);
            border-radius: 999px;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        /* Bottom navigation transition */
        .bottom-nav-item {
            transition: all 0.2s cubic-bezier(0.2, 0, 0, 1);
            -webkit-tap-highlight-color: transparent;
        }
    </style>
    @stack('styles')
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/m3.js'])

    {{-- FR-TEMA-01: Dynamic Color -- pola sama dengan layouts.panel/portal/auth. --}}
    @if (app(\App\Services\DynamicThemeService::class)->aktif())
        <link rel="stylesheet" href="{{ asset(\App\Services\DynamicThemeService::CSS_PUBLIK) }}?v={{ \App\Models\Setting::get('tema.dinamis.diperbarui_pada', '0') }}">
    @endif
</head>

<body class="text-on-surface antialiased min-h-screen flex flex-col max-w-md mx-auto shadow-2xl bg-surface border-x border-outline-variant/60">

    <!-- Header -->
    <header class="bg-primary text-on-primary sticky top-0 z-50 shadow-[0_2px_12px_rgba(0,54,38,0.15)] backdrop-blur-md pt-safe">
        <div class="px-4 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
@php
    $appMosqueProfile = app(\App\Services\PublicMasjidService::class)->profile();
    $namaMasjid = $namaMasjid ?? $appMosqueProfile['nama_masjid'] ?? \App\Models\Setting::get('nama_masjid') ?? \App\Models\Setting::get('masjid.nama') ?? config('masjid.nama_masjid', 'DKM HUB');
    $alamatMasjid = $alamatMasjid ?? $appMosqueProfile['alamat_masjid'] ?? \App\Models\Setting::get('alamat_masjid') ?? \App\Models\Setting::get('masjid.alamat') ?? config('masjid.alamat_masjid', 'Kota Bandung, Jawa Barat');
    // F-UI-11 (audit): logo sebelumnya hardcode ke ikon PWA bawaan,
    // tidak pernah ikut setelan "Logo / Foto Masjid" di Pengaturan
    // Sistem. Sekarang dinamis dengan fallback ke ikon bawaan.
    $logoMasjidUrl = $appMosqueProfile['logo_url'] ?? null;
@endphp
                @if(request()->is('app'))
                    <div class="w-9 h-9 rounded-full bg-white flex items-center justify-center shadow-sm overflow-hidden p-0.5 shrink-0 border border-surface-container-high">
                        <img src="{{ $logoMasjidUrl ?? asset('icons/icon-192.png') }}" alt="Logo {{ $namaMasjid }}" class="h-8 w-8 object-cover rounded-full shrink-0">
                    </div>
                    <div class="flex flex-col min-w-0">
                        <div class="flex items-center gap-1.5">
                            <h1 class="text-sm font-bold tracking-tight text-on-primary leading-none truncate">{{ $namaMasjid }}</h1>
                            <span class="bg-secondary-fixed/20 text-secondary-fixed text-[10px] px-1.5 py-0.5 rounded font-bold border border-secondary-fixed/30">PWA</span>
                        </div>
                        <p class="text-[11px] text-primary-fixed opacity-90 leading-tight mt-0.5 truncate">{{ $alamatMasjid }}</p>
                    </div>
                @else
                    <a href="{{ route('app.home') }}"
                        class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-full bg-white/10 hover:bg-white/20 active:scale-95 flex items-center justify-center transition-all cursor-pointer"
                        aria-label="Kembali ke Beranda">
                        <span class="material-symbols-outlined text-on-primary text-[22px]">arrow_back</span>
                    </a>
                    <h1 class="text-sm sm:text-base font-bold tracking-tight text-on-primary truncate">@yield('header_title', 'DKM HUB')</h1>
                @endif
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @yield('header_right')

                <!-- Quick Install Header Button if prompt available -->
                <button id="pwaInstallHeaderBtn"
                    type="button"
                    class="hidden min-h-[44px] items-center gap-1.5 bg-primary-container hover:bg-primary-container/80 text-on-primary-container px-3 py-1.5 rounded-full text-xs font-bold shadow-sm transition-transform active:scale-95 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">download</span>
                    <span>Pasang</span>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto bg-surface pb-6">
        @yield('content')
    </main>

    {{-- ===== BOTTOM NAVIGATION ===== --}}
    <nav class="sticky bottom-0 z-50 w-full bg-surface/90 backdrop-blur-xl border-t border-surface-container shadow-[0_-4px_24px_rgba(22,78,59,0.06)] pb-safe"
         aria-label="Navigasi utama">
        <div class="flex justify-around items-center h-16 px-1">

            <a href="{{ route('app.home') }}"
               class="bottom-nav-item flex-1 min-h-[44px] flex flex-col items-center justify-center gap-0.5 text-xs py-1 px-1 rounded-xl cursor-pointer
                      {{ request()->is('app') ? 'text-primary font-bold' : 'text-on-surface-variant hover:text-primary' }}">
                <span class="material-symbols-outlined text-[22px] transition-transform {{ request()->is('app') ? 'filled -translate-y-0.5' : '' }}">mosque</span>
                <span class="text-[11px] tracking-tight">Beranda</span>
                <span class="w-1.5 h-1.5 rounded-full bg-primary mt-0.5 transition-opacity {{ request()->is('app') ? 'opacity-100' : 'opacity-0' }}"></span>
            </a>

            <a href="{{ route('app.quran') }}"
               class="bottom-nav-item flex-1 min-h-[44px] flex flex-col items-center justify-center gap-0.5 text-xs py-1 px-1 rounded-xl cursor-pointer
                      {{ request()->is('app/quran*') ? 'text-primary font-bold' : 'text-on-surface-variant hover:text-primary' }}">
                <span class="material-symbols-outlined text-[22px] transition-transform {{ request()->is('app/quran*') ? 'filled -translate-y-0.5' : '' }}">menu_book</span>
                <span class="text-[11px] tracking-tight">Al-Qur'an</span>
                <span class="w-1.5 h-1.5 rounded-full bg-primary mt-0.5 transition-opacity {{ request()->is('app/quran*') ? 'opacity-100' : 'opacity-0' }}"></span>
            </a>

            <a href="{{ route('app.kiblat') }}"
               class="bottom-nav-item flex-1 min-h-[44px] flex flex-col items-center justify-center gap-0.5 text-xs py-1 px-1 rounded-xl cursor-pointer
                      {{ request()->is('app/kiblat') ? 'text-primary font-bold' : 'text-on-surface-variant hover:text-primary' }}">
                <span class="material-symbols-outlined text-[22px] transition-transform {{ request()->is('app/kiblat') ? 'filled -translate-y-0.5' : '' }}">explore</span>
                <span class="text-[11px] tracking-tight">Kiblat</span>
                <span class="w-1.5 h-1.5 rounded-full bg-primary mt-0.5 transition-opacity {{ request()->is('app/kiblat') ? 'opacity-100' : 'opacity-0' }}"></span>
            </a>

            <a href="{{ route('app.doa') }}"
               class="bottom-nav-item flex-1 min-h-[44px] flex flex-col items-center justify-center gap-0.5 text-xs py-1 px-1 rounded-xl cursor-pointer
                      {{ request()->is('app/doa') ? 'text-primary font-bold' : 'text-on-surface-variant hover:text-primary' }}">
                <span class="material-symbols-outlined text-[22px] transition-transform {{ request()->is('app/doa') ? 'filled -translate-y-0.5' : '' }}">front_hand</span>
                <span class="text-[11px] tracking-tight">Doa</span>
                <span class="w-1.5 h-1.5 rounded-full bg-primary mt-0.5 transition-opacity {{ request()->is('app/doa') ? 'opacity-100' : 'opacity-0' }}"></span>
            </a>

            <a href="{{ route('app.donasi') }}"
               class="bottom-nav-item flex-1 min-h-[44px] flex flex-col items-center justify-center gap-0.5 text-xs py-1 px-1 rounded-xl cursor-pointer
                      {{ request()->is('app/donasi') ? 'text-primary font-bold' : 'text-on-surface-variant hover:text-primary' }}">
                <span class="material-symbols-outlined text-[22px] transition-transform {{ request()->is('app/donasi') ? 'filled -translate-y-0.5' : '' }}">favorite</span>
                <span class="text-[11px] tracking-tight">Infaq</span>
                <span class="w-1.5 h-1.5 rounded-full bg-primary mt-0.5 transition-opacity {{ request()->is('app/donasi') ? 'opacity-100' : 'opacity-0' }}"></span>
            </a>

        </div>
    </nav>

    <!-- Global Toast Notification -->
    <div id="toast"
        class="fixed top-16 left-1/2 -translate-x-1/2 z-50 hidden bg-primary-container text-on-primary-container text-xs px-4 py-2.5 rounded-full shadow-lg backdrop-blur-sm flex items-center gap-2 transition-all duration-300 border border-outline-variant/30">
        <span class="material-symbols-outlined text-secondary-fixed text-sm" id="toastIcon">info</span>
        <span id="toastMsg">Notifikasi</span>
    </div>

    @stack('scripts')
    <script>
        // Global PWA Prompt Listener
        let deferredPrompt;
        const pwaBtn = document.getElementById('pwaInstallHeaderBtn');
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            if (pwaBtn) {
                pwaBtn.classList.remove('hidden');
                pwaBtn.classList.add('flex');
            }
        });

        if (pwaBtn) {
            pwaBtn.addEventListener('click', async () => {
                if (deferredPrompt) {
                    deferredPrompt.prompt();
                    const { outcome } = await deferredPrompt.userChoice;
                    if (outcome === 'accepted') {
                        pwaBtn.classList.add('hidden');
                        pwaBtn.classList.remove('flex');
                    }
                    deferredPrompt = null;
                }
            });
        }

        // Global Toast helper
        window.showToast = function (msg, icon = 'check_circle') {
            const toast = document.getElementById('toast');
            const toastMsg = document.getElementById('toastMsg');
            const toastIcon = document.getElementById('toastIcon');
            if (toast && toastMsg) {
                toastMsg.innerText = msg;
                toastIcon.innerText = icon;
                toast.classList.remove('hidden');
                setTimeout(() => {
                    toast.classList.add('hidden');
                }, 3000);
            }
        };
    </script>
    <x-m3.pwa-install-prompt />
</body>

</html>
