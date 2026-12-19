@extends('layouts.panel')

@section('title', 'Integrasi WhatsApp: DKM Hub Admin')
@section('page-title', 'Integrasi Sistem')
@section('page-subtitle', 'Status bot WhatsApp, verifikasi transfer, dan layanan terhubung')

@section('content')

{{-- Breadcrumb --}}
<div class="flex items-center gap-2 text-xs text-on-surface-variant mb-6">
    <a href="{{ url('admin/dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
    <span class="material-symbols-outlined text-[14px]">chevron_right</span>
    <span class="text-on-surface font-medium">Integrasi</span>
</div>

{{-- Tab Navigasi MD3 --}}
<div class="flex items-center gap-1.5 p-1.5 bg-surface-container-low border border-outline-variant/60 rounded-2xl mb-6 shadow-xs overflow-x-auto">
    <a href="#whatsapp" onclick="document.getElementById('whatsapp')?.scrollIntoView({behavior:'smooth'}); return false;"
       class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold uppercase tracking-wider transition-all duration-200 {{ $tab === 'whatsapp' ? 'bg-primary text-on-primary shadow-xs' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high' }}">
        <span class="material-symbols-outlined text-[16px]">chat</span> WhatsApp
    </a>
    <a href="#verifikasi" onclick="document.getElementById('verifikasi')?.scrollIntoView({behavior:'smooth'}); return false;"
       class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold uppercase tracking-wider transition-all duration-200 {{ $tab === 'verifikasi' ? 'bg-primary text-on-primary shadow-xs' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high' }}">
        <span class="material-symbols-outlined text-[16px]">fact_check</span> Verifikasi Transfer
    </a>
    <a href="#status" onclick="document.getElementById('status')?.scrollIntoView({behavior:'smooth'}); return false;"
       class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-semibold uppercase tracking-wider transition-all duration-200 {{ $tab === 'status' ? 'bg-primary text-on-primary shadow-xs' : 'text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high' }}">
        <span class="material-symbols-outlined text-[16px]">monitor_heart</span> Status Layanan
    </a>
</div>

{{-- ===================== FORM KONFIGURASI WHATSAPP ===================== --}}
@if(session('success'))
    <x-m3.notifikasi tipe="success" class="mb-6">
        {{ session('success') }}
    </x-m3.notifikasi>
@endif
@if($errors->any())
    <div class="mb-6 text-sm text-on-error-container bg-error-container/70 border border-error/30 rounded-2xl px-5 py-3.5 shadow-xs">
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
        </ul>
    </div>
@endif

<x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs mb-6" x-data="{ konfirmasiBuka: false }">
    <div class="px-6 py-4 border-b border-outline-variant/60 bg-surface-container-low flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <h3 class="font-bold text-on-surface text-sm">Pengaturan Bot WhatsApp</h3>
            <p class="text-xs text-on-surface-variant mt-0.5">Atur dari sini, tersimpan otomatis dan langsung berlaku, tanpa perlu menyentuh kode.</p>
        </div>
        <span class="text-[11px] font-medium text-on-surface-variant bg-surface px-2.5 py-1 rounded-full border border-outline-variant/40">Penyimpanan aman &amp; terenkripsi</span>
    </div>

    <form action="{{ route('admin.integrasi.whatsapp.save') }}" method="POST" class="p-6 space-y-5">
        @csrf

        <div class="flex items-center justify-between gap-4 p-4 rounded-2xl border transition-colors {{ $whatsapp['aktif'] ? 'border-success/30 bg-success-container/20 text-on-surface' : 'border-error/30 bg-error-container/20 text-on-surface' }}">
            <div>
                <p class="text-sm font-bold text-on-surface">Layanan Bot WhatsApp Aktif</p>
                <p class="text-xs text-on-surface-variant mt-0.5">Saat aktif, bot menjawab pertanyaan jemaah secara otomatis. Saat dimatikan, bot memberi tahu bahwa layanan sedang dinonaktifkan sementara.</p>
            </div>
            <div class="flex flex-col items-end gap-1 shrink-0">
                <x-m3.sakelar name="aktif" value="1" :checked="$whatsapp['aktif']" onchange="this.form.requestSubmit()" />
                <span class="text-[10px] text-on-surface-variant">(otomatis tersimpan)</span>
            </div>
        </div>

        <div class="p-4 sm:p-5 rounded-2xl border border-outline-variant/60 bg-surface-container-low">
            <div class="flex items-center gap-2 mb-1">
                <span class="material-symbols-outlined text-[20px] text-primary shrink-0">shield_person</span>
                <label class="text-sm font-bold text-on-surface">Saat layanan dimatikan, siapa yang diblokir total?</label>
            </div>
            <p class="text-xs text-on-surface-variant mb-3.5 leading-relaxed">
                Nomor yang terkena blokir tidak akan mendapat respons apa pun dari bot selain pesan bahwa layanan sedang nonaktif. Kebijakan ini berlaku sama persis di grup maupun obrolan pribadi.
            </p>

            <div class="space-y-2.5">
                {{-- Opsi 1: Hanya jemaah/publik --}}
                <label class="group relative flex items-start gap-3.5 p-3.5 sm:p-4 rounded-xl border cursor-pointer transition-all duration-150 has-[:checked]:border-primary has-[:checked]:bg-primary-container/10 has-[:checked]:ring-1 has-[:checked]:ring-primary/30 border-outline-variant/60 bg-surface hover:bg-surface-container-lowest hover:border-outline shadow-xs">
                    <input type="radio" name="blokir_untuk" value="jemaah_saja" {{ $whatsapp['blokir_untuk'] === 'jemaah_saja' ? 'checked' : '' }}
                           class="mt-0.5 w-4 h-4 text-primary border-outline-variant focus:ring-primary/20 shrink-0 cursor-pointer">
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="text-sm font-bold text-on-surface group-has-[:checked]:text-primary transition-colors">Hanya Jemaah / Publik</span>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant group-has-[:checked]:bg-primary-container/30 group-has-[:checked]:text-primary transition-colors">Bawaan</span>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">Admin dan marbot tetap bisa menggunakan bot untuk mengelola dan memantau sistem masjid.</p>
                    </div>
                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant/60 group-has-[:checked]:text-primary shrink-0 mt-0.5 transition-colors">groups</span>
                </label>

                {{-- Opsi 2: Jemaah & marbot --}}
                <label class="group relative flex items-start gap-3.5 p-3.5 sm:p-4 rounded-xl border cursor-pointer transition-all duration-150 has-[:checked]:border-primary has-[:checked]:bg-primary-container/10 has-[:checked]:ring-1 has-[:checked]:ring-primary/30 border-outline-variant/60 bg-surface hover:bg-surface-container-lowest hover:border-outline shadow-xs">
                    <input type="radio" name="blokir_untuk" value="non_super_admin" {{ $whatsapp['blokir_untuk'] === 'non_super_admin' ? 'checked' : '' }}
                           class="mt-0.5 w-4 h-4 text-primary border-outline-variant focus:ring-primary/20 shrink-0 cursor-pointer">
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="text-sm font-bold text-on-surface group-has-[:checked]:text-primary transition-colors">Jemaah dan Marbot</span>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant group-has-[:checked]:bg-secondary-container group-has-[:checked]:text-on-secondary-container transition-colors">Ketat</span>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">Hanya Super Admin yang tetap bisa menggunakan bot. Akses bot untuk marbot dinonaktifkan sementara.</p>
                    </div>
                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant/60 group-has-[:checked]:text-primary shrink-0 mt-0.5 transition-colors">admin_panel_settings</span>
                </label>

                {{-- Opsi 3: Semua orang tanpa kecuali --}}
                <label class="group relative flex items-start gap-3.5 p-3.5 sm:p-4 rounded-xl border cursor-pointer transition-all duration-150 has-[:checked]:border-primary has-[:checked]:bg-primary-container/10 has-[:checked]:ring-1 has-[:checked]:ring-primary/30 border-outline-variant/60 bg-surface hover:bg-surface-container-lowest hover:border-outline shadow-xs">
                    <input type="radio" name="blokir_untuk" value="semua" {{ $whatsapp['blokir_untuk'] === 'semua' ? 'checked' : '' }}
                           class="mt-0.5 w-4 h-4 text-primary border-outline-variant focus:ring-primary/20 shrink-0 cursor-pointer">
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <span class="text-sm font-bold text-on-surface group-has-[:checked]:text-primary transition-colors">Semua Orang Tanpa Kecuali</span>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-surface-container-high text-on-surface-variant group-has-[:checked]:bg-error-container/40 group-has-[:checked]:text-error transition-colors">Blokir Total</span>
                        </div>
                        <p class="text-xs text-on-surface-variant leading-relaxed">Seluruh nomor diblokir termasuk Super Admin. Layanan hanya dapat dinyalakan kembali melalui halaman web ini.</p>
                    </div>
                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant/60 group-has-[:checked]:text-error shrink-0 mt-0.5 transition-colors">lock</span>
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Nomor WhatsApp Bot</label>
                <input type="text" name="nomor_terhubung" inputmode="numeric" placeholder="628xxxxxxxxx"
                       value="{{ $whatsapp['nomor_terhubung'] }}"
                       class="w-full border border-outline-variant rounded-xl px-4 py-2.5 text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">
                <p class="text-[11px] text-on-surface-variant mt-1">Nomor WhatsApp yang dipakai bot (diawali 62, tanpa tanda +). Informasi saja, tidak perlu diubah.</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Di Grup Mana Bot Boleh Membalas?</label>
                <div class="relative">
                    <select name="mode_grup" class="w-full border border-outline-variant rounded-xl pl-4 pr-10 py-2.5 text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors appearance-none cursor-pointer">
                        <option value="open" {{ $whatsapp['mode_grup'] === 'open' ? 'selected' : '' }}>Semua grup, bot aktif di semua grup</option>
                        <option value="allowlist" {{ $whatsapp['mode_grup'] === 'allowlist' ? 'selected' : '' }}>Grup tertentu saja, hanya grup yang didaftarkan</option>
                        <option value="pairing" {{ $whatsapp['mode_grup'] === 'pairing' ? 'selected' : '' }}>Nonaktif di grup, bot hanya layani chat pribadi</option>
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]">
                        expand_more
                    </span>
                </div>
                <p class="text-[11px] text-on-surface-variant mt-1">Perubahan berlaku setelah menekan tombol "Terapkan ke Bot" di bawah.</p>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Daftar Grup yang Diizinkan (dipakai saat mode "Grup tertentu saja")</label>
            <textarea name="group_allow_from" rows="3" placeholder="Satu ID grup per baris, contoh:&#10;120363430663023529@g.us&#10;120363123456789@g.us"
                      class="w-full border border-outline-variant rounded-xl px-4 py-2.5 text-sm font-mono bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-colors">{{ implode(PHP_EOL, $whatsapp['group_allow_from'] ?? []) }}</textarea>
            <p class="text-[11px] text-on-surface-variant mt-1">Cara mendapat ID grup: tanyakan ke pengembang, atau lihat di halaman Broadcast WhatsApp. Cukup tempel angka polosnya (contoh: 120363430663023529).</p>
        </div>

        <div class="flex items-center justify-between gap-4 p-4 rounded-2xl border border-outline-variant/60 bg-surface-container-low">
            <div>
                <p class="text-sm font-bold text-on-surface">Balas hanya saat ditandai di grup</p>
                <p class="text-xs text-on-surface-variant mt-0.5">Bot hanya menjawab di grup ketika disebut (tag) atau membalas pesan bot, supaya tidak ramai sendiri.</p>
            </div>
            <x-m3.sakelar name="require_mention" value="1" :checked="$whatsapp['require_mention']" />
        </div>

        <div class="flex items-center justify-between gap-4 p-4 rounded-2xl border border-outline-variant/60 bg-surface-container-low">
            <div>
                <p class="text-sm font-bold text-on-surface">Balas obrolan santai (di luar topik masjid)</p>
                <p class="text-xs text-on-surface-variant mt-0.5">Saat aktif, pesan yang tidak berhubungan dengan masjid tetap dibalas dengan obrolan ringan yang ramah, bukan sekadar "belum paham". Saat dimatikan, bot kembali mengirim daftar topik yang didukung.</p>
            </div>
            <x-m3.sakelar name="obrolan_santai" value="1" :checked="$whatsapp['obrolan_santai']" />
        </div>

        <div class="flex items-center gap-2 text-xs text-on-surface-variant bg-surface-container border border-outline-variant/60 rounded-xl px-4 py-3">
            <span class="material-symbols-outlined text-[18px] text-secondary shrink-0">info</span>
            <span>Pengaturan tersimpan otomatis. Toggle "Layanan Bot" langsung berlaku; pilihan lain (termasuk obrolan santai) aktif setelah menekan "Simpan Perubahan", dan jangkauan grup &amp; balas-saat-ditandai baru efektif setelah menekan tombol "Terapkan ke Bot".</span>
        </div>

        <div class="flex justify-end">
            <x-m3.tombol type="submit" jenis="utama" ikon="save">
                Simpan Perubahan
            </x-m3.tombol>
        </div>
    </form>

    {{-- Terapkan pengaturan grup ke bot --}}
    <form id="form-terapkan-bot" action="{{ route('admin.integrasi.whatsapp.apply') }}" method="POST"
          class="px-6 py-4 border-t border-outline-variant/60 bg-surface-container-low flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        @csrf
        <p class="text-xs text-on-surface-variant">
            <span class="font-semibold text-on-surface">Terapkan ke Bot:</span>
            menyalin pengaturan di atas ke aplikasi bot WhatsApp lalu menyambungkannya ulang.
            Perubahan jangkauan grup &amp; balas-saat-ditandai baru berlaku setelah ini.
        </p>
        <x-m3.tombol type="button" @click="konfirmasiBuka = true" jenis="outline" class="shrink-0" ikon="sync">
            Terapkan ke Bot
        </x-m3.tombol>
    </form>

    {{-- Modal Dialog Konfirmasi Terapkan ke Bot (Material Design 3 Google + Anti-Slop) --}}
    <div x-show="konfirmasiBuka"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.escape.window="konfirmasiBuka = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs"
         x-cloak>
        <div @click.outside="konfirmasiBuka = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
             class="bg-surface-container-lowest border border-outline-variant/60 rounded-3xl shadow-xl max-w-md w-full p-6 sm:p-7 flex flex-col gap-4 text-on-surface">

            {{-- Header + Ikon M3 --}}
            <div class="flex items-start gap-3.5">
                <div class="w-12 h-12 rounded-2xl bg-primary-container/20 border border-primary/20 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[24px]">sync</span>
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="font-serif font-bold text-lg text-primary leading-tight">Terapkan Pengaturan ke Bot?</h3>
                    <p class="text-xs text-on-surface-variant font-medium mt-1">Konfirmasi Tindakan Operasional</p>
                </div>
                <button type="button" @click="konfirmasiBuka = false" class="text-on-surface-variant hover:text-on-surface p-1 rounded-full hover:bg-surface-container transition-colors min-w-[36px] min-h-[36px] flex items-center justify-center -mr-2 -mt-1 cursor-pointer" aria-label="Tutup dialog">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            {{-- Isi Pesan Dialog --}}
            <div class="text-xs text-on-surface-variant leading-relaxed space-y-2.5 bg-surface-container-low p-4 rounded-2xl border border-outline-variant/40">
                <p>
                    Pengaturan terbaru akan disinkronkan ke gateway WhatsApp.
                </p>
                <div class="flex items-center gap-2 text-warning font-semibold pt-2 border-t border-outline-variant/30">
                    <span class="material-symbols-outlined text-[16px] shrink-0">info</span>
                    <span>Bot akan menyambung ulang selama beberapa detik.</span>
                </div>
            </div>

            {{-- Tombol Aksi M3 --}}
            <div class="flex items-center justify-end gap-2.5 pt-1">
                <x-m3.tombol type="button" jenis="teks" @click="konfirmasiBuka = false" class="text-xs">
                    Batal
                </x-m3.tombol>
                <x-m3.tombol type="button" jenis="utama" @click="document.getElementById('form-terapkan-bot').submit()" ikon="sync" class="text-xs">
                    Ya, Terapkan Sekarang
                </x-m3.tombol>
            </div>
        </div>
    </div>
</x-m3.kartu>

{{-- ===================== WHATSAPP GATEWAY ===================== --}}
<x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs mb-6" id="whatsapp">
    <div class="px-6 py-4 border-b border-outline-variant/60 bg-surface-container-low flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h3 class="font-bold text-on-surface text-sm">Koneksi &amp; Ringkasan WhatsApp</h3>
            <p class="text-xs text-on-surface-variant mt-0.5">Ringkasan kondisi bot, diperiksa otomatis, bukan angka tempelan</p>
        </div>
        @if($whatsapp['aktif'])
            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-success bg-success-container/70 border border-success/30 px-3 py-1 rounded-full">
                <span class="w-2 h-2 rounded-full bg-success"></span>
                BOT AKTIF
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-error bg-error-container/70 border border-error/30 px-3 py-1 rounded-full">
                <span class="w-2 h-2 rounded-full bg-error"></span>
                BOT NONAKTIF
            </span>
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 divide-y md:divide-y-0 md:divide-x divide-outline-variant/60">
        <div class="p-5">
            <p class="text-[11px] uppercase tracking-wider text-on-surface-variant font-semibold mb-1.5">Nomor WhatsApp Bot</p>
            @if($whatsapp['nomor_terhubung'] !== '')
                @php
                    $rawNomor = (string) $whatsapp['nomor_terhubung'];
                    if (preg_match('/^62(\d{3})(\d{4})(\d{4})$/', $rawNomor, $m)) {
                        $tampilNomor = '+62 ' . $m[1] . '-' . $m[2] . '-' . $m[3];
                    } else {
                        $tampilNomor = '+' . $rawNomor;
                    }
                @endphp
                <p class="font-bold text-on-surface">{{ $tampilNomor }}</p>
                <p class="text-[11px] text-on-surface-variant mt-0.5">nomor yang dipakai bot saat ini</p>
            @else
                <p class="font-bold text-warning">Belum diisi</p>
                <p class="text-[11px] text-on-surface-variant mt-0.5">isi di form pengaturan di atas</p>
            @endif
        </div>
        <div class="p-5">
            <p class="text-[11px] uppercase tracking-wider text-on-surface-variant font-semibold mb-1.5">Transaksi dari Bot</p>
            <p class="font-bold text-on-surface">
                {{ $whatsapp['transaksi_24jam'] ?? '-' }}
                <span class="text-[11px] font-normal text-on-surface-variant">/ 24 jam</span>
            </p>
            <p class="text-[11px] text-on-surface-variant mt-0.5">
                Total tercatat: {{ $whatsapp['transaksi_total'] ?? '-' }} entri kas masuk lewat bot
            </p>
        </div>
        <div class="p-5">
            <p class="text-[11px] uppercase tracking-wider text-on-surface-variant font-semibold mb-1.5">Jangkauan Grup</p>
            <p class="font-bold text-on-surface capitalize">
                @if($whatsapp['mode_grup'] === 'open') Semua grup
                @elseif($whatsapp['mode_grup'] === 'allowlist') Grup tertentu
                @else Chat pribadi saja @endif
            </p>
            <p class="text-[11px] text-on-surface-variant mt-0.5">
                Bot balas jika ditandai:
                <span class="font-semibold {{ $whatsapp['require_mention'] ? 'text-success' : 'text-on-surface' }}">
                    {{ $whatsapp['require_mention'] ? 'Ya' : 'Tidak' }}
                </span>
            </p>
        </div>
        <div class="p-5">
            <p class="text-[11px] uppercase tracking-wider text-on-surface-variant font-semibold mb-1.5">Koneksi WhatsApp</p>
            @if($whatsapp['bridge']['online'])
                <p class="font-bold text-success flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-success"></span> Terhubung
                </p>
                <p class="text-[11px] text-on-surface-variant mt-0.5">siap kirim &amp; terima pesan</p>
            @else
                <p class="font-bold text-error flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-error"></span> Terputus
                </p>
                <p class="text-[11px] text-on-surface-variant mt-0.5">cek apakah aplikasi bot (Hermes) sedang hidup</p>
            @endif
        </div>
    </div>
</x-m3.kartu>

{{-- ===================== RINGKASAN CARD ===================== --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6" id="verifikasi">
    {{-- Verifikasi Transfer --}}
    <x-m3.kartu class="p-6 border border-outline-variant/60 shadow-xs flex flex-col justify-between {{ $tab === 'verifikasi' ? 'ring-2 ring-primary/40' : '' }}">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div class="w-11 h-11 rounded-2xl bg-primary-container/30 border border-primary/20 flex items-center justify-center text-primary">
                    <span class="material-symbols-outlined text-[22px]">receipt_long</span>
                </div>
                @if($verifikasi['tersedia'] && ($verifikasi['pending'] ?? 0) > 0)
                    <span class="flex items-center gap-1.5 text-xs font-bold text-on-warning-container bg-warning-container/80 border border-warning/30 px-3 py-1.5 rounded-full">
                        <span class="w-2 h-2 rounded-full bg-warning badge-pulse"></span>
                        {{ $verifikasi['pending'] }} MENUNGGU
                    </span>
                @else
                    <span class="flex items-center gap-1.5 text-xs font-bold text-on-success-container bg-success-container/80 border border-success/30 px-3 py-1.5 rounded-full">
                        <span class="w-2 h-2 rounded-full bg-success"></span>
                        TIDAK ADA ANTRIAN
                    </span>
                @endif
            </div>
            <h3 class="font-bold text-on-surface text-base">Verifikasi Bukti Transfer</h3>
            <p class="text-xs text-on-surface-variant mt-1 mb-4">Memeriksa &amp; mengesahkan bukti transfer infak/zakat/kurban dari jemaah</p>
            <div class="space-y-2 text-xs bg-surface-container-low rounded-xl p-3 border border-outline-variant/40">
                <div class="flex items-center justify-between">
                    <span class="text-on-surface-variant">Terverifikasi</span>
                    <span class="font-semibold text-on-surface">{{ $verifikasi['terverifikasi'] ?? '-' }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-on-surface-variant">Menunggu verifikasi</span>
                    <span class="font-semibold text-warning">{{ $verifikasi['pending'] ?? '-' }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-on-surface-variant">Total tercatat</span>
                    <span class="font-semibold text-on-surface">{{ $verifikasi['total'] ?? '-' }}</span>
                </div>
            </div>
        </div>
        <x-m3.tombol href="{{ url('admin/zakat/verifikasi') }}" jenis="utama" class="mt-4 w-full justify-center" ikon="fact_check">
            Buka Halaman Verifikasi
        </x-m3.tombol>
    </x-m3.kartu>

    {{-- AI Agent / FAQ --}}
    <x-m3.kartu class="p-6 border border-outline-variant/60 shadow-xs flex flex-col justify-between {{ $tab === 'whatsapp' ? 'ring-2 ring-primary/40' : '' }}">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div class="w-11 h-11 rounded-2xl bg-secondary-container/40 border border-secondary/20 flex items-center justify-center text-secondary">
                    <span class="material-symbols-outlined text-[22px]">smart_toy</span>
                </div>
                @if($whatsapp['aktif'])
                    <span class="flex items-center gap-1.5 text-xs font-bold text-on-success-container bg-success-container/80 border border-success/30 px-3 py-1.5 rounded-full">
                        <span class="w-2 h-2 rounded-full bg-success"></span>
                        AKTIF
                    </span>
                @else
                    <span class="flex items-center gap-1.5 text-xs font-bold text-on-error-container bg-error-container/80 border border-error/30 px-3 py-1.5 rounded-full">
                        <span class="w-2 h-2 rounded-full bg-error"></span>
                        NONAKTIF
                    </span>
                @endif
            </div>
            <h3 class="font-bold text-on-surface text-base">Asisten WhatsApp (Jawab Otomatis)</h3>
            <p class="text-xs text-on-surface-variant mt-1 mb-4">Menjawab pertanyaan jemaah: jadwal, rekening, kas, kurban &amp; lainnya</p>
            <div class="space-y-2 text-xs bg-surface-container-low rounded-xl p-3 border border-outline-variant/40">
                <div class="flex items-center justify-between">
                    <span class="text-on-surface-variant">Sumber jawaban</span>
                    <span class="font-semibold text-on-surface">Data website masjid (selalu terbaru)</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-on-surface-variant">Entri kas via bot</span>
                    <span class="font-semibold text-primary">{{ $whatsapp['transaksi_total'] ?? '-' }} total</span>
                </div>
            </div>
        </div>
        <div class="mt-4 w-full flex items-center justify-center gap-2 py-3 bg-surface-container-low border border-outline-variant/60 text-on-surface-variant rounded-full text-xs font-semibold">
            <span class="material-symbols-outlined text-[16px]">info</span>
            Dikelola otomatis oleh sistem, tidak perlu diubah manual
        </div>
    </x-m3.kartu>
</div>

{{-- ===================== ANTRIAN VERIFIKASI ===================== --}}
@if($verifikasi['tersedia'] && count($verifikasi['antrian']) > 0)
<x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs mb-6">
    <div class="px-6 py-4 border-b border-outline-variant/60 bg-surface-container-low flex items-center justify-between">
        <h3 class="font-bold text-on-surface text-sm">Antrian Verifikasi ({{ count($verifikasi['antrian']) }} terbaru)</h3>
        <a href="{{ url('posko/zakat/verifikasi') }}" class="text-xs text-primary font-semibold hover:underline">Lihat Semua</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-surface-container-low text-left text-xs uppercase tracking-wider text-on-surface-variant font-semibold border-b border-outline-variant/60">
                    <th class="px-5 py-3 font-semibold">ID</th>
                    <th class="px-5 py-3 font-semibold">Jenis</th>
                    <th class="px-5 py-3 font-semibold text-right">Nominal</th>
                    <th class="px-5 py-3 font-semibold text-center">Kode Unik</th>
                    <th class="px-5 py-3 font-semibold">Rekening Tujuan</th>
                    <th class="px-5 py-3 font-semibold">Ref</th>
                    <th class="px-5 py-3 font-semibold text-right">Waktu</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant/40">
                @foreach($verifikasi['antrian'] as $a)
                <tr class="hover:bg-surface-container-low transition-colors">
                    <td class="px-5 py-3 text-on-surface-variant font-mono text-xs">#{{ $a->id }}</td>
                    <td class="px-5 py-3 font-medium text-on-surface capitalize">{{ str_replace('_', ' ', (string) $a->jenis_pembayaran) }}</td>
                    <td class="px-5 py-3 font-semibold text-on-surface text-right">Rp {{ number_format((float) $a->nominal, 0, ',', '.') }}</td>
                    <td class="px-5 py-3 text-center"><span class="font-mono text-xs bg-surface-container-high border border-outline-variant/60 px-2 py-0.5 rounded">{{ $a->kode_unik ?? '-' }}</span></td>
                    <td class="px-5 py-3 text-xs text-on-surface-variant font-mono">{{ $a->rekening_tujuan ?? '-' }}</td>
                    <td class="px-5 py-3 text-xs text-on-surface-variant">{{ $a->nomor_referensi ?? '-' }}</td>
                    <td class="px-5 py-3 text-xs text-on-surface-variant text-right">
                        @if($a->waktu_transaksi) {{ \Carbon\Carbon::parse($a->waktu_transaksi)->format('d M H:i') }} @else {{ optional($a->created_at)->format('d M H:i') ?? '-' }} @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-m3.kartu>
@endif

{{-- ===================== STATUS KONEKSI ===================== --}}
<x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs" id="status">
    <div class="px-6 py-4 border-b border-outline-variant/60 bg-surface-container-low flex items-center justify-between">
        <div>
            <h3 class="font-bold text-on-surface text-sm">Status Koneksi Sistem</h3>
            <p class="text-xs text-on-surface-variant mt-0.5">Diperiksa langsung saat halaman dimuat, bukan data tempelan</p>
        </div>
        <x-m3.tombol type="button" onclick="statusRefresh()" jenis="secondary" ukuran="aksi" ikon="refresh">
            Segarkan Status
        </x-m3.tombol>
    </div>
    <div class="divide-y divide-outline-variant/40" id="svcList">
        @foreach($services as $svc)
        <div class="flex items-center gap-4 px-6 py-4 hover:bg-surface-container-lowest transition-colors">
            <div class="w-10 h-10 rounded-2xl bg-surface-container-high border border-outline-variant/60 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-primary text-[20px]">{{ $svc['icon'] }}</span>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-on-surface">{{ $svc['name'] }}</p>
                @if(($svc['endpoint'] ?? '') !== '')
                    <p class="text-xs text-on-surface-variant font-mono truncate">{{ $svc['endpoint'] }}</p>
                @endif
                <p class="text-[11px] text-on-surface-variant mt-0.5">{{ $svc['desc'] }}</p>
            </div>
            @if($svc['latency'] !== '-')
            <div class="hidden sm:flex items-center gap-1 text-xs text-on-surface-variant">
                <span class="material-symbols-outlined text-[14px]">speed</span>
                {{ $svc['latency'] }}
            </div>
            @endif
            @if($svc['status'] === 'online')
                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-success bg-success-container/70 border border-success/30 px-3 py-1 rounded-full shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                    Online
                </span>
            @elseif($svc['status'] === 'warning')
                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-warning bg-warning-container/70 border border-warning/30 px-3 py-1 rounded-full shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-warning"></span>
                    Perhatian
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-error bg-error-container/70 border border-error/30 px-3 py-1 rounded-full shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full bg-error"></span>
                    Offline
                </span>
            @endif
        </div>
        @endforeach
    </div>
    <div class="px-6 py-3.5 border-t border-outline-variant/60 bg-surface-container-low">
        <p class="text-xs text-on-surface-variant">Terakhir diperbarui: <strong id="svcTime" class="text-on-surface">{{ $diproses }} WIB</strong> · dicek ulang otomatis setiap 30 detik</p>
    </div>
</x-m3.kartu>

<script>
    (function () {
        var SVC_URL = "{{ route('admin.integrasi.whatsapp.status') }}";

        function badge(status) {
            if (status === 'online') {
                return '<span class="inline-flex items-center gap-1.5 text-xs font-bold text-success bg-success-container/70 border border-success/30 px-3 py-1 rounded-full shrink-0"><span class="w-1.5 h-1.5 rounded-full bg-success"></span>Online</span>';
            }
            if (status === 'warning') {
                return '<span class="inline-flex items-center gap-1.5 text-xs font-bold text-warning bg-warning-container/70 border border-warning/30 px-3 py-1 rounded-full shrink-0"><span class="w-1.5 h-1.5 rounded-full bg-warning"></span>Perhatian</span>';
            }
            return '<span class="inline-flex items-center gap-1.5 text-xs font-bold text-error bg-error-container/70 border border-error/30 px-3 py-1 rounded-full shrink-0"><span class="w-1.5 h-1.5 rounded-full bg-error"></span>Offline</span>';
        }

        function render(services) {
            var box = document.getElementById('svcList');
            if (!box || !Array.isArray(services)) return;
            box.innerHTML = services.map(function (s) {
                var lat = (s.latency && s.latency !== '-')
                    ? '<div class="hidden sm:flex items-center gap-1 text-xs text-on-surface-variant"><span class="material-symbols-outlined text-[14px]">speed</span>' + s.latency + '</div>'
                    : '';
                return '<div class="flex items-center gap-4 px-6 py-4 hover:bg-surface-container-lowest transition-colors">' +
                    '<div class="w-10 h-10 rounded-2xl bg-surface-container-high border border-outline-variant/60 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-primary text-[20px]">' + (s.icon || 'sync') + '</span></div>' +
                    '<div class="flex-1 min-w-0"><p class="text-sm font-semibold text-on-surface">' + s.name + '</p>' +
                    ((s.endpoint && s.endpoint !== '') ? '<p class="text-xs text-on-surface-variant font-mono truncate">' + s.endpoint + '</p>' : '') +
                    '<p class="text-[11px] text-on-surface-variant mt-0.5">' + (s.desc || '') + '</p></div>' +
                    lat + badge(s.status) + '</div>';
            }).join('');
        }

        window.statusRefresh = async function () {
            try {
                var r = await fetch(SVC_URL, { headers: { 'Accept': 'application/json' } });
                if (!r.ok) return;
                var d = await r.json();
                render(d.services);
                var t = document.getElementById('svcTime');
                if (t && d.diproses) t.textContent = d.diproses + ' WIB';
            } catch (e) { /* jaga-jaga: biarkan tampilan lama */ }
        };

        setInterval(statusRefresh, 30000);
    })();
</script>

@endsection
