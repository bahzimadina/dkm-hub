@extends((request()->is('admin*') || request()->is('posko*') || (!empty($admin) && auth()->check())) ? 'layouts.panel' : 'layouts.portal')

@section('title', 'Pelacakan Status Kurban - DKM Hub')
@section('page-title', 'Pelacakan Status Kurban')
@section('page-subtitle', 'Pantau status pendaftaran hewan, pembayaran, dan kupon kurban.')

@section('page_header')
    @if (!request()->is('admin*') && !request()->is('posko*') && (empty($admin) || !auth()->check()))
        <nav class="pg-crumb" aria-label="Breadcrumb">
            <a href="/">Beranda</a>
            <span class="sep">/</span>
            <span>Cek Status Kurban</span>
        </nav>
        <h1 class="pg-title mt-1">Cek Status Kurban</h1>
        <p class="pg-sub">Pantau status pendaftaran, pembayaran, dan kupon kurban Anda secara transparan.</p>
    @endif
@endsection

@section('content')
@php
    $isPanel = request()->is('admin*') || request()->is('posko*') || (!empty($admin) && auth()->check());
    $isMarbot = auth()->check() && auth()->user()->hasRole('marbot') && !auth()->user()->hasRole('super_admin');
    $isAdmin = auth()->check() && auth()->user()->hasRole('super_admin');

    $trackingRoute = request()->is('admin*') || ($isAdmin && $isPanel)
        ? route('admin.kurban.tracking')
        : (request()->is('posko*') || ($isMarbot && $isPanel)
            ? route('posko.kurban.tracking')
            : route('kurban.tracking'));

    $scannerRoute = $isPanel
        ? route('kurban.scanner')
        : route('public.scanner');

    // Inisialisasi fallback variabel agar tidak error saat dipanggil di Blade
    $code = $code ?? request('code', '');
    $kurban = $kurban ?? null;
    $kupon = $kupon ?? null;
    $totalKupon = $totalKupon ?? 0;
    $kuponDigunakan = $kuponDigunakan ?? 0;
    $kuponAktif = $kuponAktif ?? 0;
    $persenDistribusi = $persenDistribusi ?? 0;

    $__petugas = auth()->check() && (auth()->user()?->hasRole('marbot') || auth()->user()?->hasRole('super_admin'));
    $__kurbanLunas = $kurban ? (($kurban->status_pembayaran ?? '') === 'lunas') : null;
    $__tampilkanQr = !empty($code) && ($kurban === null || $__kurbanLunas === true);
@endphp

<div class="{{ $isPanel ? 'space-y-6' : 'pg-wrap' }}">

<div class="max-w-5xl mx-auto" x-data="trackingApp()">

    <!-- Alert Flash Message -->
    @if (session('success'))
    <div class="bg-success-container border border-success/30 text-on-success-container px-4 py-3 rounded-2xl relative flex items-center gap-3 mb-6 shadow-sm">
        <span class="material-symbols-outlined text-success text-[20px]">check_circle</span>
        <span class="text-sm font-semibold">{{ session('success') }}</span>
    </div>
    @endif

    <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div>
            <h2 class="text-2xl sm:text-3xl font-bold text-on-surface tracking-tight mb-2">Tracking QR Code Kurban</h2>
            <p class="text-on-surface-variant text-sm">Pantau status hewan kurban, verifikasi kupon mustahik, dan tunjukkan QR Code di posko.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ $scannerRoute }}" class="min-h-[44px] px-5 py-2.5 bg-primary text-on-primary rounded-full text-sm font-semibold hover:bg-primary/90 transition-colors flex items-center gap-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                <span class="material-symbols-outlined text-[18px]">qr_code_scanner</span>
                <span>{{ $isPanel ? 'Buka Pemindai QR' : 'Buka Posko Scanner' }}</span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- ============================================================= -->
        <!-- LEFT COLUMN: Search & QR Card (1/3) -->
        <!-- ============================================================= -->
        <div class="lg:col-span-1 space-y-6">

            <!-- Search Form Card -->
            <div class="bg-primary text-on-primary p-6 rounded-2xl shadow-md border border-outline-variant/20">
                <div class="flex items-center gap-2 mb-3">
                    <span class="material-symbols-outlined text-secondary-container text-[24px]">search</span>
                    <h3 class="text-base font-bold text-on-primary">Cari Tracking / Kupon</h3>
                </div>
                <p class="text-xs text-on-primary/80 mb-4 leading-relaxed">Masukkan Kode Tracking Kurban (<code class="text-secondary-container font-mono font-semibold">KRB-...</code>) atau Kode Kupon Mustahik (<code class="text-secondary-container font-mono font-semibold">KPN-...</code>).</p>
                
                <form action="{{ $trackingRoute }}" method="GET" class="space-y-3">
                    <div class="relative">
                        <input type="text" 
                               name="code" 
                               value="{{ $code }}" 
                               placeholder="Contoh: KRB-2026-084 / KPN-..." 
                               class="w-full min-h-[48px] px-4 py-2.5 bg-primary-container text-on-primary-container placeholder:text-on-primary-container/60 border border-outline-variant/30 rounded-xl text-sm focus:ring-2 focus:ring-secondary focus:border-transparent outline-none transition-colors">
                    </div>
                    <button type="submit" class="w-full min-h-[48px] py-2.5 px-4 bg-secondary text-on-secondary rounded-full font-bold text-sm hover:bg-secondary/90 transition-colors flex items-center justify-center gap-2 shadow-sm focus:outline-none focus:ring-2 focus:ring-secondary focus:ring-offset-2">
                        <span class="material-symbols-outlined text-[18px]">manage_search</span>
                        <span>Cari & Tampilkan QR</span>
                    </button>
                </form>
            </div>

            <!-- QR Code Generator Card -->
            @if($__tampilkanQr)
            <div class="bg-surface-container-lowest p-6 rounded-2xl border border-outline-variant shadow-sm text-center">
                <div class="flex items-center justify-between mb-4">
                    <span class="text-xs font-bold uppercase tracking-wider text-on-surface-variant">QR Code Digital</span>
                    <span class="text-[11px] font-mono font-bold px-2.5 py-0.5 rounded-md bg-surface-container text-primary border border-outline-variant">{{ $code }}</span>
                </div>

                <!-- QR Canvas Container -->
                <div class="bg-white p-4 rounded-xl border border-outline-variant inline-block shadow-inner mb-4">
                    <div id="qrcode-container" class="flex justify-center items-center w-[180px] h-[180px]"></div>
                </div>

                <p class="text-xs text-on-surface-variant mb-4 leading-relaxed">
                    Tunjukkan QR Code ini kepada panitia kurban di lokasi posko untuk dipindai secara cepat.
                </p>

                <div class="flex gap-2">
                    <button @click="copyTrackingCode('{{ $code }}')" class="flex-1 min-h-[44px] py-2 px-3 bg-surface-container hover:bg-surface-container-high text-on-surface rounded-xl text-xs font-bold transition-colors flex items-center justify-center gap-1.5 border border-outline-variant">
                        <span class="material-symbols-outlined text-[16px]">content_copy</span>
                        <span x-text="copied ? 'Tersalin!' : 'Salin Kode'"></span>
                    </button>
                    <button @click="downloadQrCode()" class="flex-1 min-h-[44px] py-2 px-3 bg-primary-container hover:bg-primary-container/80 text-on-primary-container rounded-xl text-xs font-bold transition-colors flex items-center justify-center gap-1.5 border border-outline-variant">
                        <span class="material-symbols-outlined text-[16px]">download</span>
                        <span>Simpan QR</span>
                    </button>
                </div>
            </div>
            @endif

            <!-- Statistik Distribusi Real-time -->
            <div class="bg-surface-container-lowest p-6 rounded-2xl border border-outline-variant shadow-sm">
                <h3 class="font-bold text-sm text-primary mb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">pie_chart</span>
                    <span>Progres Penyaluran Daging</span>
                </h3>
                <div class="space-y-3">
                    <div>
                        <div class="flex justify-between text-xs text-on-surface-variant mb-1 font-medium">
                            <span>Distribusi Selesai</span>
                            <span class="font-bold text-primary">{{ $persenDistribusi }}%</span>
                        </div>
                        <div class="w-full bg-surface-container-highest rounded-full h-2.5 overflow-hidden border border-outline-variant">
                            <div class="bg-success h-2.5 rounded-full transition-all duration-500" style="width: {{ $persenDistribusi }}%"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-2 text-center text-xs">
                        <div class="bg-success-container p-2.5 rounded-xl border border-success/20">
                            <p class="font-bold text-success text-base">{{ $kuponDigunakan }}</p>
                            <p class="text-[10px] text-on-success-container font-medium mt-0.5">Sudah Diambil</p>
                        </div>
                        <div class="bg-surface-container p-2.5 rounded-xl border border-outline-variant">
                            <p class="font-bold text-on-surface text-base">{{ $kuponAktif }}</p>
                            <p class="text-[10px] text-on-surface-variant font-medium mt-0.5">Belum Diambil</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- ============================================================= -->
        <!-- RIGHT COLUMN: Detail Info & Dynamic Timeline (2/3) -->
        <!-- ============================================================= -->
        <div class="lg:col-span-2 space-y-6">

            <!-- JIKA HASIL PENCARIAN ADALAH KUPON PENERIMA (KPN-KRB-... / KPN-JMH-...) -->
            @php
                $penerimaKupon = $kupon ? $kupon->penerima() : null;
            @endphp
            @if($kupon)
            <div class="bg-surface-container-lowest p-6 sm:p-8 rounded-2xl border border-outline-variant shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-6 border-b border-outline-variant mb-6">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-secondary">Kupon Digital {{ $penerimaKupon['label'] ?? 'Penerima Kurban' }}</span>
                        <h2 class="text-2xl font-bold text-on-surface mt-1">{{ $penerimaKupon['nama'] ?? 'Penerima Kurban' }}</h2>
                    </div>
                    <div>
                        @if(($kupon->status ?? '') === 'aktif')
                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-success-container text-on-success-container border border-success/30">
                                <span class="w-2 h-2 rounded-full bg-success animate-pulse"></span>
                                <span>Kupon Aktif (Siap Diambil)</span>
                            </span>
                        @elseif(($kupon->status ?? '') === 'digunakan')
                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-warning-container text-on-warning-container border border-warning/30">
                                <span class="material-symbols-outlined text-[14px]">check</span>
                                <span>Sudah Digunakan</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-error-container text-on-error-container border border-error/30">
                                <span class="material-symbols-outlined text-[14px]">close</span>
                                <span>Kupon Hangus</span>
                            </span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
                    <div class="bg-surface-container-low p-3.5 rounded-xl border border-outline-variant/60 text-center">
                        <p class="text-[10px] text-on-surface-variant uppercase font-bold tracking-wider">Kode Kupon</p>
                        <p class="text-xs font-mono font-bold text-primary mt-1 break-all">{{ $kupon->code ?? '-' }}</p>
                    </div>
                    <div class="bg-surface-container-low p-3.5 rounded-xl border border-outline-variant/60 text-center">
                        <p class="text-[10px] text-on-surface-variant uppercase font-bold tracking-wider">Tanggungan</p>
                        <p class="text-base font-bold text-on-surface mt-1">{{ $penerimaKupon['tanggungan'] ?? 1 }} Jiwa</p>
                    </div>
                    <div class="bg-surface-container-low p-3.5 rounded-xl border border-outline-variant/60 text-center">
                        <p class="text-[10px] text-on-surface-variant uppercase font-bold tracking-wider">Kontak</p>
                        <p class="text-xs font-bold text-on-surface mt-1">{{ $penerimaKupon['kontak'] ?? '-' }}</p>
                    </div>
                    <div class="bg-surface-container-low p-3.5 rounded-xl border border-outline-variant/60 text-center">
                        <p class="text-[10px] text-on-surface-variant uppercase font-bold tracking-wider">Batas Waktu</p>
                        <p class="text-xs font-bold text-on-surface mt-1">{{ isset($kupon->expired_at) && $kupon->expired_at ? \Carbon\Carbon::parse($kupon->expired_at)->format('d M, H:i') : '-' }}</p>
                    </div>
                </div>

                <div class="p-4 bg-surface-container rounded-xl border border-outline-variant flex items-start gap-3">
                    <span class="material-symbols-outlined text-primary text-[22px] flex-shrink-0 mt-0.5">info</span>
                    <div class="text-xs text-on-surface-variant leading-relaxed">
                        <strong class="text-on-surface font-semibold">Petunjuk Pengambilan:</strong> Silakan datang ke posko panitia kurban di masjid dengan menunjukkan QR Code pada sisi kiri layar. Panitia akan memindai kupon ini untuk mencatat penyerahan daging kurban.
                    </div>
                </div>
            </div>
            @endif

            <!-- JIKA HASIL PENCARIAN ADALAH HEWAN KURBAN (KRB-...) -->
            @if($kurban)
            <div class="bg-surface-container-lowest p-6 sm:p-8 rounded-2xl border border-outline-variant shadow-sm">
                @if(($kurban->status_pembayaran ?? 'belum_bayar') !== 'lunas')
                @php
                    $__bayar = $kurban->status_pembayaran ?? 'belum_bayar';
                    $__pesanBayar = match ($__bayar) {
                        'menunggu_verifikasi' => 'Pembayaran transfer sedang menunggu verifikasi amil (Admin/Marbot). Kupon & hak pengambilan baru terbuka setelah pembayaran dinyatakan LUNAS.',
                        'pembayaran_tidak_terverifikasi' => 'Pembayaran TUNAI belum diverifikasi Marbot/DKM. Silakan temui marbot di masjid untuk menyerahkan & mengonfirmasi pembayaran. Kupon & hak pengambilan baru terbuka setelah LUNAS.',
                        default => 'Pembayaran belum diterima. Kupon & hak pengambilan baru terbuka setelah pembayaran dinyatakan LUNAS.',
                    };
                @endphp
                <div class="mb-6 p-4 bg-warning-container border border-warning/30 rounded-xl text-on-warning-container flex items-start gap-3 shadow-sm">
                    <span class="material-symbols-outlined text-warning text-[24px] flex-shrink-0 mt-0.5">warning</span>
                    <div>
                        <p class="font-bold text-sm">
                            Pembayaran {{ strtoupper(str_replace('_', ' ', $__bayar)) }}
                            {{ $__bayar === 'menunggu_verifikasi' ? '(menunggu verifikasi)' : '(belum terverifikasi)' }}
                        </p>
                        <p class="text-xs text-on-warning-container/90 mt-0.5">{{ $__pesanBayar }}</p>
                    </div>
                </div>
                @endif

                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 mb-6">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-secondary">Status Progres Kurban</span>
                        <h2 class="text-xl font-bold text-on-surface mt-0.5">Tracking Hewan & Hak Pekurban</h2>
                    </div>
                    <span class="bg-surface-container text-primary text-xs font-mono font-bold px-3 py-1.5 rounded-full border border-outline-variant">
                        ID: {{ $kurban->tracking_code ?? '-' }}
                    </span>
                </div>
                
                <!-- Atas Nama Info -->
                <div class="mb-8 p-4 bg-surface-container-low rounded-xl border border-outline-variant/60 flex flex-col sm:flex-row justify-between sm:items-center gap-3">
                    <div>
                        <p class="text-[10px] text-on-surface-variant uppercase font-bold tracking-wider mb-0.5">Pekurban</p>
                        <p class="font-bold text-on-surface text-base">
                            {{ $kurban->atas_nama ?? '-' }} 
                            <span class="text-sm font-normal text-on-surface-variant">({{ ucfirst($kurban->jenis_hewan ?? '') }} {{ ucfirst(str_replace('_', ' ', $kurban->tipe_paket ?? '')) }})</span>
                        </p>
                    </div>
                    <div class="sm:text-right">
                        <p class="text-[10px] text-on-surface-variant uppercase font-bold tracking-wider mb-0.5">Hak Daging</p>
                        <p class="font-bold text-secondary text-sm">
                            @if(($kurban->opsi_daging ?? '') === 'sepertiga')
                                1/3 Bagian Utuh
                            @elseif(($kurban->opsi_daging ?? '') === 'paha')
                                Paha / Organ
                            @else
                                Disedekahkan 100%
                            @endif
                        </p>
                    </div>
                </div>

                @php
                    $currentStatus = $kurban->status ?? 'pendaftaran';
                    $statusRanks = [
                        'pendaftaran' => 1,
                        'tiba' => 2,
                        'penyembelihan' => 3,
                        'siap_diambil' => 4,
                        'selesai' => 5,
                    ];
                    $currentRank = $statusRanks[$currentStatus] ?? 1;
                @endphp

                <!-- Dynamic Timeline Steps -->
                <div class="relative pl-6 sm:pl-8 border-l-2 border-outline-variant space-y-8 pb-2 ml-3">
                    
                    <!-- Step 1: Pendaftaran & Validasi -->
                    <div class="relative">
                        <div class="absolute -left-[31px] sm:-left-[39px] bg-success text-white rounded-full w-6 h-6 ring-4 ring-surface-container-lowest flex items-center justify-center shadow-sm">
                            <span class="material-symbols-outlined text-[14px] font-bold">check</span>
                        </div>
                        <div class="pl-3 sm:pl-4">
                            <h4 class="font-bold text-on-surface text-base">Pendaftaran & Validasi</h4>
                            <p class="text-xs text-on-surface-variant mt-0.5">Pendaftaran kurban telah dicatat dan terverifikasi oleh panitia.</p>
                            <p class="text-[11px] text-success mt-1 font-semibold">
                                {{ !empty($kurban->waktu_pendaftaran) ? \Carbon\Carbon::parse($kurban->waktu_pendaftaran)->translatedFormat('d F Y, H:i') . ' WIB' : 'Tervalidasi' }}
                            </p>
                        </div>
                    </div>

                    <!-- Step 2: Hewan Tiba -->
                    <div class="relative">
                        <div class="absolute -left-[31px] sm:-left-[39px] {{ $currentRank >= 2 ? 'bg-success text-white ring-success-container' : 'bg-surface-container-highest text-on-surface-variant ring-surface-container-lowest' }} rounded-full w-6 h-6 ring-4 flex items-center justify-center shadow-sm">
                            @if($currentRank >= 2)
                                <span class="material-symbols-outlined text-[14px] font-bold">check</span>
                            @else
                                <span class="w-1.5 h-1.5 rounded-full bg-on-surface-variant"></span>
                            @endif
                        </div>
                        <div class="pl-3 sm:pl-4">
                            <h4 class="font-bold {{ $currentRank >= 2 ? 'text-on-surface' : 'text-on-surface-variant' }} text-base">Hewan Tiba di Lokasi</h4>
                            <p class="text-xs text-on-surface-variant mt-0.5">Hewan kurban telah tiba di kandang penampungan masjid dan dinyatakan sehat.</p>
                            @if(!empty($kurban->waktu_tiba))
                                <p class="text-[11px] text-success mt-1 font-semibold">
                                    {{ \Carbon\Carbon::parse($kurban->waktu_tiba)->translatedFormat('d F Y, H:i') . ' WIB' }}
                                </p>
                            @elseif($currentRank >= 2)
                                <p class="text-[11px] text-success mt-1 font-medium">Tiba di Posko</p>
                            @endif
                        </div>
                    </div>

                    <!-- Step 3: Penyembelihan -->
                    <div class="relative">
                        <div class="absolute -left-[31px] sm:-left-[39px] {{ $currentRank > 3 ? 'bg-success text-white ring-success-container' : ($currentRank == 3 ? 'bg-secondary text-on-secondary ring-secondary-container animate-pulse' : 'bg-surface-container-highest text-on-surface-variant ring-surface-container-lowest') }} rounded-full w-6 h-6 ring-4 flex items-center justify-center shadow-sm">
                            @if($currentRank > 3)
                                <span class="material-symbols-outlined text-[14px] font-bold">check</span>
                            @elseif($currentRank == 3)
                                <span class="material-symbols-outlined text-[14px] font-bold">sync</span>
                            @else
                                <span class="w-1.5 h-1.5 rounded-full bg-on-surface-variant"></span>
                            @endif
                        </div>
                        <div class="pl-3 sm:pl-4">
                            <h4 class="font-bold {{ $currentRank >= 3 ? 'text-on-surface' : 'text-on-surface-variant' }} text-base">Proses Penyembelihan & Pencacahan</h4>
                            <p class="text-xs text-on-surface-variant mt-0.5">Hewan disembelih sesuai syariat, ditimbang, dan dicacah oleh tim jagal.</p>
                            @if(!empty($kurban->waktu_sembelih))
                                <p class="text-[11px] text-success mt-1 font-semibold">
                                    {{ \Carbon\Carbon::parse($kurban->waktu_sembelih)->translatedFormat('d F Y, H:i') . ' WIB' }}
                                </p>
                            @elseif($currentRank == 3)
                                <p class="text-[11px] text-secondary font-bold">Sedang Berlangsung di Lapangan</p>
                            @endif
                        </div>
                    </div>

                    <!-- Step 4: Pengambilan Daging Pekurban -->
                    <div class="relative">
                        <div class="absolute -left-[31px] sm:-left-[39px] {{ $currentRank >= 4 ? 'bg-success text-white ring-success-container' : 'bg-surface-container-highest text-on-surface-variant ring-surface-container-lowest' }} rounded-full w-6 h-6 ring-4 flex items-center justify-center shadow-sm">
                            @if($currentRank >= 4)
                                <span class="material-symbols-outlined text-[14px] font-bold">check</span>
                            @else
                                <span class="w-1.5 h-1.5 rounded-full bg-on-surface-variant"></span>
                            @endif
                        </div>
                        <div class="pl-3 sm:pl-4">
                            <h4 class="font-bold {{ $currentRank >= 4 ? 'text-on-surface' : 'text-on-surface-variant' }} text-base">Pengambilan Hak Daging Pekurban</h4>
                            <p class="text-xs text-on-surface-variant mt-0.5">
                                @if(($kurban->opsi_daging ?? '') === 'diserahkan')
                                    Hak pekurban disedekahkan 100% kepada mustahik melalui posko masjid.
                                @else
                                    Daging bagian pekurban telah dikemas rapi dan siap diambil di posko kurban.
                                @endif
                            </p>
                            @if($currentRank == 4)
                                <p class="text-[11px] text-success mt-1 font-bold">Siap Diambil di Posko</p>
                            @endif
                        </div>
                    </div>

                    <!-- Step 5: Selesai -->
                    <div class="relative">
                        <div class="absolute -left-[31px] sm:-left-[39px] {{ $currentRank >= 5 ? 'bg-success text-white ring-success-container' : 'bg-surface-container-highest text-on-surface-variant ring-surface-container-lowest' }} rounded-full w-6 h-6 ring-4 flex items-center justify-center shadow-sm">
                            @if($currentRank >= 5)
                                <span class="material-symbols-outlined text-[14px] font-bold">done_all</span>
                            @else
                                <span class="w-1.5 h-1.5 rounded-full bg-on-surface-variant"></span>
                            @endif
                        </div>
                        <div class="pl-3 sm:pl-4">
                            <h4 class="font-bold {{ $currentRank >= 5 ? 'text-on-surface' : 'text-on-surface-variant' }} text-base">Distribusi Kurban Selesai</h4>
                            <p class="text-xs text-on-surface-variant mt-0.5">Seluruh daging kurban telah terdistribusi kepada pekurban dan mustahik.</p>
                            @if($currentRank >= 5)
                                <p class="text-[11px] text-success mt-1 font-bold">Tuntas & Selesai</p>
                            @endif
                        </div>
                    </div>

                </div>
            </div>
            @endif

            <!-- JIKA KODE TIDAK DITEMUKAN / BELUM DICARI -->
            @if(!$kurban && !$kupon)
                @if(empty($code))
                <div class="bg-surface-container-lowest p-10 sm:p-12 rounded-2xl border border-dashed border-outline-variant text-center shadow-sm">
                    <div class="w-16 h-16 rounded-full bg-surface-container text-primary flex items-center justify-center mx-auto mb-4 border border-outline-variant">
                        <span class="material-symbols-outlined text-[32px]">manage_search</span>
                    </div>
                    <h3 class="text-lg font-bold text-on-surface mb-1">Cari Kode Tracking / Kupon</h3>
                    <p class="text-xs text-on-surface-variant max-w-md mx-auto leading-relaxed">
                        Masukkan Kode Tracking Kurban (<code class="text-primary font-bold">KRB-...</code>) atau Kode Kupon Mustahik (<code class="text-primary font-bold">KPN-...</code>) pada formulir di samping untuk melihat status progres &amp; QR code.
                    </p>
                </div>
                @else
                <div class="bg-surface-container-lowest p-10 sm:p-12 rounded-2xl border border-dashed border-outline-variant text-center shadow-sm">
                    <div class="w-16 h-16 rounded-full bg-warning-container text-on-warning-container flex items-center justify-center mx-auto mb-4 border border-warning/30">
                        <span class="material-symbols-outlined text-[32px]">search_off</span>
                    </div>
                    <h3 class="text-lg font-bold text-on-surface mb-1">Data Tracking Tidak Ditemukan</h3>
                    <p class="text-xs text-on-surface-variant max-w-md mx-auto mb-4 leading-relaxed">
                        Kode "{{ $code }}" tidak terdaftar sebagai ID kurban pekurban maupun kupon mustahik. Pastikan kode yang Anda masukkan sudah benar.
                    </p>
                </div>
                @endif
            @endif

        </div>
        
    </div>
</div>

<!-- Library QRCode.js Lokal (Anti-CDN, Offline Capable) -->
<script src="{{ asset('vendor/qrcodejs-1.0.0.min.js') }}"></script>

<script>
function trackingApp() {
    return {
        copied: false,
        qrInstance: null,

        init() {
            const activeCode = @json($code);
            if (activeCode) {
                this.$nextTick(() => {
                    this.renderQr(activeCode);
                });
            }
        },

        renderQr(text) {
            const container = document.getElementById('qrcode-container');
            if (!container) return;

            container.innerHTML = '';
            this.qrInstance = new QRCode(container, {
                text: text,
                width: 180,
                height: 180,
                colorDark: "#003626",
                colorLight: "#ffffff",
                correctLevel: QRCode.CorrectLevel.H
            });
        },

        copyTrackingCode(text) {
            navigator.clipboard.writeText(text).then(() => {
                this.copied = true;
                setTimeout(() => this.copied = false, 2500);
            });
        },

        downloadQrCode() {
            const img = document.querySelector('#qrcode-container img');
            if (!img) return;

            const link = document.createElement('a');
            link.download = 'QR-' + @json($code) + '.png';
            link.href = img.src;
            link.click();
        }
    }
}
</script>
</div>
@endsection
