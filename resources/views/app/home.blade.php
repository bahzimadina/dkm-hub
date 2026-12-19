@extends('layouts.app-mobile')

@section('title', 'DKM HUB: Aplikasi Masjid & Ibadah')

@section('content')
    <div class="pb-6 space-y-5" x-data="homeApp()">

        <!-- Hero Section / Jadwal Sholat Header Card (MD3 Primary Container) -->
        <div class="bg-primary text-on-primary rounded-b-3xl px-4 pt-4 pb-6 shadow-xs border-b border-primary-container/40 relative">
            <!-- Top Bar: Dates & MD3 Assist Chip Location Selector + Notification -->
            <div class="relative z-10 flex justify-between items-start mb-5">
                <div>
                    <div class="flex items-center gap-1.5 mb-0.5">
                        <span class="material-symbols-outlined text-secondary-fixed text-sm">calendar_month</span>
                        <p class="text-xs font-semibold text-secondary-fixed tracking-wide" id="hijriDate">Memuat Hijriah...</p>
                    </div>
                    <p class="text-xs text-primary-fixed/80" id="currentDate">Memuat tanggal...</p>

                    <!-- MD3 Assist Chip: Location Selector -->
                    <button @click="showLocationModal = true" type="button"
                        class="min-h-[44px] inline-flex items-center gap-1.5 mt-2 px-3.5 py-2 rounded-full bg-primary-container/80 hover:bg-primary-container text-on-primary-container border border-outline-variant/30 transition-colors cursor-pointer text-xs font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary-fixed active:scale-[0.98]"
                        aria-label="Pilih lokasi jadwal sholat">
                        <span class="material-symbols-outlined text-on-primary-container text-[18px]">location_on</span>
                        <span class="tracking-wide" x-text="locationLabel.replace('📍 ', '')">Bandung</span>
                        <span class="material-symbols-outlined text-on-primary-container/70 text-[18px]">expand_more</span>
                    </button>
                </div>

                <!-- Notification Toggle Button (MD3 44px min touch target) -->
                <button id="notificationToggleBtn"
                    class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-full bg-primary-container/80 hover:bg-primary-container border border-white/15 flex items-center justify-center transition-all active:scale-95 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary-fixed"
                    onclick="toggleNotification()" title="Notifikasi Sholat" aria-label="Notifikasi Sholat">
                    <span class="material-symbols-outlined text-on-primary-container text-xl" id="notifIcon">notifications_active</span>
                </button>
            </div>

            <!-- MD3 Display Typography: Main Prayer Display & Indicators -->
            <div class="relative z-10 text-center mb-5">
                <span
                    class="bg-primary-container text-on-primary-container text-xs px-3.5 py-1 rounded-full font-bold inline-block mb-1 border border-outline-variant/30 tracking-wide shadow-xs"
                    id="nextPrayerName">Menghitung Sholat...</span>
                <div class="text-5xl sm:text-6xl font-bold tracking-tight text-on-primary font-sans my-1"
                    id="nextPrayerTime">--:--</div>

                <div class="mt-2 flex items-center justify-center gap-2.5">
                    <p class="text-xs font-medium text-on-primary-container/90 bg-primary-container/80 px-3.5 py-1.5 rounded-full border border-outline-variant/20 tracking-normal"
                        id="timeRemaining">- --j --m lagi</p>
                    <span class="w-1.5 h-1.5 rounded-full bg-on-primary/30" aria-hidden="true"></span>
                    <p class="text-xs font-medium text-secondary-fixed bg-secondary-container/20 px-3.5 py-1.5 rounded-full border border-secondary-fixed/30 tracking-normal"
                        id="iqamahTime">Iqamah: --:--</p>
                </div>
            </div>

            <!-- 5-Time Prayer Grid Cards -->
            <div
                class="relative z-10 grid grid-cols-5 gap-1.5 bg-primary-container/60 rounded-2xl p-2 border border-white/10 shadow-xs">
                <div class="text-center py-2 px-1 rounded-xl transition-all duration-200 prayer-item text-on-primary-container/90" id="prayer-fajr">
                    <p class="prayer-label text-[10px] uppercase font-semibold text-on-primary-container/75 tracking-wider mb-0.5">Subuh</p>
                    <p class="text-xs font-extrabold text-on-primary-container">--:--</p>
                </div>
                <div class="text-center py-2 px-1 rounded-xl transition-all duration-200 prayer-item text-on-primary-container/90" id="prayer-dhuhr">
                    <p class="prayer-label text-[10px] uppercase font-semibold text-on-primary-container/75 tracking-wider mb-0.5">Dzuhur</p>
                    <p class="text-xs font-extrabold text-on-primary-container">--:--</p>
                </div>
                <div class="text-center py-2 px-1 rounded-xl transition-all duration-200 prayer-item text-on-primary-container/90" id="prayer-asr">
                    <p class="prayer-label text-[10px] uppercase font-semibold text-on-primary-container/75 tracking-wider mb-0.5">Ashar</p>
                    <p class="text-xs font-extrabold text-on-primary-container">--:--</p>
                </div>
                <div class="text-center py-2 px-1 rounded-xl transition-all duration-200 prayer-item text-on-primary-container/90" id="prayer-maghrib">
                    <p class="prayer-label text-[10px] uppercase font-semibold text-on-primary-container/75 tracking-wider mb-0.5">Maghrib</p>
                    <p class="text-xs font-extrabold text-on-primary-container">--:--</p>
                </div>
                <div class="text-center py-2 px-1 rounded-xl transition-all duration-200 prayer-item text-on-primary-container/90" id="prayer-isha">
                    <p class="prayer-label text-[10px] uppercase font-semibold text-on-primary-container/75 tracking-wider mb-0.5">Isya</p>
                    <p class="text-xs font-extrabold text-on-primary-container">--:--</p>
                </div>
            </div>

            <!-- Link to Full 7 Days Prayer Calendar -->
            <div class="relative z-10 text-center mt-3 pt-1">
                <a href="{{ route('app.jadwal-sholat') }}"
                    class="min-h-[44px] inline-flex items-center gap-1 text-xs font-semibold text-secondary-fixed hover:text-on-primary transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary-fixed rounded-lg px-2 py-1">
                    <span>Lihat Jadwal Sholat 7 Hari Lengkap</span>
                    <span class="material-symbols-outlined text-base">chevron_right</span>
                </a>
            </div>
        </div>

        <!-- Quick Access Menu Grid (8 Features) -->
        <div class="px-4">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-xs font-extrabold text-on-surface uppercase tracking-wider flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-primary text-base">widgets</span>
                    <span>Menu Ibadah & Layanan</span>
                </h3>
            </div>

            <div class="grid grid-cols-4 gap-3 bg-white rounded-3xl p-4 shadow-card border border-slate-100">
                <!-- Quran -->
                <a href="{{ route('app.quran') }}" class="flex flex-col items-center gap-1.5 text-center group">
                    <div
                        class="w-12 h-12 rounded-2xl bg-primary/10 text-primary group-hover:bg-primary group-hover:text-on-primary flex items-center justify-center transition-all duration-300 shadow-sm group-active:scale-90">
                        <span class="material-symbols-outlined text-2xl">menu_book</span>
                    </div>
                    <span class="text-[11px] font-semibold text-on-surface group-hover:text-primary">Al-Qur'an</span>
                </a>

                <!-- Kiblat -->
                <a href="{{ route('app.kiblat') }}" class="flex flex-col items-center gap-1.5 text-center group">
                    <div
                        class="w-12 h-12 rounded-2xl bg-amber-500/10 text-warning group-hover:bg-amber-500 group-hover:text-white flex items-center justify-center transition-all duration-300 shadow-sm group-active:scale-90">
                        <span class="material-symbols-outlined text-2xl">explore</span>
                    </div>
                    <span class="text-[11px] font-semibold text-on-surface group-hover:text-amber-600">Kiblat 295°</span>
                </a>

                <!-- Tasbih -->
                <a href="{{ route('app.tasbih') }}" class="flex flex-col items-center gap-1.5 text-center group">
                    <div
                        class="w-12 h-12 rounded-2xl bg-teal-500/10 text-teal-600 group-hover:bg-teal-600 group-hover:text-white flex items-center justify-center transition-all duration-300 shadow-sm group-active:scale-90">
                        <span class="material-symbols-outlined text-2xl">ads_click</span>
                    </div>
                    <span class="text-[11px] font-semibold text-on-surface group-hover:text-teal-600">Tasbih</span>
                </a>

                <!-- Doa & Dzikir -->
                <a href="{{ route('app.doa') }}" class="flex flex-col items-center gap-1.5 text-center group">
                    <div
                        class="w-12 h-12 rounded-2xl bg-indigo-500/10 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white flex items-center justify-center transition-all duration-300 shadow-sm group-active:scale-90">
                        <span class="material-symbols-outlined text-2xl">front_hand</span>
                    </div>
                    <span class="text-[11px] font-semibold text-on-surface group-hover:text-indigo-600">Doa & Dzikir</span>
                </a>

                <!-- Jadwal Sholat 7 Hari -->
                <a href="{{ route('app.jadwal-sholat') }}" class="flex flex-col items-center gap-1.5 text-center group">
                    <div
                        class="w-12 h-12 rounded-2xl bg-sky-500/10 text-sky-600 group-hover:bg-sky-600 group-hover:text-white flex items-center justify-center transition-all duration-300 shadow-sm group-active:scale-90">
                        <span class="material-symbols-outlined text-2xl">calendar_month</span>
                    </div>
                    <span class="text-[11px] font-semibold text-on-surface group-hover:text-sky-600">Jadwal Sholat</span>
                </a>

                <!-- Infaq QRIS -->
                <a href="{{ route('app.donasi') }}" class="flex flex-col items-center gap-1.5 text-center group">
                    <div
                        class="w-12 h-12 rounded-2xl bg-rose-500/10 text-rose-600 group-hover:bg-rose-600 group-hover:text-white flex items-center justify-center transition-all duration-300 shadow-sm group-active:scale-90">
                        <span class="material-symbols-outlined text-2xl">qr_code_scanner</span>
                    </div>
                    <span class="text-[11px] font-semibold text-on-surface group-hover:text-rose-600">Donasi QRIS</span>
                </a>

                <!-- Uang Kas -->
                <a href="{{ route('app.laporan.kas') }}" class="flex flex-col items-center gap-1.5 text-center group">
                    <div
                        class="w-12 h-12 rounded-2xl bg-primary/10 text-primary group-hover:bg-primary group-hover:text-on-primary flex items-center justify-center transition-all duration-300 shadow-sm group-active:scale-90">
                        <span class="material-symbols-outlined text-2xl">account_balance_wallet</span>
                    </div>
                    <span class="text-[11px] font-semibold text-on-surface group-hover:text-primary">Laporan
                        Kas</span>
                </a>

                <!-- Event & Agenda -->
                <a href="{{ route('app.agenda') }}" class="flex flex-col items-center gap-1.5 text-center group">
                    <div
                        class="w-12 h-12 rounded-2xl bg-secondary-fixed/30 text-on-secondary-fixed group-hover:bg-primary group-hover:text-on-primary flex items-center justify-center transition-all duration-300 shadow-xs group-active:scale-90">
                        <span class="material-symbols-outlined text-2xl">event</span>
                    </div>
                    <span class="text-[11px] font-semibold text-on-surface group-hover:text-primary">Agenda DKM</span>
                </a>
            </div>
        </div>

        <!-- Dynamic Live Financial Summary Widget (Terikat Langsung Database) -->
        @if(!empty($finance) && ($finance['available'] ?? false))
            @php
                $rupiah = function ($value) {
                    $val = (float) $value;
                    $decimals = (fmod($val, 1) != 0.0) ? 2 : 0;
                    return 'Rp ' . number_format($val, $decimals, ',', '.');
                };
            @endphp
            <div class="px-4">
                <a href="{{ route('app.laporan.kas') }}"
                   class="block bg-surface-container border border-primary/20 rounded-3xl p-4 shadow-sm hover:shadow-md transition-all group">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl bg-primary text-on-primary flex items-center justify-center shadow-xs">
                                <span class="material-symbols-outlined text-lg">account_balance_wallet</span>
                            </span>
                            <div>
                                <span class="text-[10px] font-bold text-primary uppercase tracking-wider block">Transparansi Kas Masjid</span>
                                <h4 class="text-xs font-extrabold text-on-surface">Kas Terkelola Realtime</h4>
                            </div>
                        </div>
                        <span class="text-[11px] font-bold text-primary group-hover:translate-x-0.5 transition-transform flex items-center gap-0.5">
                            Detail <span class="material-symbols-outlined text-sm">chevron_right</span>
                        </span>
                    </div>

                    <div class="bg-surface-container-lowest rounded-2xl p-3 border border-outline-variant/30 flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-semibold text-on-surface-variant uppercase tracking-wider font-sans">Saldo Terkini</p>
                            <p class="text-base sm:text-lg font-extrabold font-sans text-primary tracking-tight mt-0.5">
                                {{ $rupiah($finance['totals']['balance'] ?? 0) }}
                            </p>
                        </div>
                        <div class="text-right">
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-success bg-success-container/50 px-2.5 py-0.5 rounded-full">
                                <span class="material-symbols-outlined text-xs">sync</span>
                                Aktif & Terverifikasi
                            </span>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        <!-- Last Read Quran Bookmark Widget -->
        <div class="px-4">
            <div
                class="bg-surface-container border border-primary/20 rounded-3xl p-4 flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-2xl bg-primary text-on-primary flex items-center justify-center flex-shrink-0 shadow-sm">
                        <span class="material-symbols-outlined text-xl">auto_stories</span>
                    </div>
                    <div>
                        <span class="text-[10px] font-bold text-primary uppercase tracking-wider">Lanjutkan Tilawah</span>
                        <h4 class="text-xs font-extrabold text-on-surface">Surah Al-Kahf (110 Ayat)</h4>
                        <p class="text-[11px] text-on-surface-variant">Terakhir dibaca • Ayat 1</p>
                    </div>
                </div>
                <a href="{{ route('app.quran.surah', 18) }}"
                    class="bg-primary hover:bg-primary/90 text-on-primary px-3.5 py-2 rounded-xl text-xs font-bold transition-all shadow-sm active:scale-95 whitespace-nowrap">
                    Baca Sekarang
                </a>
            </div>
        </div>

        <!-- Ayat Harian / Hadits Inspiratif Card -->
        <div class="px-4">
            <div class="bg-white rounded-3xl p-5 shadow-card border border-slate-100 relative overflow-hidden">
                <div class="flex justify-between items-center mb-3">
                    <span
                        class="bg-warning-container text-amber-800 text-[10px] font-bold px-2.5 py-1 rounded-full flex items-center gap-1">
                        <span class="material-symbols-outlined text-xs">format_quote</span>
                        <span>Ayat Harian Inspiratif</span>
                    </span>
                    <button @click="rotateQuote"
                        class="text-outline hover:text-primary p-1 rounded-full transition-colors" title="Acak Ayat">
                        <span class="material-symbols-outlined text-base">refresh</span>
                    </button>
                </div>

                <div class="text-right mb-3">
                    <p class="text-xl font-arabic leading-relaxed text-on-surface" dir="rtl" x-text="currentQuote.arab"></p>
                </div>

                <p class="text-xs text-on-surface italic font-medium mb-1.5 leading-relaxed"
                    x-text="`“${currentQuote.arti}”`"></p>
                <p class="text-[11px] font-bold text-primary" x-text="`- ${currentQuote.surah}`"></p>
            </div>
        </div>

        <!-- Agenda & Kajian Section -->
        <div class="px-4">
            <div class="flex justify-between items-center mb-3">
                <h3 class="text-xs font-extrabold text-on-surface uppercase tracking-wider flex items-center gap-1.5 font-sans">
                    <span class="material-symbols-outlined text-primary text-base">campaign</span>
                    <span>Kajian & Agenda DKM</span>
                </h3>
                <a href="{{ route('app.agenda') }}" class="text-xs font-bold text-primary hover:underline font-sans">Lihat Semua →</a>
            </div>

            <div class="space-y-3">
                @forelse($events as $event)
                    @php
                        $isArr = is_array($event);
                        $title = $isArr ? ($event['title'] ?? $event['nama'] ?? '') : ($event->nama ?? '');
                        $dateObj = $isArr ? ($event['date'] ?? null) : ($event->tanggal_mulai ?? null);
                        $day = $dateObj ? \Carbon\Carbon::parse($dateObj)->format('d') : '--';
                        $month = $dateObj ? \Carbon\Carbon::parse($dateObj)->translatedFormat('M') : '--';
                        $time = $isArr ? ($event['time_formatted'] ?? '') : ($dateObj ? \Carbon\Carbon::parse($dateObj)->format('H:i') . ' WIB' : '');
                        $loc = $isArr ? ($event['lokasi'] ?? '') : ($event->lokasi ?? '');
                        $category = $isArr ? ($event['category'] ?? $event['jenis'] ?? 'Kegiatan') : ($event->jenis ?? 'Kegiatan');
                        $thumb = $isArr ? ($event['thumbnail'] ?? (!empty($event['gambar']) ? asset('storage/'.$event['gambar']) : null)) : (!empty($event->gambar_url) ? asset('storage/'.$event->gambar_url) : null);
                    @endphp
                    <a href="{{ route('app.agenda') }}"
                        class="bg-surface-container-lowest hover:bg-surface-container-low p-3.5 rounded-2xl shadow-xs border border-outline-variant/40 flex gap-3.5 items-center hover:border-primary/30 transition-all cursor-pointer">
                        @if($thumb)
                            <div class="w-14 h-14 flex-shrink-0 rounded-2xl overflow-hidden bg-surface-container border border-outline-variant/40">
                                <img src="{{ $thumb }}" alt="{{ $title }}" class="w-full h-full object-cover">
                            </div>
                        @else
                            <div class="bg-primary/10 w-14 h-14 flex-shrink-0 rounded-2xl flex flex-col items-center justify-center text-primary border border-primary/20">
                                <span class="text-base font-extrabold leading-none font-sans">{{ $day }}</span>
                                <span class="text-[10px] font-bold uppercase tracking-wider mt-0.5 font-sans">{{ $month }}</span>
                            </div>
                        @endif
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 mb-1">
                                <span class="bg-secondary-fixed/30 text-on-secondary-fixed text-[9px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wide font-sans">
                                    {{ $category }}
                                </span>
                            </div>
                            <h4 class="font-bold text-on-surface text-xs line-clamp-1 font-sans">{{ $title }}</h4>
                            <div class="flex items-center gap-1.5 text-[11px] text-on-surface-variant mt-1 font-sans">
                                <span class="material-symbols-outlined text-xs text-primary">schedule</span>
                                <span>{{ $time }}</span>
                            </div>
                            @if($loc)
                                <div class="flex items-center gap-1.5 text-[11px] text-on-surface-variant mt-0.5 font-sans">
                                    <span class="material-symbols-outlined text-xs text-primary">location_on</span>
                                    <span class="truncate">{{ $loc }}</span>
                                </div>
                            @endif
                        </div>
                        <span class="material-symbols-outlined text-outline text-lg">chevron_right</span>
                    </a>
                @empty
                    <div class="bg-surface-container-lowest rounded-2xl p-6 text-center border border-outline-variant/60 border-dashed shadow-xs">
                        <span class="material-symbols-outlined text-outline text-3xl mb-1">event_busy</span>
                        <p class="text-xs text-on-surface-variant font-medium font-sans">Belum ada agenda terdekat</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Location Selector Modal / Bottom Sheet -->
        <div x-show="showLocationModal" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-[100] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-primary-container/60 backdrop-blur-sm"
            x-cloak>

            <div @click.outside="showLocationModal = false" x-transition:enter="transition ease-out duration-300 transform"
                x-transition:enter-start="translate-y-full sm:scale-95" x-transition:enter-end="translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-200 transform"
                x-transition:leave-start="translate-y-0 sm:scale-100" x-transition:leave-end="translate-y-full sm:scale-95"
                class="bg-white w-full max-w-md rounded-t-3xl sm:rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">

                <!-- Modal Header -->
                <div
                    class="bg-primary px-5 py-4 text-on-primary flex justify-between items-center shrink-0">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center border border-white/20">
                            <span class="material-symbols-outlined text-amber-300 text-xl">map</span>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm leading-tight">Pilih Wilayah Waktu Sholat</h3>
                            <p class="text-[11px] text-primary-100 opacity-80 leading-tight">Jadwal akurat Kemenag RI</p>
                        </div>
                    </div>
                    <button @click="showLocationModal = false"
                        class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center transition-colors">
                        <span class="material-symbols-outlined text-sm">close</span>
                    </button>
                </div>

                <!-- Search Field -->
                <div class="p-3.5 border-b border-slate-100 bg-surface/80 shrink-0">
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined absolute left-3 text-outline text-lg">search</span>
                        <input type="text" x-model="searchQuery" placeholder="Cari nama kota atau kabupaten..."
                            class="w-full pl-9 pr-8 py-2 bg-white border border-outline-variant rounded-xl text-xs text-on-surface placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary focus:border-primary shadow-sm">
                        <button x-show="searchQuery" @click="searchQuery = ''"
                            class="absolute right-3 text-outline hover:text-slate-600">
                            <span class="material-symbols-outlined text-sm">cancel</span>
                        </button>
                    </div>
                </div>

                <!-- Scrollable Content -->
                <div class="p-4 space-y-3 overflow-y-auto flex-1">
                    <!-- GPS Option -->
                    <button @click="selectLocation('auto')"
                        class="w-full p-3.5 rounded-2xl border transition-all flex items-center justify-between text-left group"
                        :class="selectedKey === 'auto' ? 'bg-primary/10 border-primary ring-2 ring-primary/20 text-primary' : 'bg-surface hover:bg-primary/5 border-outline-variant text-on-surface'">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center transition-colors shrink-0"
                                :class="selectedKey === 'auto' ? 'bg-primary text-on-primary shadow-md' : 'bg-white text-primary shadow-sm group-hover:bg-primary group-hover:text-on-primary'">
                                <span class="material-symbols-outlined text-xl">near_me</span>
                            </div>
                            <div>
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-xs">Deteksi Otomatis (GPS)</span>
                                    <span
                                        class="text-[9px] bg-primary/20 text-primary font-extrabold px-1.5 py-0.5 rounded-full uppercase">Presisi</span>
                                </div>
                                <p class="text-[11px] text-on-surface-variant">Gunakan posisi GPS saat ini</p>
                            </div>
                        </div>
                        <template x-if="selectedKey === 'auto'">
                            <span class="material-symbols-outlined text-primary font-bold">check_circle</span>
                        </template>
                    </button>

                    <div class="text-[11px] font-bold text-outline uppercase tracking-wider px-1 pt-1">Kota / Kabupaten
                        Populer</div>

                    <!-- Cities List -->
                    <div class="grid grid-cols-1 gap-2">
                        <template x-for="city in filteredCities" :key="city.key">
                            <button @click="selectLocation(city.key)"
                                class="w-full p-3 rounded-xl border transition-all flex items-center justify-between text-left"
                                :class="selectedKey === city.key ? 'bg-primary/10 border-primary ring-1 ring-primary/20 font-bold text-primary' : 'bg-white hover:bg-slate-50 border-slate-100 text-on-surface'">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                                        :class="selectedKey === city.key ? 'bg-primary text-on-primary' : 'bg-surface-container-low text-on-surface-variant'">
                                        <span class="material-symbols-outlined text-base">location_city</span>
                                    </div>
                                    <div>
                                        <h4 class="text-xs font-semibold text-on-surface" x-text="city.name"></h4>
                                        <p class="text-[10px] text-outline" x-text="city.province"></p>
                                    </div>
                                </div>
                                <template x-if="selectedKey === city.key">
                                    <span class="material-symbols-outlined text-primary text-base">check_circle</span>
                                </template>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Global Notification State
        let isNotifEnabled = localStorage.getItem('dkm_notif') !== 'false';

        function updateNotifIcon() {
            const icon = document.getElementById('notifIcon');
            if (icon) {
                if (isNotifEnabled) {
                    icon.innerText = 'notifications_active';
                    icon.classList.remove('opacity-40');
                } else {
                    icon.innerText = 'notifications_off';
                    icon.classList.add('opacity-40');
                }
            }
        }

        window.toggleNotification = function () {
            isNotifEnabled = !isNotifEnabled;
            localStorage.setItem('dkm_notif', isNotifEnabled);
            updateNotifIcon();
            if (window.showToast) {
                window.showToast(isNotifEnabled ? 'Notifikasi Sholat Aktif 🔔' : 'Notifikasi Sholat Dimatikan 🔕');
            }
        };

        const citiesList = [
            { key: 'jakarta', name: 'Jakarta', province: 'DKI Jakarta', lat: -6.2088, lng: 106.8456 },
            { key: 'bandung', name: 'Bandung', province: 'Jawa Barat', lat: -6.9175, lng: 107.6191 },
            { key: 'surabaya', name: 'Surabaya', province: 'Jawa Timur', lat: -7.2575, lng: 112.7521 },
            { key: 'yogyakarta', name: 'Yogyakarta', province: 'DI Yogyakarta', lat: -7.7956, lng: 110.3695 },
            { key: 'semarang', name: 'Semarang', province: 'Jawa Tengah', lat: -6.9932, lng: 110.4203 },
            { key: 'medan', name: 'Medan', province: 'Sumatera Utara', lat: 3.5952, lng: 98.6722 },
            { key: 'makassar', name: 'Makassar', province: 'Sulawesi Selatan', lat: -5.1477, lng: 119.4327 },
            { key: 'palembang', name: 'Palembang', province: 'Sumatera Selatan', lat: -2.9761, lng: 104.7754 },
            { key: 'depok', name: 'Depok', province: 'Jawa Barat', lat: -6.4025, lng: 106.7942 },
            { key: 'tangerang', name: 'Tangerang', province: 'Banten', lat: -6.1783, lng: 106.6319 },
            { key: 'bekasi', name: 'Bekasi', province: 'Jawa Barat', lat: -6.2383, lng: 106.9756 },
            { key: 'bogor', name: 'Bogor', province: 'Jawa Barat', lat: -6.5971, lng: 106.7996 },
            { key: 'malang', name: 'Malang', province: 'Jawa Timur', lat: -7.9666, lng: 112.6326 },
            { key: 'solo', name: 'Surakarta (Solo)', province: 'Jawa Tengah', lat: -7.5755, lng: 110.8243 },
            { key: 'denpasar', name: 'Denpasar', province: 'Bali', lat: -8.6705, lng: 115.2126 },
            { key: 'aceh', name: 'Banda Aceh', province: 'Aceh', lat: 5.5483, lng: 95.3238 },
            { key: 'samarinda', name: 'Samarinda', province: 'Kalimantan Timur', lat: -0.5022, lng: 117.1536 },
            { key: 'banjarmasin', name: 'Banjarmasin', province: 'Kalimantan Selatan', lat: -3.3194, lng: 114.5908 },
            { key: 'pontianak', name: 'Pontianak', province: 'Kalimantan Barat', lat: -0.0263, lng: 109.3425 },
            { key: 'manado', name: 'Manado', province: 'Sulawesi Utara', lat: 1.4748, lng: 124.8428 },
            { key: 'mataram', name: 'Mataram', province: 'Nusa Tenggara Barat', lat: -8.5833, lng: 116.1167 },
            { key: 'kupang', name: 'Kupang', province: 'Nusa Tenggara Timur', lat: -10.1772, lng: 123.6070 },
            { key: 'jayapura', name: 'Jayapura', province: 'Papua', lat: -2.5489, lng: 140.7196 }
        ];

        // Standard Indonesian Month Names
        const hijriMonthsIndo = [
            "", "Muharram", "Safar", "Rabi'ul Awal", "Rabi'ul Akhir",
            "Jumadil Awal", "Jumadil Akhir", "Rajab", "Sya'ban",
            "Ramadhan", "Syawal", "Dzulqa'dah", "Dzulhijjah"
        ];

        const masehiMonthsIndo = [
            "Januari", "Februari", "Maret", "April", "Mei", "Juni",
            "Juli", "Agustus", "September", "Oktober", "November", "Desember"
        ];

        const daysIndo = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];

        let prayerTimes = {};
        let activeCoords = { lat: -6.9175, lng: 107.6191 }; // Default Bandung

        document.addEventListener('alpine:init', () => {
            Alpine.data('homeApp', () => ({
                showLocationModal: false,
                searchQuery: '',
                selectedKey: localStorage.getItem('dkm_location_key') || 'bandung',
                locationLabel: (localStorage.getItem('dkm_location_name') || 'Bandung').replace('📍 ', ''),
                cities: citiesList,

                get filteredCities() {
                    if (!this.searchQuery.trim()) return this.cities;
                    const q = this.searchQuery.toLowerCase();
                    return this.cities.filter(c =>
                        c.name.toLowerCase().includes(q) ||
                        c.province.toLowerCase().includes(q)
                    );
                },

                selectLocation(key) {
                    this.selectedKey = key;
                    this.showLocationModal = false;
                    if (key === 'auto') {
                        this.locationLabel = 'Lokasi Saya (GPS)';
                        localStorage.setItem('dkm_location_key', 'auto');
                        localStorage.setItem('dkm_location_name', 'Lokasi Saya (GPS)');
                        detectLocation();
                    } else {
                        const city = this.cities.find(c => c.key === key);
                        if (city) {
                            this.locationLabel = city.name;
                            localStorage.setItem('dkm_location_key', city.key);
                            localStorage.setItem('dkm_location_name', city.name);
                            localStorage.setItem('dkm_lat', city.lat);
                            localStorage.setItem('dkm_lng', city.lng);
                            activeCoords = { lat: city.lat, lng: city.lng };
                            fetchPrayerTimes(city.lat, city.lng);
                            if (window.showToast) {
                                window.showToast(`Wilayah diubah: ${city.name}`, 'location_on');
                            }
                        }
                    }
                },

                quotes: [
                    {
                        arab: 'أَلَا بِذِكْرِ اللَّهِ تَطْمَئِنُّ الْقُلُوبُ',
                        arti: 'Ingatlah, hanya dengan mengingat Allah hati menjadi tenteram.',
                        surah: 'QS. Ar-Ra\'d: 28'
                    },
                    {
                        arab: 'إِنَّ مَعَ الْعُسْرِ يُسْرًا',
                        arti: 'Sesungguhnya bersama kesulitan ada kemudahan.',
                        surah: 'QS. Al-Insyirah: 6'
                    },
                    {
                        arab: 'وَإِن تَنصُرُوا اللَّهَ يَنصُرْكُمْ وَيُثَبِّتْ أَقْدَامَكُمْ',
                        arti: 'Jika kamu menolong (agama) Allah, niscaya Dia akan menolongmu dan meneguhkan kedudukanmu.',
                        surah: 'QS. Muhammad: 7'
                    }
                ],
                quoteIndex: 0,

                get currentQuote() {
                    return this.quotes[this.quoteIndex];
                },

                rotateQuote() {
                    this.quoteIndex = (this.quoteIndex + 1) % this.quotes.length;
                }
            }));
        });

        function formatTime(minutes) {
            const h = Math.floor(minutes / 60) % 24;
            const m = minutes % 60;
            return `${h.toString().padStart(2, '0')}:${m.toString().padStart(2, '0')}`;
        }

        function updateCountdown() {
            if (Object.keys(prayerTimes).length === 0) return;

            const now = new Date();
            const currentTime = now.getHours() * 60 + now.getMinutes();

            const prayers = [
                { name: 'Fajr', label: 'Subuh', id: 'prayer-fajr' },
                { name: 'Dhuhr', label: 'Dzuhur', id: 'prayer-dhuhr' },
                { name: 'Asr', label: 'Ashar', id: 'prayer-asr' },
                { name: 'Maghrib', label: 'Maghrib', id: 'prayer-maghrib' },
                { name: 'Isha', label: 'Isya', id: 'prayer-isha' }
            ];

            let nextPrayer = null;

            prayers.forEach(p => {
                const el = document.getElementById(p.id);
                if (el) {
                    el.classList.remove('bg-secondary-container', 'text-on-secondary-container', 'shadow-xs', 'bg-amber-400', 'text-on-surface', 'shadow-glow');
                    el.classList.add('text-on-primary-container/90');
                    const label = el.querySelector('.prayer-label');
                    if (label) {
                        label.classList.remove('text-on-secondary-container');
                        label.classList.add('text-on-primary-container/75');
                    }
                    const textP = el.querySelector('.font-extrabold');
                    if (textP) {
                        textP.classList.remove('text-on-secondary-container', 'text-on-surface', 'text-white');
                        textP.classList.add('text-on-primary-container');
                    }
                }
            });

            for (let i = 0; i < prayers.length; i++) {
                const p = prayers[i];
                if (!prayerTimes[p.name]) continue;

                const [pH, pM] = prayerTimes[p.name].split(':');
                const pTime = parseInt(pH) * 60 + parseInt(pM);

                if (pTime > currentTime) {
                    nextPrayer = { ...p, time: pTime, timeStr: prayerTimes[p.name] };
                    break;
                }
            }

            if (!nextPrayer) {
                const p = prayers[0];
                const [pH, pM] = prayerTimes[p.name].split(':');
                nextPrayer = { ...p, time: (parseInt(pH) + 24) * 60 + parseInt(pM), timeStr: prayerTimes[p.name] };
            }

            if (nextPrayer) {
                document.getElementById('nextPrayerName').innerText = `Waktu Sholat ${nextPrayer.label}`;
                document.getElementById('nextPrayerTime').innerText = nextPrayer.timeStr;

                const activeCard = document.getElementById(nextPrayer.id);
                if (activeCard) {
                    activeCard.classList.remove('text-on-primary-container/90');
                    activeCard.classList.add('bg-secondary-container', 'text-on-secondary-container', 'shadow-xs');
                    const label = activeCard.querySelector('.prayer-label');
                    if (label) {
                        label.classList.remove('text-on-primary-container/75', 'text-primary-fixed/80');
                        label.classList.add('text-on-secondary-container');
                    }
                    const textP = activeCard.querySelector('.font-extrabold');
                    if (textP) {
                        textP.classList.remove('text-on-primary-container', 'text-white');
                        textP.classList.add('text-on-secondary-container');
                    }
                }

                // Iqamah Time (+10 mins)
                let iqamahMinutes = nextPrayer.time + 10;
                document.getElementById('iqamahTime').innerText = `Iqamah: ${formatTime(iqamahMinutes)}`;

                let diffMins = nextPrayer.time - currentTime;
                if (diffMins < 0) diffMins += 24 * 60;

                const h = Math.floor(diffMins / 60);
                const m = diffMins % 60;
                document.getElementById('timeRemaining').innerText = `- ${h}j ${m}m lagi`;
            }
        }

        function fetchPrayerTimes(lat, lng) {
            const date = new Date();
            const timestamp = Math.floor(date.getTime() / 1000);

            fetch(`https://api.aladhan.com/v1/timings/${timestamp}?latitude=${lat}&longitude=${lng}&method=11`)
                .then(res => res.json())
                .then(data => {
                    if (data.code === 200) {
                        prayerTimes = data.data.timings;

                        // Format Hijri Date with Standard Indonesian Month Names
                        const hijri = data.data.date.hijri;
                        const mNum = parseInt(hijri.month.number);
                        const hijriMonthIndo = hijriMonthsIndo[mNum] || hijri.month.en;
                        document.getElementById('hijriDate').innerText = `${hijri.day} ${hijriMonthIndo} ${hijri.year} H`;

                        document.querySelector('#prayer-fajr .font-extrabold').innerText = prayerTimes.Fajr;
                        document.querySelector('#prayer-dhuhr .font-extrabold').innerText = prayerTimes.Dhuhr;
                        document.querySelector('#prayer-asr .font-extrabold').innerText = prayerTimes.Asr;
                        document.querySelector('#prayer-maghrib .font-extrabold').innerText = prayerTimes.Maghrib;
                        document.querySelector('#prayer-isha .font-extrabold').innerText = prayerTimes.Isha;

                        updateCountdown();
                        if (window.countdownInterval) clearInterval(window.countdownInterval);
                        window.countdownInterval = setInterval(updateCountdown, 60000);
                    }
                })
                .catch(err => console.error("Error fetching prayer times:", err));
        }

        function detectLocation() {
            const savedKey = localStorage.getItem('dkm_location_key');
            const savedLat = localStorage.getItem('dkm_lat');
            const savedLng = localStorage.getItem('dkm_lng');

            if (savedKey && savedKey !== 'auto' && savedLat && savedLng) {
                fetchPrayerTimes(parseFloat(savedLat), parseFloat(savedLng));
                return;
            }

            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        fetchPrayerTimes(lat, lng);
                    },
                    (error) => {
                        // Fallback to Bandung
                        const defaultCity = citiesList.find(c => c.key === 'bandung');
                        fetchPrayerTimes(defaultCity.lat, defaultCity.lng);
                    }
                );
            } else {
                const defaultCity = citiesList.find(c => c.key === 'bandung');
                fetchPrayerTimes(defaultCity.lat, defaultCity.lng);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            updateNotifIcon();

            // Format Masehi Date in Indonesian
            const now = new Date();
            const dayName = daysIndo[now.getDay()];
            const dateNum = now.getDate();
            const monthName = masehiMonthsIndo[now.getMonth()];
            const yearNum = now.getFullYear();
            document.getElementById('currentDate').innerText = `${dayName}, ${dateNum} ${monthName} ${yearNum}`;

            detectLocation();
        });
    </script>
@endpush