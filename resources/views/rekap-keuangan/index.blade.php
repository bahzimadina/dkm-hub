@extends('layouts.panel')
@section('title', 'Rekap Keuangan per Event & Kategori: Admin DKM Hub')
@section('page-title', 'Rekap Keuangan Event')
@section('page-subtitle', 'Laporan keuangan berdasarkan event dan kategori transaksi')

@section('content')

{{-- Header Actions / Navigation --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <div class="flex items-center gap-2 text-xs text-[#5a7a8a] mb-1">
            <a href="{{ route('admin.kas.index') }}" class="hover:text-primary transition-colors flex items-center gap-1">
                <span class="material-symbols-outlined text-[14px]">account_balance_wallet</span> Kas Transaksi
            </a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <span class="text-text-main font-medium">Rekap Keuangan</span>
        </div>
        <h2 class="text-lg font-bold text-primary flex items-center gap-2">
            <span class="material-symbols-outlined text-[22px]">query_stats</span>
            Rekap Keuangan per Event &amp; Kategori
        </h2>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('admin.kas.index') }}"
           class="flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 border border-border text-text-main rounded-xl text-xs font-semibold transition-colors shadow-sm">
            <span class="material-symbols-outlined text-[16px]">arrow_back</span>
            Kembali ke Kas Transaksi
        </a>
    </div>
</div>

{{-- ============================================================
     1. KARTU RINGKASAN KEUANGAN (SUMMARY CARDS)
============================================================ --}}
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    {{-- Pemasukan --}}
    <div class="relative bg-white rounded-2xl border border-border shadow-sm p-5 overflow-hidden group hover:shadow-md transition-shadow">
        <div class="relative z-10">
            <p class="text-xs font-semibold text-text-muted uppercase tracking-wider mb-1">Total Pemasukan</p>
            <h3 class="text-2xl font-bold text-success">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</h3>
        </div>
        <span class="material-symbols-outlined absolute -right-3 -bottom-3 text-[64px] text-success/10 rotate-12 group-hover:scale-110 transition-transform">trending_up</span>
    </div>

    {{-- Pengeluaran --}}
    <div class="relative bg-white rounded-2xl border border-border shadow-sm p-5 overflow-hidden group hover:shadow-md transition-shadow">
        <div class="relative z-10">
            <p class="text-xs font-semibold text-text-muted uppercase tracking-wider mb-1">Total Pengeluaran</p>
            <h3 class="text-2xl font-bold text-error">Rp {{ number_format($totalPengeluaran, 0, ',', '.') }}</h3>
        </div>
        <span class="material-symbols-outlined absolute -right-3 -bottom-3 text-[64px] text-red-500/10 rotate-12 group-hover:scale-110 transition-transform">trending_down</span>
    </div>

    {{-- Saldo --}}
    <div class="relative bg-primary text-on-primary rounded-2xl border border-primary-light shadow-sm p-5 overflow-hidden group hover:shadow-md transition-shadow">
        <div class="relative z-10">
            <p class="text-xs font-semibold text-primary-50 uppercase tracking-wider mb-1">Saldo Bersih</p>
            <h3 class="text-2xl font-bold">Rp {{ number_format($saldoAkhir, 0, ',', '.') }}</h3>
        </div>
        <span class="material-symbols-outlined absolute -right-3 -bottom-3 text-[64px] text-white/10 rotate-12 group-hover:scale-110 transition-transform">account_balance</span>
    </div>
</div>

{{-- ============================================================
     1b. LAPORAN PER EVENT (visibilitas tiap agenda)
============================================================ --}}
<div class="bg-white rounded-2xl border border-border shadow-sm mb-6 overflow-hidden">
    <div class="p-4 border-b border-border bg-background/30 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-bold text-primary flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px]">event_note</span>
            Laporan Keuangan per Event
        </h2>
        <span class="text-xs text-text-muted">{{ $perEvent->where('jumlah', '>', 0)->count() }} dari {{ $perEvent->count() }} event punya transaksi</span>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-background/40 text-left text-xs font-semibold uppercase tracking-wider text-text-muted">
                <tr>
                    <th class="px-4 py-3">Event</th>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3 text-center">Transaksi</th>
                    <th class="px-4 py-3 text-right">Pemasukan</th>
                    <th class="px-4 py-3 text-right">Pengeluaran</th>
                    <th class="px-4 py-3 text-right">Saldo</th>
                    <th class="px-4 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @forelse($perEvent as $ev)
                    @php $saldoEv = (float) $ev->masuk - (float) $ev->keluar; @endphp
                    <tr class="{{ $ev->jumlah == 0 ? 'opacity-60' : '' }}">
                        <td class="px-4 py-3 font-medium text-text-main">
                            <div class="flex items-center gap-2">
                                @if($ev->gambar_url)
                                    <img src="{{ asset('storage/' . $ev->gambar_url) }}" alt="" class="h-8 w-8 rounded-lg border border-border object-cover">
                                @endif
                                <span>{{ $ev->nama }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-text-muted">{{ $ev->tanggal_mulai ? \Illuminate\Support\Carbon::parse($ev->tanggal_mulai)->format('d/m/Y') : '-' }}</td>
                        <td class="px-4 py-3 text-center text-text-muted">{{ $ev->jumlah }}</td>
                        <td class="px-4 py-3 text-right text-success">{{ $ev->masuk > 0 ? 'Rp ' . number_format($ev->masuk, 0, ',', '.') : '-' }}</td>
                        <td class="px-4 py-3 text-right text-error">{{ $ev->keluar > 0 ? 'Rp ' . number_format($ev->keluar, 0, ',', '.') : '-' }}</td>
                        <td class="px-4 py-3 text-right font-semibold {{ $saldoEv < 0 ? 'text-error' : 'text-text-main' }}">
                            {{ $saldoEv < 0 ? '-' : '' }}Rp {{ number_format(abs($saldoEv), 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <a href="{{ route('admin.modul.agenda.show', $ev->id) }}"
                               class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-[11px] font-semibold text-sky-700 hover:bg-sky-100">
                                <span class="material-symbols-outlined text-[14px]">receipt_long</span>
                                Keuangan & Dokumentasi
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-text-muted">Belum ada event.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ============================================================
     2. FORM FILTER & PENCARIAN
============================================================ --}}
<div class="bg-white rounded-2xl border border-border shadow-sm mb-6 overflow-hidden">
    <div class="p-4 border-b border-border bg-background/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h2 class="text-lg font-bold text-primary flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px]">filter_alt</span>
            Filter &amp; Pencarian Rekap Keuangan
        </h2>

        {{-- Quick Preset Periode Pills --}}
        <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <span class="text-text-muted font-medium text-[11px] mr-1 hidden sm:inline">Periode Cepat:</span>
            <a href="{{ route('admin.rekap-keuangan.index', array_merge(request()->except(['periode', 'tanggal_mulai', 'tanggal_selesai']), ['periode' => '1_bulan'])) }}"
               class="px-2.5 py-1 rounded-lg border font-semibold transition-all {{ request('periode') == '1_bulan' ? 'bg-primary text-on-primary border-primary shadow-xs' : 'bg-surface text-text-muted hover:bg-surface-container border-border' }}">
                1 Bulan
            </a>
            <a href="{{ route('admin.rekap-keuangan.index', array_merge(request()->except(['periode', 'tanggal_mulai', 'tanggal_selesai']), ['periode' => '3_bulan'])) }}"
               class="px-2.5 py-1 rounded-lg border font-semibold transition-all {{ request('periode') == '3_bulan' ? 'bg-primary text-on-primary border-primary shadow-xs' : 'bg-surface text-text-muted hover:bg-surface-container border-border' }}">
                3 Bulan
            </a>
            <a href="{{ route('admin.rekap-keuangan.index', array_merge(request()->except(['periode', 'tanggal_mulai', 'tanggal_selesai']), ['periode' => '6_bulan'])) }}"
               class="px-2.5 py-1 rounded-lg border font-semibold transition-all {{ request('periode') == '6_bulan' ? 'bg-primary text-on-primary border-primary shadow-xs' : 'bg-surface text-text-muted hover:bg-surface-container border-border' }}">
                6 Bulan
            </a>
            <a href="{{ route('admin.rekap-keuangan.index', array_merge(request()->except(['periode', 'tanggal_mulai', 'tanggal_selesai']), ['periode' => '12_bulan'])) }}"
               class="px-2.5 py-1 rounded-lg border font-semibold transition-all {{ request('periode') == '12_bulan' ? 'bg-primary text-on-primary border-primary shadow-xs' : 'bg-surface text-text-muted hover:bg-surface-container border-border' }}">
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
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-text-muted">
                <span class="material-symbols-outlined text-[18px]">search</span>
            </div>
            <input type="text" name="search" value="{{ request('search') }}"
                   placeholder="Cari transaksi berdasarkan keterangan, nominal, kategori, kode akun, atau rekening..."
                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border-border text-sm focus:border-primary focus:ring-primary/20 bg-background/30 text-text-main placeholder:text-text-muted">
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
                <label for="filter-dompet" class="block text-xs font-semibold text-text-muted uppercase tracking-wider mb-1">Rekening / Dompet</label>
                <select id="filter-dompet" name="dompet_id"
                        class="w-full rounded-xl border-border text-sm focus:border-primary focus:ring-primary/20 bg-background/40 py-2 px-3">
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
                <label for="filter-event" class="block text-xs font-semibold text-text-muted uppercase tracking-wider mb-1">Event</label>
                <select id="filter-event" name="event_id"
                        class="w-full rounded-xl border-border text-sm focus:border-primary focus:ring-primary/20 bg-background/40 py-2 px-3">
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
                <label for="filter-kategori" class="block text-xs font-semibold text-text-muted uppercase tracking-wider mb-1">Kategori (Akun)</label>
                <select id="filter-kategori" name="kategori_id"
                        class="w-full rounded-xl border-border text-sm focus:border-primary focus:ring-primary/20 bg-background/40 py-2 px-3">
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
                <label for="filter-periode" class="block text-xs font-semibold text-text-muted uppercase tracking-wider mb-1">Periode</label>
                <select id="filter-periode" name="periode"
                        class="w-full rounded-xl border-border text-sm focus:border-primary focus:ring-primary/20 bg-background/40 py-2 px-3">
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
                <label for="filter-tahun" class="block text-xs font-semibold text-text-muted uppercase tracking-wider mb-1">Pilih Tahun</label>
                <select id="filter-tahun" name="tahun"
                        class="w-full rounded-xl border-border text-sm focus:border-primary focus:ring-primary/20 bg-background/40 py-2 px-3">
                    <option value="">- Semua Tahun -</option>
                    @foreach($tahunList as $thn)
                        <option value="{{ $thn }}" {{ request('tahun') == $thn ? 'selected' : '' }}>
                            Tahun {{ $thn }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Custom Tanggal Mulai --}}
            <div class="lg:col-span-2">
                <label for="filter-tanggal-mulai" class="block text-xs font-semibold text-text-muted uppercase tracking-wider mb-1">Custom Date: Mulai</label>
                <input type="date" id="filter-tanggal-mulai" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}"
                       class="w-full rounded-xl border-border text-sm focus:border-primary focus:ring-primary/20 bg-background/40 py-2 px-3">
            </div>

            {{-- Custom Tanggal Selesai --}}
            <div class="lg:col-span-2">
                <label for="filter-tanggal-selesai" class="block text-xs font-semibold text-text-muted uppercase tracking-wider mb-1">Custom Date: Selesai</label>
                <input type="date" id="filter-tanggal-selesai" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}"
                       class="w-full rounded-xl border-border text-sm focus:border-primary focus:ring-primary/20 bg-background/40 py-2 px-3">
            </div>
        </div>

        {{-- Tombol Aksi --}}
        <div class="flex items-center justify-between pt-2 border-t border-border/60">
            <div class="flex items-center gap-2">
                <button type="submit"
                        class="inline-flex items-center gap-2 bg-primary hover:bg-primary-container text-on-primary hover:text-on-primary-container px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition-colors shadow-xs cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]">search</span>
                    Terapkan Filter
                </button>
                <a href="{{ route('admin.rekap-keuangan.index') }}"
                   class="inline-flex items-center gap-1.5 bg-surface-container-low hover:bg-surface-container text-text-muted px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-wider transition-colors">
                    <span class="material-symbols-outlined text-[16px]">restart_alt</span>
                    Reset
                </a>
            </div>
            @if(request()->anyFilled(['search', 'dompet_id', 'event_id', 'kategori_id', 'periode', 'tahun', 'tanggal_mulai', 'tanggal_selesai']))
                <span class="text-xs text-primary font-semibold flex items-center gap-1">
                    <span class="w-2 h-2 rounded-full bg-success animate-pulse"></span>
                    Filter Aktif
                </span>
            @endif
        </div>
    </form>
</div>

{{-- ============================================================
     3. TABEL REKAP KEUANGAN
============================================================ --}}
<div class="bg-white rounded-2xl border border-border shadow-sm overflow-hidden">
    <div class="p-4 border-b border-border bg-background/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h2 class="text-lg font-bold text-primary flex items-center gap-2">
            <span class="material-symbols-outlined text-[20px]">table_chart</span>
            Rincian Transaksi
        </h2>
        <span class="text-xs font-semibold text-text-muted bg-surface-container-low px-3 py-1.5 rounded-lg">
            {{ $rekapData->count() }} transaksi ditemukan
        </span>
    </div>

    @if($rekapData->isEmpty())
        {{-- Empty State --}}
        <div class="py-20 px-6 flex flex-col items-center justify-center text-center">
            <div class="w-20 h-20 rounded-full bg-surface-container-low flex items-center justify-center mb-5">
                <span class="material-symbols-outlined text-[40px] text-slate-300">receipt_long</span>
            </div>
            <h3 class="text-lg font-bold text-text-main mb-1">Belum Ada Data Rekap</h3>
            <p class="text-sm text-text-muted max-w-sm">
                Tidak ada transaksi yang cocok dengan filter yang dipilih. Coba ubah kriteria filter atau reset untuk melihat seluruh data.
            </p>
        </div>
    @else
        {{-- Petunjuk visual: tabel ini bisa digeser kiri-kanan di layar
             sempit (kolom Keterangan dkk kepotong). Taruh di LUAR
             overflow-x-auto biar hint-nya sendiri tidak ikut tergeser. --}}
        <div class="sm:hidden flex items-center justify-end gap-1 px-4 py-1.5 text-[10px] text-on-surface-variant bg-surface-container-low/80 border-b border-border">
            <span class="material-symbols-outlined text-[14px]">swipe</span>
            Geser untuk lihat semua kolom
        </div>
        <div class="overflow-x-auto" style="scrollbar-width: thin;">
            <table class="w-full text-sm text-left">
                <thead>
                    <tr class="bg-background/60 border-b border-border">
                        <th class="px-4 py-3 font-bold text-text-muted text-xs uppercase tracking-wider w-12 text-center">No</th>
                        <th class="px-4 py-3 font-bold text-text-muted text-xs uppercase tracking-wider">Tanggal</th>
                        <th class="px-4 py-3 font-bold text-text-muted text-xs uppercase tracking-wider">Rekening / Dompet</th>
                        <th class="px-4 py-3 font-bold text-text-muted text-xs uppercase tracking-wider">Nama Event</th>
                        <th class="px-4 py-3 font-bold text-text-muted text-xs uppercase tracking-wider">Kategori</th>
                        <th class="px-4 py-3 font-bold text-text-muted text-xs uppercase tracking-wider text-right">Pemasukan</th>
                        <th class="px-4 py-3 font-bold text-text-muted text-xs uppercase tracking-wider text-right">Pengeluaran</th>
                        <th class="px-4 py-3 font-bold text-text-muted text-xs uppercase tracking-wider text-right">Saldo</th>
                        <th class="px-4 py-3 font-bold text-text-muted text-xs uppercase tracking-wider">Keterangan</th>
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
                            <td class="px-4 py-3 text-center text-text-muted font-medium">{{ $index + 1 }}</td>
                            <td class="px-4 py-3 font-medium text-text-main whitespace-nowrap">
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
                                    <span class="text-text-muted">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-text-main">
                                {{ $trx->kategori ?? '-' }}
                            </td>
                            <td class="px-4 py-3">
                                @if($trx->akun)
                                    <span class="inline-flex items-center gap-1 text-xs font-semibold bg-surface-container-low text-on-surface-variant px-2 py-0.5 rounded-md">
                                        {{ $trx->akun->kode }}, {{ $trx->akun->nama }}
                                    </span>
                                @else
                                    <span class="text-text-muted">-</span>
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
                            <td class="px-4 py-3 text-text-muted max-w-[200px] truncate" title="{{ $trx->keterangan }}">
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
