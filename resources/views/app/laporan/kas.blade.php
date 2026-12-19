@extends('layouts.app-mobile')

@section('title', 'Laporan Keuangan & Kas')
@section('header_title', 'Keuangan Masjid')

@section('content')
@php
    $rupiah = function ($value) {
        $val = (float) $value;
        $decimals = (fmod($val, 1) != 0.0) ? 2 : 0;
        return 'Rp ' . number_format($val, $decimals, ',', '.');
    };
    $balance = $finance['totals']['balance'] ?? 0;
    $income = $finance['totals']['income'] ?? 0;
    $expense = $finance['totals']['expense'] ?? 0;
    $namaMasjid = $namaMasjid ?? config('masjid.nama_masjid', 'DKM HUB');
@endphp

<div class="px-4 py-4 space-y-4 pb-28">
    <!-- Header Banner Saldo -->
    <div class="bg-primary rounded-3xl p-5 text-on-primary shadow-card relative overflow-hidden border border-primary-container">
        <div class="flex items-center justify-between mb-2">
            <span class="inline-flex items-center gap-1.5 bg-white/15 px-3 py-1 rounded-full text-[11px] font-bold text-amber-200">
                <span class="material-symbols-outlined text-xs">account_balance_wallet</span>
                <span>Kas {{ $namaMasjid }}</span>
            </span>
            <span class="text-[11px] text-white/70">Realtime</span>
        </div>
        <h2 class="text-xs uppercase tracking-wider font-semibold text-on-primary/90 opacity-90">
            Total Saldo Kas Terkini
        </h2>
        <div class="text-3xl font-extrabold font-sans mt-1 tracking-tight text-white">
            {{ $rupiah($balance) }}
        </div>

        <!-- Pemasukan & Pengeluaran Sub-cards -->
        <div class="grid grid-cols-2 gap-2.5 mt-4 pt-3 border-t border-white/15">
            <div class="bg-white/10 rounded-2xl p-2.5 backdrop-blur-sm">
                <div class="flex items-center gap-1 text-[11px] text-on-primary font-semibold mb-0.5">
                    <span class="material-symbols-outlined text-xs text-success-container">arrow_downward</span>
                    <span>Pemasukan</span>
                </div>
                <div class="text-xs font-bold font-sans text-white truncate">
                    {{ $rupiah($income) }}
                </div>
            </div>
            <div class="bg-white/10 rounded-2xl p-2.5 backdrop-blur-sm">
                <div class="flex items-center gap-1 text-[11px] text-rose-200 font-semibold mb-0.5">
                    <span class="material-symbols-outlined text-xs text-rose-300">arrow_upward</span>
                    <span>Pengeluaran</span>
                </div>
                <div class="text-xs font-bold font-sans text-white truncate">
                    {{ $rupiah($expense) }}
                </div>
            </div>
        </div>
    </div>

    <!-- Rincian Dompet / Rekening Kas -->
    @if(!empty($finance['wallets']))
        <div class="space-y-2">
            <h3 class="font-extrabold text-on-surface text-xs uppercase tracking-wider flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-base">account_balance</span>
                <span>Rincian Rekening & Dompet</span>
            </h3>

            <div class="grid grid-cols-1 gap-2">
                @foreach($finance['wallets'] as $wallet)
                    <div class="bg-white rounded-2xl p-3.5 shadow-sm border border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-surface-container flex items-center justify-center text-primary shrink-0">
                                <span class="material-symbols-outlined text-xl">{{ $wallet['icon'] ?? 'account_balance' }}</span>
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-on-surface">{{ $wallet['name'] }}</h4>
                                <p class="text-[11px] text-on-surface-variant font-mono">
                                    {{ $wallet['account'] ? $wallet['account'] : $wallet['type_label'] }}
                                </p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-sm font-extrabold font-sans text-primary block">
                                {{ $rupiah($wallet['balance']) }}
                            </span>
                            <span class="text-[10px] text-outline font-medium">
                                {{ $wallet['transactions'] }} transaksi
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Histori Transaksi Terbaru -->
    <div class="space-y-2.5">
        <h3 class="font-extrabold text-on-surface text-xs uppercase tracking-wider flex items-center gap-2">
            <span class="material-symbols-outlined text-primary text-base">receipt_long</span>
            <span>Histori Transaksi Terkini</span>
        </h3>

        @forelse($recentTransactions as $tx)
            @php
                $isIncome = ($tx->tipe === 'pemasukan');
            @endphp
            <div class="bg-white rounded-2xl p-3.5 shadow-sm border border-slate-100 flex justify-between items-center hover:border-primary/20 transition-all">
                <div class="flex items-center gap-3 min-w-0 pr-2">
                    <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 {{ $isIncome ? 'bg-success-container/60 text-success' : 'bg-rose-100 text-rose-600' }}">
                        <span class="material-symbols-outlined text-lg">{{ $isIncome ? 'south_west' : 'north_east' }}</span>
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-on-surface truncate">
                            {{ $tx->keterangan ?: ($isIncome ? 'Pemasukan Kas' : 'Pengeluaran Kas') }}
                        </p>
                        <p class="text-[11px] text-on-surface-variant flex items-center gap-1.5 mt-0.5">
                            <span>{{ \Carbon\Carbon::parse($tx->tanggal)->translatedFormat('d M Y') }}</span>
                            @if($tx->dompet)
                                <span>&bull;</span>
                                <span class="truncate">{{ $tx->dompet->nama_dompet }}</span>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="text-right shrink-0">
                    <p class="text-xs font-bold font-sans {{ $isIncome ? 'text-success' : 'text-rose-600' }}">
                        {{ $isIncome ? '+' : '-' }} {{ $rupiah($tx->nominal) }}
                    </p>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-6 text-center border border-dashed border-slate-200">
                <span class="material-symbols-outlined text-3xl text-outline mb-1">hourglass_empty</span>
                <p class="text-xs font-semibold text-on-surface">Belum ada transaksi kas yang tercatat</p>
                <p class="text-[11px] text-on-surface-variant mt-0.5">Data kas akan otomatis tampil setelah dicatat pengurus DKM.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
