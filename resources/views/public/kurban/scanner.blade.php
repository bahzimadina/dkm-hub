@extends('layouts.portal')

@section('title', 'Scanner Kupon Kurban - DKM Hub')
@section('page_header')
    <nav class="pg-crumb" aria-label="Breadcrumb">
        <a href="/">Beranda</a>
        <span class="sep">/</span>
        <span>Scanner Kupon Kurban</span>
    </nav>
    <h1 class="pg-title mt-1">Scanner Kupon Kurban</h1>
    <p class="pg-sub">Pindai QR kupon untuk memvalidasi penerima atau menukar kupon kurban.</p>
@endsection

@section('content')
<div class="pg-wrap">
    <div class="max-w-6xl mx-auto" x-data="scannerApp()">

        {{-- Header --}}
        <div class="mb-8 flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-surface-container text-primary text-xs font-semibold mb-2 border border-outline-variant">
                    <span class="material-symbols-outlined text-[16px]">qr_code_scanner</span>
                    <span>Layanan Publik &amp; Posko</span>
                </div>
                <h2 class="text-2xl sm:text-3xl font-bold text-on-surface tracking-tight mb-2">Scanner Kupon Kurban</h2>
                <p class="text-on-surface-variant text-sm">Pindai QR Code atau ketik kode kupon untuk memvalidasi dan memverifikasi kupon kurban Anda.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('kurban.tracking') }}"
                    class="min-h-[44px] px-5 py-2.5 rounded-full border border-outline-variant bg-surface-container-lowest text-sm font-semibold text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors flex items-center gap-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                    <span class="material-symbols-outlined text-[18px]">local_shipping</span>
                    <span>Tracking Kupon</span>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">

            {{-- ============================================================= --}}
            {{-- LEFT COLUMN: Scanner & Manual Input (2/5) --}}
            {{-- ============================================================= --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- Camera Scanner Card --}}
                <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant shadow-sm overflow-hidden">
                    <div class="bg-primary p-4 flex items-center justify-between text-on-primary">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-secondary-container">qr_code_scanner</span>
                            <h3 class="font-bold text-sm">Kamera Scanner</h3>
                        </div>
                        <div class="flex items-center gap-2">
                            {{-- Camera Flip Button --}}
                            <button @click="flipCamera()"
                                class="min-w-[36px] min-h-[36px] p-2 rounded-lg bg-white/10 hover:bg-white/20 text-white transition-colors flex items-center justify-center focus:outline-none focus:ring-2 focus:ring-white"
                                title="Ganti Kamera"
                                aria-label="Ganti Kamera">
                                <span class="material-symbols-outlined text-[18px]">flip_camera_ios</span>
                            </button>
                            {{-- Torch Toggle Button --}}
                            <button @click="toggleTorch()"
                                class="min-w-[36px] min-h-[36px] p-2 rounded-lg bg-white/10 hover:bg-white/20 text-white transition-colors flex items-center justify-center focus:outline-none focus:ring-2 focus:ring-white"
                                title="Senter / Torch"
                                aria-label="Senter / Torch">
                                <span class="material-symbols-outlined text-[18px]">highlight</span>
                            </button>
                            {{-- Scanner Toggle --}}
                            <button @click="toggleScanner()"
                                :class="scannerActive ? 'bg-error hover:bg-error/90' : 'bg-success hover:bg-success/90'"
                                class="min-h-[36px] px-3.5 py-1.5 rounded-lg text-white text-xs font-bold transition-colors flex items-center gap-1.5 shadow-sm focus:outline-none focus:ring-2 focus:ring-white">
                                <span class="material-symbols-outlined text-[16px]"
                                    x-text="scannerActive ? 'stop' : 'play_arrow'"></span>
                                <span x-text="scannerActive ? 'Stop' : 'Mulai'"></span>
                            </button>
                        </div>
                    </div>

                    {{-- Camera Viewfinder --}}
                    <div class="relative bg-black aspect-[3/4] md:aspect-[4/3]">
                        <div id="qr-reader" class="w-full h-full"></div>

                        {{-- Overlay saat kamera mati --}}
                        <div x-show="!scannerActive" x-transition
                            class="absolute inset-0 bg-neutral-900 flex flex-col items-center justify-center text-center p-6">
                            <div class="w-20 h-20 rounded-full bg-white/10 flex items-center justify-center mb-4">
                                <span class="material-symbols-outlined text-secondary-container text-[40px]">qr_code_scanner</span>
                            </div>
                            <p class="text-white text-sm font-medium mb-1">Kamera tidak aktif</p>
                            <p class="text-neutral-400 text-xs">Klik tombol "Mulai" untuk mengaktifkan scanner</p>
                        </div>

                        {{-- Processing Overlay --}}
                        <div x-show="isProcessing" x-transition
                            class="absolute inset-0 bg-neutral-900/80 flex flex-col items-center justify-center">
                            <div class="w-12 h-12 rounded-full border-4 border-secondary border-t-transparent animate-spin mb-3">
                            </div>
                            <p class="text-white text-sm font-medium">Memvalidasi kupon...</p>
                        </div>
                    </div>

                    {{-- Scanner Status Bar --}}
                    <div class="px-4 py-3 border-t border-outline-variant flex items-center justify-between bg-surface-container-low">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full"
                                :class="scannerActive ? 'bg-success animate-pulse' : 'bg-outline'"></span>
                            <span class="text-xs font-medium text-on-surface-variant"
                                x-text="scannerActive ? 'Scanner aktif, arahkan ke QR Code' : 'Scanner nonaktif'"></span>
                        </div>
                        <span class="text-xs text-on-surface-variant" x-show="totalScanned > 0">
                            <span class="font-bold text-primary" x-text="totalScanned"></span> discan
                        </span>
                    </div>
                </div>

                {{-- Manual Input Fallback --}}
                <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant shadow-sm p-5">
                    <h3 class="font-bold text-sm text-primary mb-3 flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">keyboard</span>
                        <span>Input Kode Manual</span>
                    </h3>

                    <form @submit.prevent="validateManualCode()" class="space-y-3">
                        <div class="relative">
                            <input type="text" x-model="manualCode" placeholder="Ketik kode kupon (KPN-... / KRB-...)"
                                class="w-full min-h-[48px] px-4 py-2.5 bg-surface-container-low text-on-surface placeholder:text-on-surface-variant/60 border border-outline-variant rounded-xl text-sm focus:ring-2 focus:ring-primary focus:border-transparent outline-none uppercase tracking-wider font-mono">
                        </div>
                        <button type="submit" :disabled="!manualCode.trim() || isProcessing"
                            class="w-full min-h-[44px] py-2.5 px-4 bg-primary text-on-primary rounded-xl font-bold text-sm hover:bg-primary/90 disabled:opacity-50 disabled:cursor-not-allowed transition-colors flex items-center justify-center gap-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                            <span class="material-symbols-outlined text-[18px]">search_check</span>
                            <span>Validasi Kode</span>
                        </button>
                    </form>
                </div>

                {{-- Mini Stats --}}
                <div class="bg-surface-container-lowest rounded-2xl border border-outline-variant shadow-sm p-5">
                    <h3 class="font-bold text-xs uppercase tracking-wider text-on-surface-variant mb-3">Statistik Sesi Scan</h3>
                    <div class="grid grid-cols-2 gap-3 text-center">
                        <div class="bg-success-container p-3 rounded-xl border border-success/20">
                            <p class="text-2xl font-bold text-success" x-text="stats.valid"></p>
                            <p class="text-[10px] font-semibold text-on-success-container uppercase tracking-wider mt-1">Kupon Valid</p>
                        </div>
                        <div class="bg-surface-container p-3 rounded-xl border border-outline-variant">
                            <p class="text-2xl font-bold text-on-surface" x-text="totalScanned"></p>
                            <p class="text-[10px] font-semibold text-on-surface-variant uppercase tracking-wider mt-1">Total Scan</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============================================================= --}}
            {{-- RIGHT COLUMN: Scan Result & History (3/5) --}}
            {{-- ============================================================= --}}
            <div class="lg:col-span-3 space-y-6">

                {{-- ACTIVE RESULT CARD --}}
                <div x-show="currentResult" x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0">
                    <template x-if="currentResult">
                        <div class="rounded-2xl border shadow-lg overflow-hidden" :class="{
                                 'border-success/40 bg-surface-container-lowest': currentResult.coupon_status === 'aktif',
                                 'border-error/40 bg-surface-container-lowest': currentResult.coupon_status === 'hangus' || currentResult.status === 'error',
                                 'border-warning/40 bg-surface-container-lowest': currentResult.coupon_status === 'digunakan'
                             }">

                            {{-- Result Header --}}
                            <div class="px-6 py-4 flex items-center justify-between text-white" :class="{
                                     'bg-success': currentResult.coupon_status === 'aktif',
                                     'bg-error': currentResult.coupon_status === 'hangus' || currentResult.status === 'error',
                                     'bg-secondary': currentResult.coupon_status === 'digunakan'
                                 }">
                                <div class="flex items-center gap-3">
                                    <span class="material-symbols-outlined text-[28px]"
                                        x-text="currentResult.coupon_status === 'aktif' ? 'verified' : (currentResult.coupon_status === 'digunakan' ? 'replay' : 'cancel')"></span>
                                    <div>
                                        <h3 class="font-bold text-base" x-text="
                                            currentResult.coupon_status === 'aktif' ? 'Kupon VALID: Siap Ditukar' :
                                            currentResult.coupon_status === 'digunakan' ? 'Kupon Sudah Digunakan' :
                                            currentResult.coupon_status === 'hangus' ? 'Kupon Hangus / Kedaluwarsa' :
                                            'Kupon Tidak Ditemukan'
                                        "></h3>
                                        <p class="text-white/80 text-xs" x-text="currentResult.message"></p>
                                    </div>
                                </div>
                                <button @click="clearResult()"
                                    class="min-w-[36px] min-h-[36px] p-2 rounded-lg bg-white/10 hover:bg-white/20 text-white transition-colors flex items-center justify-center focus:outline-none focus:ring-2 focus:ring-white"
                                    aria-label="Tutup Hasil">
                                    <span class="material-symbols-outlined text-[20px]">close</span>
                                </button>
                            </div>

                            {{-- Mustahik Detail (jika ada data) --}}
                            <template x-if="currentResult.data && currentResult.data.mustahik">
                                <div class="p-6 space-y-5">
                                    {{-- Info Penerima --}}
                                    <div class="flex items-start gap-4">
                                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center text-2xl font-bold flex-shrink-0"
                                            :class="{
                                                 'bg-success-container text-success': currentResult.coupon_status === 'aktif',
                                                 'bg-error-container text-error': currentResult.coupon_status === 'hangus',
                                                 'bg-warning-container text-on-warning-container': currentResult.coupon_status === 'digunakan'
                                             }"
                                            x-text="currentResult.data.mustahik.nama ? currentResult.data.mustahik.nama.charAt(0).toUpperCase() : '?'">
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xl font-bold text-on-surface"
                                                x-text="currentResult.data.mustahik.nama"></p>
                                            <p class="text-sm text-on-surface-variant mt-0.5"
                                                x-text="currentResult.data.mustahik.alamat || '-'"></p>
                                        </div>
                                    </div>

                                    {{-- Detail Grid --}}
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                        <div class="bg-surface-container-low p-3.5 rounded-xl border border-outline-variant/60 text-center">
                                            <p class="text-[10px] text-on-surface-variant uppercase font-bold tracking-wider">Kode Kupon</p>
                                            <p class="text-xs font-bold text-primary mt-1 break-all"
                                                x-text="currentResult.data.code"></p>
                                        </div>
                                        <div class="bg-surface-container-low p-3.5 rounded-xl border border-outline-variant/60 text-center">
                                            <p class="text-[10px] text-on-surface-variant uppercase font-bold tracking-wider">Tanggungan</p>
                                            <p class="text-lg font-bold text-on-surface mt-1"><span
                                                    x-text="currentResult.data.mustahik.tanggungan"></span> <span
                                                    class="text-xs font-normal text-on-surface-variant">Jiwa</span></p>
                                        </div>
                                        <div class="bg-surface-container-low p-3.5 rounded-xl border border-outline-variant/60 text-center">
                                            <p class="text-[10px] text-on-surface-variant uppercase font-bold tracking-wider">Kontak</p>
                                            <p class="text-xs font-bold text-on-surface mt-1"
                                                x-text="currentResult.data.mustahik.kontak || '-'"></p>
                                        </div>
                                        <div class="bg-surface-container-low p-3.5 rounded-xl border border-outline-variant/60 text-center">
                                            <p class="text-[10px] text-on-surface-variant uppercase font-bold tracking-wider">Status</p>
                                            <p class="text-xs font-bold mt-1" :class="{
                                                    'text-success': currentResult.data.status === 'aktif',
                                                    'text-error': currentResult.data.status === 'hangus',
                                                    'text-secondary': currentResult.data.status === 'digunakan'
                                                }" x-text="currentResult.data.status ? currentResult.data.status.toUpperCase() : '-'"></p>
                                        </div>
                                    </div>

                                    {{-- Petunjuk Pengambilan --}}
                                    <div class="pt-2 space-y-3">
                                        <div class="rounded-xl border border-warning/30 bg-warning-container p-4">
                                            <p class="text-xs font-bold text-on-warning-container">Tunjukkan kupon ini ke petugas posko</p>
                                            <p class="text-xs text-on-warning-container/90 mt-0.5">Penyerahan daging dicatat oleh petugas/panitia di posko masjid.</p>
                                        </div>
                                        <a x-show="currentResult && currentResult.tracking_code" :href="'{{ route('kurban.tracking') }}?code=' + currentResult.tracking_code" class="inline-flex items-center gap-2 min-h-[44px] px-5 py-2.5 bg-primary text-on-primary rounded-full hover:bg-primary/90 font-semibold text-sm transition-colors shadow-sm focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                                            <span class="material-symbols-outlined text-[18px]">track_changes</span>
                                            <span>Lihat Tracking</span>
                                        </a>
                                    </div>
                                </div>
                            </template>

                            {{-- Fallback: kupon tidak ditemukan --}}
                            <template x-if="!currentResult.data || !currentResult.data.mustahik">
                                <div class="p-6 text-center">
                                    <span class="material-symbols-outlined text-error/60 text-[48px]">search_off</span>
                                    <p class="text-sm text-on-surface-variant mt-2" x-text="currentResult.message"></p>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                {{-- EMPTY STATE (sebelum scan apapun) --}}
                <div x-show="!currentResult && scanHistory.length === 0" x-transition
                    class="bg-surface-container-lowest rounded-2xl border-2 border-dashed border-outline-variant p-10 sm:p-12 text-center">
                    <div class="w-20 h-20 rounded-full bg-surface-container flex items-center justify-center mx-auto mb-4 border border-outline-variant">
                        <span class="material-symbols-outlined text-primary text-[40px]">qr_code_scanner</span>
                    </div>
                    <h3 class="text-lg font-bold text-on-surface mb-2">Belum Ada Kupon Dipindai</h3>
                    <p class="text-sm text-on-surface-variant max-w-sm mx-auto leading-relaxed">Aktifkan kamera scanner atau masukkan kode kupon secara manual untuk memulai proses validasi dan verifikasi kupon kurban.</p>
                </div>

                {{-- RIWAYAT SCAN --}}
                <div x-show="scanHistory.length > 0" x-transition
                    class="bg-surface-container-lowest rounded-2xl border border-outline-variant shadow-sm overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-outline-variant bg-surface-container-low flex items-center justify-between">
                        <h3 class="font-bold text-sm text-primary flex items-center gap-2">
                            <span class="material-symbols-outlined text-[18px]">history</span>
                            <span>Riwayat Scan Sesi Ini</span>
                        </h3>
                        <button @click="clearHistory()"
                            class="text-xs text-on-surface-variant hover:text-error transition-colors font-semibold">Hapus Semua</button>
                    </div>

                    <div class="divide-y divide-outline-variant max-h-[420px] overflow-y-auto">
                        <template x-for="(item, index) in scanHistory" :key="index">
                            <div class="px-5 py-3.5 hover:bg-surface-container-low transition-colors flex items-center gap-4">
                                {{-- Status Icon --}}
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" :class="{
                                         'bg-success-container text-success': item.result === 'redeemed',
                                         'bg-error-container text-error': item.result === 'hangus' || item.result === 'not_found',
                                         'bg-warning-container text-on-warning-container': item.result === 'digunakan',
                                         'bg-surface-container text-primary': item.result === 'aktif'
                                     }">
                                    <span class="material-symbols-outlined text-[20px]"
                                        x-text="item.result === 'redeemed' ? 'check_circle' : (item.result === 'aktif' ? 'verified' : (item.result === 'digunakan' ? 'replay' : 'cancel'))"></span>
                                </div>
                                {{-- Info --}}
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-on-surface truncate"
                                        x-text="item.nama || item.code"></p>
                                    <p class="text-[11px] text-on-surface-variant font-mono" x-text="item.code"></p>
                                </div>
                                {{-- Status Badge --}}
                                <span class="text-[10px] font-bold uppercase px-2.5 py-1 rounded-full whitespace-nowrap"
                                    :class="{
                                          'bg-success-container text-success': item.result === 'redeemed',
                                          'bg-error-container text-error': item.result === 'hangus' || item.result === 'not_found',
                                          'bg-warning-container text-on-warning-container': item.result === 'digunakan',
                                          'bg-surface-container text-primary': item.result === 'aktif'
                                      }"
                                    x-text="item.result === 'redeemed' ? 'Diambil' : (item.result === 'not_found' ? 'Tidak ada' : item.result)"></span>
                                {{-- Time --}}
                                <span class="text-[10px] text-on-surface-variant font-medium whitespace-nowrap"
                                    x-text="item.time"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- AUDIO FEEDBACK (hidden) --}}
        <audio id="audio-success" preload="auto">
            <source
                src="data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbsGczIj2markup="
                type="audio/wav">
        </audio>
    </div>

    {{-- html5-qrcode Library --}}
    <script src="{{ asset('vendor/html5-qrcode.min.js') }}"></script>
    <script>
        if (typeof Html5Qrcode === 'undefined') {
            document.write('<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"><\/script>');
        }
    </script>

    <script>
        function scannerApp() {
            return {
                // State
                scannerActive: false,
                html5QrCode: null,
                manualCode: '',
                isProcessing: false,
                currentResult: null,
                scanHistory: [],
                stats: { valid: 0, invalid: 0 },
                currentFacingMode: 'environment',
                torchActive: false,
                availableCameras: [],
                selectedCameraId: null,

                get totalScanned() {
                    return this.scanHistory.length;
                },

                // ── Init ──────────────────────────────────────────
                async init() {
                    try {
                        if (typeof Html5Qrcode !== 'undefined') {
                            this.html5QrCode = new Html5Qrcode("qr-reader");
                            const devices = await Html5Qrcode.getCameras();
                            if (devices && devices.length) {
                                this.availableCameras = devices;
                                const backCam = devices.find(d =>
                                    d.label.toLowerCase().includes('back') ||
                                    d.label.toLowerCase().includes('belakang') ||
                                    d.label.toLowerCase().includes('rear') ||
                                    d.label.toLowerCase().includes('environment')
                                );
                                this.selectedCameraId = backCam ? backCam.id : devices[0].id;
                            }
                        }
                    } catch (e) {
                        console.warn('Inisialisasi kamera awal gagal:', e);
                    }
                },

                // ── Camera Controls ──────────────────────────────
                async toggleScanner() {
                    if (this.scannerActive) {
                        await this.stopScanner();
                    } else {
                        await this.startScanner();
                    }
                },

                async toggleTorch() {
                    if (!this.scannerActive || !this.html5QrCode) {
                        alert('Aktifkan kamera terlebih dahulu untuk menggunakan senter.');
                        return;
                    }
                    try {
                        this.torchActive = !this.torchActive;
                        await this.html5QrCode.applyVideoConstraints({
                            advanced: [{ torch: this.torchActive }]
                        });
                    } catch (err) {
                        console.warn('Fitur senter/torch tidak didukung perangkat ini:', err);
                        alert('Lampu senter (torch) tidak didukung oleh browser atau kamera perangkat ini.');
                        this.torchActive = false;
                    }
                },

                async startScanner() {
                    try {
                        if (!this.html5QrCode) {
                            this.html5QrCode = new Html5Qrcode("qr-reader");
                        }

                        let deviceId = this.selectedCameraId;
                        if (!deviceId) {
                            try {
                                const devices = await Html5Qrcode.getCameras();
                                if (devices && devices.length) {
                                    this.availableCameras = devices;
                                    const backCam = devices.find(d =>
                                        d.label.toLowerCase().includes('back') ||
                                        d.label.toLowerCase().includes('belakang') ||
                                        d.label.toLowerCase().includes('rear')
                                    );
                                    deviceId = backCam ? backCam.id : devices[0].id;
                                    this.selectedCameraId = deviceId;
                                }
                            } catch (e) {
                                console.warn('Tidak dapat membaca daftar kamera:', e);
                            }
                        }

                        try {
                            const testStream = await navigator.mediaDevices.getUserMedia({
                                video: deviceId
                                    ? { deviceId: { exact: deviceId } }
                                    : { facingMode: { ideal: this.currentFacingMode } }
                            });
                            testStream.getTracks().forEach(t => t.stop());
                        } catch (e) {
                            console.warn('Izin kamera ditolak atau kamera sibuk:', e);
                            const pesan = {
                                NotAllowedError: 'Izin kamera ditolak. Silakan izinkan akses kamera di pengaturan browser Anda.',
                                NotFoundError: 'Kamera tidak ditemukan pada perangkat ini.',
                                NotReadableError: 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.',
                                OverconstrainedError: 'Kamera belakang tidak tersedia. Coba lagi atau masukkan kode manual.',
                            }[e && e.name];
                            alert(pesan || ('Kamera tidak dapat diakses: ' + (e && e.name ? e.name : 'tidak diketahui')));
                            return;
                        }

                        const config = {
                            fps: 30,
                            qrbox: function (viewfinderWidth, viewfinderHeight) {
                                var minEdgeSize = Math.min(viewfinderWidth, viewfinderHeight);
                                var qrboxSize = Math.floor(minEdgeSize * 0.8);
                                return { width: qrboxSize, height: qrboxSize };
                            },
                            aspectRatio: 4 / 3,
                            disableFlip: true,
                        };

                        const kamera = deviceId
                            ? { deviceId: { exact: deviceId } }
                            : { facingMode: { ideal: this.currentFacingMode } };

                        await this.html5QrCode.start(
                            kamera,
                            config,
                            (decodedText) => this.onScanSuccess(decodedText),
                            (errorMessage) => { /* silence scan errors */ }
                        );

                        const videoEl = document.querySelector('#qr-reader video');
                        if (videoEl) {
                            videoEl.setAttribute('playsinline', 'true');
                            videoEl.setAttribute('webkit-playsinline', 'true');
                            videoEl.muted = true;
                            videoEl.style.width = '100%';
                            videoEl.style.height = 'auto';
                            videoEl.style.objectFit = 'cover';
                        }

                        this.scannerActive = true;
                    } catch (err) {
                        console.error('Gagal memulai kamera:', err);
                        alert('Gagal mengakses kamera. Pastikan izin kamera telah diberikan dan Anda menggunakan HTTPS atau localhost.');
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
                trackingUrl: "{{ route('kurban.tracking') }}",

                async onScanSuccess(decodedText) {
                    const now = Date.now();
                    if (decodedText === this._lastScannedCode && (now - this._lastScannedTime) < 5000) {
                        return;
                    }
                    this._lastScannedCode = decodedText;
                    this._lastScannedTime = now;

                    if (decodedText.startsWith('KRB-')) {
                        window.location.href = `${this.trackingUrl}?code=${encodeURIComponent(decodedText)}`;
                        return;
                    }

                    await this.validateCode(decodedText);
                },

                async validateManualCode() {
                    const code = this.manualCode.trim();
                    if (!code) return;
                    if (code.startsWith('KRB-')) {
                        window.location.href = `${this.trackingUrl}?code=${encodeURIComponent(code)}`;
                        this.manualCode = '';
                        return;
                    }
                    await this.validateCode(code);
                    this.manualCode = '';
                },

                // ── API Calls ─────────────────────────────────────
                async validateCode(code) {
                    if (this.isProcessing) return;
                    this.isProcessing = true;
                    this.currentResult = null;

                    try {
                        const response = await fetch('/api/v1/masjid/kurban/validate-coupon', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                            },
                            body: JSON.stringify({ code: code })
                        });

                        const data = await response.json();
                        this.currentResult = data;

                        const historyEntry = {
                            code: code,
                            nama: data.data?.mustahik?.nama || null,
                            result: data.coupon_status || (data.status === 'error' ? 'not_found' : 'unknown'),
                            time: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
                        };

                        if (!data.valid) {
                            this.stats.invalid++;
                        } else {
                            this.stats.valid++;
                        }

                        this.scanHistory.unshift(historyEntry);

                        if (data.valid && navigator.vibrate) {
                            navigator.vibrate(100);
                        } else if (!data.valid && navigator.vibrate) {
                            navigator.vibrate([100, 50, 100]);
                        }

                    } catch (err) {
                        console.error('Validasi gagal:', err);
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

                // ── Utility ───────────────────────────────────────
                clearResult() {
                    this.currentResult = null;
                },

                clearHistory() {
                    this.scanHistory = [];
                    this.stats = { valid: 0, invalid: 0 };
                }
            };
        }
    </script>
</div>
@endsection
