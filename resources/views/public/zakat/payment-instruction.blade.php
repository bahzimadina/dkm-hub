@extends('layouts.portal')

@section('title', 'Instruksi Pembayaran Transfer - DKM Hub')
@section('page_header')
    <nav class="pg-crumb" aria-label="Breadcrumb">
        <a href="/">Beranda</a>
        <span class="sep">/</span>
        <a href="{{ route('zakat.create') }}">Zakat & Infak</a>
        <span class="sep">/</span>
        <span>Instruksi Pembayaran</span>
    </nav>
    <h1 class="pg-title mt-1">Instruksi Pembayaran</h1>
    <p class="pg-sub">Selesaikan transfer sesuai kode unik pengajuan Anda.</p>
@endsection

@section('content')
<div class="pg-wrap">
    <div class="max-w-2xl mx-auto">
        <div class="bg-surface-container-lowest rounded-2xl shadow-sm overflow-hidden border border-outline-variant">
            <!-- Header -->
            <div class="bg-primary p-6 text-on-primary">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-4xl text-secondary-container">check_circle</span>
                    <div>
                        <h2 class="font-serif text-xl sm:text-2xl font-bold">Pengajuan Berhasil!</h2>
                        <p class="text-on-primary-container text-xs mt-0.5">Silakan transfer sesuai instruksi di bawah</p>
                    </div>
                </div>
            </div>

            <!-- Body -->
            <div class="p-6 sm:p-8 space-y-6">
                <!-- Rekening Tujuan -->
                <div class="bg-surface-container-low rounded-xl p-5 border border-outline-variant/60">
                    <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-3">Transfer ke Rekening Resmi DKM:</p>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between items-center">
                            <span class="text-on-surface-variant">Bank:</span>
                            <span class="font-bold text-primary">{{ strtoupper(\App\Models\Setting::get('masjid.rekening_bank', $rekeningDkm->nama_dompet ?? config('masjid.rekening.bank'))) }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-on-surface-variant">Nomor Rekening:</span>
                            <span class="font-bold text-lg font-mono tracking-wider text-on-surface">{{ \App\Models\Setting::get('masjid.rekening_no', $rekeningDkm->nomor_rekening ?? config('masjid.rekening.nomor')) }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-on-surface-variant">Atas Nama:</span>
                            <span class="font-semibold text-on-surface">{{ \App\Models\Setting::get('masjid.rekening_an', $rekeningDkm->atas_nama ?? config('masjid.rekening.atas_nama')) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Rincian Transfer -->
                <div class="bg-surface-container-low rounded-xl p-5 border border-outline-variant/60">
                    <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-2">Rincian Transfer:</p>
                    <div class="flex justify-between items-center">
                        <span class="text-sm text-on-surface-variant">Nominal yang Ditransfer:</span>
                        <span class="font-serif text-xl sm:text-2xl font-bold text-primary tabular-nums">Rp {{ number_format($transaksi->nominal, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Important Notice -->
                <div class="bg-secondary-container border border-secondary/30 rounded-xl p-4 flex gap-3 text-on-secondary-container">
                    <span class="material-symbols-outlined text-secondary text-xl shrink-0 mt-0.5">warning</span>
                    <div class="text-xs space-y-1">
                        <p class="font-bold uppercase tracking-wider">Perhatian:</p>
                        <p class="leading-relaxed">
                            Transfer <strong>TEPAT Rp {{ number_format($transaksi->nominal, 0, ',', '.') }}</strong> ke rekening tujuan di atas. Simpan bukti transfer untuk diunggah melalui tombol di bawah ini.
                        </p>
                    </div>
                </div>

                <!-- Action Button -->
                <div class="pt-2">
                    <x-m3.tombol jenis="utama" href="{{ route('zakat.upload-bukti', $transaksi->id) }}" class="w-full min-h-[52px]" ikon="upload">
                        Sudah Transfer? Upload Bukti
                    </x-m3.tombol>
                </div>

                <!-- Info Footer -->
                <div class="text-center text-xs text-on-surface-variant pt-2">
                    <p>Setelah upload bukti, sistem dan pengurus DKM akan memverifikasi penerimaan dana.</p>
                    <p class="mt-1">Transaksi ID: <span class="font-mono font-semibold">#{{ $transaksi->id }}</span></p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
