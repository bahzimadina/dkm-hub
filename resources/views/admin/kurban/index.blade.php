@extends('layouts.panel')

@section('title', 'Manajemen Kurban - DKM Hub')
@section('page-title', 'Manajemen Kurban')
@section('page-subtitle', 'Kelola data pendaftaran kurban, cetak/lihat QR code pelacakan, dan perbarui status progres.')

@section('content')
    <div class="space-y-6" x-data="kurbanAdminApp()" @keydown.escape.window="tutupStatusModal(); tutupQrModal()">

        @if (session('success'))
            <x-m3.kartu class="bg-success-container/30 border border-success/30">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-success text-[24px]">check_circle</span>
                    <span class="text-sm font-semibold text-success">{{ session('success') }}</span>
                </div>
            </x-m3.kartu>
        @endif

        @if (session('error'))
            <x-m3.keadaan-galat judul="Ada yang belum berhasil" penjelasan="{{ session('error') }}" ikon="error" class="mb-6"></x-m3.keadaan-galat>
        @endif

        @if ($errors->any())
            <x-m3.keadaan-galat judul="Isian perlu diperbaiki" penjelasan="Periksa kembali isian berikut, lalu simpan ulang." ikon="error" class="mb-6">
                <ul class="list-disc list-inside text-sm space-y-1 text-left">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-m3.keadaan-galat>
        @endif

        <!-- Header Action Section -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-primary mb-1">Manajemen Kurban</h1>
                <p class="text-on-surface-variant text-sm">Kelola data pendaftaran kurban, cetak/lihat QR code pelacakan, dan perbarui status progres.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <x-m3.tombol jenis="secondary" ukuran="aksi" href="{{ request()->is('admin*') ? route('admin.kurban.kalkulator') : route('kurban.kalkulator') }}" ikon="calculate">
                    Kalkulator Kurban
                </x-m3.tombol>
            </div>
        </div>

        <!-- 4 Top Stat Cards (Material Design 3 Elevated Cards) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <x-m3.kartu>
                <div class="flex items-center gap-3 sm:gap-4">
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                        <x-m3.ikon-sapi class="text-[20px] sm:text-[22px]" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] sm:text-xs font-semibold text-on-surface-variant uppercase tracking-wider truncate">Total Hewan</p>
                        <h3 class="text-xl sm:text-2xl font-bold text-on-surface mt-0.5">{{ $kurbans->count() ?: '0' }}</h3>
                    </div>
                </div>
            </x-m3.kartu>
            <x-m3.kartu>
                <div class="flex items-center gap-3 sm:gap-4">
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px] sm:text-[22px]" aria-hidden="true">pending_actions</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] sm:text-xs font-semibold text-on-surface-variant uppercase tracking-wider truncate">Pendaftaran</p>
                        <h3 class="text-xl sm:text-2xl font-bold text-on-surface mt-0.5">
                            {{ $kurbans->where('status', 'pendaftaran')->count() ?: '0' }}
                        </h3>
                    </div>
                </div>
            </x-m3.kartu>
            <x-m3.kartu>
                <div class="flex items-center gap-3 sm:gap-4">
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px] sm:text-[22px]" aria-hidden="true">local_shipping</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] sm:text-xs font-semibold text-on-surface-variant uppercase tracking-wider truncate">Tiba / Potong</p>
                        <h3 class="text-xl sm:text-2xl font-bold text-on-surface mt-0.5">
                            {{ $kurbans->whereIn('status', ['tiba', 'penyembelihan'])->count() ?: '0' }}
                        </h3>
                    </div>
                </div>
            </x-m3.kartu>
            <x-m3.kartu>
                <div class="flex items-center gap-3 sm:gap-4">
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px] sm:text-[22px]" aria-hidden="true">inventory_2</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] sm:text-xs font-semibold text-on-surface-variant uppercase tracking-wider truncate">Siap / Selesai</p>
                        <h3 class="text-xl sm:text-2xl font-bold text-on-surface mt-0.5">
                            {{ $kurbans->whereIn('status', ['siap_diambil', 'selesai'])->count() ?: '0' }}
                        </h3>
                    </div>
                </div>
            </x-m3.kartu>
        </div>

        <!-- Table Section -->
        <x-m3.kartu class="overflow-hidden p-0">
            <div class="p-5 border-b border-outline-variant/60 bg-surface-container-low flex flex-col sm:flex-row justify-between items-center gap-4">
                <h2 class="font-bold text-primary flex items-center gap-2 text-base">
                    <span class="material-symbols-outlined text-[20px]">list_alt</span>
                    Daftar Pelacakan Kurban
                </h2>
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <div class="relative w-full sm:w-64">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[18px]">search</span>
                        <input type="text" x-model="searchQuery" placeholder="Cari nama atau ID..."
                            class="w-full min-h-[40px] pl-9 pr-4 py-2 bg-surface border border-outline-variant rounded-xl text-xs focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-on-surface">
                    </div>
                </div>
            </div>

            <!-- Mobile View (Cards) -->
            <div class="block md:hidden p-4 space-y-3 bg-surface-container-lowest">
                @forelse($kurbans as $kurban)
                    <div x-show="matchesSearch({{ \Illuminate\Support\Js::from(strtolower($kurban->atas_nama)) }}, {{ \Illuminate\Support\Js::from(strtolower($kurban->tracking_code)) }})"
                        class="bg-surface rounded-2xl p-4 border border-outline-variant/60 flex flex-col gap-3 shadow-xs">
                        <div class="flex justify-between items-start gap-2">
                            <div>
                                <p class="font-bold text-on-surface text-sm">{{ $kurban->atas_nama }}</p>
                                <span class="font-mono text-xs font-semibold text-primary mt-0.5 inline-block">
                                    {{ $kurban->tracking_code }}
                                </span>
                            </div>
                            @php
                                $statusBadgeMobile = match($kurban->status) {
                                    'pendaftaran', 'tiba' => 'netral',
                                    'penyembelihan' => 'menunggu',
                                    'siap_diambil', 'selesai' => 'berhasil',
                                    default => 'netral',
                                };
                            @endphp
                            <x-m3.lencana nada="{{ $statusBadgeMobile }}">{{ str_replace('_', ' ', $kurban->status) }}</x-m3.lencana>
                        </div>

                        <div class="text-xs text-on-surface-variant grid grid-cols-2 gap-2 bg-surface-container-low p-3 rounded-xl">
                            <div>
                                <span class="block uppercase tracking-wider mb-0.5 text-on-surface-variant">Hewan</span>
                                <span class="font-bold text-primary capitalize">{{ $kurban->jenis_hewan }} ({{ str_replace('_', ' ', $kurban->tipe_paket) }})</span>
                            </div>
                            <div>
                                <span class="block uppercase tracking-wider mb-0.5 text-on-surface-variant">Opsi Daging</span>
                                <span class="font-semibold text-on-surface">
                                    @if($kurban->opsi_daging == 'sepertiga') 1/3 Bagian
                                    @elseif($kurban->opsi_daging == 'paha') Paha/Organ
                                    @else Diserahkan 100%
                                    @endif
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-1">
                            @php
                                $bayarBadgeMobile = match($kurban->status_pembayaran) {
                                    'lunas' => 'berhasil',
                                    'menunggu_verifikasi' => 'menunggu',
                                    'pembayaran_tidak_terverifikasi' => 'galat',
                                    default => 'netral',
                                };
                            @endphp
                            <x-m3.lencana nada="{{ $bayarBadgeMobile }}">{{ str_replace('_', ' ', $kurban->status_pembayaran ?? 'belum_bayar') }}</x-m3.lencana>
                        </div>

                        <div class="pt-2 border-t border-outline-variant/60 flex flex-wrap items-center gap-1.5">
                            <button type="button" aria-label="Lihat QR Code"
                                class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                                @click="openQrModal({{ \Illuminate\Support\Js::from($kurban->tracking_code) }}, {{ \Illuminate\Support\Js::from($kurban->atas_nama) }})">
                                <span class="material-symbols-outlined text-[18px]">qr_code_2</span>
                            </button>
                            
                            @php
                                $trackingRouteName = (request()->is('posko*') || (auth()->check() && auth()->user()->hasRole('marbot') && !auth()->user()->hasRole('super_admin')))
                                    ? 'posko.kurban.tracking'
                                    : 'admin.kurban.tracking';
                            @endphp
                            <a href="{{ route($trackingRouteName, ['code' => $kurban->tracking_code]) }}" target="_blank"
                                class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                                aria-label="Halaman Pantau Status">
                                <span class="material-symbols-outlined text-[18px]">visibility</span>
                            </a>

                            @if($kurban->proof_image)
                                <a href="{{ $kurban->proof_url }}" target="_blank"
                                    class="w-9 h-9 rounded-full inline-flex items-center justify-center text-success hover:bg-success-container/30 transition-colors"
                                    aria-label="Lihat Bukti Transfer">
                                    <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                                </a>
                            @endif

                            @if(in_array($kurban->status_pembayaran ?? '', ['menunggu_verifikasi', 'pembayaran_tidak_terverifikasi', 'belum_bayar']))
                                <form action="{{ route('kurban.verifikasi-pembayaran', $kurban->id) }}" method="POST" class="inline"
                                      onsubmit="return konfirmasiHapusForm(this, 'Verifikasi pembayaran kurban {{ addslashes($kurban->atas_nama) }}? Status pembayaran menjadi LUNAS.');">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" aria-label="Verifikasi Pembayaran"
                                        class="w-9 h-9 rounded-full inline-flex items-center justify-center text-success hover:bg-success-container/30 transition-colors">
                                        <span class="material-symbols-outlined text-[18px]">verified</span>
                                    </button>
                                </form>
                                <form action="{{ route('kurban.tolak-pembayaran', $kurban->id) }}" method="POST" class="inline"
                                      onsubmit="return konfirmasiHapusForm(this, 'Tandai pembayaran {{ addslashes($kurban->atas_nama) }} sebagai TIDAK TERVERIFIKASI?');">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" aria-label="Pembayaran Tidak Terverifikasi"
                                        class="w-9 h-9 rounded-full inline-flex items-center justify-center text-error hover:bg-error-container/30 transition-colors">
                                        <span class="material-symbols-outlined text-[18px]">gpp_bad</span>
                                    </button>
                                </form>
                            @endif

                            <div class="ml-auto">
                                <button type="button"
                                    class="min-h-[36px] px-3 py-1.5 rounded-xl bg-secondary-container text-on-secondary-container hover:bg-secondary-container/80 text-xs font-semibold inline-flex items-center gap-1 transition-colors shadow-xs"
                                    @click="openStatusModal({{ json_encode($kurban) }}, '{{ route('admin.kurban.updateStatus', $kurban->id) }}')">
                                    <span class="material-symbols-outlined text-[16px]">update</span> Status
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <x-m3.keadaan-kosong judul="Belum ada pendaftar kurban" penjelasan="Data pendaftaran kurban yang masuk akan tampil di sini." ikon="sapi">
                        <x-m3.tombol jenis="kedua" href="{{ route('admin.kurban.kalkulator') }}">Buka Kalkulator Kurban</x-m3.tombol>
                    </x-m3.keadaan-kosong>
                @endforelse
            </div>

            <!-- Desktop View (Table) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-surface-container-low border-b border-outline-variant text-xs font-semibold text-on-surface-variant uppercase tracking-wider">
                            <th class="p-4">ID / Pelacakan</th>
                            <th class="p-4">Pekurban</th>
                            <th class="p-4">Hewan & Paket</th>
                            <th class="p-4 hidden lg:table-cell">Opsi Daging</th>
                            <th class="p-4 text-center">Status Saat Ini</th>
                            <th class="p-4 text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/60 bg-surface text-on-surface">
                        @forelse($kurbans as $kurban)
                            <tr class="hover:bg-surface-container-low/60 transition-colors"
                                x-show="matchesSearch({{ \Illuminate\Support\Js::from(strtolower($kurban->atas_nama)) }}, {{ \Illuminate\Support\Js::from(strtolower($kurban->tracking_code)) }})">
                                <td class="p-4 whitespace-nowrap">
                                    <span class="font-mono text-xs font-semibold text-primary">
                                        {{ $kurban->tracking_code }}
                                    </span>
                                </td>
                                <td class="p-4">
                                    <p class="font-bold text-on-surface text-sm">{{ $kurban->atas_nama }}</p>
                                    <p class="text-xs text-on-surface-variant mt-0.5">Oleh: {{ $kurban->creator->nama ?? 'Admin' }}</p>
                                    @php
                                        $bayarBadge = match($kurban->status_pembayaran) {
                                            'lunas' => 'berhasil',
                                            'menunggu_verifikasi' => 'menunggu',
                                            'pembayaran_tidak_terverifikasi' => 'galat',
                                            default => 'netral',
                                        };
                                    @endphp
                                    <div class="mt-1">
                                        <x-m3.lencana nada="{{ $bayarBadge }}">{{ str_replace('_', ' ', $kurban->status_pembayaran ?? 'belum_bayar') }}</x-m3.lencana>
                                    </div>
                                </td>
                                <td class="p-4">
                                    <p class="font-semibold text-on-surface capitalize">{{ $kurban->jenis_hewan }}</p>
                                    <p class="text-xs text-on-surface-variant capitalize">{{ str_replace('_', ' ', $kurban->tipe_paket) }}</p>
                                </td>
                                <td class="p-4 hidden lg:table-cell">
                                    @if($kurban->opsi_daging == 'sepertiga')
                                        <span class="text-xs font-semibold text-on-surface">1/3 Bagian Daging</span>
                                    @elseif($kurban->opsi_daging == 'paha')
                                        <span class="text-xs font-semibold text-on-surface">Paha / Organ Spesifik</span>
                                        @if($kurban->organ_detail)
                                            <p class="text-xs text-on-surface-variant mt-0.5">({{ $kurban->organ_detail }})</p>
                                        @endif
                                    @else
                                        <span class="text-xs font-semibold text-on-surface">Diserahkan 100%</span>
                                    @endif
                                </td>
                                <td class="p-4 text-center whitespace-nowrap">
                                    @php
                                        $statusBadge = match($kurban->status) {
                                            'pendaftaran', 'tiba' => 'netral',
                                            'penyembelihan' => 'menunggu',
                                            'siap_diambil', 'selesai' => 'berhasil',
                                            default => 'netral',
                                        };
                                    @endphp
                                    <x-m3.lencana nada="{{ $statusBadge }}">{{ str_replace('_', ' ', $kurban->status) }}</x-m3.lencana>
                                </td>
                                <td class="p-4 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center justify-center gap-1">
                                        <button type="button" aria-label="Lihat QR Code" title="Lihat QR Code"
                                            class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                                            @click="openQrModal({{ \Illuminate\Support\Js::from($kurban->tracking_code) }}, {{ \Illuminate\Support\Js::from($kurban->atas_nama) }})">
                                            <span class="material-symbols-outlined text-[18px]">qr_code_2</span>
                                        </button>
                                        
                                        <a href="{{ route($trackingRouteName, ['code' => $kurban->tracking_code]) }}" target="_blank"
                                            class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                                            aria-label="Halaman Pantau Status" title="Pantau Status">
                                            <span class="material-symbols-outlined text-[18px]">visibility</span>
                                        </a>

                                        @if($kurban->proof_image)
                                            <a href="{{ $kurban->proof_url }}" target="_blank"
                                                class="w-9 h-9 rounded-full inline-flex items-center justify-center text-success hover:bg-success-container/30 transition-colors"
                                                aria-label="Lihat Bukti Transfer" title="Bukti Transfer">
                                                <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                                            </a>
                                        @endif

                                        @if(in_array($kurban->status_pembayaran ?? '', ['menunggu_verifikasi', 'pembayaran_tidak_terverifikasi', 'belum_bayar']))
                                            <form action="{{ route('kurban.verifikasi-pembayaran', $kurban->id) }}" method="POST" class="inline"
                                                  onsubmit="return konfirmasiHapusForm(this, 'Verifikasi pembayaran kurban {{ addslashes($kurban->atas_nama) }}? Status pembayaran menjadi LUNAS.');">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" aria-label="Verifikasi Pembayaran" title="Verifikasi Pembayaran"
                                                    class="w-9 h-9 rounded-full inline-flex items-center justify-center text-success hover:bg-success-container/30 transition-colors">
                                                    <span class="material-symbols-outlined text-[18px]">verified</span>
                                                </button>
                                            </form>
                                            <form action="{{ route('kurban.tolak-pembayaran', $kurban->id) }}" method="POST" class="inline"
                                                  onsubmit="return konfirmasiHapusForm(this, 'Tandai pembayaran {{ addslashes($kurban->atas_nama) }} sebagai TIDAK TERVERIFIKASI?');">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" aria-label="Pembayaran Tidak Terverifikasi" title="Tolak Pembayaran"
                                                    class="w-9 h-9 rounded-full inline-flex items-center justify-center text-error hover:bg-error-container/30 transition-colors">
                                                    <span class="material-symbols-outlined text-[18px]">gpp_bad</span>
                                                </button>
                                            </form>
                                        @endif

                                        <button type="button"
                                            class="min-h-[36px] px-3 py-1.5 rounded-xl bg-secondary-container text-on-secondary-container hover:bg-secondary-container/80 text-xs font-semibold inline-flex items-center gap-1 transition-colors shadow-xs ml-1"
                                            @click="openStatusModal({{ json_encode($kurban) }}, '{{ route('admin.kurban.updateStatus', $kurban->id) }}')">
                                            <span class="material-symbols-outlined text-[16px]">update</span> Status
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12">
                                    <x-m3.keadaan-kosong judul="Belum ada pendaftar kurban" penjelasan="Data pendaftaran kurban yang masuk akan tampil di sini." ikon="sapi">
                                        <x-m3.tombol jenis="kedua" href="{{ route('admin.kurban.kalkulator') }}">Buka Kalkulator Kurban</x-m3.tombol>
                                    </x-m3.keadaan-kosong>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-m3.kartu>

        <!-- Modal Update Status (Alpine.js overlay, F-UI-12 audit) -->
        <div
            x-show="showStatusModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
            x-transition.opacity
            @click.self="tutupStatusModal()"
            @keydown.tab="trapFocus($event, $refs.statusModalPanel)"
            role="dialog"
            aria-modal="true"
            aria-labelledby="statusModalTitle"
        >
            <div
                x-ref="statusModalPanel"
                x-show="showStatusModal"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                class="bg-surface-container-lowest rounded-2xl shadow-2xl w-full max-w-xl max-h-[90vh] overflow-y-auto"
                @click.stop
            >
                <div class="px-6 py-4 border-b border-outline-variant/60 flex items-center justify-between sticky top-0 bg-surface-container-lowest z-10">
                    <h2 id="statusModalTitle" class="font-serif font-semibold text-xl text-on-surface">Perbarui Status Kurban</h2>
                    <button type="button" class="w-9 h-9 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container transition-colors" @click="tutupStatusModal()" aria-label="Tutup">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <form :action="updateFormAction" method="POST" class="p-6" id="form-update-status">
                    @csrf
                    @method('PUT')

                    <div class="mb-5 bg-surface-container-low border border-outline-variant/60 rounded-2xl p-4 flex items-start justify-between gap-3 flex-wrap">
                        <div>
                            <p class="text-xs text-on-surface-variant uppercase font-bold tracking-wider mb-1">Pekurban</p>
                            <p class="font-bold text-on-surface text-base" x-text="selectedKurban?.atas_nama"></p>
                            <p class="text-xs text-primary font-mono mt-0.5" x-text="selectedKurban?.tracking_code"></p>
                        </div>
                        {{-- Info pembayaran: ditaruh di sudut kartu ringkasan, bukan
                             menyatu dgn nama pekurban di tabel luar -- supaya tidak
                             mengganggu, tapi tetap terlihat jelas sebelum admin
                             mengubah status. --}}
                        <div class="text-right shrink-0">
                            <p class="text-xs text-on-surface-variant uppercase font-bold tracking-wider mb-1">Pembayaran</p>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase border inline-block"
                                :class="{
                                    'bg-success-container text-success border-success/20': selectedKurban?.status_pembayaran === 'lunas',
                                    'bg-secondary-container text-on-secondary-container border-outline-variant/40': selectedKurban?.status_pembayaran === 'menunggu_verifikasi',
                                    'bg-error-container text-error border-error/20': selectedKurban?.status_pembayaran === 'pembayaran_tidak_terverifikasi',
                                    'bg-surface-container-high text-on-surface-variant border-outline-variant/40': !selectedKurban?.status_pembayaran || selectedKurban?.status_pembayaran === 'belum_bayar',
                                }"
                                x-text="(selectedKurban?.status_pembayaran || 'belum bayar').replace(/_/g, ' ')"
                            ></span>
                        </div>
                    </div>

                    {{-- Edit Opsi Daging --}}
                    <div class="mb-4">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-1.5">Opsi Pembagian Daging Pekurban</label>
                        <div class="relative">
                            <select name="opsi_daging" x-model="selectedKurban.opsi_daging" class="w-full min-h-[44px] px-3.5 py-2.5 border border-outline-variant rounded-xl text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary appearance-none pr-10 cursor-pointer">
                                <option value="sepertiga">1/3 Bagian Daging</option>
                                <option value="paha">Paha / Organ Spesifik</option>
                                <option value="diserahkan">Diserahkan 100% ke Mustahik</option>
                            </select>
                            <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                        </div>
                    </div>

                    {{-- Detail Organ --}}
                    <div class="mb-5">
                        <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Detail Organ / Catatan Khusus</label>
                        <input type="text" name="organ_detail" x-model="selectedKurban.organ_detail" placeholder="Misal: Hati / Jantung / Tanpa Jerohan"
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                    </div>

                    {{-- ===== Pembagian daging & jatah per jiwa ===== --}}
                    <div class="mb-5 rounded-2xl border border-outline-variant/60 bg-surface-container-low p-4 space-y-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-primary flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">scale</span>
                            Berat &amp; Jatah Daging
                        </p>

                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Berat Bersih Daging (Kg)</label>
                            <input type="number" name="berat_bersih" x-model="selectedKurban.berat_bersih" step="0.1" min="0"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                            <p class="text-xs text-on-surface-variant mt-1.5">Dipakai sebagai dasar jatah surat pengambilan (berat bersih ÷ jumlah penerima).</p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Hak Pekurban (%)</label>
                                <input type="number" name="hak_persen" x-model="selectedKurban.hak_persen" step="0.01" min="0" max="100"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                                <p class="text-xs text-on-surface-variant mt-1.5">Khusus opsi 1/3. Kosongkan = ikut Pengaturan Sistem.</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Cap Paha (Kg)</label>
                                <input type="number" name="hak_paha_cap_kg" x-model="selectedKurban.hak_paha_cap_kg" step="0.1" min="0"
                                    class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                                <p class="text-xs text-on-surface-variant mt-1.5">Khusus opsi paha. Kosong = global.</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Jatah Per Jiwa Manual (Gram)</label>
                            <input type="number" name="jatah_per_jiwa_gram" x-model="selectedKurban.jatah_per_jiwa_gram" min="0"
                                class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                            <p class="text-xs text-on-surface-variant mt-1.5">Kalau diisi: jatah surat pengambilan = nilai ini × jumlah tanggungan penerima, menggantikan pembagian rata.</p>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-on-surface-variant mb-2">Pilih Status Baru</label>
                        <div class="space-y-2">
                            <template x-for="opsi in [
                                { v: 'pendaftaran', judul: 'Pendaftaran', ket: 'Pembayaran diterima & terdaftar.' },
                                { v: 'tiba', judul: 'Hewan Tiba', ket: 'Hewan sudah di kandang penampungan masjid.' },
                                { v: 'penyembelihan', judul: 'Penyembelihan', ket: 'Proses pemotongan dan pencacahan daging.' },
                                { v: 'siap_diambil', judul: 'Siap Diambil', ket: 'Daging bagian pekurban siap diambil di posko.' },
                                { v: 'selesai', judul: 'Selesai', ket: 'Seluruh rangkaian kurban selesai.' },
                            ]" :key="opsi.v">
                                <label
                                    class="flex items-center gap-3 p-3 rounded-xl border border-outline-variant hover:bg-surface-container-low cursor-pointer transition-colors"
                                    :class="selectedKurban?.status === opsi.v ? 'bg-surface-container border-primary' : ''">
                                    <input type="radio" name="status" :value="opsi.v"
                                        class="text-primary focus:ring-primary w-4 h-4"
                                        :checked="selectedKurban?.status === opsi.v"
                                        @change="selectedKurban.status = opsi.v">
                                    <div>
                                        <p class="text-sm font-bold text-on-surface" x-text="opsi.judul"></p>
                                        <p class="text-xs text-on-surface-variant" x-text="opsi.ket"></p>
                                    </div>
                                </label>
                            </template>
                        </div>
                    </div>
                </form>

                <div class="px-6 pb-6 flex flex-row justify-end gap-2 border-t border-outline-variant/60 pt-4">
                    <x-m3.tombol jenis="teks" type="button" @click="tutupStatusModal()">Batal</x-m3.tombol>
                    <x-m3.tombol jenis="utama" type="button" @click="document.getElementById('form-update-status').submit()">Simpan Perubahan</x-m3.tombol>
                </div>
            </div>
        </div>

        <!-- Modal QR Code Preview (Alpine.js overlay) -->
        <div
            x-show="showQrModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
            x-transition.opacity
            @click.self="tutupQrModal()"
            @keydown.tab="trapFocus($event, $refs.qrModalPanel)"
            role="dialog"
            aria-modal="true"
            aria-labelledby="qrAdminModalTitle"
        >
            <div
                x-ref="qrModalPanel"
                x-show="showQrModal"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                class="bg-surface-container-lowest rounded-2xl shadow-2xl w-full max-w-sm max-h-[90vh] overflow-y-auto"
                @click.stop
            >
                <div class="px-6 py-4 border-b border-outline-variant/60 flex items-center justify-between sticky top-0 bg-surface-container-lowest">
                    <h2 id="qrAdminModalTitle" class="font-serif font-semibold text-xl text-on-surface">QR Code Pelacakan Kurban</h2>
                    <button type="button" class="w-9 h-9 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container transition-colors" @click="tutupQrModal()" aria-label="Tutup">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <div class="text-center p-6">
                    <p class="text-base font-bold text-on-surface" x-text="qrModalNama"></p>
                    <p class="text-xs font-mono font-semibold text-primary mt-0.5" x-text="qrModalCode"></p>

                    <div class="my-5 p-4 bg-surface rounded-2xl border border-outline-variant inline-block">
                        <div id="admin-qrcode-container" class="flex justify-center items-center w-[180px] h-[180px]"></div>
                    </div>

                    <p class="text-xs text-on-surface-variant mb-2">
                        Pindai QR ini menggunakan Pemindai Surat Pengambilan Panitia untuk melihat progres atau verifikasi di posko.
                    </p>
                </div>

                <div class="px-6 pb-6 flex flex-row justify-end gap-2">
                    <x-m3.tombol jenis="teks" type="button" @click="tutupQrModal()">Tutup</x-m3.tombol>
                    <x-m3.tombol jenis="utama" type="button" @click="downloadAdminQr()" ikon="download">
                        Unduh QR
                    </x-m3.tombol>
                </div>
            </div>
        </div>

    </div>

    <!-- Library QRCode.js Lokal -->
    <script src="{{ asset('vendor/qrcodejs-1.0.0.min.js') }}"></script>

    <script>
        function kurbanAdminApp() {
            return {
                showStatusModal: false,
                showQrModal: false,
                // Default objek penuh (bukan null) supaya x-model di dalam
                // modal yg disembunyikan (x-show, bukan di-unmount) tidak
                // melempar error "cannot read property of null" saat Alpine
                // pertama kali inisialisasi sebelum tombol Status diklik.
                selectedKurban: {
                    atas_nama: '', tracking_code: '', opsi_daging: 'sepertiga',
                    organ_detail: '', berat_bersih: '', hak_persen: '',
                    hak_paha_cap_kg: '', jatah_per_jiwa_gram: '',
                    status: 'pendaftaran', status_pembayaran: '',
                },
                updateFormAction: '',
                searchQuery: '',
                qrModalCode: '',
                qrModalNama: '',
                qrInstance: null,

                matchesSearch(nama, code) {
                    if (!this.searchQuery) return true;
                    const q = this.searchQuery.toLowerCase();
                    return nama.includes(q) || code.includes(q);
                },

                openStatusModal(kurban, actionUrl) {
                    this.selectedKurban = kurban;
                    this.updateFormAction = actionUrl;
                    this.showStatusModal = true;
                    this.$nextTick(() => this.$refs.statusModalPanel?.querySelector('select,input')?.focus());
                },

                tutupStatusModal() {
                    this.showStatusModal = false;
                },

                async openQrModal(code, nama) {
                    this.qrModalCode = code;
                    this.qrModalNama = nama;
                    this.showQrModal = true;

                    this.$nextTick(() => {
                        const container = document.getElementById('admin-qrcode-container');
                        if (!container) return;

                        const warnaToken = (nama, cadangan) => {
                            const v = getComputedStyle(document.documentElement).getPropertyValue(nama).trim();
                            return v || cadangan;
                        };

                        // F-UI-5 (audit): QR sebelumnya berisi teks kode mentah
                        // (mis. "ABC123"), bukan tautan — kalau dipindai pakai
                        // kamera HP cuma nongol teks biasa, tidak bisa diketuk
                        // buka halaman pelacakan. Sekarang QR berisi URL penuh
                        // ke halaman pelacakan publik supaya pekurban/penerima
                        // bisa langsung buka progresnya.
                        const urlPelacakan = @json(route('kurban.tracking')) + '?code=' + encodeURIComponent(code);

                        container.innerHTML = '';
                        this.qrInstance = new QRCode(container, {
                            text: urlPelacakan,
                            width: 250,
                            height: 250,
                            colorDark: warnaToken('--color-primary', '#003626'),
                            colorLight: warnaToken('--color-surface-container-lowest', '#ffffff'),
                            correctLevel: QRCode.CorrectLevel.H
                        });
                    });
                },

                tutupQrModal() {
                    this.showQrModal = false;
                },

                downloadAdminQr() {
                    const img = document.querySelector('#admin-qrcode-container img');
                    if (!img) return;

                    const link = document.createElement('a');
                    link.download = 'QR-' + this.qrModalCode + '.png';
                    link.href = img.src;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                },

                // Focus trap sederhana, konsisten dgn pola Mustahik/Zakat Data.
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
            }
        }
    </script>
@endsection
