@extends('layouts.portal')

@section('title', 'Informasi Transfer - DKM Hub')
@section('page_header')
    <nav class="pg-crumb" aria-label="Breadcrumb">
        <a href="/">Beranda</a>
        <span class="sep">/</span>
        <a href="{{ route('kurban.public.create') }}">Pendaftaran Kurban</a>
        <span class="sep">/</span>
        <span>Informasi Transfer Kurban</span>
    </nav>
    <h1 class="pg-title mt-1">Informasi Transfer Kurban</h1>
    <p class="pg-sub">Rekening resmi masjid dan kode tracking pendaftaran Anda.</p>
@endsection

@section('content')
<div class="pg-wrap">
    @php
        // Rekening tujuan: sumbernya Pengaturan Sistem (profil masjid);
        // config/masjid.php hanya fallback + data pendaftaran lama.
        $__rek = config('masjid.rekening');
        $__bankTujuan = \App\Models\Setting::get('masjid.rekening_bank') ?: ($__rek['bank'] ?? '');
        $__nomorTujuan = \App\Models\Setting::get('masjid.rekening_no') ?: ($kurban->account_number ?: ($__rek['nomor'] ?? ''));
        $__anTujuan = \App\Models\Setting::get('masjid.rekening_an') ?: ($kurban->account_name ?: ($__rek['atas_nama'] ?? ''));
    @endphp
    <div class="max-w-3xl mx-auto">
        <!-- Flash Messages -->
        @if (session('success'))
            <div
                class="bg-success-container border border-success-container text-success px-4 py-3 rounded-lg mb-8 shadow-sm flex items-center gap-2">
                <span class="material-symbols-outlined text-success">check_circle</span>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-error-container border border-error-container text-error px-4 py-3 rounded-lg mb-8 shadow-sm">
                <ul class="list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <h1 class="text-3xl font-bold text-primary mb-4">Instruksi Transfer Bank</h1>
        <p class="text-text-muted mb-6">Terima kasih telah melakukan pendaftaran kurban. Silakan selesaikan pembayaran
            dengan transfer ke rekening berikut.</p>

        @if (empty($kurban->account_number))
            <form action="{{ route('kurban.public.saveTransfer') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="tracking_code" value="{{ $kurban->tracking_code }}" />
                <div class="mb-4">
                    <label class="block text-sm font-medium text-text-main mb-1">Nomor Rekening</label>
                    <input type="text" name="account_number" value="{{ $__nomorTujuan ?? $kurban->account_number ?? config('masjid.rekening.nomor') }}"
                        readonly class="w-full border rounded px-2 py-1 bg-background" required />
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-text-main mb-1">Atas Nama</label>
                    <input type="text" name="account_name" value="{{ $__anTujuan ?? $kurban->account_name ?? config('masjid.rekening.atas_nama') }}"
                        readonly class="w-full border rounded px-2 py-1 bg-background" required />
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-text-main mb-1">Bank</label>
                    <input type="text" name="bank" value="{{ $__bankTujuan ?? config('masjid.rekening.bank') }}" readonly
                        class="w-full border rounded px-2 py-1 bg-background" />
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-text-main mb-1">Keterangan (Tracking Code)</label>
                    <input type="text" name="tracking_code_display" value="{{ $kurban->tracking_code }}"
                        class="w-full border rounded px-2 py-1" readonly />
                </div>
                <button type="submit"
                    class="bg-primary text-surface font-semibold py-2 px-4 rounded-lg hover:bg-primary-light transition">Simpan</button>
            </form>
        @else
            {{-- Bank Transfer Info Card --}}
            <div class="bg-surface-container border border-outline-variant rounded-xl p-5 mb-6">
                <h2 class="text-base font-bold text-blue-800 mb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">account_balance</span>
                    Informasi Rekening Tujuan Transfer
                </h2>
                <div class="space-y-2 text-sm text-blue-900">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold w-36">Nama Rekening</span>
                        <span>: {{ $__anTujuan }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-semibold w-36">Nomor Rekening</span>
                        <span>: {{ $__nomorTujuan }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-semibold w-36">Bank</span>
                        <span>: {{ $__bankTujuan }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-semibold w-36">Nominal</span>
                        <span>: Rp {{ number_format($kurban->nominal ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="font-semibold w-36">Berita Transfer</span>
                        <span>: <span class="font-mono font-bold tracking-wide">{{ $kurban->tracking_code }}</span></span>
                    </div>
                </div>
            </div>

            <h2 class="text-2xl font-semibold text-primary mb-3">Unggah Bukti Transfer</h2>
            <form action="{{ route('kurban.public.uploadProof') }}" method="POST" enctype="multipart/form-data"
                class="space-y-4">
                @csrf
                <input type="hidden" name="tracking_code" value="{{ $kurban->tracking_code }}" />
                <input type="hidden" name="paket" value="{{ $kurban->tipe_paket }}" />
                <input type="hidden" name="nama" value="{{ $kurban->atas_nama }}" />
                <input type="hidden" name="whatsapp" value="{{ $kurban->whatsapp }}" />
                <input type="hidden" name="payment_method" value="transfer" />
                <input type="hidden" name="account_number" value="{{ $kurban->account_number }}" />
                <input type="hidden" name="account_name" value="{{ $kurban->account_name }}" />
                <input type="hidden" name="meat_share_option" value="{{ $kurban->meat_share_option }}" />
                <input type="hidden" name="organ_detail" value="{{ $kurban->organ_detail }}" />

                <div>
                    <label class="block text-sm font-semibold text-text-main mb-2">Bukti Transfer (Foto) <span
                            class="text-red-500">*</span></label>
                    <input type="file" name="proof_image" accept="image/*" class="w-full" required />
                </div>

                <button type="submit"
                    class="bg-primary text-surface font-semibold py-2 px-4 rounded-lg hover:bg-primary-light transition">
                    Unggah Bukti &amp; Selesai
                </button>
            </form>
        @endif

        <p class="mt-8 text-sm text-text-muted">Setelah bukti terkirim, tim administrasi akan memverifikasi dalam 1‑2 hari
            kerja.</p>
    </div>
</div>
@endsection