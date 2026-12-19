@php
    // Shell panel tunggal (F2 tahap 2). Mode ditentukan peran:
    //  - super_admin -> menu 5 tujuan
    //  - marbot      -> 5 tugas posko (+ pekerjaan lain yang sudah ada)
    // Menu berasal dari SATU sumber: App\Support\MenuPanel.
    $pengguna = auth()->user();
    $peranPanel = $pengguna && method_exists($pengguna, 'hasRole') && $pengguna->hasRole('super_admin')
        ? 'super_admin'
        : ($pengguna->role ?? 'marbot');
    $labelPeran = $peranPanel === 'super_admin' ? 'Pengurus (Super Admin)' : 'Marbot / Posko';
    $inisial = strtoupper(mb_substr(trim((string) ($pengguna->nama ?? 'P')), 0, 2));
    try {
        $visibilitasPanel = app(\App\Services\AgendaSettingsService::class)->pageVisibility();
    } catch (\Throwable $e) {
        $visibilitasPanel = [];
    }
    $menuPanel = \App\Support\MenuPanel::untuk($peranPanel, $visibilitasPanel);
    $namaMasjid = \App\Models\Setting::get('masjid.nama') ?: \App\Models\Setting::get('nama_masjid') ?: config('masjid.nama_masjid', 'DKM Hub');
    $logoMasjid = \App\Models\Setting::get('masjid.logo') ?: \App\Models\Setting::get('logo_masjid');
    $logoMasjidUrl = null;
    if ($logoMasjid) {
        $logoMasjidUrl = \Illuminate\Support\Str::startsWith($logoMasjid, ['http://', 'https://'])
            ? $logoMasjid
            : asset('storage/' . ltrim($logoMasjid, '/'));
    }
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full [color-scheme:light]" style="color-scheme: light;">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- FIX 2026-10-15: tanpa meta ini, SEMUA fetch() JS yang baca
         meta[name="csrf-token"] (mis. scanner posko) selalu kirim header
         X-CSRF-TOKEN kosong -> Laravel SELALU balas 419 "Page Expired",
         bukan soal sesi kedaluwarsa beneran. Form biasa (@csrf) tidak
         kena karena token-nya ada di hidden input sendiri, bukan dari sini. --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel: DKM Hub')</title>
    {{-- Font LOKAL (UX 2026-09-21): tidak lagi bergantung CDN Google -
         ikon & teks tetap tampil walau jaringan masjid memblokir/melambat. --}}
    <link rel="stylesheet" href="{{ asset('fonts/plus-jakarta-sans.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/noto-serif.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/material-symbols.css') }}">
    <meta name="description" content="Panel administrasi DKM Hub: Sistem Manajemen Masjid terintegrasi.">

    <!-- Alpine.js -->
    <script defer src="{{ asset('vendor/alpinejs-3.13.3.min.js') }}"></script>

    @include('partials.pwa-meta')
    @include('partials.pwa-register')
    @include('partials.gaya-panel')

    @stack('styles')
    {{-- Pustaka komponen resmi Google (Material 3) ikut dimuat di panel supaya
         komponen m3 (tombol, isian, dialog, daftar) benar-benar hidup.
         Sebelumnya hanya portal yang memuatnya. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/m3.js'])

    {{-- FR-TEMA-01: Tema Warna Dinamis -- LINK SETELAH app.css supaya token
         hasil generate (--color-*, --md-sys-color-*) override nilai brand
         statis. Cuma dimuat kalau saklar AKTIF (DynamicThemeService::aktif());
         mati = file ini tidak di-link sama sekali, balik ke app.css murni
         tanpa perlu hapus apa pun -- ini kill switch-nya. --}}
    @if (app(\App\Services\DynamicThemeService::class)->aktif())
        <link rel="stylesheet" href="{{ asset(\App\Services\DynamicThemeService::CSS_PUBLIK) }}?v={{ \App\Models\Setting::get('tema.dinamis.diperbarui_pada', '0') }}">
    @endif
</head>

<body class="h-full bg-surface text-on-surface antialiased" x-data="{
          sidebarOpen: false,
          notifOpen: false,
          profileOpen: false,
          copyToast: false,
          openGroups: {
              @foreach ($menuPanel as $g)
                  '{{ $g['kunci'] }}': {{ $g['terbuka'] ? 'true' : 'false' }},
              @endforeach
          },
          toggleGroup(name) {
              this.openGroups[name] = !this.openGroups[name];
          }
      }">

    {{-- ====================================================
    SIDEBAR
    ==================================================== --}}
    <!-- Mobile overlay -->
    <div x-show="sidebarOpen" x-transition:enter="transition-opacity ease-linear duration-200"
        x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-linear duration-200" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0" class="fixed inset-0 z-40 bg-surface-container-highest/80 backdrop-blur-sm lg:hidden"
        @click="sidebarOpen = false" x-cloak></div>

    <!-- Sidebar -->
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-50 w-72 flex flex-col bg-surface-container-low border-r border-outline-variant transition-transform duration-300 ease-in-out lg:translate-x-0 lg:fixed lg:inset-y-0 lg:z-auto">

        {{-- Sidebar Header --}}
        <div class="flex items-center justify-between h-[68px] px-5 shrink-0 border-b border-outline-variant">
            <a href="{{ $peranPanel === 'marbot' ? url('posko') : url('admin/dashboard') }}" class="flex items-center gap-2.5 group">
                <div class="w-8 h-8 rounded-lg bg-secondary-container border border-outline-variant flex items-center justify-center group-hover:scale-105 transition-transform overflow-hidden shrink-0">
                    @if ($logoMasjidUrl)
                        <img src="{{ $logoMasjidUrl }}" alt="Logo {{ $namaMasjid }}" class="w-full h-full object-cover" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-block';">
                        <span class="material-symbols-outlined filled text-secondary text-[18px]" style="display: none;">mosque</span>
                    @else
                        <span class="material-symbols-outlined filled text-secondary text-[18px]">mosque</span>
                    @endif
                </div>
                <div>
                    <span class="text-on-surface font-bold text-base tracking-tight leading-none truncate max-w-[170px] block">{{ $namaMasjid }}</span>
                    <p class="text-on-surface-variant text-[10px] font-medium leading-none mt-0.5">{{ $peranPanel === 'marbot' ? 'Posko Marbot' : 'Panel Pengurus' }}<span class="sr-only">Admin Panel</span></p>
                </div>
            </a>
            <button @click="sidebarOpen = false" class="lg:hidden text-on-surface-variant hover:text-on-surface p-1.5 rounded-lg hover:bg-surface-container transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center" aria-label="Tutup menu">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        {{-- Sidebar Nav --}}
        <nav class="flex-1 overflow-y-auto sidebar-scroll px-3 py-4 space-y-2">
            @if ($peranPanel === 'marbot')
                <a href="{{ route('posko.index') }}"
                    class="flex items-center gap-3 px-4 py-3 mb-2 rounded-xl transition-colors text-sm font-semibold min-h-[44px] {{ request()->routeIs('posko.index') ? 'bg-primary-container text-on-primary-container' : 'text-on-surface hover:bg-surface-container hover:text-primary' }}">
                    <x-m3.ikon nama="space_dashboard" class="text-[22px]" />
                    <span class="flex-1">Dashboard</span>
                    <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                </a>
                <div class="h-px bg-outline-variant mx-2 my-4"></div>
            @endif

            @foreach ($menuPanel as $grup)
                @php $grupTugas = ($grup['jenis'] ?? 'grup') === 'tugas'; @endphp

                @if (! $loop->first)
                    <div class="h-px bg-outline-variant mx-2 my-4"></div>
                @endif

                @if ($grupTugas)
                    @foreach ($grup['item'] as $it)
                        <a href="{{ route($it['route']) }}"
                            class="flex items-center gap-3 px-4 py-3 mb-2 rounded-xl transition-colors text-sm font-semibold min-h-[44px] {{ $it['aktif'] ? 'bg-primary-container text-on-primary-container' : 'text-on-surface hover:bg-surface-container hover:text-primary' }}">
                            <x-m3.ikon :nama="$it['ikon']" class="text-[22px]" />
                            <span class="flex-1">{{ $it['label'] }}</span>
                            <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                        </a>
                    @endforeach
                @else
                    <div class="space-y-1">
                        <button @click="toggleGroup('{{ $grup['kunci'] }}')"
                            class="w-full flex items-center justify-between px-4 py-3 rounded-xl text-on-surface-variant hover:text-on-surface hover:bg-surface-container transition-colors min-h-[44px]" aria-label="Grup {{ $grup['label'] }}">
                            <div class="flex items-center gap-2.5">
                                <x-m3.ikon :nama="$grup['ikon']" class="text-[20px]" />
                                <span class="text-xs font-bold uppercase tracking-widest">{{ $grup['label'] }}</span>
                            </div>
                            <span class="material-symbols-outlined text-[18px] transition-transform duration-300"
                                :class="openGroups['{{ $grup['kunci'] }}'] ? 'rotate-180' : 'rotate-0'">expand_more</span>
                        </button>
                        <div x-show="openGroups['{{ $grup['kunci'] }}']" x-transition:enter="transition ease-out duration-200"
                            x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-1" class="mt-1 space-y-1 pl-2">
                            @foreach ($grup['item'] as $it)
                                <a href="{{ route($it['route']) }}"
                                    class="flex items-center gap-3 px-4 py-3 rounded-xl transition-colors text-sm font-medium min-h-[44px] {{ $it['aktif'] ? 'bg-primary-container text-on-primary-container font-semibold' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container' }}">
                                    <x-m3.ikon :nama="$it['ikon']" class="text-[18px]" />
                                    {{ $it['label'] }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            @endforeach
        </nav>

        {{-- Sidebar Footer --}}
        <div class="px-4 py-4 border-t border-outline-variant shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-secondary-container border border-outline-variant flex items-center justify-center text-secondary font-bold text-sm shrink-0 overflow-hidden">
                    @if($pengguna?->foto_profil_url)
                        <img src="{{ $pengguna->foto_profil_url }}" class="w-full h-full object-cover" alt="Foto profil">
                    @else
                        {{ $inisial }}
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-on-surface text-sm font-semibold truncate">{{ $pengguna->nama ?? "Pengguna" }}</p>
                    <p class="text-on-surface-variant text-xs truncate">{{ $labelPeran }}</p>
                </div>
                <a href="{{ url('auth/logout') }}"
                    class="text-on-surface-variant hover:text-error p-2 rounded-lg hover:bg-error-container transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center"
                    title="Keluar" aria-label="Keluar">
                    <span class="material-symbols-outlined text-[20px]">logout</span>
                </a>
            </div>
        </div>
    </aside>

    {{-- ====================================================
    MAIN WRAPPER (right of sidebar on lg+)
    ==================================================== --}}
    <div class="flex flex-col min-h-screen lg:ml-72">

        {{-- ============================
        TOP BAR
        ============================ --}}
        <header class="sticky top-0 z-30 h-[68px] flex items-center bg-primary text-on-primary px-4 sm:px-6 gap-3 sm:gap-4 shadow-xs border-b border-white/10">
            <!-- Hamburger (mobile) -->
            <button @click="sidebarOpen = true"
                class="lg:hidden text-on-primary/90 hover:text-on-primary hover:bg-white/10 active:bg-white/15 p-2 rounded-full transition-colors min-w-[44px] min-h-[44px] flex items-center justify-center focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40" aria-label="Buka menu navigasi">
                <span class="material-symbols-outlined text-[24px]">menu</span>
            </button>

            <!-- Breadcrumb / Page Title -->
            <div class="flex-1 min-w-0">
                <h1 class="text-lg sm:text-xl font-bold font-serif text-on-primary truncate leading-tight tracking-tight">@yield('page-title', 'Dashboard')</h1>
                <p class="text-xs text-on-primary/75 hidden sm:block leading-tight font-sans truncate mt-0.5">
                    @yield('page-subtitle', 'Panel Administrasi ' . $namaMasjid)
                </p>
            </div>

            <!-- Right side actions -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Search (desktop) - Material 3 Search Bar -->
                <div class="hidden md:flex items-center gap-2.5 bg-white/10 hover:bg-white/15 focus-within:bg-white/20 border border-white/15 focus-within:border-white/35 rounded-full px-3.5 py-1.5 w-52 sm:w-64 transition-all duration-150 text-on-primary shadow-xs group">
                    <span class="material-symbols-outlined text-on-primary/70 group-focus-within:text-on-primary text-[18px] transition-colors shrink-0">search</span>
                    <input type="text" id="topbar-search" placeholder="Cari menu..." autocomplete="off"
                        class="bg-transparent border-0 ring-0 focus:ring-0 focus:outline-none focus:border-0 p-0 text-xs sm:text-sm text-on-primary placeholder-white/60 w-full transition-colors font-sans shadow-none">
                </div>

                <!-- Notifications (Material 3 Icon Button) -->
                <div class="relative">
                    <button @click="notifOpen = !notifOpen; profileOpen = false" id="notif-btn"
                        class="relative w-10 h-10 min-w-[44px] min-h-[44px] rounded-full text-on-primary/85 hover:text-on-primary hover:bg-white/10 active:bg-white/20 transition-all flex items-center justify-center focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40"
                        aria-label="Notifikasi agenda masjid">
                        <span class="material-symbols-outlined text-[22px]">notifications</span>
                        @if(isset($islamicReminder) && $islamicReminder)
                            <span class="absolute top-2.5 right-2.5 flex h-2.5 w-2.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-secondary-container opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-secondary-container ring-2 ring-primary"></span>
                            </span>
                        @endif
                    </button>
                    <!-- Notification dropdown -->
                    <div x-show="notifOpen" @click.outside="notifOpen = false" x-transition x-cloak
                        class="absolute right-0 mt-2 w-80 sm:w-88 bg-surface-container-lowest rounded-2xl shadow-xl border border-outline-variant/60 z-50 overflow-hidden text-on-surface">
                        <div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant/40 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[20px] text-primary">notifications_active</span>
                                <span class="font-bold text-xs font-sans text-on-surface uppercase tracking-wider">Pengingat Kalender</span>
                            </div>
                            <button @click="notifOpen = false" class="text-on-surface-variant hover:text-on-surface p-1 rounded-full hover:bg-surface-container transition-colors min-w-[32px] min-h-[32px] flex items-center justify-center" aria-label="Tutup">
                                <span class="material-symbols-outlined text-[18px]">close</span>
                            </button>
                        </div>
                        <div class="p-4">
                            @if(isset($islamicReminder) && $islamicReminder)
                                <div class="p-3.5 bg-surface-container-low rounded-xl border border-secondary/20 space-y-3">
                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9 rounded-xl bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
                                            <span class="material-symbols-outlined text-[20px]">event</span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-1.5">
                                                <h4 class="font-bold text-xs text-on-surface truncate font-sans">{{ $islamicReminder['event'] }}</h4>
                                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container shrink-0">
                                                    H-{{ $islamicReminder['days_remaining'] ?? 0 }}
                                                </span>
                                            </div>
                                            <p class="text-[11px] text-on-surface-variant font-sans mt-0.5">{{ $islamicReminder['hijri_date'] }}</p>
                                        </div>
                                    </div>
                                    <p class="text-xs text-on-surface-variant font-sans leading-relaxed bg-surface rounded-xl p-2.5 border border-outline-variant/40">
                                        {{ preg_replace('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{1F1E0}-\x{1F1FF}]/u', '', $islamicReminder['message']) }}
                                    </p>
                                    <button
                                        @click="navigator.clipboard.writeText('{{ addslashes($islamicReminder['message']) }}'); copyToast = true; setTimeout(() => copyToast = false, 3000)"
                                        class="w-full py-2.5 px-3 bg-primary hover:bg-primary-container text-on-primary rounded-full text-xs font-semibold flex items-center justify-center gap-1.5 transition-all active:scale-[0.99] min-h-[44px]">
                                        <span class="material-symbols-outlined text-[18px]">content_copy</span>
                                        Salin Pesan WA
                                    </button>
                                </div>
                            @else
                                <div class="p-4 bg-surface-container-low text-on-surface-variant text-xs rounded-xl border border-outline-variant/40 flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-surface-container flex items-center justify-center shrink-0 text-outline">
                                        <span class="material-symbols-outlined text-[18px]">check_circle</span>
                                    </div>
                                    <p class="text-xs leading-normal font-sans">Belum ada pengingat khusus untuk hari ini.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Divider -->
                <div class="hidden sm:block h-6 w-px bg-white/20 self-center"></div>

                <!-- Profile dropdown (Material 3 User Chip) -->
                <div class="relative">
                    <button @click="profileOpen = !profileOpen; notifOpen = false" id="profile-btn"
                        class="flex items-center gap-2.5 pl-1.5 pr-2.5 sm:pr-3 py-1 rounded-full bg-white/5 hover:bg-white/10 active:bg-white/15 border border-white/10 hover:border-white/20 transition-all duration-150 min-h-[44px] focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40 group"
                        aria-label="Profil pengguna">
                        <div class="w-8 h-8 rounded-full bg-secondary-container border border-white/20 flex items-center justify-center text-on-secondary-container font-bold text-xs shrink-0 overflow-hidden shadow-xs">
                            @if($pengguna?->foto_profil_url)
                                <img src="{{ $pengguna->foto_profil_url }}" class="w-full h-full object-cover" alt="Foto profil">
                            @else
                                {{ $inisial }}
                            @endif
                        </div>
                        <div class="hidden sm:block text-left">
                            <p class="text-xs font-semibold text-on-primary leading-tight truncate max-w-[120px]">{{ $pengguna->nama ?? "Pengguna" }}</p>
                        </div>
                        <span class="hidden sm:block material-symbols-outlined text-on-primary/70 group-hover:text-on-primary text-[18px] transition-transform duration-200"
                            :class="profileOpen ? 'rotate-180' : ''">keyboard_arrow_down</span>
                    </button>
                    <!-- Profile menu -->
                    <div x-show="profileOpen" @click.outside="profileOpen = false" x-transition x-cloak
                        class="absolute right-0 mt-2 w-60 bg-surface-container-lowest rounded-2xl shadow-xl border border-outline-variant/60 z-50 overflow-hidden text-on-surface">
                        <div class="px-4 py-3 bg-surface-container-low border-b border-outline-variant/40 flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-secondary-container flex items-center justify-center text-on-secondary-container font-bold text-sm shrink-0 overflow-hidden">
                                @if($pengguna?->foto_profil_url)
                                    <img src="{{ $pengguna->foto_profil_url }}" class="w-full h-full object-cover" alt="Foto profil">
                                @else
                                    {{ $inisial }}
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-on-surface truncate font-sans">{{ $pengguna->nama ?? "Pengguna" }}</p>
                                <p class="text-[11px] text-on-surface-variant truncate font-sans">{{ $pengguna->email ?? 'admin@dkmhub.com' }}</p>
                                <span class="inline-block mt-1 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-surface-container-highest text-on-surface-variant font-sans">
                                    {{ $labelPeran }}
                                </span>
                            </div>
                        </div>
                        <div class="p-1.5 space-y-0.5">
                            <a href="{{ url('admin/pengaturan/profil') }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-on-surface hover:bg-surface-container rounded-xl transition-colors min-h-[44px]">
                                <span class="material-symbols-outlined text-[18px] text-outline">account_circle</span>
                                Profil Akun
                            </a>
                            <a href="{{ url('admin/pengaturan/sistem') }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-on-surface hover:bg-surface-container rounded-xl transition-colors min-h-[44px]">
                                <span class="material-symbols-outlined text-[18px] text-outline">settings</span>
                                Pengaturan
                            </a>
                        </div>
                        <div class="border-t border-outline-variant/40 p-1.5">
                            <a href="{{ url('auth/logout') }}"
                                class="flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-error hover:bg-error-container hover:text-error rounded-xl transition-colors min-h-[44px]">
                                <span class="material-symbols-outlined text-[18px]">logout</span>
                                Keluar
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        {{-- ============================
        MAIN CONTENT
        ============================ --}}
        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            @yield('content')
        </main>

        {{-- Footer --}}
        <footer class="bg-surface border-t border-outline-variant px-6 py-4">
            <p class="text-xs text-on-surface-variant text-center">
                &copy; {{ date('Y') }} {{ $namaMasjid }}: Sistem Manajemen
                Masjid. Dikembangkan dengan &#10084;&#65039; untuk kemakmuran masjid.
            </p>
        </footer>
    </div>

    <!-- Toast: Copy success -->
    <div x-show="copyToast" x-transition x-cloak
        class="fixed bottom-5 right-5 z-[100] bg-success text-on-success px-4 py-3 rounded-2xl shadow-lg flex items-center gap-2 font-medium text-sm border border-success-container">
        <span class="material-symbols-outlined text-[20px]">content_paste_go</span>
        <span>Pesan berhasil disalin!</span>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('topbar-search');
            if (!searchInput) return;

            searchInput.addEventListener('input', function () {
                const query = this.value.toLowerCase().trim();
                const menuLinks = document.querySelectorAll('aside nav a');

                menuLinks.forEach(link => {
                    const text = link.textContent.toLowerCase();
                    if (query === '' || text.includes(query)) {
                        link.style.display = '';
                    } else {
                        link.style.display = 'none';
                    }
                });
            });

            document.addEventListener('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    searchInput.focus();
                } else if (e.key === 'Escape' && document.activeElement === searchInput) {
                    searchInput.blur();
                }
            });
        });
    </script>

    {{-- ===== DIALOG KONFIRMASI GLOBAL (pengganti confirm() native) =====
         Dipakai lewat onclick="return konfirmasiHapusForm(this.form, 'pesan...')"
         di tombol submit. Alpine murni (BUKAN md-dialog/Web Component) --
         lihat catatan di admin/kurban/mustahik.blade.php: md-dialog rapuh,
         bisa tampil INLINE tanpa overlay kalau JS Material Web gagal load. --}}
    <div
        x-data="{ show: false, pesan: '' }"
        x-show="show"
        x-cloak
        x-on:konfirmasi-hapus-buka.window="show = true; pesan = $event.detail.pesan"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
        x-transition.opacity
        x-on:keydown.escape.window="if (show) { show = false; window.__konfirmasiHapusBatal && window.__konfirmasiHapusBatal(); }"
        x-on:click.self="show = false; window.__konfirmasiHapusBatal && window.__konfirmasiHapusBatal()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="dialogKonfirmasiHapusJudul"
    >
        <div x-show="show" x-transition.scale.95 class="bg-surface-container-high rounded-2xl shadow-xl max-w-sm w-full p-5">
            <div class="flex items-start gap-3 mb-4">
                <span class="material-symbols-outlined text-error text-[28px] shrink-0">warning</span>
                <div>
                    <h2 id="dialogKonfirmasiHapusJudul" class="text-base font-bold text-on-surface">Konfirmasi Hapus</h2>
                    <p class="text-sm text-on-surface-variant mt-1" x-text="pesan"></p>
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <x-m3.tombol jenis="teks" type="button" x-on:click="show = false; window.__konfirmasiHapusBatal && window.__konfirmasiHapusBatal()">Batal</x-m3.tombol>
                <x-m3.tombol jenis="bahaya" type="button" x-on:click="show = false; window.__konfirmasiHapusOk && window.__konfirmasiHapusOk()">Hapus</x-m3.tombol>
            </div>
        </div>
    </div>
    <script>
        // Pengganti global confirm() native -- dipanggil dari onclick tombol
        // hapus: onclick="return konfirmasiHapusForm(this, 'Hapus data X?')"
        // (note: ARGUMEN PERTAMA = elemen tombol/submitter ITU SENDIRI,
        // bukan form-nya -- supaya formaction/formmethod pada tombol tetap
        // kebawa saat submit via requestSubmit(submitter)).
        function konfirmasiHapusForm(submitter, pesan) {
            // Bisa dipanggil dgn ELEMEN TOMBOL (onclick, formaction ikut
            // kebawa) ATAU dgn FORM itu sendiri (onsubmit, submit polos).
            const isForm = submitter.tagName === 'FORM';
            const form = isForm ? submitter : (submitter.form || submitter.closest('form'));

            // BUG (ditemukan 2026-10-22, berdampak ke semua form yang pakai
            // pola onsubmit="return konfirmasiHapusForm(this, ...)" --
            // generate token, hapus pengguna, kirim broadcast, reset queue,
            // dll): tanpa guard ini, form.requestSubmit() di bawah memicu
            // ULANG event 'submit' pada form YANG SAMA, yang balik memanggil
            // fungsi ini lagi (karena onsubmit masih terpasang di form),
            // yang mencegat & membuka dialog lagi selamanya -- submit asli
            // tidak PERNAH lolos. Tombol "Hapus" di dialog terlihat tidak
            // melakukan apa-apa. Guard: tandai form sedang "disetujui"
            // SEBELUM requestSubmit, lalu lolos tanpa buka dialog lagi kalau
            // tanda itu ada.
            if (form && form.dataset.konfirmasiHapusDisetujui === '1') {
                delete form.dataset.konfirmasiHapusDisetujui;
                return true;
            }

            window.__konfirmasiHapusOk = () => {
                window.__konfirmasiHapusOk = null; window.__konfirmasiHapusBatal = null;
                if (form) { form.dataset.konfirmasiHapusDisetujui = '1'; }
                isForm ? form.requestSubmit() : form.requestSubmit(submitter);
                if (form) { delete form.dataset.konfirmasiHapusDisetujui; }
            };
            window.__konfirmasiHapusBatal = () => { window.__konfirmasiHapusOk = null; window.__konfirmasiHapusBatal = null; };
            window.dispatchEvent(new CustomEvent('konfirmasi-hapus-buka', { detail: { pesan } }));
            return false; // cegah submit form langsung, submit dipicu manual stlh konfirmasi
        }
    </script>

    @stack('scripts')
</body>

</html>