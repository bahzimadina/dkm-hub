{{--
    GERBANG MARBOT / POSKO (D2, 2026-09-29)
    Dashboard Operasional Pelayanan Marbot
    Material Design 3 (Google) + Anti-Slop Mode
--}}
@extends('layouts.panel')

@section('title', 'Posko Marbot: DKM Hub')
@section('page-title', 'Posko Marbot')

@section('content')
<div class="space-y-6 sm:space-y-8">

        {{-- 1. Hero Greeting Banner (Kanonik Sistem DKM-HUB & Anti-Slop) --}}
    <div class="bg-primary p-6 sm:p-7 rounded-3xl text-on-primary relative overflow-hidden shadow-xs border border-outline-variant/20 mb-8">
        {{-- Watermark Ikon Masjid --}}
        <div class="absolute -right-6 -bottom-6 opacity-10 pointer-events-none select-none" aria-hidden="true">
            <span class="material-symbols-outlined text-[160px]">mosque</span>
        </div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-5">
            <div class="space-y-2">

                {{-- Sapaan Utama --}}
                <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold font-serif text-on-primary tracking-tight">
                    Assalamu'alaikum{{ auth()->user()?->nama ? ', ' . auth()->user()->nama : '' }}
                </h1>

                {{-- Deskripsi Ringkas --}}
                <p class="text-xs sm:text-sm text-on-primary/80 max-w-xl leading-relaxed">
                    Pusat layanan operasional marbot di {{ $namaMasjid ?: 'masjid' }}. Setiap pencatatan infak jumat, zakat, kurban, dan kas langsung terhubung ke sistem kas digital masjid.
                </p>

                {{-- Baris Informasi Waktu, Shalat, & Status --}}
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-xs text-on-primary/80 font-sans pt-1">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[15px] text-secondary-container" aria-hidden="true">calendar_today</span>
                        <span>{{ ($ringkasan['waktu_sekarang'] ?? now())->translatedFormat('l, d F Y') }}</span>
                    </span>
                    <span class="text-white/40 font-bold" aria-hidden="true">&bull;</span>
                    <span class="inline-flex items-center gap-1.5 font-medium text-emerald-200">
                        <span class="material-symbols-outlined text-[15px] text-emerald-300" aria-hidden="true">schedule</span>
                        <span>
                            @if (!empty($ringkasan['jadwal_sholat_berikutnya']))
                                Menuju {{ $ringkasan['jadwal_sholat_berikutnya']['nama'] }} · {{ $ringkasan['jadwal_sholat_berikutnya']['jam'] }} WIB
                            @else
                                {{ ($ringkasan['waktu_sekarang'] ?? now())->format('H:i') }} WIB
                            @endif
                        </span>
                    </span>
                    <span class="text-white/40 font-bold" aria-hidden="true">&bull;</span>
                    <span class="inline-flex items-center gap-1.5 font-medium text-emerald-300">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse" aria-hidden="true"></span>
                        <span>Posko Aktif</span>
                    </span>
                </div>
            </div>

            {{-- Tombol Aksi Cepat Standar Sistem (Anti-Slop, Sasaran Sentuh >= 44px) --}}
            <div class="flex flex-wrap items-center gap-2.5 shrink-0 pt-2 md:pt-0">
                <a href="{{ route('infak.index') }}"
                   class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-full text-xs sm:text-sm font-semibold tracking-wide transition-all border border-white/30 text-white hover:bg-white/10 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-white">
                    <span class="material-symbols-outlined text-[18px] text-current leading-none shrink-0" aria-hidden="true">volunteer_activism</span>
                    <span>Catat Infak</span>
                </a>
                <a href="{{ route('marbot.kas.index') }}"
                   class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-full text-xs sm:text-sm font-bold tracking-wide transition-all bg-secondary-container text-on-secondary-container hover:bg-secondary-container/90 active:scale-[0.98] shadow-xs focus-visible:outline-2 focus-visible:outline-secondary-container">
                    <span class="material-symbols-outlined text-[18px] text-current leading-none shrink-0" aria-hidden="true">payments</span>
                    <span>Kas Tunai</span>
                </a>
            </div>
        </div>
    </div>

    {{-- 2. Ringkasan Telemetri Operasional (4 Kartu Metrik MD3) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
        {{-- Metrik 1: Kas Tunai Posko --}}
        <div class="bg-surface-container-lowest border border-outline-variant/60 rounded-2xl p-4 sm:p-5 flex flex-col justify-between shadow-xs hover:border-primary/40 transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Kas Tunai Fisik</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-800 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">payments</span>
                </div>
            </div>
            <div>
                <div class="text-lg sm:text-xl font-bold font-sans text-on-surface truncate">
                    {{ $ringkasan['saldo_tunai_formatted'] ?? 'Rp0' }}
                </div>
                <div class="text-xs text-on-surface-variant mt-1 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[13px] text-emerald-700" aria-hidden="true">account_balance_wallet</span>
                    <span>Saldo dompet marbot</span>
                </div>
            </div>
        </div>

        {{-- Metrik 2: Rekap Infak Terakhir --}}
        <div class="bg-surface-container-lowest border border-outline-variant/60 rounded-2xl p-4 sm:p-5 flex flex-col justify-between shadow-xs hover:border-primary/40 transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Infak Terakhir</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-800 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">volunteer_activism</span>
                </div>
            </div>
            <div>
                <div class="text-lg sm:text-xl font-bold font-sans text-on-surface truncate">
                    {{ $ringkasan['infak_terakhir_nominal_formatted'] ?? 'Rp0' }}
                </div>
                <div class="text-xs text-on-surface-variant mt-1 flex items-center gap-1 truncate">
                    <span class="material-symbols-outlined text-[13px] text-amber-700" aria-hidden="true">event</span>
                    <span>{{ $ringkasan['infak_terakhir_tanggal_formatted'] ? 'Per ' . $ringkasan['infak_terakhir_tanggal_formatted'] : 'Kotak Jumatan' }}</span>
                </div>
            </div>
        </div>

        {{-- Metrik 3: ZIS Terdata --}}
        <div class="bg-surface-container-lowest border border-outline-variant/60 rounded-2xl p-4 sm:p-5 flex flex-col justify-between shadow-xs hover:border-primary/40 transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Setoran ZIS</span>
                <div class="w-8 h-8 rounded-lg bg-teal-50 text-teal-800 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">inventory_2</span>
                </div>
            </div>
            <div>
                <div class="text-lg sm:text-xl font-bold font-sans text-on-surface">
                    {{ $ringkasan['zakat_count'] ?? 0 }} <span class="text-xs font-normal text-on-surface-variant">Transaksi</span>
                </div>
                <div class="text-xs text-on-surface-variant mt-1 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[13px] text-teal-700" aria-hidden="true">people</span>
                    <span>Muzakki & donatur</span>
                </div>
            </div>
        </div>

        {{-- Metrik 4: Mustahik & Kupon --}}
        <div class="bg-surface-container-lowest border border-outline-variant/60 rounded-2xl p-4 sm:p-5 flex flex-col justify-between shadow-xs hover:border-primary/40 transition-all">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Penerima Hak</span>
                <div class="w-8 h-8 rounded-lg bg-tertiary-container/50 text-tertiary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">groups</span>
                </div>
            </div>
            <div>
                <div class="text-lg sm:text-xl font-bold font-sans text-on-surface">
                    {{ $ringkasan['mustahik_count'] ?? 0 }} <span class="text-xs font-normal text-on-surface-variant">Mustahik</span>
                </div>
                <div class="text-xs text-on-surface-variant mt-1 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[13px] text-tertiary" aria-hidden="true">badge</span>
                    <span>Surat pengambilan</span>
                </div>
            </div>
        </div>
    </div>

    {{-- 3. Lima Tugas Utama Posko (5 Tombol / Kartu Utama) --}}
    <div>
        <div class="flex items-center justify-between mb-4 sm:mb-5">
            <div>
                <h2 class="text-xl sm:text-2xl font-bold font-serif text-on-surface">Tugas Utama Posko</h2>
                <p class="text-xs sm:text-sm text-on-surface-variant mt-0.5">Pilih pencatatan yang ingin dikerjakan. Formulir didesain cepat dan ramah sentuhan.</p>
            </div>
            <span class="hidden sm:inline-flex items-center gap-1 text-xs font-semibold text-primary bg-primary/10 px-3 py-1 rounded-full">
                <span class="material-symbols-outlined text-[14px]">touch_app</span>
                <span>5 Menu Siap Kerja</span>
            </span>
        </div>

        @if (isset($tugas) && count($tugas) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
                @foreach ($tugas as $index => $t)
                    <div class="bg-surface-container-lowest border border-outline-variant/60 rounded-2xl p-5 sm:p-6 flex flex-col justify-between hover:border-primary/50 transition-all duration-200 group shadow-xs hover:shadow-md relative overflow-hidden {{ $loop->last && ($loop->count % 3 !== 0) ? 'sm:col-span-2 lg:col-span-1' : '' }}">
                        {{-- Top Akses / Header Kartu --}}
                        <div class="space-y-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 transition-transform duration-200 group-hover:scale-105"
                                     style="background-color: {{ $t['aksen'] ?? '#003626' }}15; color: {{ $t['aksen'] ?? '#003626' }};">
                                    <span class="material-symbols-outlined text-[28px]" aria-hidden="true">{{ $t['ikon'] }}</span>
                                </div>
                                @if (isset($t['badge']) && $t['badge'])
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-surface-container text-on-surface-variant border border-outline-variant/50 shrink-0">
                                        {{ $t['badge'] }}
                                    </span>
                                @endif
                            </div>

                            <div>
                                <h3 class="font-bold text-on-surface text-lg sm:text-xl font-serif leading-snug group-hover:text-primary transition-colors">
                                    {{ $t['judul'] }}
                                </h3>
                                <p class="text-xs sm:text-sm text-on-surface-variant mt-1.5 leading-relaxed">
                                    {{ $t['keterangan'] }}
                                </p>
                            </div>

                            {{-- Snapshot Info Operasional --}}
                            @if (!empty($t['meta']))
                                <div class="p-3 rounded-xl bg-surface-container-low border border-outline-variant/40 flex items-center justify-between text-xs">
                                    <span class="text-on-surface-variant font-medium">{{ $t['meta_label'] ?? 'Status' }}</span>
                                    <span class="font-bold text-on-surface font-sans">{{ $t['meta'] }}</span>
                                </div>
                            @endif
                        </div>

                        {{-- Tombol Aksi Material 3 (Touch target >= 44px) --}}
                        <div class="mt-6 pt-2">
                            <a href="{{ $t['url'] }}"
                               class="inline-flex items-center justify-between w-full min-h-[46px] px-5 py-2.5 rounded-full font-semibold text-sm bg-primary text-on-primary hover:bg-primary-container active:scale-[0.98] transition-all duration-200 shadow-xs group/btn">
                                <span>{{ $t['cta'] ?? 'Mulai Tugas' }}</span>
                                <span class="material-symbols-outlined text-[18px] transition-transform duration-200 group-hover/btn:translate-x-1" aria-hidden="true">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <x-m3.keadaan-kosong judul="Belum Ada Data Tugas" penjelasan="Daftar tugas utama untuk posko belum tersedia saat ini." ikon="inbox" />
        @endif
    </div>

    {{-- 4. Pekerjaan Pendukung (Layanan Tambahan) --}}
    <div class="pt-2">
        <div class="flex items-center gap-2 mb-4">
            <span class="material-symbols-outlined text-primary text-[22px]" aria-hidden="true">more_horiz</span>
            <h2 class="text-lg sm:text-xl font-bold font-serif text-on-surface">Pekerjaan Pendukung &amp; Layanan Tambahan</h2>
        </div>

        @if (isset($lainnya) && count($lainnya) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
                @foreach ($lainnya as $l)
                    <a href="{{ $l['url'] }}"
                       class="flex items-center justify-between p-4 rounded-2xl border border-outline-variant/60 bg-surface-container-lowest hover:bg-surface-container-low hover:border-primary/50 transition-all duration-200 min-h-[64px] group shadow-xs">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-surface-container text-primary group-hover:bg-primary group-hover:text-on-primary flex items-center justify-center shrink-0 transition-colors duration-200">
                                @if (($l['ikon'] ?? '') === 'sapi')
                                    <x-m3.ikon-sapi class="w-5 h-5 fill-current" />
                                @else
                                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ $l['ikon'] }}</span>
                                @endif
                            </div>
                            <div class="min-w-0">
                                <span class="text-sm font-semibold text-on-surface group-hover:text-primary transition-colors block truncate">
                                    {{ $l['judul'] }}
                                </span>
                                @if (isset($l['keterangan']) && $l['keterangan'])
                                    <span class="text-xs text-on-surface-variant block truncate mt-0.5">
                                        {{ $l['keterangan'] }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-on-surface-variant text-[20px] shrink-0 ml-2 group-hover:text-primary group-hover:translate-x-0.5 transition-all" aria-hidden="true">chevron_right</span>
                    </a>
                @endforeach
            </div>
        @else
            <x-m3.keadaan-kosong judul="Belum Ada Data" penjelasan="Belum ada pekerjaan pendukung yang dicatat." ikon="inbox" />
        @endif
    </div>

</div>
@endsection
