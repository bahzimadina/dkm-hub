@extends('layouts.app-mobile')

@section('title', 'Infaq & Donasi')
@section('header_title', 'Donasi Masjid')

@section('content')
<div class="px-4 py-4 space-y-4" x-data="donasiApp()">
    <!-- Hero Banner Donasi -->
    <div class="bg-primary rounded-3xl p-5 text-on-primary shadow-card relative overflow-hidden">
        <div class="absolute -right-6 -bottom-6 w-32 h-32 bg-amber-400/20 rounded-full blur-xl"></div>
        <div class="relative z-10">
            <span class="bg-white/15 text-amber-200 text-[10px] font-extrabold px-3 py-1 rounded-full uppercase tracking-wider inline-block mb-2">
                 Amal Jariyah
            </span>
            <h2 class="text-xl font-extrabold mb-1">Infaq, Shadaqah & Zakat</h2>
            <p class="text-xs text-primary-100 opacity-90 leading-relaxed mb-3">
                Mari bersama memakmurkan masjid dan membantu sesama melalui donasi resmi DKM HUB.
            </p>
            <div class="flex items-center gap-2 text-amber-300 text-xs font-semibold">
                <span class="material-symbols-outlined text-sm">verified</span>
                <span>Transparan & Terdaftar Resmi</span>
            </div>
        </div>
    </div>

    <!-- QRIS Card -->
    <div class="bg-white rounded-3xl p-5 shadow-card border border-slate-100 text-center space-y-4">
        <div class="inline-flex items-center gap-2 bg-surface-container-low px-3 py-1 rounded-full text-xs font-bold text-on-surface">
            <span class="material-symbols-outlined text-sm text-primary">qr_code_scanner</span>
            <span>QRIS Standar Nasional</span>
        </div>
        
        <div class="bg-surface p-4 rounded-2xl inline-block border border-outline-variant shadow-inner">
            <img src="{{ asset('img/qris-al-hikmah.png') }}" 
                 alt="QRIS Donasi DKM" class="w-48 h-auto mx-auto rounded-xl shadow-md border border-white">
            <p class="text-[11px] text-on-surface-variant mt-2 font-medium">Scan menggunakan m-Banking atau e-Wallet</p>
        </div>

        <div class="flex justify-center gap-3 text-outline text-xs font-semibold pt-1">
            <span class="px-2 py-0.5 bg-surface-container-low rounded">BSI</span>
            <span class="px-2 py-0.5 bg-surface-container-low rounded">BCA</span>
            <span class="px-2 py-0.5 bg-surface-container-low rounded">Mandiri</span>
            <span class="px-2 py-0.5 bg-surface-container-low rounded">GoPay</span>
            <span class="px-2 py-0.5 bg-surface-container-low rounded">OVO</span>
            <span class="px-2 py-0.5 bg-surface-container-low rounded">DANA</span>
        </div>
    </div>

    <!-- Rekening Transfer Direct (Dinamis dari Database) -->
    <div class="bg-white rounded-3xl p-5 shadow-card border border-slate-100 space-y-3">
        <h3 class="font-bold text-on-surface text-sm flex items-center gap-2">
            <span class="material-symbols-outlined text-primary">account_balance</span>
            <span>Transfer Bank Resmi</span>
        </h3>

        @forelse($bankAccounts as $bank)
            <div class="bg-surface p-3.5 rounded-2xl border border-slate-100 flex justify-between items-center">
                <div>
                    <p class="text-xs font-bold text-on-surface">{{ $bank->nama_dompet }}</p>
                    <p class="text-sm font-extrabold text-primary tracking-wide font-mono">{{ $bank->nomor_rekening }}</p>
                    <p class="text-[11px] text-on-surface-variant">a.n. {{ $bank->atas_nama ?: 'DKM MASJID' }}</p>
                </div>
                <button @click="copyRek('{{ $bank->nomor_rekening }}', '{{ $bank->nama_dompet }}')" class="bg-primary/10 hover:bg-primary/20 text-primary p-2 rounded-xl text-xs font-bold transition-colors flex items-center gap-1 active:scale-95">
                    <span class="material-symbols-outlined text-sm">content_copy</span>
                    <span>Salin</span>
                </button>
            </div>
        @empty
            <div class="p-4 rounded-xl bg-surface-container-low text-center text-xs text-on-surface-variant">
                Nomor rekening transfer resmi dapat diperoleh langsung dari pengurus DKM.
            </div>
        @endforelse
    </div>

    <!-- Link Transparansi Keuangan -->
    <a href="{{ route('app.laporan.kas') }}" class="block bg-primary border border-secondary-container/80 rounded-2xl p-4 shadow-sm hover:shadow-md transition-all">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary-fixed text-on-primary-fixed flex items-center justify-center">
                    <span class="material-symbols-outlined">account_balance_wallet</span>
                </div>
                <div>
                    <h4 class="text-on-primary/80 text-xs">Laporan Kas & Keuangan</h4>
                    <p class="text-[11px] text-on-primary/90">Lihat rincian pemasukan & pengeluaran kas realtime</p>
                </div>
            </div>
            <span class="material-symbols-outlined text-outline">arrow_forward_ios</span>
        </div>
    </a>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('donasiApp', () => ({
            copyRek(no, bank) {
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(no);
                }
                if (window.showToast) {
                    window.showToast(`No. Rekening ${bank} berhasil disalin!`, 'content_copy');
                }
            }
        }));
    });
</script>
@endpush
