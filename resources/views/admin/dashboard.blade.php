@extends('layouts.panel')

@section('title', 'Admin Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Ringkasan operasional dan aktivitas masjid')

@section('content')

{{-- ======================================================
     HERO GREETING BANNER
====================================================== --}}
<div class="bg-primary mb-6 p-6 sm:p-7 rounded-3xl text-on-primary relative overflow-hidden shadow-xs border border-outline-variant/20">
    <div class="absolute -right-6 -bottom-6 opacity-10 pointer-events-none select-none">
        <span class="material-symbols-outlined text-[160px]">mosque</span>
    </div>
    <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
        <div class="space-y-1.5">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-xs border border-white/15 text-secondary-container text-xs font-semibold mb-1">
                <span class="material-symbols-outlined text-[15px] leading-none">stars</span>
                <span class="text-[11px] font-bold text-on-primary/90 uppercase tracking-widest font-sans">Bismillahirrahmanirrahim</span>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold font-serif text-on-primary tracking-tight">
                Selamat Datang, {{ auth()->user()->nama ?? 'Pengurus' }}
            </h2>
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-on-primary/80 font-sans">
                <span class="inline-flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[15px] text-secondary-container">calendar_today</span>
                    <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                </span>
                <span class="text-white/40 font-bold">&bull;</span>
                <span class="inline-flex items-center gap-1.5 font-medium text-emerald-300">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>Sistem berjalan normal</span>
                </span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a href="{{ url('admin/jumatan') }}"
               class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-full text-xs sm:text-sm font-semibold tracking-wide transition-all border border-white/30 text-white hover:bg-white/10 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-white">
                <span class="material-symbols-outlined text-[18px] text-current leading-none shrink-0">calendar_month</span>
                <span>Jadwal Jumat</span>
            </a>
            <a href="{{ url('admin/kas') }}"
               class="inline-flex items-center justify-center gap-2 min-h-[44px] px-5 py-2.5 rounded-full text-xs sm:text-sm font-bold tracking-wide transition-all bg-secondary-container text-on-secondary-container hover:bg-secondary-container/90 active:scale-[0.98] shadow-xs focus-visible:outline-2 focus-visible:outline-secondary-container">
                <span class="material-symbols-outlined text-[18px] text-current leading-none shrink-0">add</span>
                <span>Input Kas</span>
            </a>
        </div>
    </div>
</div>

{{-- ======================================================
     STAT CARDS
====================================================== --}}
<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-4 mb-6">

    <!-- Total Pengguna -->
    <div class="flex flex-col justify-between rounded-2xl border border-outline-variant/60 bg-surface-container-low p-5 shadow-xs hover:border-outline hover:shadow-sm transition-all duration-200">
        <div>
            <div class="flex items-start justify-between gap-2 mb-3">
                <div class="w-10 h-10 rounded-xl bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">group</span>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold tracking-wide bg-success-container text-on-success-container border border-success/20">
                    +{{ $penggunaBaruBulanIni }} bln ini
                </span>
            </div>
            @if($totalPengguna > 0)
                <p class="text-2xl font-bold text-on-surface">{{ $totalPengguna }}</p>
                <p class="text-xs text-on-surface-variant font-medium mt-1">Total Pengguna per {{ now()->translatedFormat('d M Y') }}</p>
            @else
                <x-m3.keadaan-kosong ikon="group_off" judul="Belum ada data" penjelasan="Belum ada pengguna" />
            @endif
        </div>
        @if($totalPengguna > 0)
            <div class="flex items-center gap-1.5 mt-3 pt-3 border-t border-outline-variant/40">
                <span class="w-2 h-2 rounded-full bg-success"></span>
                <span class="text-xs text-on-surface-variant">{{ $penggunaAktif }} aktif, {{ $penggunaNonaktif }} nonaktif</span>
            </div>
        @endif
    </div>

    <!-- Kas Masuk Bulan Ini -->
    <div class="flex flex-col justify-between rounded-2xl border border-outline-variant/60 bg-surface-container-low p-5 shadow-xs hover:border-outline hover:shadow-sm transition-all duration-200">
        <div>
            <div class="flex items-start justify-between gap-2 mb-3">
                <div class="w-10 h-10 rounded-xl bg-success-container text-on-success-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">trending_up</span>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold tracking-wide bg-success-container text-on-success-container border border-success/20">
                    Bulan Ini
                </span>
            </div>
            @if($kasBulanIni > 0)
                <p class="text-2xl font-bold text-on-surface">Rp {{ number_format($kasBulanIni, 0, ',', '.') }}</p>
                <p class="text-xs text-on-surface-variant font-medium mt-1">Kas Masuk per {{ now()->translatedFormat('F Y') }}</p>
            @else
                <x-m3.keadaan-kosong ikon="account_balance_wallet" judul="Belum ada data" penjelasan="Kas kosong" />
            @endif
        </div>
        @if($kasBulanIni > 0)
            <div class="flex items-center gap-1.5 mt-3 pt-3 border-t border-outline-variant/40">
                @if($persentaseKas >= 0)
                    <span class="material-symbols-outlined text-[14px] text-success">arrow_upward</span>
                    <span class="text-xs text-success font-semibold">+{{ number_format($persentaseKas, 1) }}% vs bln lalu</span>
                @else
                    <span class="material-symbols-outlined text-[14px] text-error">arrow_downward</span>
                    <span class="text-xs text-error font-semibold">{{ number_format($persentaseKas, 1) }}% vs bln lalu</span>
                @endif
            </div>
        @endif
    </div>

    <!-- Pengeluaran Kas Bulan Ini -->
    <div class="flex flex-col justify-between rounded-2xl border border-outline-variant/60 bg-surface-container-low p-5 shadow-xs hover:border-outline hover:shadow-sm transition-all duration-200">
        <div>
            <div class="flex items-start justify-between gap-2 mb-3">
                <div class="w-10 h-10 rounded-xl bg-error-container text-on-error-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">trending_down</span>
                </div>
                @php
                    $isHighExpense = $persentasePengeluaranDariPemasukan > 80;
                @endphp
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold tracking-wide {{ $isHighExpense ? 'bg-error-container text-on-error-container border border-error/20' : 'bg-tertiary-container text-on-tertiary-container border border-tertiary/20' }}">
                    {{ number_format($persentasePengeluaranDariPemasukan, 1) }}% dr pemasukan
                </span>
            </div>
            @if($pengeluaranBulanIni > 0)
                <p class="text-2xl font-bold text-on-surface">Rp {{ number_format($pengeluaranBulanIni, 0, ',', '.') }}</p>
                <p class="text-xs text-on-surface-variant font-medium mt-1">Pengeluaran per {{ now()->translatedFormat('F Y') }}</p>
            @else
                <x-m3.keadaan-kosong ikon="receipt_long" judul="Belum ada data" penjelasan="Tidak ada pengeluaran" />
            @endif
        </div>
        @if($pengeluaranBulanIni > 0)
            <div class="flex items-center gap-1.5 mt-3 pt-3 border-t border-outline-variant/40">
                @if($persentasePengeluaran >= 0)
                    <span class="material-symbols-outlined text-[14px] text-error">arrow_upward</span>
                    <span class="text-xs text-error font-semibold">+{{ number_format($persentasePengeluaran, 1) }}% vs bln lalu</span>
                @else
                    <span class="material-symbols-outlined text-[14px] text-success">arrow_downward</span>
                    <span class="text-xs text-success font-semibold">{{ number_format($persentasePengeluaran, 1) }}% vs bln lalu</span>
                @endif
            </div>
        @endif
    </div>

    <!-- Pendaftaran Zakat -->
    <div class="flex flex-col justify-between rounded-2xl border border-outline-variant/60 bg-surface-container-low p-5 shadow-xs hover:border-outline hover:shadow-sm transition-all duration-200">
        <div>
            <div class="flex items-start justify-between gap-2 mb-3">
                <div class="w-10 h-10 rounded-xl bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">volunteer_activism</span>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold tracking-wide {{ $zakatPending > 0 ? 'bg-secondary-container text-on-secondary-container border border-secondary/20' : 'bg-success-container text-on-success-container border border-success/20' }}">
                    {{ $zakatPending > 0 ? "Pending $zakatPending" : 'Terverifikasi' }}
                </span>
            </div>
            @if($totalZakat > 0)
                <p class="text-2xl font-bold text-on-surface">{{ $totalZakat }}</p>
                <p class="text-xs text-on-surface-variant font-medium mt-1">Zakat per {{ now()->translatedFormat('d M Y') }}</p>
            @else
                <x-m3.keadaan-kosong ikon="volunteer_activism" judul="Belum ada data" penjelasan="Pendaftaran kosong" />
            @endif
        </div>
        @if($totalZakat > 0)
            <div class="flex items-center gap-1.5 mt-3 pt-3 border-t border-outline-variant/40">
                <span class="w-2 h-2 rounded-full {{ $zakatPending > 0 ? 'bg-warning' : 'bg-success' }}"></span>
                <span class="text-xs text-on-surface-variant">{{ $zakatPending }} menunggu verifikasi</span>
            </div>
        @endif
    </div>

    <!-- Status WhatsApp Gateway -->
    <div class="flex flex-col justify-between rounded-2xl border border-outline-variant/60 bg-surface-container-low p-5 shadow-xs hover:border-outline hover:shadow-sm transition-all duration-200">
        <div>
            <div class="flex items-start justify-between gap-2 mb-3">
                <div class="w-10 h-10 rounded-xl bg-success-container text-on-success-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">chat</span>
                </div>
                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-[11px] font-semibold tracking-wide bg-success-container text-on-success-container border border-success/20">
                    Online
                </span>
            </div>
            <p class="text-2xl font-bold text-on-surface">Aktif</p>
            <p class="text-xs text-on-surface-variant font-medium mt-1">WhatsApp Gateway</p>
        </div>
        <div class="flex items-center gap-1.5 mt-3 pt-3 border-t border-outline-variant/40">
            <span class="material-symbols-outlined text-[14px] text-success">check_circle</span>
            <span class="text-xs text-success font-medium">Terkoneksi &bull; Baileys</span>
        </div>
    </div>

</div>

{{-- ======================================================
     MAIN GRID: Chart + Quick Stats
====================================================== --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">

    {{-- KAS CHART (2/3 width) --}}
    <div class="lg:col-span-2">
        <div class="flex flex-col h-full rounded-2xl border border-outline-variant/60 bg-surface-container-lowest overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-outline-variant/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-on-surface text-sm sm:text-base font-serif">Arus Kas Masjid</h3>
                    <p class="text-xs text-on-surface-variant mt-0.5">Pemasukan vs Pengeluaran</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="relative">
                        <select id="kasChartFilter" class="text-xs font-semibold border border-outline-variant rounded-full pl-3.5 pr-8 py-2 bg-surface hover:bg-surface-container-low text-on-surface focus:outline-none focus:ring-2 focus:ring-primary/40 transition-all cursor-pointer shadow-xs appearance-none">
                            <option value="bulanan" selected>6 Bulan Terakhir</option>
                            <option value="mingguan">4 Minggu Terakhir</option>
                            <option value="harian">7 Hari Terakhir</option>
                        </select>
                        <span class="material-symbols-outlined text-on-surface-variant text-[18px] pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2">expand_more</span>
                    </div>
                    <a href="{{ url('admin/kas') }}" class="inline-flex items-center gap-1 text-xs text-primary font-bold px-3 py-2 rounded-full hover:bg-surface-container transition-colors">
                        <span>Lihat Semua</span>
                        <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                    </a>
                </div>
            </div>
            <!-- Google Material 3 Linear Progress Bar (Indikator animasi transisi) -->
            <div class="h-0.5 w-full bg-transparent overflow-hidden relative">
                <div id="chartLoadingBar" class="h-full bg-primary transition-all duration-300 w-0 opacity-0"></div>
            </div>
            <div class="p-5 flex-1 w-full relative" style="min-height: 280px;">
                <canvas id="kasChart" class="w-full h-full transition-opacity duration-300"></canvas>
            </div>
        </div>
    </div>

    {{-- QUICK STATS (1/3 width) --}}
    <div class="space-y-4">

        <!-- Jumatan Minggu Ini -->
        <div class="rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3.5">
                <h3 class="text-sm font-bold text-on-surface font-serif">Jumatan Minggu Ini</h3>
                <a href="{{ url('admin/jumatan') }}" class="inline-flex items-center gap-1 text-xs text-primary font-bold px-2.5 py-1 rounded-full hover:bg-surface-container transition-colors">
                    <span>Detail</span>
                    <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                </a>
            </div>
            <div class="space-y-2.5">
                <div class="flex items-center justify-between text-sm py-1 border-b border-outline-variant/30">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[16px] text-on-surface-variant">person</span>
                        <span class="text-xs text-on-surface-variant">Petugas</span>
                    </div>
                    <span class="font-semibold text-on-surface text-xs">{{ $khatibMingguIni ? $khatibMingguIni->nama_petugas : 'Belum ditentukan' }}</span>
                </div>
                <div class="flex items-center justify-between text-sm py-1 border-b border-outline-variant/30">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[16px] text-on-surface-variant">account_balance_wallet</span>
                        <span class="text-xs text-on-surface-variant">Infak</span>
                    </div>
                    <span class="font-semibold text-success text-xs">Belum dihitung</span>
                </div>
                <div class="flex items-center justify-between text-sm py-1">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[16px] text-on-surface-variant">today</span>
                        <span class="text-xs text-on-surface-variant">Tanggal</span>
                    </div>
                    <span class="font-semibold text-on-surface text-xs">{{ \Carbon\Carbon::parse($nextFriday)->translatedFormat('d M Y') }}</span>
                </div>
            </div>
        </div>

        <!-- WA Gateway Status -->
        <div class="rounded-2xl border border-outline-variant/60 bg-surface-container-lowest p-5 shadow-xs">
            <div class="flex items-center justify-between mb-3.5">
                <h3 class="text-sm font-bold text-on-surface font-serif">Status Integrasi</h3>
                <a href="{{ url('admin/integrasi/status') }}" class="inline-flex items-center gap-1 text-xs text-primary font-bold px-2.5 py-1 rounded-full hover:bg-surface-container transition-colors">
                    <span>Detail</span>
                    <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                </a>
            </div>
            <div class="space-y-2.5">
                <div class="flex items-center justify-between py-1 border-b border-outline-variant/30">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-success"></span>
                        <span class="text-xs text-on-surface-variant font-medium">WhatsApp Gateway</span>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-success-container text-on-success-container border border-success/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                        <span>Online</span>
                    </span>
                </div>
                <div class="flex items-center justify-between py-1 border-b border-outline-variant/30">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-success"></span>
                        <span class="text-xs text-on-surface-variant font-medium">OCR Verifikasi</span>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-success-container text-on-success-container border border-success/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                        <span>Aktif</span>
                    </span>
                </div>
                <div class="flex items-center justify-between py-1 border-b border-outline-variant/30">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-success"></span>
                        <span class="text-xs text-on-surface-variant font-medium">AI Agent Hermes</span>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-success-container text-on-success-container border border-success/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                        <span>Ready</span>
                    </span>
                </div>
                <div class="flex items-center justify-between py-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-warning"></span>
                        <span class="text-xs text-on-surface-variant font-medium">Queue Worker</span>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-secondary-container text-on-secondary-container border border-secondary/20">
                        <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                        <span>3 antrean</span>
                    </span>
                </div>
            </div>
        </div>

    </div>
</div>

{{-- ======================================================
     BOTTOM GRID: Recent Activity + Quick Actions
====================================================== --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-stretch">

    {{-- AKTIVITAS TERBARU --}}
    <div class="lg:col-span-2 flex flex-col h-full">
        <div class="flex flex-col h-full rounded-2xl border border-outline-variant/60 bg-surface-container-lowest overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-outline-variant/60 flex items-center justify-between">
                <div>
                    <h3 class="font-bold text-on-surface text-sm sm:text-base font-serif">Aktivitas Terbaru</h3>
                    <p class="text-xs text-on-surface-variant mt-0.5">Log aksi sistem dalam 24 jam terakhir</p>
                </div>
                <a href="{{ url('admin/dashboard/aktivitas') }}" class="inline-flex items-center gap-1 text-xs text-primary font-bold px-3 py-1.5 rounded-full hover:bg-surface-container transition-colors">
                    <span>Lihat Semua</span>
                    <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                </a>
            </div>
            <div class="divide-y divide-outline-variant/30 flex-1">
                @forelse($recentActivities as $act)
                <div class="flex items-center gap-3.5 px-5 py-4 min-h-[64px] hover:bg-surface-container-low transition-colors duration-150">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 bg-secondary-container text-on-secondary-container">
                        <span class="material-symbols-outlined text-[20px]">{{ $act['icon'] }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-on-surface truncate leading-snug">{{ $act['title'] }}</p>
                        <p class="text-xs text-on-surface-variant truncate mt-0.5 leading-normal">{{ $act['desc'] }}</p>
                    </div>
                    <span class="text-xs text-on-surface-variant shrink-0 font-medium">{{ $act['time'] }}</span>
                </div>
                @empty
                <div class="px-5 py-8">
                    <x-m3.keadaan-kosong ikon="history" judul="Belum ada aktivitas" penjelasan="Sistem belum mencatat aktivitas dalam 24 jam terakhir." />
                </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- QUICK ACTIONS --}}
    <div class="flex flex-col h-full">
        <div class="flex flex-col h-full rounded-2xl border border-outline-variant/60 bg-surface-container-lowest overflow-hidden shadow-xs">
            <div class="px-5 py-4 border-b border-outline-variant/60">
                <h3 class="font-bold text-on-surface text-sm sm:text-base font-serif">Aksi Cepat</h3>
                <p class="text-xs text-on-surface-variant mt-0.5">Navigasi ke halaman utama</p>
            </div>
            <div class="p-4 grid grid-cols-2 gap-3 flex-1 content-start">
                @php
                    $quickActions = [
                        ['icon' => 'person_add', 'label' => 'Tambah Pengguna', 'url' => 'admin/pengguna/create'],
                        ['icon' => 'volunteer_activism', 'label' => 'Input Zakat', 'url' => 'admin/zakat/data'],
                        ['icon' => 'add_card', 'label' => 'Input Kas', 'url' => 'admin/kas'],
                        ['icon' => 'calendar_month', 'label' => 'Jadwal Jumat', 'url' => 'admin/jumatan'],
                        ['icon' => 'sapi', 'label' => 'Manajemen Kurban', 'url' => 'admin/kurban'],
                        ['icon' => 'chat', 'label' => 'WA Gateway', 'url' => 'admin/integrasi/whatsapp'],
                        ['icon' => 'receipt_long', 'label' => 'Verifikasi Transfer', 'url' => 'admin/zakat/verifikasi'],
                        ['icon' => 'tune', 'label' => 'Pengaturan', 'url' => 'admin/pengaturan/sistem'],
                    ];
                @endphp
                @foreach($quickActions as $qa)
                <a href="{{ url($qa['url']) }}"
                   class="group flex flex-col items-center justify-center text-center p-3 rounded-2xl border border-outline-variant/50 bg-surface-container-low hover:bg-surface-container-high hover:border-outline-variant transition-all duration-200 min-h-[96px] gap-2.5 focus-visible:outline-2 focus-visible:outline-primary active:scale-[0.98] shadow-2xs">
                    <x-m3.ikon :nama="$qa['icon']" class="text-primary text-[24px] transition-transform duration-200 group-hover:scale-110" />
                    <span class="text-xs font-semibold text-on-surface leading-tight tracking-tight px-1 line-clamp-2">{{ $qa['label'] }}</span>
                </a>
                @endforeach
            </div>
        </div>
    </div>

</div>

@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs-4.4.0.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('kasChart');
    if (!ctx) return;
    
    let kasChart = null;
    const loadingBar = document.getElementById('chartLoadingBar');
    const filterEl = document.getElementById('kasChartFilter');

    const showLoading = () => {
        if (loadingBar) {
            loadingBar.style.width = '70%';
            loadingBar.classList.remove('opacity-0');
            loadingBar.classList.add('opacity-100');
        }
        if (ctx) {
            ctx.style.opacity = '0.65';
        }
        if (filterEl) {
            filterEl.disabled = true;
        }
    };

    const hideLoading = () => {
        if (loadingBar) {
            loadingBar.style.width = '100%';
            setTimeout(() => {
                loadingBar.classList.remove('opacity-100');
                loadingBar.classList.add('opacity-0');
                setTimeout(() => { loadingBar.style.width = '0%'; }, 300);
            }, 180);
        }
        if (ctx) {
            ctx.style.opacity = '1';
        }
        if (filterEl) {
            filterEl.disabled = false;
        }
    };

    const buildChartConfig = (labels, masuk, keluar) => {
        return {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Kas Masuk',
                        data: masuk,
                        backgroundColor: '#00a5058e',
                        hoverBackgroundColor: '#478c30ff',
                        borderRadius: { topLeft: 6, topRight: 6, bottomLeft: 0, bottomRight: 0 },
                        borderSkipped: 'bottom',
                        barPercentage: 0.65,
                        categoryPercentage: 0.75
                    },
                    {
                        label: 'Kas Keluar',
                        data: keluar,
                        backgroundColor: '#d40f0fff',
                        hoverBackgroundColor: '#b12e2eff',
                        borderRadius: { topLeft: 6, topRight: 6, bottomLeft: 0, bottomRight: 0 },
                        borderSkipped: 'bottom',
                        barPercentage: 0.65,
                        categoryPercentage: 0.75
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 650,
                    easing: 'easeOutQuart',
                },
                animations: {
                    y: {
                        type: 'number',
                        duration: 650,
                        easing: 'easeOutQuart',
                        delay: function(context) {
                            if (context.type !== 'data' || context.mode !== 'default') {
                                return 0;
                            }
                            return context.dataIndex * 30;
                        }
                    },
                    x: {
                        type: 'number',
                        duration: 450,
                        easing: 'easeOutQuart',
                    }
                },
                transitions: {
                    active: {
                        animation: {
                            duration: 180,
                            easing: 'easeOutQuart'
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index',
                },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 16,
                            color: '#1C1C18',
                            font: { family: 'Plus Jakarta Sans', size: 12, weight: '600' }
                        },
                        onHover: function(event) {
                            event.native.target.style.cursor = 'pointer';
                        },
                        onLeave: function(event) {
                            event.native.target.style.cursor = 'default';
                        }
                    },
                    tooltip: {
                        enabled: true,
                        backgroundColor: '#1C1C18',
                        titleColor: '#FFFFFF',
                        bodyColor: '#E5E2DB',
                        borderColor: 'rgba(255, 255, 255, 0.12)',
                        borderWidth: 1,
                        cornerRadius: 12,
                        padding: { top: 10, right: 14, bottom: 10, left: 14 },
                        boxPadding: 6,
                        usePointStyle: true,
                        titleFont: { family: 'Plus Jakarta Sans', size: 12, weight: '700' },
                        bodyFont: { family: 'Plus Jakarta Sans', size: 12, weight: '500' },
                        footerFont: { family: 'Plus Jakarta Sans', size: 11, weight: '700' },
                        footerColor: '#B6EFD4',
                        footerMarginTop: 8,
                        animation: {
                            duration: 150,
                            easing: 'easeOutQuart'
                        },
                        callbacks: {
                            title: function(items) {
                                return items[0]?.label || '';
                            },
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) label += ': ';
                                if (context.parsed.y !== null) {
                                    label += new Intl.NumberFormat('id-ID', {
                                        style: 'currency',
                                        currency: 'IDR',
                                        maximumFractionDigits: 0
                                    }).format(context.parsed.y);
                                }
                                return label;
                            },
                            footer: function(tooltipItems) {
                                let masuk = 0;
                                let keluar = 0;
                                tooltipItems.forEach(function(item) {
                                    if (item.datasetIndex === 0) masuk = item.parsed.y || 0;
                                    if (item.datasetIndex === 1) keluar = item.parsed.y || 0;
                                });
                                const selisih = masuk - keluar;
                                const status = selisih >= 0 ? 'Surplus' : 'Defisit';
                                const prefix = selisih >= 0 ? '+' : '-';
                                const formatted = prefix + 'Rp ' + Math.abs(selisih).toLocaleString('id-ID');
                                return `${status}: ${formatted}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#F1EEE7',
                            drawBorder: false
                        },
                        border: {
                            display: false
                        },
                        ticks: {
                            font: { family: 'Plus Jakarta Sans', size: 11 },
                            color: '#404944',
                            padding: 8,
                            callback: function(value) {
                                if (value >= 1000000) return 'Rp ' + (value / 1000000) + ' Jt';
                                if (value >= 1000) return 'Rp ' + (value / 1000) + ' Rb';
                                return 'Rp ' + value;
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        border: {
                            display: false
                        },
                        ticks: {
                            font: { family: 'Plus Jakarta Sans', size: 11, weight: '500' },
                            color: '#404944',
                            padding: 8
                        }
                    }
                }
            }
        };
    };

    const fetchChartData = (filter) => {
        showLoading();
        fetch(`{{ url('admin/dashboard/chart-data') }}?filter=${filter}`)
            .then(res => res.json())
            .then(data => {
                hideLoading();
                if (!kasChart) {
                    kasChart = new Chart(ctx.getContext('2d'), buildChartConfig(data.labels, data.masuk, data.keluar));
                } else {
                    kasChart.data.labels = data.labels;
                    kasChart.data.datasets[0].data = data.masuk;
                    kasChart.data.datasets[1].data = data.keluar;
                    kasChart.update();
                }
            })
            .catch(err => {
                hideLoading();
                console.error('Error fetching chart data:', err);
            });
    };

    if(filterEl) {
        filterEl.addEventListener('change', (e) => {
            fetchChartData(e.target.value);
        });
        
        // Initial load
        fetchChartData(filterEl.value);
    }
});
</script>
@endpush
