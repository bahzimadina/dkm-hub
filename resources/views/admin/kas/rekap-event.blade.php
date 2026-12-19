@extends('layouts.panel')
@section('title', 'Rekap Keuangan per Event & Kategori: Admin DKM Hub')
@section('page-title', 'Rekap Keuangan Event')
@section('page-subtitle', 'Laporan keuangan berdasarkan event dan kategori transaksi')

@section('content')

{{-- Header Actions / Navigation --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <div class="flex items-center gap-2 text-xs text-on-surface-variant mb-1">
            <a href="{{ route('admin.kas.index') }}" class="hover:text-primary transition-colors flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px]">account_balance_wallet</span> Kas Transaksi
            </a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <span class="text-on-surface font-medium">Rekap Keuangan</span>
        </div>
        <h2 class="text-lg font-bold text-primary flex items-center gap-2">
            <span class="material-symbols-outlined text-[22px]">query_stats</span>
            Rekap Keuangan per Event &amp; Kategori
        </h2>
    </div>
    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ route('admin.kas.index') }}" ikon="arrow_back">
            Kembali ke Kas Transaksi
        </x-m3.tombol>
    </div>
</div>

{{-- ============================================================
     1. KARTU RINGKASAN KEUANGAN (MD3 SUMMARY CARDS)
============================================================ --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    {{-- Total Pemasukan --}}
    <div class="relative bg-surface-container-low rounded-2xl border border-outline-variant/60 p-5 overflow-hidden transition-all shadow-xs">
        <div class="relative z-10">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Total Pemasukan</span>
                <span class="w-8 h-8 rounded-full bg-success-container text-on-success-container flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">trending_up</span>
                </span>
            </div>
            <h3 class="text-2xl font-bold text-success">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</h3>
            <p class="text-xs text-on-surface-variant mt-1">Akumulasi kas masuk periode ini</p>
        </div>
    </div>

    {{-- Total Pengeluaran --}}
    <div class="relative bg-surface-container-low rounded-2xl border border-outline-variant/60 p-5 overflow-hidden transition-all shadow-xs">
        <div class="relative z-10">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Total Pengeluaran</span>
                <span class="w-8 h-8 rounded-full bg-error-container text-on-error-container flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">trending_down</span>
                </span>
            </div>
            <h3 class="text-2xl font-bold text-error">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</h3>
            <p class="text-xs text-on-surface-variant mt-1">Akumulasi kas keluar periode ini</p>
        </div>
    </div>

    {{-- Saldo Bersih --}}
    <div class="relative bg-primary text-on-primary rounded-2xl border border-primary/20 p-5 overflow-hidden shadow-xs transition-all">
        <div class="relative z-10">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-primary-fixed uppercase tracking-wider">Saldo Bersih</span>
                <span class="w-8 h-8 rounded-full bg-surface/20 text-on-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[18px]">account_balance_wallet</span>
                </span>
            </div>
            <h3 class="text-2xl font-bold">Rp {{ number_format($saldoAkhir, 0, ',', '.') }}</h3>
            <p class="text-xs text-primary-fixed/90 mt-1">Sisa kas bersih per periode terpilih</p>
        </div>
    </div>
</div>

{{-- ============================================================
     1b. LAPORAN PER EVENT (MD3 TOOLBAR & ACCOUNTING ALIGNMENT)
============================================================ --}}
<div x-data="{
    searchEvent: '',
    tabFilter: 'semua',
    matchesEvent(nama, jumlah) {
        const q = this.searchEvent.toLowerCase().trim();
        const matchSearch = !q || nama.toLowerCase().includes(q);
        const matchTab = (this.tabFilter === 'semua')
            || (this.tabFilter === 'ada' && jumlah > 0)
            || (this.tabFilter === 'tanpa' && jumlah === 0);
        return matchSearch && matchTab;
    }
}" class="bg-surface rounded-2xl border border-outline-variant/60 shadow-xs mb-6 overflow-hidden">
    {{-- Card Header & Live Toolbar --}}
    <div class="p-4 border-b border-outline-variant/60 bg-surface-container-low/70 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base sm:text-lg font-bold text-primary flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">event_note</span>
                Laporan Keuangan per Event
            </h2>
            <p class="text-xs text-on-surface-variant mt-0.5">
                <span class="font-bold text-primary">{{ $perEvent->where('jumlah_transaksi', '>', 0)->count() }}</span> dari <span class="font-semibold text-on-surface">{{ $perEvent->count() }}</span> event punya catatan transaksi
            </p>
        </div>

        {{-- Toolbar Controls --}}
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            {{-- Search Input --}}
            <div class="relative min-w-[220px]">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[18px] pointer-events-none">
                    search
                </span>
                <input type="text"
                       x-model="searchEvent"
                       placeholder="Cari nama event..."
                       class="w-full min-h-[38px] pl-9 pr-8 py-1.5 rounded-xl border border-outline-variant hover:border-outline bg-surface text-on-surface placeholder:text-on-surface-variant/60 text-xs focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all">
                <button type="button"
                        x-show="searchEvent"
                        x-cloak
                        @click="searchEvent = ''"
                        class="absolute right-2 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-on-surface p-1 rounded-full cursor-pointer"
                        aria-label="Bersihkan pencarian">
                    <span class="material-symbols-outlined text-[14px]">close</span>
                </button>
            </div>

            {{-- Filter Tabs --}}
            <div class="inline-flex p-1 rounded-xl bg-surface-container border border-outline-variant/60 shrink-0 gap-1 overflow-x-auto" role="tablist">
                <button type="button"
                        @click="tabFilter = 'semua'"
                        :class="tabFilter === 'semua' ? 'bg-surface text-primary font-bold shadow-xs' : 'text-on-surface-variant hover:text-on-surface font-medium'"
                        class="px-2.5 py-1 rounded-lg text-xs transition-all flex items-center gap-1.5 whitespace-nowrap cursor-pointer"
                        role="tab">
                    <span>Semua Event</span>
                    <span class="text-[10px] px-1.5 py-0.2 rounded-full" :class="tabFilter === 'semua' ? 'bg-primary/10 text-primary' : 'bg-surface-container-high text-on-surface-variant'">{{ $perEvent->count() }}</span>
                </button>
                <button type="button"
                        @click="tabFilter = 'ada'"
                        :class="tabFilter === 'ada' ? 'bg-surface text-success font-bold shadow-xs' : 'text-on-surface-variant hover:text-on-surface font-medium'"
                        class="px-2.5 py-1 rounded-lg text-xs transition-all flex items-center gap-1.5 whitespace-nowrap cursor-pointer"
                        role="tab">
                    <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                    <span>Ada Transaksi</span>
                    <span class="text-[10px] px-1.5 py-0.2 rounded-full" :class="tabFilter === 'ada' ? 'bg-success/15 text-success' : 'bg-surface-container-high text-on-surface-variant'">{{ $perEvent->where('jumlah_transaksi', '>', 0)->count() }}</span>
                </button>
                <button type="button"
                        @click="tabFilter = 'tanpa'"
                        :class="tabFilter === 'tanpa' ? 'bg-surface text-on-surface font-bold shadow-xs' : 'text-on-surface-variant hover:text-on-surface font-medium'"
                        class="px-2.5 py-1 rounded-lg text-xs transition-all flex items-center gap-1.5 whitespace-nowrap cursor-pointer"
                        role="tab">
                    <span class="w-1.5 h-1.5 rounded-full bg-outline"></span>
                    <span>Tanpa Transaksi</span>
                    <span class="text-[10px] px-1.5 py-0.2 rounded-full" :class="tabFilter === 'tanpa' ? 'bg-surface-container-highest text-on-surface' : 'bg-surface-container-high text-on-surface-variant'">{{ $perEvent->where('jumlah_transaksi', 0)->count() }}</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Event Accounting Table --}}
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-surface-container-low text-left text-xs font-semibold uppercase tracking-wider text-on-surface-variant border-b border-outline-variant/60">
                <tr>
                    <th scope="col" class="px-4 py-3 text-left">Event</th>
                    <th scope="col" class="px-4 py-3 text-left">Tanggal</th>
                    <th scope="col" class="px-4 py-3 text-center">Transaksi</th>
                    <th scope="col" class="px-4 py-3 text-right">Pemasukan</th>
                    <th scope="col" class="px-4 py-3 text-right">Pengeluaran</th>
                    <th scope="col" class="px-4 py-3 text-right">Saldo</th>
                    <th scope="col" class="px-4 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/40">
                @forelse($perEvent as $ev)
                    @php $saldoEv = (float) $ev->total_masuk - (float) $ev->total_keluar; @endphp
                    <tr x-show="matchesEvent('{{ addslashes($ev->nama) }}', {{ $ev->jumlah_transaksi }})"
                        class="hover:bg-surface-container-low/50 transition-colors {{ $ev->jumlah_transaksi == 0 ? 'opacity-65' : '' }}">
                        <td class="px-4 py-3 font-medium text-on-surface align-middle">
                            <div class="flex items-center gap-2.5">
                                @if($ev->gambar_url)
                                    <img src="{{ asset('storage/' . $ev->gambar_url) }}" alt="" class="h-8 w-8 rounded-lg border border-outline-variant/60 object-cover shrink-0">
                                @else
                                    <div class="h-8 w-8 rounded-lg bg-surface-container flex items-center justify-center border border-outline-variant/40 shrink-0">
                                        <span class="material-symbols-outlined text-on-surface-variant text-[16px]">event</span>
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <span class="font-bold text-sm text-on-surface block truncate" title="{{ $ev->nama }}">{{ $ev->nama }}</span>
                                    <span class="text-[11px] text-on-surface-variant uppercase tracking-wider block">{{ $ev->jenis }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-on-surface-variant text-xs align-middle whitespace-nowrap">
                            {{ $ev->tanggal_mulai ? \Illuminate\Support\Carbon::parse($ev->tanggal_mulai)->format('d M Y') : '-' }}
                        </td>
                        <td class="px-4 py-3 text-center text-xs align-middle">
                            <span class="inline-flex items-center justify-center min-w-[24px] px-1.5 py-0.5 rounded-full {{ $ev->jumlah_transaksi > 0 ? 'bg-primary/10 text-primary font-bold' : 'bg-surface-container text-on-surface-variant/60 font-medium' }}">
                                {{ $ev->jumlah_transaksi }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-semibold text-xs align-middle whitespace-nowrap {{ $ev->total_masuk > 0 ? 'text-success' : 'text-on-surface-variant' }}">
                            Rp {{ number_format($ev->total_masuk, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right font-semibold text-xs align-middle whitespace-nowrap {{ $ev->total_keluar > 0 ? 'text-error' : 'text-on-surface-variant' }}">
                            Rp {{ number_format($ev->total_keluar, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-xs align-middle whitespace-nowrap {{ $saldoEv > 0 ? 'text-primary' : ($saldoEv < 0 ? 'text-error' : 'text-on-surface-variant') }}">
                            {{ $saldoEv < 0 ? '-' : '' }}Rp {{ number_format(abs($saldoEv), 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-center align-middle whitespace-nowrap">
                            <a href="{{ route('admin.modul.agenda.show', $ev->id) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-secondary-container text-on-secondary-container hover:bg-secondary-container/80 transition-colors shadow-xs"
                               title="Buka Keuangan & Dokumentasi Agenda">
                                <span class="material-symbols-outlined text-[16px]">receipt_long</span>
                                Keuangan &amp; Dokumentasi
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-12 text-center text-on-surface-variant">
                            <x-m3.keadaan-kosong ikon="event_busy" judul="Belum Ada Event" penjelasan="Belum ada data event atau agenda yang terdaftar di sistem." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ============================================================
     2. FORM & FILTER MULTI-DIMENSI
============================================================ --}}
<div class="bg-surface rounded-2xl border border-outline-variant shadow-xs mb-6 overflow-hidden">
    
    {{-- Header Card Filter --}}
    <div class="p-4 border-b border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-bold text-primary flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px]">filter_alt</span>
            Filter Transaksi Kas
        </h2>
        {{-- Quick Periode Tabs --}}
        <div class="flex items-center gap-1 text-xs">
            <a href="{{ route('admin.rekap-keuangan.index', array_merge(request()->except(['periode', 'tanggal_mulai', 'tanggal_selesai']), ['periode' => '1_bulan'])) }}"
               class="px-2.5 py-1 rounded-lg border font-semibold transition-all {{ request('periode') == '1_bulan' ? 'bg-primary text-on-primary border-primary shadow-xs' : 'bg-surface text-on-surface-variant hover:bg-surface-container border-outline-variant' }}">
                1 Bulan
            </a>
            <a href="{{ route('admin.rekap-keuangan.index', array_merge(request()->except(['periode', 'tanggal_mulai', 'tanggal_selesai']), ['periode' => '3_bulan'])) }}"
               class="px-2.5 py-1 rounded-lg border font-semibold transition-all {{ request('periode') == '3_bulan' ? 'bg-primary text-on-primary border-primary shadow-xs' : 'bg-surface text-on-surface-variant hover:bg-surface-container border-outline-variant' }}">
                3 Bulan
            </a>
            <a href="{{ route('admin.rekap-keuangan.index', array_merge(request()->except(['periode', 'tanggal_mulai', 'tanggal_selesai']), ['periode' => '6_bulan'])) }}"
               class="px-2.5 py-1 rounded-lg border font-semibold transition-all {{ request('periode') == '6_bulan' ? 'bg-primary text-on-primary border-primary shadow-xs' : 'bg-surface text-on-surface-variant hover:bg-surface-container border-outline-variant' }}">
                6 Bulan
            </a>
            <a href="{{ route('admin.rekap-keuangan.index', array_merge(request()->except(['periode', 'tanggal_mulai', 'tanggal_selesai']), ['periode' => '12_bulan'])) }}"
               class="px-2.5 py-1 rounded-lg border font-semibold transition-all {{ request('periode') == '12_bulan' ? 'bg-primary text-on-primary border-primary shadow-xs' : 'bg-surface text-on-surface-variant hover:bg-surface-container border-outline-variant' }}">
                12 Bulan
            </a>
            @if(request()->anyFilled(['periode', 'search', 'dompet_id', 'event_id', 'kategori_id', 'tahun', 'tanggal_mulai', 'tanggal_selesai']))
                <a href="{{ route('admin.rekap-keuangan.index') }}"
                   class="px-2 py-1 rounded-lg bg-error-container text-error hover:bg-error-container/70 border border-error-container font-semibold transition-all text-[11px] flex items-center gap-1" title="Hapus Semua Filter">
                    <span class="material-symbols-outlined text-[13px]">close</span> Reset
                </a>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('admin.rekap-keuangan.index') }}" class="p-5 space-y-4">
        
        {{-- Search Input Bar --}}
        <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-on-surface-variant">
                <span class="material-symbols-outlined text-[18px]">search</span>
            </div>
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Cari transaksi berdasarkan keterangan, nominal, kategori, kode akun, atau rekening..."
                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary/20 bg-surface-container-low text-on-surface placeholder:text-on-surface-variant">
            @if(request('search'))
                <a href="{{ route('admin.rekap-keuangan.index', request()->except('search')) }}" 
                   class="absolute inset-y-0 right-0 pr-3 flex items-center text-on-surface-variant hover:text-error">
                    <span class="material-symbols-outlined text-[16px]">cancel</span>
                </a>
            @endif
        </div>

        {{-- Grid Filter Selects & Dates --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">

            {{-- Dropdown Rekening / Dompet --}}
            <div class="lg:col-span-2">
                <label for="filter-dompet" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Rekening / Dompet</label>
                <select id="filter-dompet" name="dompet_id"
                        class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary/20 bg-surface-container-low py-2 px-3">
                    <option value="">- Semua Rekening / Dompet -</option>
                    @foreach($dompetList as $dompet)
                        <option value="{{ $dompet->id }}" {{ request('dompet_id') == $dompet->id ? 'selected' : '' }}>
                            {{ $dompet->nama_dompet }} ({{ ucfirst($dompet->tipe_akun) }}{{ $dompet->nomor_rekening ? ' - ' . $dompet->nomor_rekening : '' }})
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Dropdown Event --}}
            <div class="lg:col-span-2">
                <label for="filter-event" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Event</label>
                <select id="filter-event" name="event_id"
                        class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary/20 bg-surface-container-low py-2 px-3">
                    <option value="">- Semua Event -</option>
                    @foreach($events as $event)
                        <option value="{{ $event->id }}" {{ request('event_id') == $event->id ? 'selected' : '' }}>
                            {{ $event->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Dropdown Kategori --}}
            <div class="lg:col-span-2">
                <label for="filter-kategori" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Kategori (Akun)</label>
                <select id="filter-kategori" name="kategori_id"
                        class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary/20 bg-surface-container-low py-2 px-3">
                    <option value="">- Semua Kategori -</option>
                    @foreach($kategoriList as $kat)
                        <option value="{{ $kat->id }}" {{ request('kategori_id') == $kat->id ? 'selected' : '' }}>
                            {{ $kat->kode }}, {{ $kat->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Dropdown Periode Presets --}}
            <div>
                <label for="filter-periode" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Periode</label>
                <select id="filter-periode" name="periode"
                        class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary/20 bg-surface-container-low py-2 px-3">
                    <option value="">- Semua Periode -</option>
                    <option value="1_bulan" {{ request('periode') == '1_bulan' ? 'selected' : '' }}>1 Bulan Terakhir</option>
                    <option value="3_bulan" {{ request('periode') == '3_bulan' ? 'selected' : '' }}>3 Bulan Terakhir</option>
                    <option value="6_bulan" {{ request('periode') == '6_bulan' ? 'selected' : '' }}>6 Bulan Terakhir</option>
                    <option value="12_bulan" {{ request('periode') == '12_bulan' ? 'selected' : '' }}>12 Bulan Terakhir</option>
                    <option value="tahun" {{ request('periode') == 'tahun' ? 'selected' : '' }}>Pilih Tahun</option>
                    <option value="custom" {{ (request('periode') == 'custom' || request('tanggal_mulai') || request('tanggal_selesai')) ? 'selected' : '' }}>Custom Date</option>
                </select>
            </div>

            {{-- Dropdown Tahun --}}
            <div>
                <label for="filter-tahun" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Pilih Tahun</label>
                <select id="filter-tahun" name="tahun"
                        class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary/20 bg-surface-container-low py-2 px-3">
                    <option value="">- Semua Tahun -</option>
                    @foreach($tahunList as $thn)
                        <option value="{{ $thn }}" {{ request('tahun') == $thn ? 'selected' : '' }}>
                            Tahun {{ $thn }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Tanggal Mulai --}}
            <div class="lg:col-span-2">
                <label for="filter-tanggal-mulai" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Tanggal Mulai</label>
                <input id="filter-tanggal-mulai" type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}"
                       class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary/20 bg-surface-container-low py-2 px-3">
            </div>

            {{-- Tanggal Selesai --}}
            <div class="lg:col-span-2">
                <label for="filter-tanggal-selesai" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1">Tanggal Selesai</label>
                <input id="filter-tanggal-selesai" type="date" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}"
                       class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary/20 bg-surface-container-low py-2 px-3">
            </div>

        </div>

        {{-- Action Buttons Filter --}}
        <div class="flex items-center justify-between pt-2 border-t border-outline-variant flex-wrap gap-2">
            <span class="text-xs text-on-surface-variant italic">
                Pilih filter untuk mempersempit pencarian laporan keuangan.
            </span>
            <div class="flex flex-wrap items-center gap-2.5">
                @if(request()->anyFilled(['periode', 'search', 'dompet_id', 'event_id', 'kategori_id', 'tahun', 'tanggal_mulai', 'tanggal_selesai']))
                    <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ route('admin.rekap-keuangan.index') }}">
                        Reset Filter
                    </x-m3.tombol>
                @endif
                <x-m3.tombol jenis="utama" ukuran="aksi" type="submit" ikon="search">
                    Terapkan Filter
                </x-m3.tombol>
            </div>
        </div>

    </form>
</div>

{{-- ============================================================
     3. TABEL DATA KEUANGAN HASIL FILTER
============================================================ --}}
<div class="bg-surface rounded-2xl border border-outline-variant shadow-xs overflow-hidden">
    
    {{-- Header Tabel & Export Actions --}}
    <div class="p-4 border-b border-outline-variant bg-surface-container-low flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-bold text-primary flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px]">table_chart</span>
            Daftar Transaksi Kas
        </h2>
        <span class="text-xs text-on-surface-variant">
            {{ $rekapData->count() }} transaksi ditemukan
        </span>
    </div>

    @if($rekapData->isEmpty())
        {{-- Empty State --}}
        <div class="py-20 px-6 flex flex-col items-center justify-center text-center">
            <div class="w-20 h-20 rounded-full bg-surface-container-low flex items-center justify-center mb-5">
                <span class="material-symbols-outlined text-[40px] text-slate-300">receipt_long</span>
            </div>
            <h3 class="text-lg font-bold text-on-surface mb-1">Belum Ada Data Rekap</h3>
            <p class="text-sm text-on-surface-variant max-w-sm">
                Tidak ada transaksi yang cocok dengan filter yang dipilih. Coba ubah kriteria filter atau reset untuk melihat seluruh data.
            </p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="bg-surface-container-low border-b border-outline-variant">
                        <th class="px-4 py-3 font-bold text-on-surface-variant text-xs uppercase tracking-wider w-12 text-center">No</th>
                        <th class="px-4 py-3 font-bold text-on-surface-variant text-xs uppercase tracking-wider">Tanggal</th>
                        <th class="px-4 py-3 font-bold text-on-surface-variant text-xs uppercase tracking-wider">Rekening / Dompet</th>
                        <th class="px-4 py-3 font-bold text-on-surface-variant text-xs uppercase tracking-wider">Nama Event</th>
                        <th class="px-4 py-3 font-bold text-on-surface-variant text-xs uppercase tracking-wider">Kategori</th>
                        <th class="px-4 py-3 font-bold text-on-surface-variant text-xs uppercase tracking-wider text-right">Pemasukan</th>
                        <th class="px-4 py-3 font-bold text-on-surface-variant text-xs uppercase tracking-wider text-right">Pengeluaran</th>
                        <th class="px-4 py-3 font-bold text-on-surface-variant text-xs uppercase tracking-wider text-right">Saldo</th>
                        <th class="px-4 py-3 font-bold text-on-surface-variant text-xs uppercase tracking-wider">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @php $saldoBerjalan = 0; @endphp
                    @foreach($rekapData->reverse()->values() as $index => $trx)
                        @php
                            if ($trx->tipe === 'pemasukan') {
                                $saldoBerjalan += $trx->nominal;
                            } else {
                                $saldoBerjalan -= $trx->nominal;
                            }
                        @endphp
                        <tr class="hover:bg-primary/[0.02] transition-colors">
                            <td class="px-4 py-3 text-center text-on-surface-variant font-medium">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-medium text-on-surface whitespace-nowrap">
                                {{ \Carbon\Carbon::parse($trx->tanggal)->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-4 py-3">
                                @if($trx->dompet)
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold bg-surface-container text-cobalt px-2 py-0.5 rounded-md border border-blue-100">
                                        <span class="material-symbols-outlined text-[13px]">
                                            {{ $trx->dompet->tipe_akun == 'tunai' ? 'payments' : ($trx->dompet->tipe_akun == 'rekening' ? 'account_balance' : 'wallet') }}
                                        </span>
                                        {{ $trx->dompet->nama_dompet }}
                                    </span>
                                @else
                                    <span class="text-on-surface-variant">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-on-surface">
                                {{ $trx->kategori ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                @if($trx->akun)
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold bg-surface-container-low text-on-surface-variant px-2 py-0.5 rounded-md">
                                        {{ $trx->akun->kode }}, {{ $trx->akun->nama }}
                                    </span>
                                @else
                                    <span class="text-on-surface-variant">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-semibold whitespace-nowrap {{ $trx->tipe === 'pemasukan' ? 'text-success' : 'text-transparent' }}">
                                @if($trx->tipe === 'pemasukan')
                                    +Rp {{ number_format($trx->nominal, 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-semibold whitespace-nowrap {{ $trx->tipe === 'pengeluaran' ? 'text-error' : 'text-transparent' }}">
                                @if($trx->tipe === 'pengeluaran')
                                    -Rp {{ number_format($trx->nominal, 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right font-bold whitespace-nowrap {{ $saldoBerjalan >= 0 ? 'text-primary' : 'text-error' }}">
                                Rp {{ number_format($saldoBerjalan, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-on-surface-variant max-w-[200px] truncate" title="{{ $trx->keterangan }}">
                                {{ $trx->keterangan ?? '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>

                {{-- Baris Total / Ringkasan --}}
                <tfoot>
                    <tr class="bg-primary/[0.04] border-t-2 border-primary/20">
                        <td colspan="5" class="px-4 py-4 text-right font-bold text-primary uppercase text-xs tracking-wider">
                            Total Keseluruhan
                        </td>
                        <td class="px-4 py-4 text-right font-bold text-success whitespace-nowrap">
                            +Rp {{ number_format($totalPemasukan, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-4 text-right font-bold text-error whitespace-nowrap">
                            -Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-4 text-right font-extrabold text-lg {{ $saldoAkhir >= 0 ? 'text-primary' : 'text-error' }} whitespace-nowrap">
                            Rp {{ number_format($saldoAkhir, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-4"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>

@endsection
