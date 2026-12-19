@php
    // View ini melayani 2 konteks:
    //  - Super Admin: /admin/zakat/tatap-muka (AdminZakatController) -> layout sidebar admin
    //  - Marbot     : /posko/zakat/tatap-muka    (AdminZakatController) -> layout marbot (layouts.admin)
    $storeRoute = request()->is('admin*') || request()->routeIs('admin.*') 
        ? route('admin.zakat.store-direct') 
        : route('marbot.zakat.tatap-muka.store');

    $verifikasiRoute = fn($id) => request()->is('admin*') || request()->routeIs('admin.*')
        ? route('admin.zakat.tatap-muka.verifikasi', $id)
        : route('marbot.zakat.tatap-muka.verifikasi', $id);

    $tolakRoute = fn($id) => request()->is('admin*') || request()->routeIs('admin.*')
        ? route('admin.zakat.tatap-muka.tolak', $id)
        : route('marbot.zakat.tatap-muka.tolak', $id);

    $rupiah = fn ($n) => 'Rp ' . number_format((float) ($n ?? 0), 0, ',', '.');
@endphp

@extends('layouts.panel')

@section('title', 'Catat Zakat / Infak Tatap Muka: DKM Hub')
@section('page-title', 'Pencatatan & Verifikasi Zakat Tatap Muka')
@section('page-subtitle', 'Pencatatan penerimaan langsung uang tunai & beras dari jemaah serta verifikasi fisik di masjid')

@section('content')
<div class="space-y-6" x-data="{
    jenis: '{{ old('jenis', 'fitrah') }}',
    statusAwal: '{{ old('status_verifikasi', 'menunggu') }}',
    jumlahJiwa: 1,
    tarifPerJiwaRp: 45000,
    tarifPerJiwaKg: 2.5,
    metodeFitrah: 'uang',
    nominal: '{{ old('nominal', '') }}',
    beratBerasKg: '{{ old('berat_beras_kg', '') }}',
    hargaBerasKg: '{{ old('harga_beras_per_kg', '') }}',

    /** Nilai beras = berat × harga per kg (opsional). */
    nilaiBeras() {
        const kg = parseFloat(this.beratBerasKg) || 0;
        const harga = parseFloat(this.hargaBerasKg) || 0;
        return Math.round(kg * harga);
    },
    searchQuery: '',
    statusFilter: 'semua',

    hitungFitrah() {
        if (this.jenis !== 'fitrah') return;
        const jiwa = parseInt(this.jumlahJiwa) || 1;
        if (this.metodeFitrah === 'uang') {
            this.nominal = jiwa * this.tarifPerJiwaRp;
            this.beratBerasKg = 0;
        } else if (this.metodeFitrah === 'beras') {
            this.nominal = 0;
            this.beratBerasKg = (jiwa * this.tarifPerJiwaKg).toFixed(2);
        } else if (this.metodeFitrah === 'keduanya') {
            this.nominal = jiwa * this.tarifPerJiwaRp;
            this.beratBerasKg = (jiwa * this.tarifPerJiwaKg).toFixed(2);
        }
    },

    setJiwa(n) {
        this.jumlahJiwa = n;
        this.hitungFitrah();
    },

    formatRupiah(val) {
        if (!val || isNaN(val)) return 'Rp 0';
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
    },

    /* Konfirmasi tolak memakai dialog resmi, bukan dialog bawaan peramban. */
    tolakTerbuka: false,
    formTolak: null,
    konfirmasiTolak(el) {
        this.formTolak = el;
        this.tolakTerbuka = true;
        const d = document.getElementById('dialog-tolak');
        if (d && typeof d.show === 'function') { d.show(); }
    },
    batalTolak() {
        this.tolakTerbuka = false;
        this.formTolak = null;
        const d = document.getElementById('dialog-tolak');
        if (d && d.open && typeof d.close === 'function') { d.close(); }
    },
    lanjutTolak() {
        const f = this.formTolak;
        this.tolakTerbuka = false;
        this.formTolak = null;
        if (f) { f.submit(); }
    }
}">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-on-surface mb-1">Zakat &amp; Infak Tatap Muka</h1>
            <p class="text-on-surface-variant text-sm">Pencatatan penerimaan langsung uang tunai &amp; beras dari jemaah serta verifikasi fisik di masjid</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if(request()->is('admin*') || request()->routeIs('admin.*'))
                <x-m3.tombol jenis="secondary" ukuran="aksi" href="{{ route('admin.zakat.data') }}" ikon="list_alt">
                    Data Zakat
                </x-m3.tombol>
                <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ route('admin.zakat.index') }}" ikon="arrow_back">
                    Ringkasan Zakat
                </x-m3.tombol>
            @endif
        </div>
    </div>

    <!-- Flash Messages -->
    @if (session('success'))
        <x-m3.kartu class="bg-success-container/30 border border-success/30">
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-success-container text-success flex items-center justify-center shrink-0 border border-success/20">
                        <span class="material-symbols-outlined text-[22px]">check_circle</span>
                    </div>
                    <div>
                        <p class="text-base font-semibold text-success">{{ session('success') }}</p>
                        <p class="text-xs text-on-surface-variant mt-0.5">Pemasukan uang tunai & beras hanya dimasukkan ke kas jika status terverifikasi.</p>
                    </div>
                </div>
                @if(session('zakat_id'))
                    <a href="{{ route('zakat.kuitansi', session('zakat_id')) }}" target="_blank">
                        <x-m3.tombol jenis="outline" ukuran="aksi" ikon="print">
                            Cetak Kuitansi
                        </x-m3.tombol>
                    </a>
                @endif
            </div>
        </x-m3.kartu>
    @endif

    @if (session('error'))
        <x-m3.kartu class="bg-error-container/30 border border-error/30">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-error text-[24px]">error</span>
                <span class="text-base font-semibold text-error">{{ session('error') }}</span>
            </div>
        </x-m3.kartu>
    @endif

    @if ($errors->any())
        <x-m3.keadaan-galat judul="Terjadi Kesalahan Input:">
            <ul class="list-disc list-inside text-sm space-y-1 pl-2 text-left w-full mt-2 text-on-error-container">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-m3.keadaan-galat>
    @endif

    <!-- Metric KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Total Uang Tunai Terverifikasi -->
        <x-m3.kartu class="p-5">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Tunai</span>
                <div class="w-10 h-10 rounded-xl bg-success-container/40 text-success flex items-center justify-center shrink-0 border border-success/20">
                    <span class="material-symbols-outlined text-[20px]">payments</span>
                </div>
            </div>
            <h3 class="text-2xl font-bold text-on-surface tracking-tight">{{ $rupiah($totalNominalHariIni ?? 0) }}</h3>
            <p class="text-xs text-success mt-2 flex items-center gap-1 font-medium">
                <span class="material-symbols-outlined text-[15px]">verified</span>
                Masuk Kas Tunai
            </p>
        </x-m3.kartu>

        <!-- Card 2: Total Beras Terverifikasi -->
        <x-m3.kartu class="p-5">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Beras</span>
                <div class="w-10 h-10 rounded-xl bg-warning-container/50 text-warning flex items-center justify-center shrink-0 border border-warning/20">
                    <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                </div>
            </div>
            <h3 class="text-2xl font-bold text-on-surface tracking-tight">{{ number_format($totalBerasHariIni ?? 0, 2, ',', '.') }} <span class="text-sm font-bold text-on-surface-variant">kg</span></h3>
            <p class="text-xs text-warning mt-2 flex items-center gap-1 font-medium">
                <span class="material-symbols-outlined text-[15px]">rice_bowl</span>
                Tersimpan di Gudang
            </p>
        </x-m3.kartu>

        <!-- Card 3: Total Transaksi & Status Menunggu -->
        <x-m3.kartu class="p-5">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Total Entri</span>
                <div class="w-10 h-10 rounded-xl bg-primary-container/40 text-primary flex items-center justify-center shrink-0 border border-primary/20">
                    <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                </div>
            </div>
            <h3 class="text-2xl font-bold text-on-surface tracking-tight">{{ $totalTransaksiHariIni ?? 0 }} <span class="text-sm font-bold text-on-surface-variant">Jemaah</span></h3>
            <div class="mt-2 flex items-center gap-1.5">
                @if(($totalMenungguHariIni ?? 0) > 0)
                    <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-warning-container text-warning border border-warning/20 animate-pulse">
                        {{ $totalMenungguHariIni }} Menunggu Verifikasi
                    </span>
                @else
                    <span class="text-xs text-success font-medium flex items-center gap-1">
                        <span class="material-symbols-outlined text-[15px]">check_circle</span>
                        Semua Terverifikasi
                    </span>
                @endif
            </div>
        </x-m3.kartu>

        <!-- Kartu 4: Rekening Tujuan -->
        <x-m3.kartu class="p-5">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Rekening Tujuan</span>
                <div class="w-10 h-10 rounded-xl bg-secondary-container/50 text-on-secondary-container flex items-center justify-center shrink-0 border border-outline-variant/30">
                    <span class="material-symbols-outlined text-[20px]">account_balance_wallet</span>
                </div>
            </div>
            <h3 class="text-base font-bold text-on-surface truncate">{{ $dompetTunai->nama_dompet ?? 'Kas Tunai Utama' }}</h3>
            <div class="mt-2 inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-secondary-container text-on-secondary-container text-[11px] font-bold">
                Otomatis saat terverifikasi
            </div>
        </x-m3.kartu>
    </div>

    <!-- Grid Main Section: Form & Table -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- Form Catat Penerimaan (Left / 5 Cols on Desktop) -->
        <div class="lg:col-span-5 space-y-4">
            <x-m3.kartu judul="Form Penerimaan Tatap Muka">
                <p class="text-xs text-on-surface-variant mb-5">Dicatat langsung saat jemaah datang ke masjid</p>
                
                <form action="{{ $storeRoute }}" method="POST" class="space-y-5 text-sm">
                    @csrf

                    <!-- Selection Type Authentic MD3 Segmented Button -->
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-2">Jenis Penerimaan <span class="text-error">*</span></label>
                        <div class="inline-flex w-full p-1 bg-surface-container rounded-full border border-outline-variant/40 gap-1">
                            <button type="button" @click="jenis = 'fitrah'; hitungFitrah()"
                                    :class="jenis === 'fitrah' ? 'bg-primary text-on-primary shadow-xs font-semibold' : 'text-on-surface hover:bg-surface-container-high font-medium'"
                                    class="flex-1 min-h-[44px] py-2 px-3 rounded-full text-xs transition-all flex items-center justify-center gap-1.5">
                                <span class="material-symbols-outlined text-[18px]">volunteer_activism</span>
                                Fitrah
                            </button>
                            <button type="button" @click="jenis = 'maal'"
                                    :class="jenis === 'maal' ? 'bg-primary text-on-primary shadow-xs font-semibold' : 'text-on-surface hover:bg-surface-container-high font-medium'"
                                    class="flex-1 min-h-[44px] py-2 px-3 rounded-full text-xs transition-all flex items-center justify-center gap-1.5">
                                <span class="material-symbols-outlined text-[18px]">account_balance</span>
                                Maal
                            </button>
                            <button type="button" @click="jenis = 'infak'"
                                    :class="jenis === 'infak' ? 'bg-primary text-on-primary shadow-xs font-semibold' : 'text-on-surface hover:bg-surface-container-high font-medium'"
                                    class="flex-1 min-h-[44px] py-2 px-3 rounded-full text-xs transition-all flex items-center justify-center gap-1.5">
                                <span class="material-symbols-outlined text-[18px]">payments</span>
                                Infak
                            </button>
                        </div>
                        <input type="hidden" name="jenis" :value="jenis">
                    </div>

                    <!-- Status Verifikasi Awal -->
                    <div>
                        <label for="status_verifikasi" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Status Verifikasi Awal</label>
                        <div class="relative">
                            <span class="material-symbols-outlined text-[18px] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2"
                                :class="statusAwal === 'terverifikasi' ? 'text-success' : 'text-warning'"
                                x-text="statusAwal === 'terverifikasi' ? 'check_circle' : 'schedule'"></span>
                            <select id="status_verifikasi" name="status_verifikasi" x-model="statusAwal" class="w-full min-h-[44px] pl-10 pr-10 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm appearance-none cursor-pointer">
                                <option value="menunggu">Menunggu Verifikasi (Verifikasi fisik beras/uang nanti)</option>
                                <option value="terverifikasi">Langsung Terverifikasi (Fisik uang/beras sudah di meja)</option>
                            </select>
                            <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                        </div>
                        <p class="text-xs text-on-surface-variant mt-1.5 font-medium">Uang/beras hanya masuk ke rekening & gudang saat status <strong>Terverifikasi</strong>.</p>
                    </div>

                    <!-- Nama Muzakki -->
                    <div>
                        <x-m3.isian
                            jenis="text"
                            nama="nama_jiwa_keluarga"
                            label="Nama Muzakki / Donatur"
                            nilai="{{ old('nama_jiwa_keluarga') }}"
                            petunjuk="Contoh: H. Ahmad Dahlan / Hamba Allah"
                            required
                        />
                    </div>

                    <!-- Alamat / Kontak (Opsional) -->
                    <div>
                        <x-m3.isian
                            jenis="text"
                            nama="alamat"
                            label="Alamat / No. HP (Opsional)"
                            nilai="{{ old('alamat') }}"
                            petunjuk="Alamat singkat atau No. WhatsApp"
                        />
                    </div>

                    <!-- Tanggal Terima -->
                    <div>
                        <x-m3.isian
                            jenis="date"
                            nama="tanggal"
                            label="Tanggal Terima"
                            nilai="{{ old('tanggal', now()->toDateString()) }}"
                            max="{{ now()->toDateString() }}"
                            required
                        />
                    </div>

                    <!-- Assistant Kalkulator Fitrah (Hanya muncul jika jenis fitrah) -->
                    <div x-show="jenis === 'fitrah'" x-transition class="bg-warning-container/30 border border-warning/20 rounded-2xl p-4 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-warning flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[18px]">calculate</span>
                                Kalkulator Fitrah
                            </span>
                            <span class="text-xs font-bold text-warning bg-surface px-2.5 py-1 rounded-full border border-warning/20">2.5 kg / Rp 45.000 per jiwa</span>
                        </div>

                        <!-- Tanggungan / Jumlah Jiwa -->
                        <div>
                            <div class="flex items-center justify-between text-xs text-on-surface-variant font-medium mb-2">
                                <span>Jumlah Jiwa:</span>
                                <span class="font-bold text-on-surface" x-text="jumlahJiwa + ' Jiwa'"></span>
                            </div>
                            <div class="flex items-center gap-1.5 mb-3 flex-wrap">
                                <template x-for="n in [1, 2, 3, 4, 5, 6, 7, 8]" :key="n">
                                    <button type="button" @click="setJiwa(n)"
                                            :class="jumlahJiwa === n ? 'bg-primary text-on-primary font-bold shadow-xs' : 'bg-surface text-on-surface border border-outline-variant/60 hover:bg-surface-container'"
                                            class="flex-1 min-w-[34px] h-9 text-xs rounded-full transition-colors flex items-center justify-center" x-text="n">
                                    </button>
                                </template>
                            </div>
                            <x-m3.isian
                                jenis="number"
                                nama="jumlahJiwa"
                                label="Jumlah jiwa lainnya"
                                x-model.number="jumlahJiwa"
                                @input="hitungFitrah()"
                                min="1"
                                max="50"
                            />
                        </div>

                        <!-- Choice Payment Method Fitrah -->
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-2">Bentuk Pembayaran Fitrah</label>
                            <div class="grid grid-cols-3 gap-2">
                                <label class="flex items-center justify-center gap-1.5 bg-surface border border-outline-variant/60 rounded-xl p-2 cursor-pointer hover:bg-surface-container text-xs font-medium text-on-surface transition-colors">
                                    <input type="radio" name="_fitrah_mode" value="uang" x-model="metodeFitrah" @change="hitungFitrah()" class="w-4 h-4 text-primary focus:ring-primary">
                                    <span>Uang</span>
                                </label>
                                <label class="flex items-center justify-center gap-1.5 bg-surface border border-outline-variant/60 rounded-xl p-2 cursor-pointer hover:bg-surface-container text-xs font-medium text-on-surface transition-colors">
                                    <input type="radio" name="_fitrah_mode" value="beras" x-model="metodeFitrah" @change="hitungFitrah()" class="w-4 h-4 text-primary focus:ring-primary">
                                    <span>Beras</span>
                                </label>
                                <label class="flex items-center justify-center gap-1.5 bg-surface border border-outline-variant/60 rounded-xl p-2 cursor-pointer hover:bg-surface-container text-xs font-medium text-on-surface transition-colors">
                                    <input type="radio" name="_fitrah_mode" value="keduanya" x-model="metodeFitrah" @change="hitungFitrah()" class="w-4 h-4 text-primary focus:ring-primary">
                                    <span>Keduanya</span>
                                </label>
                            </div>
                        </div>

                        <!-- Calculation Highlight Button -->
                        <x-m3.tombol jenis="kedua" type="button" @click="hitungFitrah()" ikon="arrow_downward" class="w-full">
                            Terapkan ke Kolom Isian
                        </x-m3.tombol>
                    </div>

                    <!-- Input Nominal & Beras -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-m3.isian
                                jenis="number"
                                nama="nominal"
                                label="Uang Tunai (Rp)"
                                x-model="nominal"
                                min="0"
                            />
                            <p class="text-xs text-on-surface-variant mt-1.5 font-medium" x-text="formatRupiah(nominal)"></p>
                        </div>
                        <div>
                            <x-m3.isian
                                jenis="number"
                                nama="berat_beras_kg"
                                label="Beras (Kg)"
                                x-model="beratBerasKg"
                                step="0.01"
                                min="0"
                            />
                            <p class="text-xs text-on-surface-variant mt-1.5 font-medium" x-text="(beratBerasKg || 0) + ' Kg Beras'"></p>
                        </div>
                        <div class="sm:col-span-2">
                            <x-m3.isian
                                jenis="number"
                                nama="harga_beras_per_kg"
                                label="Nilai Beras / Kg (Opsional)"
                                x-model="hargaBerasKg"
                                step="100"
                                min="0"
                                petunjuk="Acuan DKM: {{ number_format((float) \App\Models\Setting::get('harga_beras_per_kg', config('masjid.zakat.harga_beras_per_kg_default')), 0, ',', '.') }}"
                            />
                            <p class="text-xs text-on-surface-variant mt-1 font-medium"
                               x-text="nilaiBeras() > 0 ? 'Nilai beras: ' + formatRupiah(nilaiBeras()) : 'Kosongkan bila pakai harga acuan DKM'"></p>
                        </div>
                    </div>

                    <!-- Action Submit Button -->
                    <div class="pt-2">
                        <x-m3.tombol jenis="utama" type="submit" ikon="save" class="w-full">
                            Simpan Entri Zakat / Infak
                        </x-m3.tombol>
                    </div>
                </form>
            </x-m3.kartu>
        </div>

        <!-- Tabel Catatan Tatap Muka Hari Ini (Right / 7 Cols on Desktop) -->
        <div class="lg:col-span-7 space-y-4">
            <x-m3.kartu class="flex flex-col">
                <!-- Table Header & Filter -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
                    <div>
                        <h3 class="font-bold text-primary text-lg flex items-center gap-2">
                            <span class="material-symbols-outlined text-[20px]">fact_check</span>
                            Daftar Penerimaan Hari Ini
                        </h3>
                        <p class="text-xs text-on-surface-variant mt-0.5">Tanggal {{ now()->translatedFormat('d F Y') }}</p>
                    </div>

                    <div class="flex flex-col sm:flex-row items-center gap-2">
                        <!-- Search input -->
                        <div class="w-full sm:w-48">
                            <input
                                type="text"
                                x-model="searchQuery"
                                placeholder="Cari nama..."
                                class="w-full min-h-[40px] px-3 py-2 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary text-xs"
                            />
                        </div>

                        <!-- Filter Status -->
                        <div class="relative w-full sm:w-auto">
                            <span class="material-symbols-outlined text-[16px] pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2"
                                :class="{
                                    'text-on-surface-variant': statusFilter === 'semua',
                                    'text-warning': statusFilter === 'menunggu',
                                    'text-success': statusFilter === 'terverifikasi',
                                    'text-error': statusFilter === 'ditolak',
                                }"
                                x-text="statusFilter === 'menunggu' ? 'schedule' : (statusFilter === 'terverifikasi' ? 'check_circle' : (statusFilter === 'ditolak' ? 'cancel' : 'filter_list'))"></span>
                            <select x-model="statusFilter" class="w-full min-h-[40px] pl-8 pr-8 py-2 text-xs bg-surface border border-outline-variant rounded-xl text-on-surface font-semibold focus:border-primary focus:outline-none appearance-none cursor-pointer">
                                <option value="semua">Semua Status</option>
                                <option value="menunggu">Menunggu</option>
                                <option value="terverifikasi">Terverifikasi</option>
                                <option value="ditolak">Ditolak</option>
                            </select>
                            <span class="material-symbols-outlined text-[18px] text-on-surface-variant pointer-events-none absolute right-2 top-1/2 -translate-y-1/2">expand_more</span>
                        </div>

                        <x-m3.lencana nada="netral" class="justify-center shrink-0">
                            {{ count($catatanHariIni ?? []) }} Entri
                        </x-m3.lencana>
                    </div>
                </div>

                <!-- Table Content -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="bg-surface-container-low text-on-surface-variant text-xs font-semibold uppercase tracking-wider border-b border-outline-variant">
                                <th class="p-3.5">Waktu</th>
                                <th class="p-3.5 text-center">Jenis</th>
                                <th class="p-3.5">Nama Muzakki</th>
                                <th class="p-3.5 text-right">Uang</th>
                                <th class="p-3.5 text-right">Beras</th>
                                <th class="p-3.5 text-center">Status</th>
                                <th class="p-3.5 text-center">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/60 text-on-surface">
                            @forelse ($catatanHariIni as $z)
                                @php
                                    $st = $z->status_verifikasi ?? 'terverifikasi';
                                @endphp
                                <tr class="hover:bg-surface-container-low/60 transition-colors"
                                    x-show="(statusFilter === 'semua' || statusFilter === '{{ $st }}') && (!searchQuery || '{{ strtolower($z->nama_jiwa_keluarga) }}'.includes(searchQuery.toLowerCase()))">
                                    <td class="p-3.5 whitespace-nowrap text-xs font-mono text-on-surface-variant">
                                        {{ $z->created_at ? \Carbon\Carbon::parse($z->created_at)->format('H:i') : '-' }} WIB
                                    </td>
                                    <td class="p-3.5 whitespace-nowrap text-center">
                                        @if($z->jenis === 'fitrah')
                                            <span class="px-2.5 py-0.5 text-xs rounded-full bg-success-container text-success font-bold uppercase border border-success/20">Fitrah</span>
                                        @elseif($z->jenis === 'maal')
                                            <span class="px-2.5 py-0.5 text-xs rounded-full bg-tertiary-container text-on-tertiary-container font-bold uppercase border border-outline-variant/40">Maal</span>
                                        @else
                                            <span class="px-2.5 py-0.5 text-xs rounded-full bg-primary-container text-on-primary-container font-bold uppercase border border-outline-variant/40">Infak</span>
                                        @endif
                                    </td>
                                    <td class="p-3.5">
                                        <p class="font-semibold text-on-surface text-sm">{{ $z->nama_jiwa_keluarga }}</p>
                                        @if($z->alamat && $z->alamat !== '-')
                                            <p class="text-xs text-on-surface-variant truncate max-w-[180px]">{{ $z->alamat }}</p>
                                        @endif
                                    </td>
                                    <td class="p-3.5 text-right font-semibold whitespace-nowrap">
                                        @if($z->nominal && $z->nominal > 0)
                                            <span class="{{ $st === 'terverifikasi' ? 'text-success font-bold' : 'text-on-surface-variant' }}">{{ $rupiah($z->nominal) }}</span>
                                        @else
                                            <span class="text-on-surface-variant text-xs">-</span>
                                        @endif
                                    </td>
                                    <td class="p-3.5 text-right font-semibold whitespace-nowrap">
                                        @if($z->berat_beras_kg && $z->berat_beras_kg > 0)
                                            <span class="{{ $st === 'terverifikasi' ? 'text-warning font-bold' : 'text-on-surface-variant' }}">{{ number_format($z->berat_beras_kg, 2, ',', '.') }} kg</span>
                                            @if($z->nilai_beras)
                                                <p class="text-xs text-warning mt-0.5">
                                                    ≈ {{ $rupiah($z->nilai_beras) }}
                                                </p>
                                            @endif
                                        @else
                                            <span class="text-on-surface-variant text-xs">-</span>
                                        @endif
                                    </td>
                                    <td class="p-3.5 text-center whitespace-nowrap">
                                        @if($st === 'menunggu')
                                            <x-m3.lencana nada="menunggu">Menunggu</x-m3.lencana>
                                        @elseif($st === 'terverifikasi')
                                            <x-m3.lencana nada="berhasil">Terverifikasi</x-m3.lencana>
                                        @else
                                            <x-m3.lencana nada="galat">Ditolak</x-m3.lencana>
                                        @endif
                                    </td>
                                    <td class="p-3.5 text-center whitespace-nowrap">
                                        @if($st === 'menunggu')
                                            <div class="flex items-center justify-center gap-1.5">
                                                <form action="{{ $verifikasiRoute($z->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <x-m3.tombol jenis="kedua" type="submit" ikon="check_circle">
                                                        Verifikasi
                                                    </x-m3.tombol>
                                                </form>
                                                <form action="{{ $tolakRoute($z->id) }}" method="POST" class="inline"
                                                      @submit.prevent="konfirmasiTolak($el)">
                                                    @csrf
                                                    <x-m3.tombol jenis="teks" type="submit" class="!text-error">
                                                        Tolak
                                                    </x-m3.tombol>
                                                </form>
                                            </div>
                                        @elseif($st === 'terverifikasi')
                                            <a href="{{ route('zakat.kuitansi', $z->id) }}" target="_blank">
                                                <x-m3.tombol jenis="kedua" ikon="print">
                                                    Kuitansi
                                                </x-m3.tombol>
                                            </a>
                                        @else
                                            <form action="{{ $verifikasiRoute($z->id) }}" method="POST" class="inline">
                                                @csrf
                                                <x-m3.tombol jenis="teks" type="submit">
                                                    Verifikasi Ulang
                                                </x-m3.tombol>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8">
                                        <x-m3.keadaan-kosong judul="Belum Ada Transaksi" penjelasan="Pengajuan dari jemaah atau form akan muncul di sini untuk diverifikasi." ikon="receipt_long">
                                            <x-m3.tombol jenis="teks" type="button" onclick="window.scrollTo({top:0, behavior:'smooth'})" ikon="arrow_upward">
                                                Kembali ke Form
                                            </x-m3.tombol>
                                        </x-m3.keadaan-kosong>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Mobile List View -->
                <div class="md:hidden space-y-3">
                    @forelse ($catatanHariIni as $z)
                        @php
                            $st = $z->status_verifikasi ?? 'terverifikasi';
                        @endphp
                        <div class="border border-outline-variant/60 rounded-2xl p-4 bg-surface-container-lowest shadow-xs"
                             x-show="(statusFilter === 'semua' || statusFilter === '{{ $st }}') && (!searchQuery || '{{ strtolower($z->nama_jiwa_keluarga) }}'.includes(searchQuery.toLowerCase()))">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        @if($z->jenis === 'fitrah')
                                            <span class="px-2 py-0.5 text-xs rounded-full bg-success-container text-success font-bold uppercase border border-success/20">Fitrah</span>
                                        @elseif($z->jenis === 'maal')
                                            <span class="px-2 py-0.5 text-xs rounded-full bg-tertiary-container text-on-tertiary-container font-bold uppercase border border-outline-variant/40">Maal</span>
                                        @else
                                            <span class="px-2 py-0.5 text-xs rounded-full bg-primary-container text-on-primary-container font-bold uppercase border border-outline-variant/40">Infak</span>
                                        @endif
                                        <span class="text-xs font-mono text-on-surface-variant">{{ $z->created_at ? \Carbon\Carbon::parse($z->created_at)->format('H:i') : '-' }} WIB</span>
                                    </div>
                                    <p class="font-bold text-on-surface text-sm">{{ $z->nama_jiwa_keluarga }}</p>
                                    @if($z->alamat && $z->alamat !== '-')
                                        <p class="text-xs text-on-surface-variant">{{ $z->alamat }}</p>
                                    @endif
                                </div>
                                <div>
                                    @if($st === 'menunggu')
                                        <x-m3.lencana nada="menunggu">Menunggu</x-m3.lencana>
                                    @elseif($st === 'terverifikasi')
                                        <x-m3.lencana nada="berhasil">Terverifikasi</x-m3.lencana>
                                    @else
                                        <x-m3.lencana nada="galat">Ditolak</x-m3.lencana>
                                    @endif
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-3 bg-surface-container-low p-3 rounded-xl mb-3 text-xs">
                                <div>
                                    <p class="text-on-surface-variant mb-0.5">Uang Tunai</p>
                                    @if($z->nominal && $z->nominal > 0)
                                        <p class="font-bold {{ $st === 'terverifikasi' ? 'text-success' : 'text-on-surface' }}">{{ $rupiah($z->nominal) }}</p>
                                    @else
                                        <p class="text-on-surface-variant">-</p>
                                    @endif
                                </div>
                                <div class="text-right">
                                    <p class="text-on-surface-variant mb-0.5">Beras</p>
                                    @if($z->berat_beras_kg && $z->berat_beras_kg > 0)
                                        <p class="font-bold {{ $st === 'terverifikasi' ? 'text-warning' : 'text-on-surface' }}">{{ number_format($z->berat_beras_kg, 2, ',', '.') }} kg</p>
                                    @else
                                        <p class="text-on-surface-variant">-</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-col gap-2">
                                @if($st === 'menunggu')
                                    <div class="flex gap-2">
                                        <form action="{{ $verifikasiRoute($z->id) }}" method="POST" class="flex-1">
                                            @csrf
                                            <x-m3.tombol jenis="kedua" type="submit" ikon="check_circle" class="w-full">
                                                Verifikasi
                                            </x-m3.tombol>
                                        </form>
                                        <form action="{{ $tolakRoute($z->id) }}" method="POST" class="flex-1"
                                              @submit.prevent="konfirmasiTolak($el)">
                                            @csrf
                                            <x-m3.tombol jenis="teks" type="submit" class="w-full !text-error">
                                                Tolak
                                            </x-m3.tombol>
                                        </form>
                                    </div>
                                @elseif($st === 'terverifikasi')
                                    <a href="{{ route('zakat.kuitansi', $z->id) }}" target="_blank" class="block w-full">
                                        <x-m3.tombol jenis="kedua" ikon="print" class="w-full">
                                            Kuitansi
                                        </x-m3.tombol>
                                    </a>
                                @else
                                    <form action="{{ $verifikasiRoute($z->id) }}" method="POST" class="w-full">
                                        @csrf
                                        <x-m3.tombol jenis="teks" type="submit" class="w-full">
                                            Verifikasi Ulang
                                        </x-m3.tombol>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <x-m3.keadaan-kosong judul="Belum Ada Transaksi" penjelasan="Pengajuan dari jemaah atau form akan muncul di sini untuk diverifikasi." ikon="receipt_long">
                            <x-m3.tombol jenis="teks" type="button" onclick="window.scrollTo({top:0, behavior:'smooth'})" ikon="arrow_upward">
                                Kembali ke Form
                            </x-m3.tombol>
                        </x-m3.keadaan-kosong>
                    @endforelse
                </div>

                <!-- Footer Summary Table -->
                <div class="mt-4 pt-4 border-t border-outline-variant flex flex-col sm:flex-row sm:items-center justify-between text-xs text-on-surface-variant gap-3">
                    <span class="flex items-center gap-1.5 text-on-surface-variant bg-surface-container-low px-3 py-1.5 rounded-xl border border-outline-variant/40">
                        <span class="material-symbols-outlined text-[16px] text-warning">info</span>
                        Status "Menunggu" belum dimasukkan ke rekening kas atau gudang beras.
                    </span>
                    <span class="text-on-surface-variant text-center sm:text-right">DKM Hub &copy; {{ date('Y') }}</span>
                </div>
            </x-m3.kartu>
        </div>

    </div>

    <x-m3.dialog id="dialog-tolak" judul="Tolak transaksi ini?">
        <p class="text-sm text-on-surface-variant">
            Transaksi zakat/infak ini akan ditandai sebagai <strong>Ditolak</strong>. Pemasukan tidak akan dicatat ke buku kas maupun gudang beras.
        </p>
        <x-slot name="aksi">
            <x-m3.tombol jenis="teks" type="button" @click="batalTolak()">
                Batal
            </x-m3.tombol>
            <x-m3.tombol jenis="utama" type="button" class="!bg-error !text-on-error" @click="lanjutTolak()">
                Tolak Transaksi
            </x-m3.tombol>
        </x-slot>
    </x-m3.dialog>
</div>
@endsection
