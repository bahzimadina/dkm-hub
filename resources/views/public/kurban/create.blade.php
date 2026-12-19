@extends('layouts.portal')

@section('title', 'Pendaftaran Kurban - DKM Hub')
@section('page_header')
    <nav class="pg-crumb" aria-label="Breadcrumb">
        <a href="/">Beranda</a>
        <span class="sep">/</span>
        <span>Pendaftaran Kurban</span>
    </nav>
    <h1 class="pg-title mt-1">Pendaftaran Kurban</h1>
    <p class="pg-sub">Daftarkan kurban Anda, pilih hewan, hak daging, lalu tunaikan pembayaran.</p>
@endsection

@section('content')
<div class="pg-wrap">
    <div class="max-w-3xl mx-auto">
        <!-- Alert Flash Message -->
        @if (session('success'))
            <div class="bg-success-container border border-success/30 text-on-success-container px-4 py-3 rounded-xl relative flex items-center gap-2 mb-8 shadow-sm">
                <span class="material-symbols-outlined text-success">check_circle</span>
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <x-m3.keadaan-galat class="mb-8" judul="Periksa Isian Form" penjelasan="Mohon perbaiki data yang belum lengkap." ikon="error" />
        @endif

        <div class="mb-8 text-center md:text-left">
            <h2 class="font-serif text-2xl sm:text-3xl font-bold text-primary tracking-tight mb-2">Pendaftaran Kurban</h2>
            <p class="text-sm text-on-surface-variant font-sans">Daftarkan kurban Anda secara online dan pilih alokasi hak daging pekurban.</p>
        </div>

        <!-- Form Kurban (Alpine.js) -->
        <x-m3.kartu varian="default">
            <div x-data="{ opsiDaging: 'sepertiga', paymentMethod: 'cash' }">
                <form action="{{ route('kurban.public.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Jenis Hewan -->
                        <div>
                            <label class="block text-sm font-semibold text-on-surface mb-2">Jenis Hewan <span class="text-error">*</span></label>
                            <select name="paket" required
                                class="w-full px-4 py-3 min-h-[48px] border border-outline-variant rounded-xl bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-sm font-medium text-on-surface">
                                <option value="kambing_standar">Kambing (Standar) - Rp 3.000.000</option>
                                <option value="kambing_premium">Kambing (Premium) - Rp 3.500.000</option>
                                <option value="sapi_patungan">Sapi (1/7 Bagian) - Rp 3.200.000</option>
                                <option value="sapi_utuh">Sapi (Utuh) - Rp 22.400.000</option>
                            </select>
                        </div>

                        <!-- Atas Nama & Kontak -->
                        <div>
                            <label class="block text-sm font-semibold text-on-surface mb-2">Nama Pekurban <span class="text-error">*</span></label>
                            <input type="text" name="nama" required placeholder="Masukkan nama untuk didoakan"
                                class="w-full px-4 py-3 min-h-[48px] border border-outline-variant rounded-xl bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-sm text-on-surface">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-on-surface mb-2">Nomor WhatsApp / Telepon <span class="text-error">*</span></label>
                        <input type="text" name="whatsapp" required placeholder="Contoh: 081234567890"
                            class="w-full px-4 py-3 min-h-[48px] border border-outline-variant rounded-xl bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-sm text-on-surface">
                    </div>

                    <hr class="border-outline-variant/60">

                    <!-- Hak Bagian Daging Pekurban -->
                    <div>
                        <label class="block text-sm font-semibold text-on-surface mb-3">Pilihan Hak Daging Pekurban</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <!-- Opsi 1: 1/3 (partial) -->
                            <label class="cursor-pointer border border-outline-variant rounded-xl p-4 flex flex-col hover:border-primary/60 transition-colors bg-surface-container-lowest"
                                :class="{'border-primary bg-primary/5 ring-1 ring-primary': opsiDaging === 'sepertiga'}">
                                <div class="flex justify-between items-start mb-2">
                                    <span class="font-semibold text-primary text-sm">Hak 1/3 Utuh</span>
                                    <input type="radio" name="opsi_daging" value="sepertiga" x-model="opsiDaging" class="hidden">
                                    <span class="material-symbols-outlined text-primary text-[18px]" x-show="opsiDaging === 'sepertiga'">check_circle</span>
                                </div>
                                <p class="text-xs text-on-surface-variant mt-auto">Ambil hak 1/3 daging kurban untuk pekurban dan keluarga.</p>
                            </label>

                            <!-- Opsi 2: Paha / Organ (partial) -->
                            <label class="cursor-pointer border border-outline-variant rounded-xl p-4 flex flex-col hover:border-primary/60 transition-colors bg-surface-container-lowest"
                                :class="{'border-primary bg-primary/5 ring-1 ring-primary': opsiDaging === 'paha'}">
                                <div class="flex justify-between items-start mb-2">
                                    <span class="font-semibold text-primary text-sm">Paha / Organ</span>
                                    <input type="radio" name="opsi_daging" value="paha" x-model="opsiDaging" class="hidden">
                                    <span class="material-symbols-outlined text-primary text-[18px]" x-show="opsiDaging === 'paha'">check_circle</span>
                                </div>
                                <p class="text-xs text-on-surface-variant mt-auto">Hanya mengambil paha depan/belakang dan jeroan.</p>
                            </label>

                            <!-- Opsi 3: Sedekahkan -->
                            <label class="cursor-pointer border border-outline-variant rounded-xl p-4 flex flex-col hover:border-primary/60 transition-colors bg-surface-container-lowest"
                                :class="{'border-primary bg-primary/5 ring-1 ring-primary': opsiDaging === 'diserahkan'}">
                                <div class="flex justify-between items-start mb-2">
                                    <span class="font-semibold text-primary text-sm">Sedekahkan</span>
                                    <input type="radio" name="opsi_daging" value="diserahkan" x-model="opsiDaging" class="hidden">
                                    <span class="material-symbols-outlined text-primary text-[18px]" x-show="opsiDaging === 'diserahkan'">check_circle</span>
                                </div>
                                <p class="text-xs text-on-surface-variant mt-auto">Pekurban menyerahkan seluruh dagingnya (100%) untuk disedekahkan.</p>
                            </label>
                        </div>

                        <div class="mt-3 p-3.5 bg-surface-container-low border border-outline-variant/60 rounded-xl flex items-start gap-3"
                            x-show="opsiDaging === 'diserahkan'" x-transition>
                            <span class="material-symbols-outlined text-primary mt-0.5 text-[20px]">volunteer_activism</span>
                            <p class="text-xs text-on-surface leading-relaxed">Anda memilih untuk menyerahkan seluruh bagian kurban Anda untuk disalurkan ke mustahik. Semoga Allah menerima kurban Anda.</p>
                        </div>

                        <div class="mt-3" x-show="opsiDaging === 'paha'" x-transition>
                            <label class="block text-sm font-semibold text-on-surface mb-2">Bagian Organ yang Diinginkan <span class="text-error">*</span></label>
                            <input type="text" name="organ_detail" placeholder="Contoh: hati, paha depan"
                                class="w-full px-4 py-3 min-h-[48px] border border-outline-variant rounded-xl bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-sm text-on-surface">
                        </div>
                    </div>

                    <!-- Payment Method Selection -->
                    <div>
                        <label class="block text-sm font-semibold text-on-surface mb-2">Metode Pembayaran <span class="text-error">*</span></label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="cursor-pointer border border-outline-variant rounded-xl p-3.5 flex items-center gap-3 bg-surface-container-lowest hover:border-primary/60 transition-colors"
                                :class="{'border-primary bg-primary/5 ring-1 ring-primary': paymentMethod === 'cash'}">
                                <input type="radio" name="payment_method" value="cash" x-model="paymentMethod" class="hidden">
                                <span class="material-symbols-outlined text-primary text-[20px]">payments</span>
                                <div>
                                    <p class="text-sm font-semibold text-on-surface">Tunai (Cash)</p>
                                    <p class="text-xs text-on-surface-variant">Bayar di Posko Masjid</p>
                                </div>
                            </label>
                            <label class="cursor-pointer border border-outline-variant rounded-xl p-3.5 flex items-center gap-3 bg-surface-container-lowest hover:border-primary/60 transition-colors"
                                :class="{'border-primary bg-primary/5 ring-1 ring-primary': paymentMethod === 'transfer'}">
                                <input type="radio" name="payment_method" value="transfer" x-model="paymentMethod" class="hidden">
                                <span class="material-symbols-outlined text-primary text-[20px]">account_balance</span>
                                <div>
                                    <p class="text-sm font-semibold text-on-surface">Transfer Bank</p>
                                    <p class="text-xs text-on-surface-variant">Ke Rekening DKM</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Transfer info -->
                    <div class="rounded-xl border border-primary/20 bg-primary-container text-on-primary-container p-4" x-show="paymentMethod === 'transfer'" x-transition>
                        <p class="text-xs font-bold uppercase tracking-wider mb-1">Rekening Tujuan Transfer:</p>
                        <p class="text-sm font-medium">{{ config('masjid.rekening.teks') }}</p>
                        <p class="mt-2 text-xs opacity-80">Bukti transfer diunggah pada langkah berikutnya setelah pendaftaran tersimpan.</p>
                        <input type="hidden" name="account_number" value="{{ config('masjid.rekening.nomor') }}">
                        <input type="hidden" name="account_name" value="{{ config('masjid.rekening.atas_nama') }}">
                    </div>

                    <!-- Submit Button -->
                    <x-m3.tombol jenis="utama" type="submit" class="w-full min-h-[52px]" ikon="arrow_forward">
                        Simpan & Dapatkan Kode Tracking
                    </x-m3.tombol>
                </form>
            </div>
        </x-m3.kartu>
    </div>
</div>
@endsection
