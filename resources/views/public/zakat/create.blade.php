@extends('layouts.portal')

@section('title', 'Bayar Zakat - DKM Hub')
@section('page_header')
    <nav class="pg-crumb" aria-label="Breadcrumb">
        <a href="/">Beranda</a>
        <span class="sep">/</span>
        <span>Zakat, Infak & Sedekah</span>
    </nav>
    <h1 class="pg-title mt-1">Zakat, Infak & Sedekah</h1>
    <p class="pg-sub">Ajukan zakat fitrah, zakat maal, infak, atau sedekah secara online.</p>
@endsection

@section('content')
<div class="pg-wrap">
<div class="max-w-4xl mx-auto">
    @php
        $__zFitrah  = (float) \App\Models\Setting::get('zakat_fitrah_per_jiwa', 42500);
        $__zBerasKg = (float) \App\Models\Setting::get('zakat_fitrah_beras_kg', 2.5);
        $__zHargaBeras = (float) \App\Models\Setting::get('harga_beras_per_kg', config('masjid.zakat.harga_beras_per_kg_default'));
        $__zFidyah  = (float) \App\Models\Setting::get('zakat_fidyah_per_hari', 45000);
        $__zNisabGram = (float) \App\Models\Setting::get('zakat_maal_nisab_gram', 85);
        $__zHargaEmas = (float) \App\Models\Setting::get('zakat_maal_harga_emas_per_gram', 0);
        $__zPersen  = (float) \App\Models\Setting::get('zakat_maal_persentase', 2.5);
        $__n = fn ($v, $des = 0) => number_format($v, $des, ',', '.');
    @endphp

    <!-- Nilai Acuan Zakat Card -->
    <x-m3.kartu judul="Nilai Acuan Zakat" class="mb-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="p-3.5 rounded-xl bg-surface-container-low border border-outline-variant/60">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Zakat Fitrah (per jiwa)</p>
                <p class="mt-1 text-lg font-serif font-bold text-primary">Rp {{ $__n($__zFitrah) }}</p>
                <p class="text-xs text-on-surface-variant mt-0.5">
                    atau {{ $__n($__zBerasKg, 2) }} kg beras
                    @if($__zHargaBeras > 0) (&plusmn; Rp {{ $__n($__zBerasKg * $__zHargaBeras) }}) @endif
                </p>
            </div>
            <div class="p-3.5 rounded-xl bg-surface-container-low border border-outline-variant/60">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Fidyah (per hari)</p>
                <p class="mt-1 text-lg font-serif font-bold text-primary">Rp {{ $__n($__zFidyah) }}</p>
                <p class="text-xs text-on-surface-variant mt-0.5">Bagi yang tidak berpuasa &amp; tidak mengganti puasa</p>
            </div>
            <div class="p-3.5 rounded-xl bg-surface-container-low border border-outline-variant/60">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Zakat Maal</p>
                <p class="mt-1 text-lg font-serif font-bold text-primary">{{ $__n($__zPersen, 2) }}%</p>
                <p class="text-xs text-on-surface-variant mt-0.5">
                    Nisab {{ $__n($__zNisabGram, 2) }} g emas
                    @if($__zHargaEmas > 0) (&plusmn; Rp {{ $__n($__zNisabGram * $__zHargaEmas) }}) @endif
                </p>
            </div>
        </div>
    </x-m3.kartu>

    <!-- Alert Flash Message -->
    @if (session('zakat_fitrah_procedure'))
        <div class="bg-secondary-container border border-secondary/30 rounded-2xl p-5 mb-8 shadow-sm text-on-surface space-y-3">
            <div class="flex items-center gap-3 border-b border-secondary/20 pb-3">
                <div class="w-10 h-10 rounded-xl bg-surface-container-lowest text-secondary flex items-center justify-center shrink-0 border border-secondary/20">
                    <span class="material-symbols-outlined text-[22px]">fact_check</span>
                </div>
                <div>
                    <h3 class="font-serif font-bold text-on-secondary-container text-base">Pengajuan Zakat Fitrah Berhasil Didaftarkan!</h3>
                    <p class="text-xs text-on-secondary-container/80">{{ session('success') }}</p>
                </div>
            </div>

            <div class="bg-surface-container-lowest rounded-xl p-4 border border-outline-variant/60 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-primary flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[18px]">directions_walk</span>
                    Prosedur Penyerahan Beras ke Marbot / DKM Masjid:
                </p>
                <ul class="text-xs text-on-surface space-y-2 font-medium pl-1">
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-secondary-container text-on-secondary-container font-bold flex items-center justify-center text-[11px] shrink-0 mt-0.5">1</span>
                        <span><strong>Temui Marbot / Amil Zakat DKM</strong> di Posko Zakat Masjid.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-secondary-container text-on-secondary-container font-bold flex items-center justify-center text-[11px] shrink-0 mt-0.5">2</span>
                        <span><strong>Serahkan Fisik Beras Zakat Fitrah</strong> sesuai nominal/berat yang Anda daftarkan di form ini.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-full bg-secondary-container text-on-secondary-container font-bold flex items-center justify-center text-[11px] shrink-0 mt-0.5">3</span>
                        <span><strong>Verifikasi & Kuitansi Resmi</strong>: Petugas marbot/admin akan menimbang beras, mengonfirmasi verifikasi di sistem DKM Hub (Halaman Zakat Tatap Muka), dan menyerahkan bukti kuitansi resmi kepada Anda.</span>
                    </li>
                </ul>
            </div>
        </div>
    @elseif (session('success'))
        <div class="bg-success-container border border-success/30 text-on-success-container px-4 py-3 rounded-xl relative flex items-center gap-2 mb-8 shadow-sm">
            <span class="material-symbols-outlined text-success">check_circle</span>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <x-m3.keadaan-galat class="mb-8" judul="Terdapat Kesalahan" penjelasan="Mohon periksa kembali isian form Anda." ikon="error">
            <x-m3.tombol jenis="kedua" href="{{ url()->current() }}" ikon="refresh">Muat ulang</x-m3.tombol>
        </x-m3.keadaan-galat>
    @endif

    <div class="mb-8 text-center md:text-left">
        <h2 class="font-serif text-2xl sm:text-3xl font-bold text-primary tracking-tight mb-2">Kalkulator & Pembayaran Zakat</h2>
        <p class="text-sm text-on-surface-variant font-sans">Hitung kewajiban zakat Anda dan salurkan dengan aman melalui DKM Hub.</p>
    </div>

    <!-- Alpine.js Zakat Component -->
    <div x-data="zakatCalculator()" class="grid grid-cols-1 md:grid-cols-12 gap-6">

        <!-- Kolom Kiri: Form & Upload -->
        <div class="md:col-span-7 space-y-6">

            <!-- Form Pengajuan -->
            <x-m3.kartu judul="Form Pembayaran Zakat & Infak">

                <div x-show="jenis === 'zakat_fitrah' && !{{ $fitrahPeriod['active'] ? 'true' : 'false' }}" class="bg-secondary-container border border-secondary/20 text-on-secondary-container px-4 py-3 rounded-xl mb-6 flex items-center gap-2 text-sm">
                    <span class="material-symbols-outlined text-secondary text-[20px]">info</span>
                    <span>Periode Zakat Fitrah saat ini sedang tidak aktif. Anda tetap dapat berzakat Maal atau Infak.</span>
                </div>

                <form action="{{ route('zakat.payment-request') }}" method="POST" class="space-y-5">
                    @csrf
                    <fieldset :disabled="jenis === 'zakat_fitrah' && !{{ $fitrahPeriod['active'] ? 'true' : 'false' }}">

                    <input type="hidden" name="nominal" :value="nominalValue">

                    <!-- Tipe Dana -->
                    <div>
                        <label class="block text-sm font-semibold text-on-surface mb-2">Jenis Penyaluran <span class="text-error">*</span></label>
                        <div class="grid {{ $fitrahPeriod['active'] ? 'grid-cols-3' : 'grid-cols-2' }} gap-3">
                            @if($fitrahPeriod['active'])
                                <label class="cursor-pointer border border-outline-variant rounded-xl p-3.5 flex flex-col items-center justify-center hover:border-primary/60 transition-colors bg-surface-container-lowest" :class="{'border-primary bg-primary/5 ring-1 ring-primary': jenis === 'zakat_fitrah'}">
                                    <span class="font-semibold text-on-surface text-sm text-center">Zakat Fitrah</span>
                                    <span class="text-xs text-on-surface-variant mt-0.5">(Beras)</span>
                                    <input type="radio" name="jenis" value="zakat_fitrah" x-model="jenis" class="hidden">
                                    <span class="material-symbols-outlined text-primary mt-1 text-[18px]" x-show="jenis === 'zakat_fitrah'">check_circle</span>
                                </label>
                            @endif
                            <label class="cursor-pointer border border-outline-variant rounded-xl p-3.5 flex flex-col items-center justify-center hover:border-primary/60 transition-colors bg-surface-container-lowest" :class="{'border-primary bg-primary/5 ring-1 ring-primary': jenis === 'zakat_maal'}">
                                <span class="font-semibold text-on-surface text-sm text-center">Zakat Maal</span>
                                <span class="text-xs text-on-surface-variant mt-0.5">(Harta)</span>
                                <input type="radio" name="jenis" value="zakat_maal" x-model="jenis" class="hidden">
                                <span class="material-symbols-outlined text-primary mt-1 text-[18px]" x-show="jenis === 'zakat_maal'">check_circle</span>
                            </label>
                            <label class="cursor-pointer border border-outline-variant rounded-xl p-3.5 flex flex-col items-center justify-center hover:border-primary/60 transition-colors bg-surface-container-lowest" :class="{'border-primary bg-primary/5 ring-1 ring-primary': jenis === 'infaq'}">
                                <span class="font-semibold text-on-surface text-sm text-center">Infak & Sedekah</span>
                                <span class="text-xs text-on-surface-variant mt-0.5">(Umum)</span>
                                <input type="radio" name="jenis" value="infaq" x-model="jenis" class="hidden">
                                <span class="material-symbols-outlined text-primary mt-1 text-[18px]" x-show="jenis === 'infaq'">check_circle</span>
                            </label>
                        </div>
                    </div>

                    <!-- Metode Pembayaran (Zakat Maal & Infaq) -->
                    <div x-show="jenis !== 'zakat_fitrah'" x-transition>
                        <label class="block text-sm font-semibold text-on-surface mb-2">Metode Pembayaran <span class="text-error">*</span></label>
                        <div class="grid grid-cols-2 gap-3 mb-4">
                            <label class="cursor-pointer border border-outline-variant rounded-xl p-3.5 flex items-center gap-3 hover:border-primary/60 transition-colors bg-surface-container-lowest" :class="{'border-primary bg-primary/5 ring-1 ring-primary': metode === 'transfer'}">
                                <input type="radio" name="metode_pembayaran" value="transfer" x-model="metode" class="hidden">
                                <span class="material-symbols-outlined text-primary text-[22px]">account_balance</span>
                                <div>
                                    <p class="font-semibold text-on-surface text-sm">Transfer Bank</p>
                                    <p class="text-xs text-on-surface-variant">Via Rekening DKM</p>
                                </div>
                            </label>
                            <label class="cursor-pointer border border-outline-variant rounded-xl p-3.5 flex items-center gap-3 hover:border-primary/60 transition-colors bg-surface-container-lowest" :class="{'border-primary bg-primary/5 ring-1 ring-primary': metode === 'tunai'}">
                                <input type="radio" name="metode_pembayaran" value="tunai" x-model="metode" class="hidden">
                                <span class="material-symbols-outlined text-primary text-[22px]">payments</span>
                                <div>
                                    <p class="font-semibold text-on-surface text-sm">Tunai / Posko</p>
                                    <p class="text-xs text-on-surface-variant">Langsung di Masjid</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Nominal (Zakat Maal & Infaq) -->
                    <div x-show="jenis !== 'zakat_fitrah'" x-transition>
                        <label class="block text-sm font-semibold text-on-surface mb-2">Nominal (Rp) <span class="text-error">*</span></label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 font-semibold text-on-primary-container">Rp</span>
                            <input type="text" x-model="nominalDisplay" @input="formatNominal" placeholder="Contoh: 500.000" class="w-full pl-12 pr-4 py-3 min-h-[48px] border border-outline-variant rounded-xl bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-base font-semibold text-on-surface tabular-nums">
                        </div>
                        <p class="text-xs text-on-surface-variant mt-2" x-show="jenis === 'zakat_maal'">Atau gunakan kalkulator nisab di samping untuk menghitung zakat Anda.</p>
                    </div>

                    <!-- Berat Beras (Zakat Fitrah) -->
                    <div x-show="jenis === 'zakat_fitrah'" x-transition>
                        <label class="block text-sm font-semibold text-on-surface mb-2">Berat Beras (Kg) <span class="text-error">*</span></label>
                        <div class="relative">
                            <input type="number" name="berat_beras_kg" x-model="beratBeras" step="0.01" min="0.01" placeholder="Contoh: 2.5" class="w-full px-4 py-3 min-h-[48px] border border-outline-variant rounded-xl bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-base font-semibold text-on-surface">
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 font-semibold text-on-surface-variant">Kg</span>
                        </div>
                        @php
                            $__fitrahJiwa = (float) \App\Models\Setting::get('zakat_fitrah_per_jiwa', 42500);
                            $__berasKg = (float) \App\Models\Setting::get('zakat_fitrah_beras_kg', 2.5);
                            $__hargaBeras = (float) \App\Models\Setting::get('harga_beras_per_kg', config('masjid.zakat.harga_beras_per_kg_default'));
                        @endphp
                        <p class="text-xs text-on-surface-variant mt-2">
                            Minimal {{ rtrim(rtrim(number_format($__berasKg, 2, ',', '.'), '0'), ',') }} kg (1 sha') per jiwa untuk beras.
                        </p>
                        <p class="text-xs text-primary font-medium mt-1">
                            Nilai acuan DKM: <strong>Rp {{ number_format($__fitrahJiwa, 0, ',', '.') }} per jiwa</strong> (uang)
                            @if($__hargaBeras > 0)
                               , atau setara {{ rtrim(rtrim(number_format($__berasKg, 2, ',', '.'), '0'), ',') }} kg beras
                                (&plusmn; Rp {{ number_format($__berasKg * $__hargaBeras, 0, ',', '.') }})
                            @endif
                        </p>

                        <div class="mt-4 rounded-xl border border-secondary/20 bg-secondary-container p-4">
                            <label class="block text-xs font-bold uppercase tracking-wider text-on-secondary-container mb-1.5">
                                Nilai Beras per Kg (Opsional)
                            </label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-on-secondary-container/70">Rp</span>
                                <input type="number" name="harga_beras_per_kg" x-model="hargaBeras" step="100" min="0"
                                    placeholder="Acuan DKM: {{ number_format($__hargaBeras, 0, ',', '.') }}"
                                    class="w-full pl-9 pr-3 py-2.5 min-h-[44px] border border-outline-variant rounded-lg bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/20 text-sm font-semibold text-on-surface">
                            </div>
                            <p class="text-xs text-on-secondary-container mt-1.5">
                                Isi bila nilai beras Anda berbeda dari acuan DKM (mis. beras premium Rp 20.000/kg).
                            </p>
                            <p class="text-xs font-semibold text-secondary mt-1.5" x-show="nilaiBeras() > 0" x-cloak>
                                Nilai beras Anda: <span x-text="'Rp ' + formatRupiah(nilaiBeras()/1)"></span>
                                <span class="font-normal text-secondary" x-text="'(' + (beratBeras || 0) + ' kg × Rp ' + formatRupiah(hargaBeras || 0) + ')'"></span>
                            </p>
                        </div>
                    </div>

                    <!-- Tanggal -->
                    <div>
                        <label class="block text-sm font-semibold text-on-surface mb-2">Tanggal Pembayaran <span class="text-error">*</span></label>
                        <input type="date" name="tanggal" :value="tanggal" @change="tanggal = $event.target.value" :min="minTanggal" :max="maxTanggal" class="w-full px-4 py-3 min-h-[48px] border border-outline-variant rounded-xl bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-sm text-on-surface">
                        <p class="text-xs text-on-surface-variant mt-1.5" x-show="jenis !== 'zakat_fitrah'">Tanggal tidak boleh di masa depan.</p>
                    </div>

                    <!-- Identitas Muzakki -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nama" class="block text-sm font-semibold text-on-surface mb-2">Nama Muzakki <span class="text-error">*</span></label>
                            <input id="nama" type="text" name="nama" required value="{{ old('nama') }}" placeholder="Nama lengkap Anda" class="w-full px-4 py-3 min-h-[48px] border border-outline-variant rounded-xl bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-sm text-on-surface">
                        </div>
                        <div>
                            <label for="kontak" class="block text-sm font-semibold text-on-surface mb-2">No. WhatsApp / HP <span class="text-error">*</span></label>
                            <input id="kontak" type="text" name="kontak" required value="{{ old('kontak') }}" placeholder="Contoh: 081234567890" class="w-full px-4 py-3 min-h-[48px] border border-outline-variant rounded-xl bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-sm text-on-surface">
                        </div>
                    </div>

                    <!-- Alamat Muzakki -->
                    <div>
                        <label for="alamat" class="block text-sm font-semibold text-on-surface mb-2">Alamat Muzakki <span class="text-error">*</span></label>
                        <textarea id="alamat" name="alamat" required rows="3" placeholder="Masukkan alamat lengkap Anda" class="w-full px-4 py-3 border border-outline-variant rounded-xl bg-surface-container-lowest focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary text-sm text-on-surface">{{ old('alamat') }}</textarea>
                    </div>

                    <!-- Info Steps -->
                    <div class="bg-primary-container text-on-primary-container rounded-xl p-4 flex items-start gap-3" x-show="jenis !== 'zakat_fitrah' && metode === 'transfer'" x-transition>
                        <span class="material-symbols-outlined mt-0.5 text-[20px]">info</span>
                        <div>
                            <p class="text-sm font-semibold">Langkah Pembayaran Transfer</p>
                            <p class="text-xs text-on-primary-container/80 mt-1">
                                Setelah submit, sistem akan menghasilkan kode unik dan menampilkan instruksi transfer. Anda akan diberikan nomor rekening DKM dan nominal transfer yang tepat.
                            </p>
                        </div>
                    </div>

                    <x-m3.tombol jenis="utama" type="submit" class="w-full mt-4 flex justify-center min-h-[52px]" ikon="send">
                        Konfirmasi Pembayaran
                    </x-m3.tombol>
                    </fieldset>
                </form>
            </x-m3.kartu>
        </div>

        <!-- Kolom Kanan: Kalkulator Nisab -->
        <div class="md:col-span-5" x-show="jenis === 'zakat_maal'" x-transition>
            <div class="bg-primary text-on-primary p-6 rounded-2xl shadow-sm border border-primary/20">
                <div class="flex items-center justify-between" :class="isMinimized ? 'mb-0' : 'mb-5'">
                    <div class="flex items-center gap-2.5">
                        <span class="material-symbols-outlined text-secondary-container text-2xl">calculate</span>
                        <h3 class="font-serif text-lg font-bold text-on-primary">Kalkulator Zakat Maal</h3>
                    </div>
                    <button type="button" @click="isMinimized = !isMinimized" class="text-on-primary/80 hover:text-on-primary p-1 rounded-lg hover:bg-on-primary/10 transition-colors">
                        <span class="material-symbols-outlined text-[20px]" x-text="isMinimized ? 'expand_more' : 'expand_less'">expand_less</span>
                    </button>
                </div>

                <div class="space-y-4" x-show="!isMinimized" x-transition>
                    <div>
                        <label class="block text-xs font-semibold text-on-primary/80 mb-1">Harta Tersimpan (Tabungan/Emas)</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-on-primary-container text-xs">Rp</span>
                            <input type="number" x-model.number="harta" class="w-full pl-9 pr-3 py-2.5 bg-primary-container border border-outline-variant/30 rounded-xl text-sm text-on-primary-container placeholder-on-primary-container/50 focus:ring-2 focus:ring-secondary-container outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-primary/80 mb-1">Harta Lain (Saham/Surat Berharga)</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-on-primary-container text-xs">Rp</span>
                            <input type="number" x-model.number="hartaLain" class="w-full pl-9 pr-3 py-2.5 bg-primary-container border border-outline-variant/30 rounded-xl text-sm text-on-primary-container placeholder-on-primary-container/50 focus:ring-2 focus:ring-secondary-container outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-primary/80 mb-1">Hutang Jatuh Tempo</label>
                        <div class="relative">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-on-primary-container text-xs">Rp</span>
                            <input type="number" x-model.number="hutang" class="w-full pl-9 pr-3 py-2.5 bg-primary-container border border-outline-variant/30 rounded-xl text-sm text-on-primary-container placeholder-on-primary-container/50 focus:ring-2 focus:ring-secondary-container outline-none">
                        </div>
                    </div>

                    <div class="pt-4 border-t border-on-primary/15">
                        <div class="flex justify-between text-xs text-on-primary/80 mb-2">
                            <span>Total Harta Bersih:</span>
                            <span class="font-bold text-on-primary tabular-nums" x-text="'Rp ' + formatRupiah(totalHarta)"></span>
                        </div>
                        <div class="flex justify-between text-xs text-on-primary/80 mb-4">
                            <span>Status Nisab:</span>
                            <span class="font-bold uppercase tracking-wider" :class="isWajibZakat ? 'text-success-container' : 'text-secondary-container'" x-text="isWajibZakat ? 'Wajib Zakat' : 'Belum Wajib'"></span>
                        </div>

                        <div class="bg-primary-container p-4 rounded-xl text-center border border-outline-variant/30" x-show="isWajibZakat" x-transition>
                            <p class="text-xs text-on-primary-container/80 mb-1">Zakat yang harus dibayar ({{ $persentaseZakat }}%)</p>
                            <p class="text-xl font-serif font-bold text-on-primary-container tabular-nums" x-text="'Rp ' + formatRupiah(zakatAmount)"></p>
                            <button type="button" @click="setNominal" class="w-full mt-3 py-2.5 px-4 rounded-full bg-secondary-container text-on-secondary-container text-xs font-bold hover:bg-secondary-fixed transition-colors">
                                Gunakan Angka Ini
                            </button>
                        </div>

                        <div class="bg-primary-container p-4 rounded-xl text-center border border-outline-variant/30 text-xs text-on-primary-container/80" x-show="!isWajibZakat">
                            <p>Harta belum mencapai nisab ({{ $nisabGram }} gram emas = ± Rp {{ number_format($nisabRupiah, 0, ',', '.') }}).</p>
                            <p class="text-on-primary-container mt-1 font-medium">Namun Anda tetap dapat berinfak/sedekah.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function zakatCalculator() {
        const NISAB_VALUE = {{ $nisabRupiah }};
        const PERSENTASE_ZAKAT = {{ $persentaseZakat }};

        return {
            isMinimized: false,
            jenis: 'zakat_maal',
            metode: 'transfer',
            nominalDisplay: '',
            nominalValue: 0,
            beratBeras: '',
            hargaBeras: '{{ old("harga_beras_per_kg", "") }}',
            tanggal: '{{ date("Y-m-d") }}',
            minTanggal: '',
            maxTanggal: '{{ date("Y-m-d") }}',
            fitrahMulai: '{{ $fitrahPeriod['periode_mulai'] ?? '' }}',
            fitrahSelesai: '{{ $fitrahPeriod['periode_selesai'] ?? '' }}',

            harta: 0,
            hartaLain: 0,
            hutang: 0,

            get totalHarta() {
                return Math.max(0, (this.harta || 0) + (this.hartaLain || 0) - (this.hutang || 0));
            },

            nilaiBeras() {
                const kg = parseFloat(this.beratBeras) || 0;
                const harga = parseFloat(this.hargaBeras) || 0;
                return Math.round(kg * harga);
            },

            init() {
                this.$watch('jenis', () => this.updateTanggalBounds());
                this.updateTanggalBounds();
            },

            updateTanggalBounds() {
                if (this.jenis === 'zakat_fitrah' && this.fitrahMulai && this.fitrahSelesai) {
                    this.minTanggal = this.fitrahMulai;
                    this.maxTanggal = this.fitrahSelesai < '{{ date("Y-m-d") }}' ? this.fitrahSelesai : '{{ date("Y-m-d") }}';
                    if (this.tanggal < this.minTanggal || this.tanggal > this.maxTanggal) {
                        this.tanggal = this.maxTanggal;
                    }
                    return;
                }

                this.minTanggal = '';
                this.maxTanggal = '{{ date("Y-m-d") }}';
            },

            get isWajibZakat() {
                return this.totalHarta >= NISAB_VALUE;
            },

            get zakatAmount() {
                return this.isWajibZakat ? (this.totalHarta * (PERSENTASE_ZAKAT / 100)) : 0;
            },

            formatRupiah(number) {
                return new Intl.NumberFormat('id-ID').format(number);
            },

            formatNominal() {
                let val = this.nominalDisplay.replace(/\D/g, '');
                if(val === '') {
                    this.nominalValue = 0;
                    this.nominalDisplay = '';
                    return;
                }
                this.nominalValue = parseInt(val, 10);
                this.nominalDisplay = this.formatRupiah(this.nominalValue);
            },
            setNominal() {
                this.jenis = 'zakat_maal';
                this.nominalValue = this.zakatAmount;
                this.nominalDisplay = this.formatRupiah(this.nominalValue);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }
    }
</script>
</div>
@endsection
