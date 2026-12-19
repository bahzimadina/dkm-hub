@extends('layouts.panel')

@section('title', 'Pengaturan Sistem: DKM Hub Admin')
@section('page-title', 'Pengaturan Sistem')
@section('page-subtitle', 'Konfigurasi parameter sistem, periode zakat, kurban, dan profil masjid')

@section('content')

{{-- Header --}}
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <nav class="flex items-center gap-2 text-xs text-on-surface-variant mb-1">
            <a href="{{ url('admin/dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
            <span class="material-symbols-outlined text-[14px]">chevron_right</span>
            <span class="text-on-surface font-medium">Pengaturan Sistem</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl font-bold text-primary">Pengaturan Sistem</h1>
        <p class="text-on-surface-variant text-sm mt-0.5">Konfigurasi parameter sistem, periode zakat, kurban, dan profil masjid</p>
    </div>
</div>

{{-- Notification Messages --}}
@if (session('success'))
    <x-m3.notifikasi tipe="success" class="mb-6">
        {{ session('success') }}
    </x-m3.notifikasi>
@endif

@if (session('error'))
    <x-m3.notifikasi tipe="error" class="mb-6">
        {{ session('error') }}
    </x-m3.notifikasi>
@endif

@if ($errors->any())
    <x-m3.notifikasi tipe="error" judul="Terjadi kesalahan validasi:" posisi="atas" class="mb-6">
        <ul class="list-disc list-inside space-y-1 text-xs sm:text-sm">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </x-m3.notifikasi>
@endif

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- LEFT: Main Settings Form (2 cols) --}}
    <div class="lg:col-span-2 space-y-6">

        <form method="POST" action="{{ route('admin.pengaturan.sistem.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            {{-- Periode Zakat Fitrah Section --}}
            <x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs">
                <div class="px-6 py-4.5 border-b border-outline-variant/60 bg-surface-container-low flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-2xl bg-primary-container/40 border border-primary/25 flex items-center justify-center text-primary shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-[22px] leading-none">volunteer_activism</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-on-surface text-sm">Periode Zakat Fitrah</h3>
                        <p class="text-xs text-on-surface-variant">Tentukan periode penerimaan zakat fitrah</p>
                    </div>
                    <div class="ml-auto">
                        <span class="text-[11px] font-bold {{ ($periodInfo['active'] ?? false) ? 'text-success bg-success-container/70 border-success/30' : 'text-error bg-error-container/70 border-error/30' }} border px-3 py-1 rounded-full">
                            {{ ($periodInfo['active'] ?? false) ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                </div>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Tanggal Mulai</label>
                        <div class="relative">
                            <input type="text" id="periode_mulai_display" readonly
                                value="{{ old('periode_mulai_display', $periodeMulai ? \Carbon\Carbon::parse($periodeMulai)->format('d/m/y') : '') }}"
                                placeholder="DD/MM/YY"
                                class="w-full px-3.5 py-2.5 pr-10 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                            <input type="date" name="periode_mulai" id="periode_mulai" lang="id-ID"
                                value="{{ old('periode_mulai', $periodeMulai ? \Carbon\Carbon::parse($periodeMulai)->format('Y-m-d') : '') }}"
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            <span class="material-symbols-outlined pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[18px]">calendar_month</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Tanggal Selesai</label>
                        <div class="relative">
                            <input type="text" id="periode_selesai_display" readonly
                                value="{{ old('periode_selesai_display', $periodeSelesai ? \Carbon\Carbon::parse($periodeSelesai)->format('d/m/y') : '') }}"
                                placeholder="DD/MM/YY"
                                class="w-full px-3.5 py-2.5 pr-10 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                            <input type="date" name="periode_selesai" id="periode_selesai" lang="id-ID"
                                value="{{ old('periode_selesai', $periodeSelesai ? \Carbon\Carbon::parse($periodeSelesai)->format('Y-m-d') : '') }}"
                                class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                            <span class="material-symbols-outlined pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[18px]">calendar_month</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Harga Beras per KG (Rp)</label>
                        <input type="number" name="harga_beras" id="harga-beras"
                               value="{{ old('harga_beras', \App\Models\Setting::get('harga_beras_per_kg', config('masjid.zakat.harga_beras_per_kg_default'))) }}"
                               class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Nilai Fitrah per Jiwa (uang)</label>
                        <input type="number" name="zakat_fitrah_per_jiwa" id="fitrah-per-jiwa" min="0" step="500"
                               value="{{ old('zakat_fitrah_per_jiwa', \App\Models\Setting::get('zakat_fitrah_per_jiwa', 42500)) }}"
                               class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                        <p class="mt-1 text-[11px] text-on-surface-variant">Acuan bayar fitrah dengan uang (per jiwa).</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Berat Beras Fitrah per Jiwa (kg)</label>
                        <input type="number" name="zakat_fitrah_beras_kg" id="fitrah-beras-kg" min="0.01" step="0.1"
                               value="{{ old('zakat_fitrah_beras_kg', \App\Models\Setting::get('zakat_fitrah_beras_kg', 2.5)) }}"
                               class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                        <p class="mt-1 text-[11px] text-on-surface-variant">1 sha' = 2,5 kg beras per jiwa.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Fidyah per Hari</label>
                        <input type="number" name="zakat_fidyah_per_hari" id="fidyah-per-hari" min="0" step="500"
                               value="{{ old('zakat_fidyah_per_hari', \App\Models\Setting::get('zakat_fidyah_per_hari', 45000)) }}"
                               class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                        <p class="mt-1 text-[11px] text-on-surface-variant">Acuan fidyah (per hari puasa yang ditinggalkan).</p>
                    </div>
                </div>
            </x-m3.kartu>

            {{-- Profil Masjid --}}
            <x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs">
                <div class="px-6 py-4.5 border-b border-outline-variant/60 bg-surface-container-low flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-2xl bg-primary-container/40 border border-primary/25 flex items-center justify-center text-primary shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-[22px] leading-none">mosque</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-on-surface text-sm">Profil Masjid &amp; Kontak</h3>
                        <p class="text-xs text-on-surface-variant">Informasi dasar masjid yang ditampilkan di sistem</p>
                    </div>
                </div>
                <div class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Logo / Foto Profil Masjid</label>
                        <div class="flex items-center gap-4" x-data="{ preview: {{ (\App\Models\Setting::get('masjid.logo') ?? \App\Models\Setting::get('logo_masjid')) ? \Illuminate\Support\Js::from(asset('storage/' . (\App\Models\Setting::get('masjid.logo') ?? \App\Models\Setting::get('logo_masjid')))) : 'null' }}, hapusLogo: false }">
                            <input type="hidden" name="hapus_logo" :value="hapusLogo ? '1' : '0'">
                            <div class="w-14 h-14 rounded-xl bg-primary-container/30 border border-outline-variant overflow-hidden flex items-center justify-center shrink-0">
                                <img x-show="preview" :src="preview" class="w-full h-full object-cover" alt="Preview logo masjid">
                                <span class="material-symbols-outlined text-primary text-2xl" x-show="!preview">mosque</span>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <input type="file" name="logo_masjid" id="logo-masjid" accept="image/png,image/jpeg,image/webp" x-ref="logoInput"
                                           @change="if ($event.target.files[0]) { preview = URL.createObjectURL($event.target.files[0]); hapusLogo = false; }"
                                           class="w-full text-sm text-on-surface-variant file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-primary-container file:text-on-primary-container hover:file:bg-primary-container/80 file:cursor-pointer cursor-pointer">
                                    <button type="button" x-show="preview" @click="preview = null; hapusLogo = true; $refs.logoInput.value = ''"
                                            class="shrink-0 px-3 py-2 text-xs font-medium text-error hover:bg-error-container/40 rounded-lg transition-colors border border-error/20 flex items-center gap-1"
                                            title="Hapus foto profil masjid">
                                        <span class="material-symbols-outlined text-[16px]">delete</span>
                                        <span class="hidden sm:inline">Hapus</span>
                                    </button>
                                </div>
                                <p class="text-xs text-on-surface-variant mt-1">Tampil di header sidebar admin dan halaman publik/jemaah (pengganti ikon bawaan). Opsional, maks 2MB.</p>
                                @error('logo_masjid')
                                    <p class="text-xs text-error mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Nama Masjid</label>
                            <input type="text" name="nama_masjid" id="nama-masjid"
                                   value="{{ old('nama_masjid', \App\Models\Setting::get('masjid.nama') ?? \App\Models\Setting::get('nama_masjid') ?? 'Masjid Al-Ikhlas') }}"
                                   class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Alamat Masjid</label>
                            <input type="text" name="alamat_masjid" id="alamat-masjid"
                                   value="{{ old('alamat_masjid', \App\Models\Setting::get('masjid.alamat') ?? \App\Models\Setting::get('alamat_masjid') ?? 'Jl. Masjid No. 1, Jakarta') }}"
                                   class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Bank / Dompet Rekening Resmi</label>
                            @php
                                $__bankKode = old('bank_masjid', \App\Models\Setting::get('masjid.rekening_bank', config('masjid.rekening.bank')));
                                $__bankTersimpan = \App\Models\Setting::get('masjid.rekening_bank', config('masjid.rekening.bank'));
                                $__dompetList = \App\Models\KasDompet::where('is_active', true)->orderBy('nama_dompet')->get();
                            @endphp
                            <div class="relative">
                                <select name="bank_masjid" id="bank-masjid"
                                        class="w-full px-3.5 pr-10 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors appearance-none cursor-pointer">
                                <option value="" data-digit="0" data-nama="">-- Pilih Bank / Dompet --</option>

                                @if($__dompetList->count() > 0)
                                    <optgroup label="Dompet Kas Masjid">
                                        @foreach($__dompetList as $d)
                                            @php
                                                $mKode = null;
                                                $mBank = null;
                                                foreach (config('bank.daftar', []) as $k => $b) {
                                                    if (strcasecmp($b['nama'], (string) $d->nama_dompet) === 0
                                                        || strcasecmp($b['singkat'], (string) $d->nama_dompet) === 0
                                                        || strcasecmp($k, (string) $d->nama_dompet) === 0) {
                                                        $mKode = $k;
                                                        $mBank = $b;
                                                        break;
                                                    }
                                                }
                                                $val = $mKode ?? $d->nama_dompet;
                                                $digit = $mBank['digit'] ?? 0;
                                                $namaTampil = $mBank['nama'] ?? $d->nama_dompet;
                                                $isSelected = ($__bankKode === $val
                                                    || strcasecmp((string)$__bankTersimpan, (string)$val) === 0
                                                    || strcasecmp((string)$__bankTersimpan, (string)$d->nama_dompet) === 0);

                                                $labelTampil = $d->nama_dompet;
                                                if ($mBank && strcasecmp($mBank['nama'], $d->nama_dompet) !== 0) {
                                                    $labelTampil .= ' (' . $mBank['nama'] . ')';
                                                }
                                                if ($d->nomor_rekening) {
                                                    $labelTampil .= ', ' . $d->nomor_rekening;
                                                }
                                                if ($d->atas_nama) {
                                                    $labelTampil .= ' (a.n. ' . $d->atas_nama . ')';
                                                }
                                            @endphp
                                            <option value="{{ $val }}"
                                                    data-digit="{{ $digit }}"
                                                    data-nama="{{ $namaTampil }}"
                                                    data-norek="{{ $d->nomor_rekening ?? '' }}"
                                                    data-an="{{ $d->atas_nama ?? '' }}"
                                                    {{ $isSelected ? 'selected' : '' }}>
                                                {{ $labelTampil }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif

                                <optgroup label="Daftar Bank Lainnya">
                                    @foreach(config('bank.daftar', []) as $kode => $bank)
                                        @php
                                            $sudahAda = $__dompetList->contains(function($d) use ($kode, $bank) {
                                                return strcasecmp($d->nama_dompet, $kode) === 0
                                                    || strcasecmp($d->nama_dompet, $bank['nama']) === 0
                                                    || strcasecmp($d->nama_dompet, $bank['singkat']) === 0;
                                        });
                                    @endphp
                                    @if(! $sudahAda)
                                        <option value="{{ $kode }}" data-digit="{{ $bank['digit'] }}" data-nama="{{ $bank['nama'] }}"
                                                {{ ($__bankKode === $kode || strcasecmp((string)$__bankTersimpan, $kode) === 0) ? 'selected' : '' }}>
                                            {{ $bank['nama'] }}@if($bank['digit'] > 0) ({{ $bank['digit'] }} digit)@endif
                                        </option>
                                    @endif
                                @endforeach
                            </optgroup>
                                </select>
                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]">
                                    expand_more
                                </span>
                            </div>
                        <p class="mt-1 text-[11px] text-on-surface-variant" id="hint-digit">Pilih dompet kas → nomor rekening &amp; atas nama otomatis terisi dan divalidasi.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Nomor Rekening</label>
                        <input type="text" name="no_rekening" id="no-rekening"
                               value="{{ old('no_rekening', \App\Models\Setting::get('masjid.rekening_no', config('masjid.rekening.nomor'))) }}"
                               class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Atas Nama Rekening</label>
                        <input type="text" name="nama_rekening" id="nama-rekening"
                               value="{{ old('nama_rekening', \App\Models\Setting::get('masjid.rekening_an', config('masjid.rekening.atas_nama'))) }}"
                               class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                    </div>
                    <div class="sm:col-span-2">
                        <div class="rounded-2xl border border-outline-variant/60 bg-surface-container-low px-4 py-3">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-on-surface-variant">Preview rekening resmi (dipakai halaman zakat, flyer &amp; jawaban bot)</p>
                            <p class="mt-1 text-sm font-semibold text-on-surface" id="preview-rekening">-</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Email Masjid</label>
                        <input type="email" name="email_masjid" id="email-masjid"
                               value="{{ old('email_masjid', \App\Models\Setting::get('masjid.email') ?? \App\Models\Setting::get('email_masjid') ?? 'admin@dkm-hub.local') }}"
                               placeholder="contoh: admin@masjid.id"
                               class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Nomor Kontak / WhatsApp</label>
                        <input type="text" name="kontak_masjid" id="kontak-masjid"
                               value="{{ old('kontak_masjid', \App\Models\Setting::get('masjid.kontak') ?? \App\Models\Setting::get('kontak_masjid') ?? '+62 822-1234-5678') }}"
                               placeholder="contoh: +62 822-xxxx-xxxx"
                               class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                    </div>
                </div>
            </div>
            </x-m3.kartu>

            {{-- Tema Warna Dinamis (Material You / M3 Dynamic Color) — FR-TEMA-01 --}}
            <x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs"
                        x-data="temaDinamis()" x-init="init()">
                <div class="px-6 py-4.5 border-b border-outline-variant/60 bg-surface-container-low flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-2xl bg-tertiary-container/50 border border-tertiary/30 flex items-center justify-center text-tertiary shrink-0 shadow-xs">
                        <span class="material-symbols-outlined text-[22px] leading-none">palette</span>
                    </div>
                    <div class="flex-1">
                        <h3 class="font-bold text-on-surface text-sm">Tema Warna Dinamis</h3>
                        <p class="text-xs text-on-surface-variant">Warna sistem dibuat otomatis dari logo masjid. Panel admin saja untuk saat ini.</p>
                    </div>
                    <span class="text-[11px] font-semibold px-2.5 py-1 rounded-full shrink-0"
                          :class="aktif ? 'bg-primary-container text-on-primary-container' : 'bg-surface-container text-on-surface-variant border border-outline-variant/60'"
                          x-text="aktif ? 'Aktif' : 'Nonaktif'"></span>
                </div>

                <div class="p-6 space-y-5">
                    <template x-if="pesan">
                        <div class="text-xs rounded-lg px-3.5 py-2.5 border"
                             :class="pesanError ? 'bg-error-container/40 border-error/30 text-on-error-container' : 'bg-primary-container border-primary/25 text-on-primary-container'"
                             x-text="pesan"></div>
                    </template>

                    {{-- Belum ada palet aktif maupun draft --}}
                    <template x-if="!draft && !paletAktif">
                        <div class="space-y-4">
                            <p class="text-sm text-on-surface-variant leading-relaxed">Buat otomatis dari logo masjid, atau pilih warna sendiri. Logo hitam-putih/monokrom otomatis memakai warna brand hijau standar.</p>
                            <div class="flex flex-wrap items-center gap-3">
                                <input type="file" x-ref="gambarSumber" accept="image/png,image/jpeg,image/webp" class="hidden" @change="generate($event.target.files[0])">
                                <x-m3.tombol type="button" jenis="utama" ikon="auto_awesome" @click="generate(null)" x-bind:disabled="memuat">
                                    Buat dari Logo
                                </x-m3.tombol>

                                <span class="text-xs text-on-surface-variant/70 select-none">atau</span>

                                <label class="group inline-flex items-center gap-2 pl-1.5 pr-3.5 h-10 rounded-full border border-outline-variant/70 hover:border-outline hover:bg-surface-container-low transition-colors cursor-pointer"
                                       :class="memuat && 'opacity-50 pointer-events-none'">
                                    <span class="relative w-6 h-6 rounded-full border border-outline-variant/60 shadow-xs overflow-hidden shrink-0">
                                        <input type="color" x-ref="warnaManual" value="#003626" class="absolute -inset-1 cursor-pointer opacity-0"
                                               @input="warnaPreview = $event.target.value" @change="generateManual($event.target.value)" :disabled="memuat">
                                        <span class="absolute inset-0" :style="`background:${warnaPreview}`"></span>
                                    </span>
                                    <span class="text-xs font-medium text-on-surface-variant group-hover:text-on-surface">Pilih warna sendiri</span>
                                </label>

                                <button type="button" @click="$refs.gambarSumber.click()" :disabled="memuat"
                                        class="text-xs font-medium text-primary hover:underline underline-offset-2 disabled:opacity-50">
                                    Unggah gambar lain
                                </button>
                            </div>
                        </div>
                    </template>

                    {{-- Draft menunggu konfirmasi --}}
                    <template x-if="draft">
                        <div class="space-y-4">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-outlined text-[18px] text-tertiary">pending</span>
                                <p class="text-xs font-semibold text-on-surface">Pratinjau tema baru — belum diterapkan</p>
                            </div>

                            <template x-if="draft.monokrom">
                                <div class="text-xs rounded-lg px-3.5 py-2.5 bg-secondary-container/40 border border-secondary/25 text-on-secondary-container">
                                    Logo hitam-putih terdeteksi — warna dipertahankan ke hijau brand standar. Pilih warna sendiri kalau mau yang lain.
                                </div>
                            </template>

                            <div class="grid grid-cols-3 sm:grid-cols-6 gap-2.5" x-show="draft">
                                <template x-for="peran in peranWarna" :key="peran.kunci">
                                    <div class="rounded-xl overflow-hidden border border-outline-variant/60">
                                        <div class="h-12" :style="`background:${draft.scheme.light[peran.kunci]}`"></div>
                                        <div class="px-2 py-1.5 bg-surface">
                                            <p class="text-[10px] font-semibold text-on-surface truncate" x-text="peran.label"></p>
                                            <p class="text-[9px] text-on-surface-variant font-mono" x-text="draft.scheme.light[peran.kunci]"></p>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <template x-if="draft.peringatan_kontras && draft.peringatan_kontras.length > 0">
                                <div class="text-xs rounded-lg px-3.5 py-2.5 bg-error-container/30 border border-error/25 text-on-error-container">
                                    <p class="font-semibold mb-1">Peringatan kontras (di bawah standar AA 4.5:1):</p>
                                    <ul class="list-disc list-inside space-y-0.5">
                                        <template x-for="p in draft.peringatan_kontras" :key="p.pasangan">
                                            <li x-text="`${p.pasangan} — rasio ${p.rasio}:1`"></li>
                                        </template>
                                    </ul>
                                </div>
                            </template>

                            <div class="flex items-center gap-2">
                                <x-m3.tombol type="button" jenis="utama" ikon="check" @click="terapkan()" x-bind:disabled="memuat">Terapkan</x-m3.tombol>
                                <x-m3.tombol type="button" jenis="kedua" ikon="close" @click="buang()" x-bind:disabled="memuat">Buang</x-m3.tombol>
                            </div>
                        </div>
                    </template>

                    {{-- Palet aktif (sudah pernah diterapkan) --}}
                    <template x-if="paletAktif && !draft">
                        <div class="space-y-4">
                            <div class="grid grid-cols-3 sm:grid-cols-6 gap-2.5">
                                <template x-for="peran in peranWarna" :key="peran.kunci">
                                    <div class="rounded-xl overflow-hidden border border-outline-variant/60">
                                        <div class="h-12" :style="`background:${paletAktif.scheme.light[peran.kunci]}`"></div>
                                        <div class="px-2 py-1.5 bg-surface">
                                            <p class="text-[10px] font-semibold text-on-surface truncate" x-text="peran.label"></p>
                                            <p class="text-[9px] text-on-surface-variant font-mono" x-text="paletAktif.scheme.light[peran.kunci]"></p>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div class="flex items-center gap-3 flex-wrap pt-1">
                                <label class="inline-flex items-center gap-2.5 cursor-pointer">
                                    <input type="checkbox" class="sr-only peer" :checked="aktif" @change="aktif ? nonaktifkan() : aktifkan()">
                                    <span class="w-10 h-5.5 rounded-full bg-outline-variant peer-checked:bg-primary relative transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-4.5 after:h-4.5 after:rounded-full after:bg-white after:shadow-sm after:transition-transform peer-checked:after:translate-x-4.5"></span>
                                    <span class="text-xs font-medium text-on-surface" x-text="aktif ? 'Tema dinamis aktif' : 'Tema dinamis nonaktif (warna brand standar dipakai)'"></span>
                                </label>

                                <span class="w-px h-4 bg-outline-variant/70 shrink-0"></span>

                                <input type="file" x-ref="gambarSumberUlang" accept="image/png,image/jpeg,image/webp" class="hidden" @change="generate($event.target.files[0])">
                                <button type="button" @click="generate(null)" :disabled="memuat" class="text-xs font-medium text-primary hover:underline underline-offset-2 disabled:opacity-50">Buat ulang dari logo</button>
                                <button type="button" @click="$refs.gambarSumberUlang.click()" :disabled="memuat" class="text-xs font-medium text-on-surface-variant hover:text-on-surface underline underline-offset-2 disabled:opacity-50">Gambar lain</button>

                                <label class="group inline-flex items-center gap-2 pl-1 pr-3 h-8 rounded-full hover:bg-surface-container-low transition-colors cursor-pointer" :class="memuat && 'opacity-50 pointer-events-none'">
                                    <span class="relative w-5 h-5 rounded-full border border-outline-variant/60 shadow-xs overflow-hidden shrink-0">
                                        <input type="color" x-ref="warnaManualUlang" value="#003626" class="absolute -inset-1 cursor-pointer opacity-0"
                                               @input="warnaPreview = $event.target.value" @change="generateManual($event.target.value)" :disabled="memuat">
                                        <span class="absolute inset-0" :style="`background:${warnaPreview}`"></span>
                                    </span>
                                    <span class="text-xs font-medium text-on-surface-variant group-hover:text-on-surface">Pilih warna sendiri</span>
                                </label>
                            </div>
                        </div>
                    </template>
                </div>
            </x-m3.kartu>

            {{-- Periode & Alokasi Kurban --}}
            <x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs">
                <div class="px-6 py-4.5 border-b border-outline-variant/60 bg-surface-container-low flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-2xl bg-secondary-container/50 border border-secondary/30 flex items-center justify-center text-secondary shrink-0 shadow-xs">
                        <x-m3.ikon-sapi class="text-[22px]" />
                    </div>
                    <div>
                        <h3 class="font-bold text-on-surface text-sm">Periode &amp; Alokasi Kurban</h3>
                        <p class="text-xs text-on-surface-variant">Konfigurasi musim kurban dan kapasitas slot hewan</p>
                    </div>
                    <div class="ml-auto">
                        @php
                            $__kurbanMulai = app(\App\Services\SettingsService::class)->get('kurban.periode_mulai');
                            $__kurbanSelesai = app(\App\Services\SettingsService::class)->get('kurban.periode_selesai');
                            $__kurbanAktif = $__kurbanMulai && $__kurbanSelesai
                                && now()->between(\Carbon\Carbon::parse($__kurbanMulai)->startOfDay(), \Carbon\Carbon::parse($__kurbanSelesai)->endOfDay());
                        @endphp
                        <span class="text-[11px] font-bold {{ $__kurbanAktif ? 'text-success bg-success-container/70 border-success/30' : 'text-on-surface-variant bg-surface-container-high border-outline-variant/60' }} border px-3 py-1 rounded-full">
                            {{ $__kurbanAktif ? 'Periode Aktif' : 'Di Luar Periode' }}
                        </span>
                    </div>
                </div>

                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Periode Mulai --}}
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Periode Mulai</label>
                        <input
                            type="date"
                            id="kurban-mulai"
                            name="kurban_mulai"
                            value="{{ app(\App\Services\SettingsService::class)->get('kurban.periode_mulai', optional(\App\Models\Event::where('jenis', 'Kurban')->first())->tanggal_mulai?->format('Y-m-d') ?? data_get(collect(app(\App\Services\AgendaSettingsService::class)->catalog())->firstWhere('slug', 'idul-adha'), 'date', '2026-06-01')) }}"
                            class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                        >
                    </div>

                    {{-- Periode Selesai --}}
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Periode Selesai</label>
                        <input
                            type="date"
                            id="kurban-selesai"
                            name="kurban_selesai"
                            value="{{ app(\App\Services\SettingsService::class)->get('kurban.periode_selesai', optional(\App\Models\Event::where('jenis', 'Kurban')->first())->tanggal_selesai?->format('Y-m-d') ?? '2026-06-07') }}"
                            class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                        >
                    </div>

                    {{-- Alokasi Sapi --}}
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Alokasi Orang per Sapi</label>
                        <input
                            type="number"
                            id="alokasi-sapi"
                            name="alokasi_sapi"
                            value="{{ old('alokasi_sapi', app(\App\Services\SettingsService::class)->get('kurban.alokasi.sapi', 7)) }}"
                            min="1"
                            class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                        >
                    </div>

                    {{-- Alokasi Kambing --}}
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Alokasi Orang per Kambing</label>
                        <input
                            type="number"
                            id="alokasi-kambing"
                            name="alokasi_kambing"
                            value="{{ old('alokasi_kambing', app(\App\Services\SettingsService::class)->get('kurban.alokasi.kambing', 1)) }}"
                            min="1"
                            class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                        >
                    </div>

                    {{-- Estimasi Kambing Biasa --}}
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Estimasi Karkas Kambing Biasa (kg)</label>
                        <input
                            type="number"
                            step="0.01"
                            id="estimasi-kambing-biasa"
                            name="estimasi_kambing_biasa"
                            value="{{ old('estimasi_kambing_biasa', app(\App\Services\SettingsService::class)->get('kurban.estimasi.kambing_biasa', 10)) }}"
                            min="0.01"
                            class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                        >
                    </div>

                    {{-- Estimasi Kambing Premium --}}
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Estimasi Karkas Kambing Premium (kg)</label>
                        <input
                            type="number"
                            step="0.01"
                            id="estimasi-kambing-premium"
                            name="estimasi_kambing_premium"
                            value="{{ old('estimasi_kambing_premium', app(\App\Services\SettingsService::class)->get('kurban.estimasi.kambing_premium', 14)) }}"
                            min="0.01"
                            class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                        >
                    </div>

                    {{-- Estimasi Sapi Patungan --}}
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Estimasi Karkas Sapi Patungan (kg)</label>
                        <input
                            type="number"
                            step="0.01"
                            id="estimasi-sapi-patungan"
                            name="estimasi_sapi_patungan"
                            value="{{ old('estimasi_sapi_patungan', app(\App\Services\SettingsService::class)->get('kurban.estimasi.sapi_patungan', 17.5)) }}"
                            min="0.01"
                            class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                        >
                    </div>

                    {{-- Estimasi Sapi Perorangan --}}
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Estimasi Karkas Sapi Perorangan (kg)</label>
                        <input
                            type="number"
                            step="0.01"
                            id="estimasi-sapi-perorangan"
                            name="estimasi_sapi_perorangan"
                            value="{{ old('estimasi_sapi_perorangan', app(\App\Services\SettingsService::class)->get('kurban.estimasi.sapi_perorangan', 122.5)) }}"
                            min="0.01"
                            class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                        >
                    </div>

                    {{-- Persentase Sepertiga --}}
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Hak Pekurban Sepertiga (%)</label>
                        <input
                            type="number"
                            step="0.01"
                            id="sepertiga-persen"
                            name="sepertiga_persen"
                            value="{{ old('sepertiga_persen', app(\App\Services\SettingsService::class)->get('kurban.hak.sepertiga_persen', app(\App\Services\SettingsService::class)->get('kurban.sepertiga_persen', 33.33))) }}"
                            min="0"
                            max="100"
                            class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                        >
                    </div>

                    {{-- Maksimal Paha --}}
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Maksimal Hak Paha (kg)</label>
                        <input
                            type="number"
                            step="0.01"
                            id="paha-cap-kg"
                            name="paha_cap_kg"
                            value="{{ old('paha_cap_kg', app(\App\Services\SettingsService::class)->get('kurban.hak.paha_cap_kg', app(\App\Services\SettingsService::class)->get('kurban.paha_cap_kg', 3))) }}"
                            min="0.01"
                            class="w-full px-3.5 py-2.5 bg-surface border border-outline-variant rounded-xl text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors"
                        >
                    </div>
                </div>
            </x-m3.kartu>

            {{-- Save Button --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <x-m3.tombol type="reset" jenis="outline" class="!min-h-[44px]">
                    Reset Isian
                </x-m3.tombol>
                <x-m3.tombol id="save-settings" type="submit" jenis="utama" ikon="save">
                    Simpan Pengaturan
                </x-m3.tombol>
            </div>
        </form>

        {{-- Hari Besar Islam, revisi 2026-09-17: dulu tanggalnya hardcode di kode
             dan banyak yang meleset ~2 minggu. Sekarang datanya bisa diedit di sini;
             bot, halaman publik, dan pengingat otomatis ikut memakai nilai ini. --}}
        <form method="POST" action="{{ route('admin.pengaturan.hari-besar.update') }}" class="space-y-5">
            @csrf
            <x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs">
                <div class="px-6 py-4.5 border-b border-outline-variant/60 bg-surface-container-low flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5 flex-1 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-primary-container/40 border border-primary/25 flex items-center justify-center text-primary shrink-0 shadow-xs">
                            <span class="material-symbols-outlined text-[22px] leading-none">mosque</span>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-on-surface text-sm sm:text-base leading-tight">Hari Besar Islam</h3>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed">
                                Tanggal bawaan dihitung dengan kalender Umm al-Qura. Kalau pengumuman pemerintah berbeda, ubah di sini, balasan bot, halaman publik, dan pengingat H-1/H-0 ikut berubah.
                            </p>
                        </div>
                    </div>
                    <div class="shrink-0">
                        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary bg-primary-container/50 border border-primary/30 px-3.5 py-1.5 rounded-full shadow-xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                            {{ count($hariBesarOverrides ?? []) }} disesuaikan
                        </span>
                    </div>
                </div>
                <div class="p-6">
                    <div class="max-h-96 overflow-y-auto border border-outline-variant/60 rounded-2xl">
                        <table class="w-full text-xs">
                            <thead class="bg-surface-container-low sticky top-0 text-left text-xs uppercase tracking-wider text-on-surface-variant font-semibold border-b border-outline-variant/60">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Hari Besar</th>
                                    <th class="px-4 py-3 font-semibold">Hijriah</th>
                                    <th class="px-4 py-3 font-semibold text-right">Tanggal (Masehi)</th>
                                    <th class="px-4 py-3 font-semibold text-center">Sumber</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/40">
                                @php
                                    // F-UI-10 (audit): tabel admin ini sebelumnya tampilkan
                                    // emoji mentah (bukan Material Symbols M3 seperti sisa UI).
                                    // Pemetaan icon per emoji, fallback 'event' kalau tidak dikenal.
                                    $ikonHariBesar = [
                                        '📅' => 'calendar_month',
                                        '🕊️' => 'auto_awesome',
                                        '✨' => 'auto_awesome',
                                        '🌟' => 'star',
                                        '🌙' => 'nights_stay',
                                        '📖' => 'menu_book',
                                        '💰' => 'payments',
                                        '🎉' => 'celebration',
                                        '🐄' => 'sapi',
                                    ];
                                @endphp
                                @foreach (($hariBesarItems ?? []) as $item)
                                    <tr class="hover:bg-surface-container-low transition-colors text-on-surface">
                                        <td class="px-4 py-2.5 font-medium">
                                            <span class="inline-flex items-center gap-1.5">
                                                <x-m3.ikon :nama="$ikonHariBesar[$item['emoji'] ?? ''] ?? 'event'" class="text-[16px] text-primary" />
                                                {{ $item['event'] }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-on-surface-variant">{{ $item['hijri_date'] }}</td>
                                        <td class="px-4 py-2.5 text-right">
                                            <input type="date" name="tanggal[{{ $item['key'] }}]"
                                                   value="{{ old('tanggal.' . $item['key'], $item['date']) }}"
                                                   class="px-3 py-1.5 bg-surface border border-outline-variant rounded-lg text-xs text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors text-right">
                                        </td>
                                        <td class="px-4 py-2.5 text-center">
                                            @if (! empty($item['date_diubah_manual']))
                                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-warning bg-warning-container/70 border border-warning/30 px-2.5 py-0.5 rounded-full">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-warning"></span> Diedit manual
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-on-surface-variant bg-surface-container-high border border-outline-variant/60 px-2.5 py-0.5 rounded-full">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-outline"></span> Bawaan
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <p class="text-[11px] text-on-surface-variant mt-3">
                        Hanya tanggal yang berbeda dari data bawaan yang disimpan, jadi pembaruan bawaan
                        berikutnya tetap bisa masuk.
                    </p>

                    <div class="flex items-center justify-end gap-3 mt-4">
                        <x-m3.tombol type="submit" formaction="{{ route('admin.pengaturan.hari-besar.reset') }}"
                                onclick="return konfirmasiHapusForm(this, 'Kembalikan semua tanggal Hari Besar Islam ke data bawaan?');"
                                jenis="outline" class="!min-h-[40px] !text-xs">
                            Kembalikan ke Bawaan
                        </x-m3.tombol>
                        <x-m3.tombol type="submit" jenis="utama" ukuran="aksi" ikon="save">
                            Simpan Tanggal Hari Besar
                        </x-m3.tombol>
                    </div>
                </div>
            </x-m3.kartu>
        </form>

    </div>

    {{-- RIGHT: Info Panel --}}
    <div class="space-y-6">

        {{-- App Info --}}
        <x-m3.kartu class="p-5 border border-outline-variant/60 shadow-xs">
            <h3 class="font-bold text-on-surface text-sm mb-4">Informasi Aplikasi</h3>
            <div class="space-y-3 text-xs">
                <div class="flex justify-between items-center py-1 border-b border-outline-variant/30">
                    <span class="text-on-surface-variant">Nama Masjid</span>
                    <span class="font-semibold text-on-surface">{{ \App\Models\Setting::get('masjid.nama') ?: config('masjid.nama_masjid', 'DKM Hub') }}</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-outline-variant/30">
                    <span class="text-on-surface-variant">Versi Sistem</span>
                    <span class="font-semibold text-on-surface">DKM Hub v1.1</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-outline-variant/30">
                    <span class="text-on-surface-variant">Framework</span>
                    <span class="font-semibold text-on-surface">Laravel {{ app()->version() }}</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-outline-variant/30">
                    <span class="text-on-surface-variant">Database</span>
                    <span class="font-semibold text-on-surface font-mono">{{ config('database.default') }}</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-outline-variant/30">
                    <span class="text-on-surface-variant">PHP Version</span>
                    <span class="font-semibold text-on-surface font-mono">{{ PHP_VERSION }}</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-outline-variant/30">
                    <span class="text-on-surface-variant">Hosting</span>
                    <span class="font-semibold text-on-surface">ngrok / XAMPP</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-outline-variant/30">
                    <span class="text-on-surface-variant">Environment</span>
                    <span class="font-semibold {{ app()->environment('production') ? 'text-success' : 'text-warning' }}">{{ strtoupper(app()->environment()) }}</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-outline-variant/30">
                    <span class="text-on-surface-variant">Zona Waktu</span>
                    <span class="font-semibold text-on-surface font-mono">{{ config('app.timezone') }}</span>
                </div>
                <div class="flex justify-between items-center py-1 border-b border-outline-variant/30">
                    <span class="text-on-surface-variant">Total Pengaturan</span>
                    <span class="font-semibold text-on-surface">{{ \App\Models\Setting::count() }} kunci</span>
                </div>
                <div class="flex justify-between items-center pt-1">
                    <span class="text-on-surface-variant">Terakhir diubah</span>
                    <span class="font-semibold text-on-surface">
                        {{ optional(\App\Models\Setting::orderByDesc('updated_at')->first())->updated_at?->diffForHumans() ?? '-' }}
                    </span>
                </div>
            </div>
        </x-m3.kartu>

        {{-- Keamanan & Token Akses: KAS_ADMIN_KEY / WA_BRIDGE_SECRET dikelola
             dari sini (generate/regenerate), bukan lagi nilai statis di .env.
             Lihat SecurityTokenService. --}}
        <x-m3.kartu class="p-5 border border-outline-variant/60 shadow-xs">
            <div class="flex items-center gap-2 mb-1">
                <span class="material-symbols-outlined text-primary text-[20px]">vpn_key</span>
                <h3 class="font-bold text-on-surface text-sm">Keamanan &amp; Token Akses</h3>
            </div>
            <p class="text-xs text-on-surface-variant mb-4">Token yang dipakai sistem untuk mengizinkan akses tulis internal. Generate ulang kapan saja — token lama langsung tidak berlaku.</p>

            <div class="space-y-3">
                @foreach ([
                    'kas_admin_key' => ['label' => 'Admin Key', 'desc' => 'Dipakai internal oleh tool bot/AI (in-process, tidak pernah keluar server).'],
                    'wa_bridge_secret' => ['label' => 'Bridge Secret', 'desc' => 'Khusus proses jembatan WhatsApp eksternal (belum aktif dipakai saat ini).'],
                ] as $kunci => $meta)
                    @php($st = $tokenStatus[$kunci] ?? ['sumber' => 'belum_ada', 'preview' => null, 'dibuat_pada' => null])
                    <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-surface-container-low border border-outline-variant/40">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-on-surface text-sm">{{ $meta['label'] }}</span>
                                @if ($st['sumber'] === 'database')
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-success/15 text-success">DB</span>
                                @elseif ($st['sumber'] === 'env_fallback')
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-warning/15 text-warning">.env (lama)</span>
                                @else
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-error/15 text-error">belum ada</span>
                                @endif
                            </div>
                            <p class="text-[11px] text-on-surface-variant mt-0.5">{{ $meta['desc'] }}</p>
                            <p class="text-[11px] font-mono text-on-surface-variant mt-1">
                                @if ($st['preview'])
                                    {{ $st['preview'] }} &middot; dibuat {{ $st['dibuat_pada']?->diffForHumans() }}
                                @else
                                    Belum pernah di-generate dari halaman ini.
                                @endif
                            </p>
                        </div>
                        <form method="POST" action="{{ route('admin.pengaturan.keamanan.token.generate', $kunci) }}"
                              onsubmit="return konfirmasiHapusForm(this, 'Generate token {{ $meta['label'] }} baru? Token lama langsung tidak berlaku.');">
                            @csrf
                            <x-m3.tombol type="submit" jenis="tonal" ukuran="aksi" ikon="autorenew">
                                Generate
                            </x-m3.tombol>
                        </form>
                    </div>
                @endforeach
            </div>
        </x-m3.kartu>

        {{-- Danger Zone Refactored to subtle MD3 error container tokens --}}
        <div class="bg-error-container/20 rounded-2xl border border-error/30 p-5 text-on-error-container space-y-4 shadow-xs">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-error text-[20px]">warning</span>
                <h3 class="font-bold text-error text-sm">Zona Berbahaya</h3>
            </div>
            <p class="text-xs text-on-error-container/80">Tindakan di bawah ini memengaruhi sistem yang sedang berjalan. Lakukan dengan hati-hati.</p>
            <div class="space-y-2">
                <form method="POST" action="{{ route('admin.pengaturan.reset-queue') }}"
                      onsubmit="return konfirmasiHapusForm(this, 'Reset queue worker sekarang? Proses broadcast yang sedang jalan akan diulang dari awal oleh worker baru.');">
                    @csrf
                    <x-m3.tombol type="submit" jenis="bahaya" ukuran="aksi" ikon="sync" class="w-full justify-center">
                        Reset Queue Worker
                    </x-m3.tombol>
                </form>
                <form method="POST" action="{{ route('admin.pengaturan.bersihkan-cache') }}"
                      onsubmit="return konfirmasiHapusForm(this, 'Bersihkan cache pengaturan? Halaman berikutnya akan membaca ulang semua nilai dari database.');">
                    @csrf
                    <x-m3.tombol type="submit" jenis="bahaya" ukuran="aksi" ikon="cleaning_services" class="w-full justify-center">
                        Bersihkan Cache Pengaturan
                    </x-m3.tombol>
                </form>
            </div>
        </div>

        {{-- API Docs Link with MD3 Tonal Button --}}
        <x-m3.kartu class="p-5 border border-outline-variant/60 shadow-xs bg-surface-container-low">
            <div class="flex items-center gap-2 mb-2">
                <span class="material-symbols-outlined text-primary text-[20px]">api</span>
                <h3 class="font-bold text-on-surface text-sm">Dokumentasi API</h3>
            </div>
            <p class="text-xs text-on-surface-variant mb-4">Lihat spesifikasi OpenAPI/Swagger untuk semua endpoint sistem.</p>
            <x-m3.tombol href="{{ url('api/docs') }}" target="_blank" jenis="tonal" ukuran="aksi" ikon="open_in_new" class="w-full justify-center">
                Buka Swagger UI
            </x-m3.tombol>
        </x-m3.kartu>

    </div>
</div>

@if (session('token_baru_nilai'))
    <div x-data="{ open: true }" x-show="open" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div class="bg-surface rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4" @click.outside="open = false">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-warning text-[22px]">warning</span>
                <h3 class="font-bold text-on-surface text-base">Token {{ session('token_baru_nama') }} Baru</h3>
            </div>
            <p class="text-xs text-on-surface-variant">
                Salin sekarang — nilai ini TIDAK akan ditampilkan lagi setelah dialog ini ditutup.
            </p>
            <div class="flex items-center gap-2 bg-surface-container-low border border-outline-variant/40 rounded-xl p-3">
                <code id="token-baru-nilai" class="text-xs font-mono break-all flex-1 select-all">{{ session('token_baru_nilai') }}</code>
                <button type="button" class="shrink-0 text-primary"
                        onclick="navigator.clipboard.writeText(document.getElementById('token-baru-nilai').textContent); this.querySelector('span').textContent='check';">
                    <span class="material-symbols-outlined text-[20px]">content_copy</span>
                </button>
            </div>
            <x-m3.tombol type="button" jenis="utama" ukuran="aksi" class="w-full justify-center" @click="open = false">
                Sudah Disalin, Tutup
            </x-m3.tombol>
        </div>
    </div>
@endif

@endsection

@push('scripts')
<script>
    const saveBtn = document.getElementById('save-settings');
    if (saveBtn) {
        saveBtn.form?.addEventListener('submit', function () {
            saveBtn.innerHTML = '<span class="material-symbols-outlined text-[18px] text-current leading-none shrink-0 translate-y-[1px] animate-spin">progress_activity</span> <span class="leading-none">Menyimpan...</span>';
            saveBtn.disabled = true;
        });
    }

    function syncDateDisplay(dateInputId, displayInputId) {
        const dateInput = document.getElementById(dateInputId);
        const displayInput = document.getElementById(displayInputId);
        if (!dateInput || !displayInput) return;

        const updateDisplay = () => {
            if (!dateInput.value) {
                displayInput.value = '';
                return;
            }

            const [year, month, day] = dateInput.value.split('-');
            displayInput.value = `${day}/${month}/${year.slice(-2)}`;
        };

        dateInput.addEventListener('change', updateDisplay);
        updateDisplay();
    }

    function perbaruiRekeningOtomatis(evt) {
        const bankSelect = document.getElementById('bank-masjid');
        const nomorInput = document.getElementById('no-rekening');
        const atasInput = document.getElementById('nama-rekening');
        const hint = document.getElementById('hint-digit');
        const preview = document.getElementById('preview-rekening');
        if (!bankSelect) return;

        const opsi = bankSelect.options[bankSelect.selectedIndex];
        const digit = opsi ? parseInt(opsi.getAttribute('data-digit') || '0', 10) : 0;
        const namaBank = opsi ? opsi.getAttribute('data-nama') : '';

        if (evt && (evt.type === 'change' || evt.type === 'input') && evt.target === bankSelect && opsi) {
            const dataNorek = opsi.getAttribute('data-norek');
            const dataAn = opsi.getAttribute('data-an');
            if (dataNorek !== null && dataNorek !== undefined) {
                if (nomorInput) nomorInput.value = dataNorek;
            }
            if (dataAn !== null && dataAn !== undefined) {
                if (atasInput) atasInput.value = dataAn;
            }
        }

        if (nomorInput) {
            const angka = (nomorInput.value || '').replace(/[^0-9]/g, '');
            if (angka !== nomorInput.value) { nomorInput.value = angka; }
        }

        const nomor = nomorInput ? nomorInput.value : '';
        const atas = atasInput ? atasInput.value : '';

        if (hint) {
            if (digit > 0 && nomor.length > 0 && nomor.length !== digit) {
                hint.innerHTML = '⚠️ ' + (namaBank || 'Bank') + ' umumnya ' + digit + ' digit, nomor Anda ' + nomor.length + ' digit, pastikan sudah benar.';
                hint.className = 'mt-1 text-[11px] text-warning';
            } else if (digit > 0) {
                hint.innerHTML = '✓ Format nomor sesuai ' + (namaBank || 'bank') + ' (' + digit + ' digit).';
                hint.className = 'mt-1 text-[11px] text-success';
            } else {
                hint.innerHTML = 'Pilih dompet / bank → nomor rekening &amp; atas nama otomatis terisi dan divalidasi.';
                hint.className = 'mt-1 text-[11px] text-on-surface-variant';
            }
        }

        if (preview) {
            const bankTampil = namaBank || (opsi && opsi.text ? opsi.text.trim() : '(bank belum dipilih)');
            preview.textContent = nomor
                ? bankTampil + ', ' + nomor + (atas ? ' (' + atas + ')' : '')
                : '- belum ada nomor rekening -';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        ['bank-masjid', 'no-rekening', 'nama-rekening'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', perbaruiRekeningOtomatis);
                el.addEventListener('change', perbaruiRekeningOtomatis);
            }
        });
        perbaruiRekeningOtomatis();
    });

    syncDateDisplay('periode_mulai', 'periode_mulai_display');
    syncDateDisplay('periode_selesai', 'periode_selesai_display');

    // FR-TEMA-01: Tema Warna Dinamis (Material You / M3 Dynamic Color).
    function temaDinamis() {
        return {
            memuat: false,
            aktif: false,
            draft: null,
            paletAktif: null,
            pesan: '',
            pesanError: false,
            warnaPreview: '#003626',
            peranWarna: [
                { kunci: 'primary', label: 'Primer' },
                { kunci: 'secondary', label: 'Sekunder' },
                { kunci: 'tertiary', label: 'Tersier' },
                { kunci: 'error', label: 'Galat' },
                { kunci: 'surface', label: 'Permukaan' },
                { kunci: 'outline', label: 'Garis' },
            ],

            csrf() {
                const meta = document.querySelector('meta[name="csrf-token"]');
                return meta ? meta.content : '';
            },

            terapkanStatus(data) {
                this.aktif = !!data.aktif;
                this.draft = data.draft || null;
                this.paletAktif = data.palet_aktif || null;
            },

            async panggil(url, opsi = {}) {
                this.memuat = true;
                this.pesan = '';
                try {
                    const resp = await fetch(url, {
                        method: opsi.method || 'POST',
                        headers: opsi.body instanceof FormData
                            ? { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json' }
                            : { 'X-CSRF-TOKEN': this.csrf(), 'Accept': 'application/json', 'Content-Type': 'application/json' },
                        body: opsi.body,
                    });
                    const data = await resp.json();

                    if (!resp.ok || data.status === 'error') {
                        this.pesan = data.message || 'Terjadi kesalahan.';
                        this.pesanError = true;
                        return null;
                    }

                    this.terapkanStatus(data);
                    if (data.message) {
                        this.pesan = data.message;
                        this.pesanError = false;
                    }
                    return data;
                } catch (e) {
                    this.pesan = 'Tidak bisa menghubungi server. Coba lagi.';
                    this.pesanError = true;
                    return null;
                } finally {
                    this.memuat = false;
                }
            },

            async init() {
                const data = await this.panggil('{{ route('admin.pengaturan.tema-dinamis.status') }}', { method: 'GET' });
                if (data) this.pesan = '';
            },

            async generate(berkas) {
                let body;
                if (berkas) {
                    body = new FormData();
                    body.append('gambar_sumber', berkas);
                } else {
                    body = null;
                }
                await this.panggil('{{ route('admin.pengaturan.tema-dinamis.generate') }}', { body });
            },

            async generateManual(hex) {
                await this.panggil('{{ route('admin.pengaturan.tema-dinamis.generate-manual') }}', {
                    body: JSON.stringify({ hex }),
                });
            },

            async terapkan() {
                await this.panggil('{{ route('admin.pengaturan.tema-dinamis.terapkan') }}');
            },

            async buang() {
                await this.panggil('{{ route('admin.pengaturan.tema-dinamis.buang') }}');
            },

            async aktifkan() {
                await this.panggil('{{ route('admin.pengaturan.tema-dinamis.aktifkan') }}');
            },

            async nonaktifkan() {
                await this.panggil('{{ route('admin.pengaturan.tema-dinamis.nonaktifkan') }}');
            },
        };
    }
</script>
@endpush
