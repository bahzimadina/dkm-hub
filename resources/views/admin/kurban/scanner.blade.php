@extends((request()->is('admin*') || auth()->check()) ? 'layouts.panel' : 'layouts.portal')

@section('title', 'Pemindai Surat Pengambilan - DKM Hub')

@section('content')
<div class="max-w-6xl mx-auto" x-data="scannerApp()">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-primary mb-1">Pemindai Surat Pengambilan</h1>
            <p class="text-on-surface-variant text-sm">Pindai QR atau masukkan kode surat pengambilan manual untuk memeriksa dan mencatat pengambilan daging kurban.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @php
                $isMarbot = auth()->check() && auth()->user()->hasRole('marbot') && !auth()->user()->hasRole('super_admin');
                $kalkulatorRoute = $isMarbot
                    ? route('posko.kurban.kalkulator')
                    : (auth()->check() ? route('admin.kurban.kalkulator') : route('kurban.kalkulator'));
                $trackingRoute = $isMarbot
                    ? route('posko.kurban.tracking')
                    : (auth()->check() ? route('admin.kurban.tracking') : route('kurban.tracking'));
            @endphp
            <x-m3.tombol jenis="secondary" ukuran="aksi" href="{{ $kalkulatorRoute }}" ikon="calculate">
                Kalkulator
            </x-m3.tombol>
            <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ $trackingRoute }}" ikon="local_shipping">
                Pelacakan
            </x-m3.tombol>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">

        {{-- ============================================================= --}}
        {{-- LEFT COLUMN: Scanner & Manual Input (2/5) --}}
        {{-- ============================================================= --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- Camera Scanner Card --}}
            <x-m3.kartu class="overflow-hidden p-0">
                <div class="bg-primary-container p-4 flex items-center justify-between">
                    <div class="flex items-center gap-2 text-on-primary-container">
                        <span class="material-symbols-outlined">qr_code_scanner</span>
                        <h3 class="font-bold text-sm">Kamera Pemindai</h3>
                    </div>
                    <div class="flex items-center gap-2">
                        {{-- Camera Flip Button --}}
                        <button @click="flipCamera()" aria-label="Ganti Kamera"
                                class="p-3 flex items-center justify-center rounded-full hover:bg-surface-container transition-colors text-on-primary-container"
                                title="Ganti Kamera">
                            <span class="material-symbols-outlined text-[20px]">flip_camera_ios</span>
                        </button>
                        {{-- Scanner Toggle --}}
                        <button @click="toggleScanner()" aria-label="Nyalakan atau Matikan Pemindai"
                                :class="scannerActive ? 'bg-error text-on-error' : 'bg-primary text-on-primary'"
                                class="px-4 py-3 rounded-full text-sm font-bold transition-colors flex items-center gap-1.5 h-[44px]">
                            <span class="material-symbols-outlined text-[18px]" x-text="scannerActive ? 'stop' : 'play_arrow'"></span>
                            <span x-text="scannerActive ? 'Berhenti' : 'Mulai'"></span>
                        </button>
                    </div>
                </div>

                {{-- Camera Error Notice --}}
                <template x-if="cameraError">
                    <div class="p-4">
                        <x-m3.keadaan-galat judul="Kamera tidak bisa dinyalakan"
                            penjelasan="Berikan izin kamera lalu coba nyalakan lagi. Bila tetap gagal, masukkan kode surat pengambilan secara manual."
                            ikon="no_photography" />
                        <p class="text-xs text-on-surface-variant text-center mt-2" x-text="cameraError"></p>
                        <div class="flex justify-center mt-3">
                            <x-m3.tombol jenis="kedua" @click="toggleScanner()">
                                <span class="material-symbols-outlined text-[18px]">refresh</span>
                                Nyalakan Ulang Pemindai
                            </x-m3.tombol>
                        </div>
                    </div>
                </template>

                {{-- Camera Viewfinder --}}
                <div class="relative bg-surface-container-lowest aspect-[4/3] w-full">
                    <div id="qr-reader" class="w-full h-full"></div>

                    {{-- Overlay saat kamera mati --}}
                    <div x-show="!scannerActive" x-transition 
                         class="absolute inset-0 bg-surface flex flex-col items-center justify-center text-center p-6 z-10">
                        <div class="w-20 h-20 rounded-full bg-surface-container flex items-center justify-center mb-4">
                            <span class="material-symbols-outlined text-on-surface-variant text-[40px]">qr_code_scanner</span>
                        </div>
                        <p class="text-on-surface font-medium mb-1">Kamera tidak aktif</p>
                        <p class="text-on-surface-variant text-sm">Ketuk tombol "Mulai" untuk mengaktifkan pemindai</p>
                    </div>

                    {{-- Processing Overlay --}}
                    <div x-show="isProcessing" x-transition
                         class="absolute inset-0 flex flex-col items-center justify-center z-20" style="background-color: var(--md-sys-color-surface)">
                        <x-m3.keadaan-memuat />
                    </div>
                </div>

                {{-- Scanner Status Bar --}}
                <div class="px-4 py-3 border-t border-outline-variant flex items-center justify-between bg-surface-container-lowest">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full" :class="scannerActive ? 'bg-success animate-pulse' : 'bg-surface-container-high'"></span>
                        <span class="text-xs font-medium text-on-surface-variant" x-text="scannerActive ? 'Pemindai aktif, arahkan ke QR' : 'Pemindai mati'"></span>
                    </div>
                    <span class="text-xs text-on-surface-variant" x-show="totalScanned > 0">
                        <span class="font-bold text-primary" x-text="totalScanned"></span> diperiksa
                    </span>
                </div>
            </x-m3.kartu>

                        {{-- Manual Input --}}
            <x-m3.kartu class="p-5">
                <h3 class="font-bold text-sm text-primary mb-3.5 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">keyboard</span>
                    Ketik Kode Manual
                </h3>
                <form @submit.prevent="validateManualCode()" class="flex items-center gap-2 w-full">
                    <div class="relative flex-1">
                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-on-surface-variant">
                            <span class="material-symbols-outlined text-[20px]">qr_code</span>
                        </span>
                        <input 
                            type="text" 
                            x-model="manualCode" 
                            placeholder="Ketik kode surat pengambilan (KPN-KRB-...)" 
                            :disabled="isProcessing"
                            class="w-full pl-10 pr-4 py-2.5 min-h-[44px] bg-surface text-on-surface border border-outline rounded-xl text-sm transition-all focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none placeholder:text-on-surface-variant/60 disabled:opacity-50" />
                    </div>
                    <button 
                        type="submit" 
                        :disabled="isProcessing || !manualCode.trim()" 
                        aria-label="Cari Kode" 
                        class="w-11 h-11 rounded-full bg-primary text-on-primary hover:bg-primary/90 disabled:opacity-40 disabled:cursor-not-allowed flex items-center justify-center transition-all shadow-xs flex-shrink-0 focus:outline-none focus:ring-2 focus:ring-primary/40">
                        <span class="material-symbols-outlined text-[20px]">search</span>
                    </button>
                </form>
            </x-m3.kartu>

            {{-- Statistik Ringkas Hari Ini --}}
            <x-m3.kartu>
                <h3 class="font-bold text-sm text-primary mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">bar_chart</span>
                    Catatan Sesi Ini
                </h3>
                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="bg-success-container p-3 rounded-2xl border border-success">
                        <p class="text-2xl font-bold text-success" x-text="stats.redeemed"></p>
                        <p class="text-xs font-semibold text-success uppercase tracking-wider mt-1">Berhasil</p>
                    </div>
                    <div class="bg-error-container p-3 rounded-2xl border border-error">
                        <p class="text-2xl font-bold text-error" x-text="stats.invalid"></p>
                        <p class="text-xs font-semibold text-error uppercase tracking-wider mt-1">Ditolak</p>
                    </div>
                    <div class="bg-surface-container-high p-3 rounded-2xl border border-outline-variant">
                        <p class="text-2xl font-bold text-on-surface" x-text="totalScanned"></p>
                        <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mt-1">Total</p>
                    </div>
                </div>
            </x-m3.kartu>
        </div>

        {{-- ============================================================= --}}
        {{-- RIGHT COLUMN: Scan Result & History (3/5) --}}
        {{-- ============================================================= --}}
        <div class="lg:col-span-3 space-y-6">

            {{-- ACTIVE RESULT CARD --}}
            <div x-show="currentResult" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0">
                <template x-if="currentResult">
                    <div class="rounded-3xl border shadow-sm overflow-hidden"
                         :class="{
                             'border-success bg-success-container text-success': currentResult.coupon_status === 'aktif',
                             'border-error bg-error-container text-error': currentResult.coupon_status === 'hangus' || currentResult.status === 'error',
                             'border-outline-variant bg-surface-container text-on-surface': currentResult.coupon_status === 'digunakan'
                         }">
                        
                        {{-- Result Header --}}
                        <div class="px-6 py-4 flex items-center justify-between"
                             :class="{
                                 'bg-success text-on-success': currentResult.coupon_status === 'aktif',
                                 'bg-error text-on-error': currentResult.coupon_status === 'hangus' || currentResult.status === 'error',
                                 'bg-surface-container-high text-on-surface': currentResult.coupon_status === 'digunakan'
                             }">
                            <div class="flex items-center gap-3">
                                <span class="material-symbols-outlined text-[28px]"
                                      x-text="currentResult.coupon_status === 'aktif' ? 'verified' : (currentResult.coupon_status === 'digunakan' ? 'replay' : 'cancel')"></span>
                                <div>
                                    <h3 class="font-bold text-base" x-text="
                                        currentResult.coupon_status === 'aktif' ? 'Surat VALID: Siap Ditukar' :
                                        currentResult.coupon_status === 'digunakan' ? 'Surat Sudah Dipakai' :
                                        currentResult.coupon_status === 'hangus' ? 'Surat Kedaluwarsa / Ditolak' :
                                        'Surat Tidak Ditemukan'
                                    "></h3>
                                    <p class="opacity-90 text-xs" x-text="currentResult.message"></p>
                                </div>
                            </div>
                            <button @click="clearResult()" aria-label="Tutup Hasil" class="p-3 flex items-center justify-center rounded-full hover:bg-surface-container transition-colors">
                                <span class="material-symbols-outlined text-[20px]">close</span>
                            </button>
                        </div>

                        {{-- Mustahik Detail (jika ada data) --}}
                        <template x-if="currentResult.data && currentResult.data.mustahik">
                            <div class="p-6 bg-surface space-y-5 text-on-surface">
                                {{-- Info Penerima --}}
                                <div class="flex items-start gap-4">
                                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-2xl font-bold flex-shrink-0"
                                         :class="{
                                             'bg-success-container text-success': currentResult.coupon_status === 'aktif',
                                             'bg-error-container text-error': currentResult.coupon_status === 'hangus',
                                             'bg-surface-container-high text-on-surface': currentResult.coupon_status === 'digunakan'
                                         }"
                                         x-text="currentResult.data.mustahik.nama ? currentResult.data.mustahik.nama.charAt(0).toUpperCase() : '?'"></div>
                                    <div class="flex-1 min-w-0 pt-1">
                                        <p class="text-xl font-bold" x-text="currentResult.data.mustahik.nama"></p>
                                        <p class="text-sm text-on-surface-variant mt-0.5" x-text="currentResult.data.mustahik.alamat || '-'"></p>
                                    </div>
                                </div>

                                {{-- Detail Grid --}}
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <div class="bg-surface-container-lowest p-4 rounded-2xl border border-outline-variant text-center">
                                        <p class="text-xs text-on-surface-variant uppercase font-bold tracking-wider">Kode Surat</p>
                                        <p class="text-xs font-bold text-primary mt-1 break-all" x-text="currentResult.data.code"></p>
                                    </div>
                                    <div class="bg-surface-container-lowest p-4 rounded-2xl border border-outline-variant text-center">
                                        <p class="text-xs text-on-surface-variant uppercase font-bold tracking-wider">Tanggungan</p>
                                        <p class="text-lg font-bold text-primary mt-1"><span x-text="currentResult.data.mustahik.tanggungan"></span> <span class="text-xs font-normal text-on-surface-variant">Jiwa</span></p>
                                    </div>
                                    <div class="bg-surface-container-lowest p-4 rounded-2xl border border-outline-variant text-center">
                                        <p class="text-xs text-on-surface-variant uppercase font-bold tracking-wider">Kontak</p>
                                        <p class="text-xs font-bold text-primary mt-1" x-text="currentResult.data.mustahik.kontak || '-'"></p>
                                    </div>
                                    <div class="bg-surface-container-lowest p-4 rounded-2xl border border-outline-variant text-center">
                                        <p class="text-xs text-on-surface-variant uppercase font-bold tracking-wider">Status</p>
                                        <p class="text-xs font-bold mt-1"
                                           :class="{
                                               'text-success': currentResult.data.status === 'aktif',
                                               'text-error': currentResult.data.status === 'hangus',
                                               'text-on-surface-variant': currentResult.data.status === 'digunakan'
                                           }"
                                           x-text="currentResult.data.status ? currentResult.data.status.toUpperCase() : '-'"></p>
                                    </div>
                                </div>

                                {{-- Tombol Konfirmasi Pengambilan (hanya jika kupon aktif) --}}
                                <template x-if="currentResult.coupon_status === 'aktif' && !currentResult._redeemed">
                                    <div class="pt-2">
                                        {{-- HANYA SATU tombol utama per layar: ini dia --}}
                                        <x-m3.tombol jenis="utama" class="w-full h-[56px] text-base justify-center flex items-center gap-2" @click="showRedeemDialog()">
                                            <span class="material-symbols-outlined">how_to_reg</span>
                                            Catat Pengambilan Daging
                                        </x-m3.tombol>
                                    </div>
                                </template>

                                {{-- Sukses Diredeem --}}
                                <template x-if="currentResult._redeemed">
                                    <div class="pt-2 bg-success-container border border-success rounded-2xl p-4 flex items-center gap-3">
                                        <span class="material-symbols-outlined text-success text-[28px]">task_alt</span>
                                        <div>
                                            <p class="font-bold text-success text-sm">Pengambilan Berhasil Dicatat!</p>
                                            <p class="text-xs text-success mt-0.5">Surat telah ditandai "sudah dipakai". Serahkan daging kepada mustahik.</p>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Fallback: kupon tidak ditemukan / error --}}
                        <template x-if="!currentResult.data || !currentResult.data.mustahik">
                            <div class="p-6 text-center bg-surface text-on-surface">
                                <span class="material-symbols-outlined text-error text-[48px]">search_off</span>
                                <p class="text-sm text-on-surface-variant mt-2" x-text="currentResult.message"></p>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            {{-- EMPTY STATE (sebelum scan apapun) --}}
            <div x-show="!currentResult && scanHistory.length === 0" x-transition class="bg-surface rounded-2xl p-8 border border-outline-variant">
                <x-m3.keadaan-kosong judul="Belum Ada Surat Dipindai" penjelasan="Nyalakan kamera pemindai atau masukkan kode surat pengambilan manual untuk mulai memeriksa." ikon="qr_code_scanner">
                    <x-m3.tombol jenis="kedua" type="button" @click="toggleScanner()">
                        <span class="material-symbols-outlined">qr_code_scanner</span>
                        Nyalakan Pemindai
                    </x-m3.tombol>
                </x-m3.keadaan-kosong>
            </div>

            {{-- RIWAYAT SCAN --}}
            <div x-show="scanHistory.length > 0" x-transition class="bg-surface rounded-3xl border border-outline-variant overflow-hidden">
                <div class="p-5 border-b border-outline-variant bg-surface-container-lowest flex items-center justify-between">
                    <h3 class="font-bold text-sm text-primary flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">history</span>
                        Riwayat Sesi Ini
                    </h3>
                    <x-m3.tombol jenis="teks" @click="clearHistory()" aria-label="Hapus Semua Riwayat">Hapus Semua</x-m3.tombol>
                </div>

                <div class="divide-y divide-outline-variant max-h-[420px] overflow-y-auto bg-surface">
                    <template x-for="(item, index) in scanHistory" :key="index">
                        <div class="px-5 py-4 hover:bg-surface transition-colors flex items-center gap-4">
                            {{-- Status Icon --}}
                            <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-shrink-0"
                                 :class="{
                                     'bg-success-container text-success': item.result === 'redeemed',
                                     'bg-error-container text-error': item.result === 'hangus' || item.result === 'not_found',
                                     'bg-surface-container-high text-on-surface-variant': item.result === 'digunakan',
                                     'bg-primary-container text-on-primary-container': item.result === 'aktif'
                                 }">
                                <span class="material-symbols-outlined text-[24px]"
                                      x-text="item.result === 'redeemed' ? 'check_circle' : (item.result === 'aktif' ? 'verified' : (item.result === 'digunakan' ? 'replay' : 'cancel'))"></span>
                            </div>
                            {{-- Info --}}
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-on-surface truncate" x-text="item.nama || item.code"></p>
                                <p class="text-xs text-on-surface-variant" x-text="item.code"></p>
                            </div>
                            {{-- Status Badge --}}
                            <span class="text-xs font-bold uppercase px-3 py-1.5 rounded-full whitespace-nowrap"
                                  :class="{
                                      'bg-success-container text-success': item.result === 'redeemed',
                                      'bg-error-container text-error': item.result === 'hangus' || item.result === 'not_found',
                                      'bg-surface-container-high text-on-surface-variant': item.result === 'digunakan',
                                      'bg-primary-container text-on-primary-container': item.result === 'aktif'
                                  }"
                                  x-text="item.result === 'redeemed' ? 'Diambil ✓' : (item.result === 'not_found' ? 'Tidak ada' : (item.result === 'digunakan' ? 'Dipakai' : item.result))"></span>
                            {{-- Time --}}
                            <span class="text-xs text-on-surface-variant font-medium whitespace-nowrap" x-text="item.time"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================= --}}
    {{-- MODAL KONFIRMASI REDEEM --}}
    {{-- ============================================================= --}}
    {{-- ============================================================= --}}
    {{-- MODAL KONFIRMASI REDEEM (Alpine.js overlay, Material Design 3, F-UI-12 audit) --}}
    {{-- ============================================================= --}}
    <div
        id="ambilDagingDialog"
        x-show="showRedeemModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4 sm:p-6"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click.self="closeRedeemDialog()"
        @keydown.escape.window="closeRedeemDialog()"
        @keydown.tab="trapFocus($event, $refs.redeemModalPanel)"
        role="dialog"
        aria-modal="true"
        aria-labelledby="ambilDagingTitle"
    >
        <div
            x-ref="redeemModalPanel"
            x-show="showRedeemModal"
            x-transition:enter="transition cubic-bezier(0.05, 0.7, 0.1, 1) duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition cubic-bezier(0.2, 0, 0, 1) duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            class="bg-surface-container-high rounded-3xl shadow-2xl w-full max-w-md max-h-[90vh] flex flex-col overflow-hidden border border-outline-variant/60"
            @click.stop
        >
            {{-- Header M3 Dialog --}}
            <div class="px-6 pt-6 pb-2">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="ambilDagingTitle" class="font-serif font-semibold text-xl text-on-surface leading-snug">Catat Pengambilan Daging</h2>
                        <p class="text-sm text-on-surface-variant mt-1 leading-relaxed">Surat akan ditandai "sudah dipakai" dan tidak bisa ditukar lagi.</p>
                    </div>
                    <button type="button"
                            class="w-10 h-10 min-w-[40px] min-h-[40px] rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors shrink-0 -mr-2 -mt-1 cursor-pointer"
                            @click="closeRedeemDialog()"
                            aria-label="Tutup dialog">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
                    </button>
                </div>
            </div>

            {{-- Isi Dialog --}}
            <div class="px-6 py-4 overflow-y-auto space-y-4">
                <template x-if="redeemError">
                    <div class="p-3.5 bg-error-container text-error rounded-2xl border border-error/30 flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-error text-[20px] shrink-0 mt-0.5" aria-hidden="true">error</span>
                        <span class="text-sm font-medium leading-snug" x-text="redeemError"></span>
                    </div>
                </template>

                <template x-if="currentResult && currentResult.data && currentResult.data.mustahik">
                    <div class="bg-surface-container-lowest rounded-2xl p-4 sm:p-5 border border-outline-variant/60 space-y-3 shadow-2xs">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <span class="text-on-surface-variant font-medium">Penerima</span>
                            <span class="font-bold text-on-surface text-right" x-text="currentResult.data.mustahik.nama"></span>
                        </div>
                        <div class="flex items-center justify-between gap-3 text-sm pt-2.5 border-t border-outline-variant/40">
                            <span class="text-on-surface-variant font-medium">Tanggungan</span>
                            <span class="font-bold text-on-surface text-right"><span x-text="currentResult.data.mustahik.tanggungan"></span> Jiwa</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 text-sm pt-2.5 border-t border-outline-variant/40">
                            <span class="text-on-surface-variant font-medium">Kode Surat</span>
                            <span class="font-mono font-bold text-primary text-xs sm:text-sm tracking-wide text-right" x-text="currentResult.data.code"></span>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Tindakan M3 Dialog --}}
            <div class="px-6 pb-6 pt-3 flex items-center justify-end gap-2.5 bg-surface-container-high/60 border-t border-outline-variant/30">
                <x-m3.tombol jenis="teks" type="button" @click="closeRedeemDialog()" class="min-h-[44px]">Batal</x-m3.tombol>
                <x-m3.tombol jenis="utama" type="button" @click="redeemCoupon()" ::disabled="isRedeeming" class="min-h-[44px]">
                    <span x-show="isRedeeming" class="material-symbols-outlined animate-spin text-[18px]" aria-hidden="true">progress_activity</span>
                    <span x-text="isRedeeming ? 'Memproses...' : 'Catat Pengambilan'"></span>
                </x-m3.tombol>
            </div>
        </div>
    </div>

    {{-- AUDIO FEEDBACK (hidden) --}}
    <audio id="audio-success" preload="auto">
        <source src="data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbsGczIj2markup=" type="audio/wav">
    </audio>
</div>

<script src="{{ asset('vendor/html5-qrcode.min.js') }}"></script>

<script>
function scannerApp() {
    return {
        // State
        scannerActive: false,
        isProcessing: false,
        isRedeeming: false,
        showRedeemModal: false,
        cameraError: '',
        redeemError: '',
        manualCode: '',
        currentResult: null,
        scanHistory: [],
        html5QrCode: null,
        currentFacingMode: 'environment',
        
        // Stats
        stats: { redeemed: 0, invalid: 0 },

        get totalScanned() {
            return this.scanHistory.length;
        },

        init() {
            const el = document.getElementById('ambilDagingDialog');
            if (el) {
                el.show = () => this.showRedeemDialog();
                el.close = () => this.closeRedeemDialog();
            }
        },

        showRedeemDialog() {
            this.redeemError = '';
            this.showRedeemModal = true;
            this.$nextTick(() => {
                if (this.$refs.redeemModalPanel) {
                    const focusable = this.$refs.redeemModalPanel.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
                    if (focusable) focusable.focus();
                }
            });
        },

        closeRedeemDialog() {
            this.showRedeemModal = false;
        },

        trapFocus(event, panel) {
            if (!panel) return;
            const focusable = panel.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
            );
            if (focusable.length === 0) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },

        // ── Scanner Controls ──────────────────────────────
        async toggleScanner() {
            if (this.scannerActive) {
                await this.stopScanner();
            } else {
                await this.startScanner();
            }
        },

        async startScanner() {
            this.cameraError = '';
            try {
                if (!this.html5QrCode) {
                    this.html5QrCode = new Html5Qrcode("qr-reader");
                }

                const config = {
                    fps: 10,
                    qrbox: { width: 220, height: 220 },
                    aspectRatio: 4 / 3,
                };

                await this.html5QrCode.start(
                    { facingMode: this.currentFacingMode },
                    config,
                    (decodedText) => this.onScanSuccess(decodedText),
                    (errorMessage) => { /* silence scan errors */ }
                );

                this.scannerActive = true;
            } catch (err) {
                console.error('Gagal memulai kamera:', err);
                this.cameraError = 'Gagal mengakses kamera. Pastikan izin kamera telah diberikan dan menggunakan HTTPS/localhost.';
            }
        },

        async stopScanner() {
            try {
                if (this.html5QrCode && this.scannerActive) {
                    await this.html5QrCode.stop();
                }
            } catch (err) {
                console.error('Gagal menghentikan kamera:', err);
            }
            this.scannerActive = false;
        },

        async flipCamera() {
            this.currentFacingMode = this.currentFacingMode === 'environment' ? 'user' : 'environment';
            if (this.scannerActive) {
                await this.stopScanner();
                await this.startScanner();
            }
        },

        // ── Scan Handler ──────────────────────────────────
        _lastScannedCode: '',
        _lastScannedTime: 0,

        async onScanSuccess(decodedText) {
            const now = Date.now();
            if (decodedText === this._lastScannedCode && (now - this._lastScannedTime) < 5000) {
                return;
            }
            this._lastScannedCode = decodedText;
            this._lastScannedTime = now;

            await this.validateCode(decodedText);
        },

        async validateManualCode() {
            const code = this.manualCode.trim();
            if (!code) return;
            await this.validateCode(code);
            this.manualCode = '';
        },

        // ── API Calls ─────────────────────────────────────
        async validateCode(code) {
            if (this.isProcessing) return;
            this.isProcessing = true;
            this.currentResult = null;

            try {
                const response = await fetch('/posko/scanner/validate', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({ code: code })
                });

                if (response.status === 419) {
                    this.currentResult = {
                        status: 'error',
                        valid: false,
                        coupon_status: 'error',
                        message: 'Sesi halaman ini sudah lama tidak aktif. Muat ulang halaman (refresh), lalu coba pindai/masukkan kode lagi.',
                        data: null
                    };
                    this.isProcessing = false;
                    return;
                }

                const data = await response.json();
                this.currentResult = data;

                if (this.currentResult?.data && !this.currentResult.data.mustahik && this.currentResult.data.penerima) {
                    this.currentResult.data.mustahik = this.currentResult.data.penerima;
                }

                const historyEntry = {
                    code: code,
                    nama: data.data?.penerima?.nama || data.data?.mustahik?.nama || null,
                    result: data.coupon_status || (data.status === 'error' ? 'not_found' : 'unknown'),
                    time: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
                };

                if (!data.valid) {
                    this.stats.invalid++;
                }

                this.scanHistory.unshift(historyEntry);

                if (data.valid && navigator.vibrate) {
                    navigator.vibrate(100);
                } else if (!data.valid && navigator.vibrate) {
                    navigator.vibrate([100, 50, 100]);
                }

            } catch (err) {
                console.error('Memeriksa gagal:', err);
                this.currentResult = {
                    status: 'error',
                    valid: false,
                    coupon_status: 'error',
                    message: 'Gagal menghubungi server. Periksa koneksi internet.',
                    data: null
                };
            } finally {
                this.isProcessing = false;
            }
        },

        async redeemCoupon() {
            if (!this.currentResult || !this.currentResult.data) return;
            this.isRedeeming = true;
            this.redeemError = '';

            try {
                const code = this.currentResult.data.code;
                const response = await fetch('/posko/scanner/redeem', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({ code: code })
                });

                if (response.status === 419) {
                    this.redeemError = 'Sesi halaman ini sudah lama tidak aktif. Muat ulang halaman (refresh), lalu coba lagi.';
                    this.isRedeeming = false;
                    return;
                }

                const data = await response.json();

                if (data.status === 'success') {
                    this.currentResult._redeemed = true;
                    this.currentResult.data.status = 'digunakan';
                    this.stats.redeemed++;

                    if (this.scanHistory.length > 0 && this.scanHistory[0].code === code) {
                        this.scanHistory[0].result = 'redeemed';
                    }

                    if (navigator.vibrate) {
                        navigator.vibrate([50, 30, 50, 30, 100]);
                    }
                    this.closeRedeemDialog();
                } else {
                    this.redeemError = 'Gagal mencatat pengambilan: ' + (data.message || 'Galat tidak diketahui');
                }
            } catch (err) {
                console.error('Catat pengambilan gagal:', err);
                this.redeemError = 'Gagal menghubungi server. Periksa koneksi internet.';
            } finally {
                this.isRedeeming = false;
            }
        },

        // ── Utility ───────────────────────────────────────
        clearResult() {
            this.currentResult = null;
        },

        clearHistory() {
            this.scanHistory = [];
            this.stats = { redeemed: 0, invalid: 0 };
        }
    };
}
</script>
@endsection
