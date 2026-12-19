@extends('layouts.panel')

@section('title', 'Pengaturan Kalkulator Zakat Maal - DKM Hub Admin')

@section('page-title', 'Kalkulator Zakat Maal')
@section('page-subtitle', 'Kelola parameter nisab, harga emas, dan persentase zakat yang digunakan dalam kalkulator')

@section('content')
    <div class="max-w-4xl mx-auto space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <nav class="flex items-center gap-2 text-xs text-on-surface-variant mb-1">
                    <a href="{{ url('admin/dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <a href="{{ route('admin.zakat.index') }}" class="hover:text-primary transition-colors">Zakat &amp; Infak</a>
                    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                    <span class="text-on-surface font-medium">Kalkulator Zakat Maal</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-bold text-on-surface mb-1">Kalkulator Zakat Maal</h1>
                <p class="text-on-surface-variant text-sm">Kelola parameter nisab, harga emas, dan persentase zakat yang digunakan dalam kalkulator</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ route('admin.zakat.index') }}" ikon="arrow_back">
                    Kembali ke Zakat
                </x-m3.tombol>
            </div>
        </div>
        @if (session('success'))
            <x-m3.kartu class="bg-success-container/30 border border-success/30">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-success text-[24px]">check_circle</span>
                    <span class="text-sm font-semibold text-success">{{ session('success') }}</span>
                </div>
            </x-m3.kartu>
        @endif

        @if (session('error'))
            <x-m3.kartu class="bg-error-container/30 border border-error/30">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-error text-[24px]">error</span>
                    <span class="text-sm font-semibold text-error">{{ session('error') }}</span>
                </div>
            </x-m3.kartu>
        @endif

        @if ($errors->any())
            <x-m3.keadaan-galat judul="Isian perlu diperbaiki" penjelasan="Periksa kembali nilai yang diinputkan." ikon="error">
                <ul class="list-disc list-inside text-sm space-y-1 text-left">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-m3.keadaan-galat>
        @endif

        <!-- Parameter Kalkulator Card -->
        <x-m3.kartu class="overflow-hidden p-0">
            <div class="bg-surface-container-low border-b border-outline-variant/60 px-6 py-4 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-secondary-container text-on-secondary-container border border-outline-variant/40 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">calculate</span>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-primary">Parameter Kalkulator</h2>
                    <p class="text-xs text-on-surface-variant">Pengaturan ini akan langsung mempengaruhi perhitungan zakat maal di sistem</p>
                </div>
            </div>

            <form action="{{ route('admin.pengaturan.zakat-maal.update') }}" method="POST" class="p-6 space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Nisab Emas -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-2">
                            Nisab Emas <span class="text-error">*</span>
                        </label>
                        <div class="relative">
                            <input
                                type="number"
                                name="nisab_gram"
                                step="0.01"
                                min="0"
                                value="{{ old('nisab_gram', $nisabGram) }}"
                                required
                                placeholder="85"
                                class="w-full px-4 py-3 pr-20 border border-outline-variant rounded-xl bg-surface text-on-surface focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary text-sm transition-all"
                            >
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-sm text-on-surface-variant font-semibold">gram</span>
                        </div>
                        <p class="mt-2 text-xs text-on-surface-variant flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-primary">info</span>
                            Batas minimum harta yang wajib dikeluarkan zakatnya (standar syariat: 85 gram emas)
                        </p>
                    </div>

                    <!-- Harga Emas Per Gram -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-2">
                            Harga Emas Per Gram <span class="text-error">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm text-on-surface-variant font-semibold">Rp</span>
                            <input
                                type="number"
                                name="harga_emas_per_gram"
                                step="1"
                                min="1"
                                value="{{ old('harga_emas_per_gram', $hargaEmasPerGram) }}"
                                required
                                placeholder="1000000"
                                class="w-full pl-12 pr-4 py-3 border border-outline-variant rounded-xl bg-surface text-on-surface focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary text-sm transition-all"
                            >
                        </div>
                        <p class="mt-2 text-xs text-on-surface-variant flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-primary">info</span>
                            Harga emas murni 24 karat per gram dalam rupiah (update sesuai harga pasar terkini)
                        </p>

                        <!-- Nilai Nisab Saat Ini (MD3 Tertiary Container Banner) -->
                        <div class="mt-3 p-4 bg-secondary-container text-on-secondary-container border border-outline-variant/40 rounded-2xl shadow-xs">
                            <p class="text-sm text-on-secondary-container flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px] text-on-secondary-container">payments</span>
                                Nilai Nisab Saat Ini: <span class="font-bold text-base">Rp {{ number_format($nisabGram * $hargaEmasPerGram, 0, ',', '.') }}</span>
                            </p>
                            <p class="text-xs text-on-secondary-container/80 mt-1 pl-6">
                                ({{ $nisabGram }} gram × Rp {{ number_format($hargaEmasPerGram, 0, ',', '.') }}/gram)
                            </p>
                        </div>
                    </div>

                    <!-- Persentase Zakat -->
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-2">
                            Persentase Zakat <span class="text-error">*</span>
                        </label>
                        <div class="relative">
                            <input
                                type="number"
                                name="persentase"
                                step="0.01"
                                min="0.01"
                                max="100"
                                value="{{ old('persentase', $persentase) }}"
                                required
                                placeholder="2.5"
                                class="w-full px-4 py-3 pr-14 border border-outline-variant rounded-xl bg-surface text-on-surface focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary text-sm transition-all"
                            >
                            <span class="absolute right-4 top-1/2 -translate-y-1/2 text-sm text-on-surface-variant font-semibold">%</span>
                        </div>
                        <p class="mt-2 text-xs text-on-surface-variant flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px] text-primary">info</span>
                            Persentase zakat yang harus dibayarkan dari harta bersih (standar syariat: 2.5%)
                        </p>
                    </div>
                </div>

                <!-- Simulasi Perhitungan -->
                <div class="bg-surface-container-low border border-outline-variant/60 rounded-2xl p-5 space-y-3">
                    <h3 class="text-sm font-bold text-primary flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">calculate</span>
                        Contoh Perhitungan
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div class="p-3 bg-surface rounded-xl border border-outline-variant/40">
                            <p class="text-on-surface-variant mb-1">Jika harta bersih:</p>
                            <p class="text-lg font-bold text-primary">Rp 100.000.000</p>
                        </div>
                        <div class="p-3 bg-surface rounded-xl border border-outline-variant/40">
                            <p class="text-on-surface-variant mb-1">Zakat yang harus dibayar:</p>
                            <p class="text-lg font-bold text-success">Rp {{ number_format(100000000 * ($persentase / 100), 0, ',', '.') }}</p>
                            <p class="text-[11px] text-on-surface-variant mt-0.5">({{ $persentase }}% × Rp 100.000.000)</p>
                        </div>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="flex flex-col sm:flex-row items-center justify-end pt-4 border-t border-outline-variant/60 gap-3">
                    <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ route('admin.zakat.index') }}" ikon="arrow_back" class="w-full sm:w-auto">
                        Kembali
                    </x-m3.tombol>
                    <x-m3.tombol jenis="utama" ukuran="aksi" type="submit" ikon="save" class="w-full sm:w-auto">
                        Simpan Pengaturan
                    </x-m3.tombol>
                </div>
            </form>
        </x-m3.kartu>

        <!-- Info Panel -->
        <x-m3.kartu class="p-5">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary-container text-on-primary-container border border-outline-variant/40 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">lightbulb</span>
                </div>
                <div class="text-sm">
                    <h4 class="font-bold text-primary mb-2">Catatan Penting</h4>
                    <ul class="space-y-1.5 text-on-surface-variant text-xs">
                        <li class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[14px] text-primary">check</span>
                            Perubahan pengaturan ini akan langsung mempengaruhi perhitungan kalkulator zakat maal
                        </li>
                        <li class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[14px] text-primary">check</span>
                            Nisab standar syariat adalah 85 gram emas
                        </li>
                        <li class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[14px] text-primary">check</span>
                            Harga emas harus diupdate secara berkala sesuai harga pasar terkini
                        </li>
                        <li class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[14px] text-primary">check</span>
                            Persentase zakat maal standar adalah 2.5% sesuai ketentuan syariat
                        </li>
                        <li class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[14px] text-primary">check</span>
                            Semua perubahan akan dicatat untuk audit
                        </li>
                    </ul>
                </div>
            </div>
        </x-m3.kartu>
    </div>
@endsection
