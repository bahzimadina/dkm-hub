@php
    // View ini dipakai dua konteks:
    $isAdminRoute = request()->routeIs('admin.zakat.verifikasi');
@endphp
@extends('layouts.panel')

@section('title', 'Verifikasi Transfer')
@section('page-title', 'Verifikasi Transfer')

@section('content')
    <div class="space-y-6" x-data="{
        openModal: false,
        selectedData: {},
        bukaDetail(data) {
            this.selectedData = data;
            this.openModal = true;
        },
        tutupModal() {
            this.openModal = false;
        }
    }">

        <!-- Alert Flash Message -->
        @if (session('success'))
            <x-m3.kartu class="bg-success-container/30 border border-success/30">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-success text-[24px]">check_circle</span>
                    <p class="text-sm font-semibold text-success">{{ session('success') }}</p>
                </div>
            </x-m3.kartu>
        @endif

        @if (session('error'))
            <x-m3.kartu class="bg-error-container/30 border border-error/30">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-error text-[24px]">error</span>
                    <p class="text-sm font-semibold text-error">{{ session('error') }}</p>
                </div>
            </x-m3.kartu>
        @endif

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-primary mb-1">Verifikasi Transfer Amil</h1>
                <p class="text-on-surface-variant text-sm">Verifikasi bukti transfer zakat dan infak dari jemaah.</p>
                <p class="text-xs text-on-surface-variant mt-1 flex items-center gap-1">
                    <span class="material-symbols-outlined text-[14px] text-primary">info</span>
                    Menampilkan transaksi yang sudah mengunggah bukti transfer
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <x-m3.tombol jenis="secondary" ukuran="aksi" href="{{ $isAdminRoute ? route('admin.zakat.data') : route('marbot.zakat.tatap-muka') }}" ikon="list_alt">
                    {{ $isAdminRoute ? 'Data Zakat' : 'Catat Tatap Muka' }}
                </x-m3.tombol>
            </div>
        </div>

        <!-- Tabel Daftar Transfer -->
        <x-m3.kartu>
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-4">
                <h2 class="text-lg font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">list_alt</span>
                    Antrean Verifikasi Transfer
                </h2>
                <x-m3.lencana nada="netral">
                    Total: {{ count($daftarTransfer ?? []) }} Transaksi
                </x-m3.lencana>
            </div>

            <!-- Mobile View (Card List) -->
            <div class="md:hidden space-y-3">
                @forelse($daftarTransfer as $tf)
                    @php
                        $jenisRaw = strtoupper(str_replace('_', '', $tf->jenis_display ?? $tf->jenis_pembayaran ?? ''));
                        $tfPayload = [
                            'id'          => (string) $tf->id,
                            'ref'         => $tf->nomor_referensi ?? '-',
                            'jenis'       => $tf->jenis_display ?? strtoupper($tf->jenis_pembayaran),
                            'alamat'      => $alamatZakat[$tf->id] ?? null,
                            'nominal'     => 'Rp ' . number_format($tf->nominal, 0, ',', '.'),
                            'bukti'       => $tf->bukti_transfer_url ? asset('storage/' . $tf->bukti_transfer_url) : null,
                            'buktiExists' => (bool) ($tf->bukti_transfer_url && \Illuminate\Support\Facades\Storage::disk('public')->exists($tf->bukti_transfer_url)),
                            'status'      => strtolower($tf->status_verifikasi),
                        ];
                    @endphp
                    <div class="p-4 border border-outline-variant/60 rounded-2xl bg-surface-container-lowest space-y-3 shadow-xs">
                        <div class="flex justify-between items-start gap-2">
                            <div>
                                <p class="text-xs text-on-surface-variant mb-0.5">
                                    @if($tf->waktu_transaksi)
                                        {{ \Carbon\Carbon::parse($tf->waktu_transaksi)->format('d M Y, H:i') }}
                                    @else
                                        Waktu tidak tersedia
                                    @endif
                                </p>
                                <p class="font-mono text-xs font-bold text-primary">{{ $tf->nomor_referensi ?? '-' }}</p>
                            </div>
                            <div>
                                @if($tf->status_verifikasi === 'terverifikasi')
                                    <x-m3.lencana nada="berhasil">Terverifikasi</x-m3.lencana>
                                @elseif($tf->status_verifikasi === 'ditolak')
                                    <x-m3.lencana nada="galat">Ditolak</x-m3.lencana>
                                @else
                                    <x-m3.lencana nada="menunggu">Menunggu</x-m3.lencana>
                                @endif
                            </div>
                        </div>
                        
                        <div class="flex flex-wrap items-center gap-1.5 pt-1">
                            @if(str_contains($jenisRaw, 'FITRAH'))
                                <span class="uppercase text-xs font-bold px-2.5 py-0.5 rounded-full bg-emerald-700 text-white border border-emerald-800/40">Zakat Fitrah</span>
                            @elseif(str_contains($jenisRaw, 'MAL') || str_contains($jenisRaw, 'MAAL') || $jenisRaw === 'ZAKAT')
                                <span class="uppercase text-xs font-bold px-2.5 py-0.5 rounded-full bg-tertiary-container text-on-tertiary-container border border-outline-variant/40">Zakat Maal</span>
                            @elseif(str_contains($jenisRaw, 'INFAK') || str_contains($jenisRaw, 'INFAQ'))
                                <span class="uppercase text-xs font-bold px-2.5 py-0.5 rounded-full bg-primary-container text-on-primary-container border border-outline-variant/40">Infak Transfer</span>
                            @else
                                <span class="uppercase text-xs font-bold px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface border border-outline-variant/40">{{ $tf->jenis_display ?? strtoupper($tf->jenis_pembayaran) }}</span>
                            @endif
                            <span class="font-mono text-xs font-semibold text-on-surface-variant bg-surface-container px-2 py-0.5 rounded-full">Kode: {{ $tf->kode_unik }}</span>
                        </div>
                        
                        <div class="flex justify-between items-end border-t border-outline-variant/60 pt-3 mt-2">
                            <div>
                                <span class="text-xs text-on-surface-variant block">Nominal</span>
                                <span class="font-bold text-success text-base">
                                    Rp {{ number_format($tf->nominal, 0, ',', '.') }}
                                </span>
                            </div>
                            <x-m3.tombol jenis="kedua" type="button" aria-label="Periksa"
                                @click="bukaDetail({{ \Illuminate\Support\Js::from($tfPayload) }})" ikon="visibility">
                                Periksa
                            </x-m3.tombol>
                        </div>
                    </div>
                @empty
                    <x-m3.keadaan-kosong ikon="task" judul="Tidak ada antrean" penjelasan="Tidak ada antrean transfer, semua sudah diverifikasi.">
                        <x-m3.tombol jenis="kedua" href="{{ $isAdminRoute ? route('admin.zakat.data') : route('marbot.zakat.tatap-muka') }}">
                            {{ $isAdminRoute ? 'Lihat Data Zakat' : 'Catat Zakat Tatap Muka' }}
                        </x-m3.tombol>
                    </x-m3.keadaan-kosong>
                @endforelse
            </div>

            <!-- Desktop View (Table) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="bg-surface-container-low text-on-surface-variant text-xs font-semibold uppercase tracking-wider border-b border-outline-variant">
                            <th class="p-4">No. Referensi & Waktu</th>
                            <th class="p-4">Jenis</th>
                            <th class="p-4 text-center hidden lg:table-cell">Kode Unik</th>
                            <th class="p-4 text-right">Nominal</th>
                            <th class="p-4 text-center">Status</th>
                            <th class="p-4 text-center">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/60 text-on-surface">
                        @forelse($daftarTransfer as $tf)
                            @php
                                $jenisRaw = strtoupper(str_replace('_', '', $tf->jenis_display ?? $tf->jenis_pembayaran ?? ''));
                                $tfPayload = [
                                    'id'          => (string) $tf->id,
                                    'ref'         => $tf->nomor_referensi ?? '-',
                                    'jenis'       => $tf->jenis_display ?? strtoupper($tf->jenis_pembayaran),
                                    'alamat'      => $alamatZakat[$tf->id] ?? null,
                                    'nominal'     => 'Rp ' . number_format($tf->nominal, 0, ',', '.'),
                                    'bukti'       => $tf->bukti_transfer_url ? asset('storage/' . $tf->bukti_transfer_url) : null,
                                    'buktiExists' => (bool) ($tf->bukti_transfer_url && \Illuminate\Support\Facades\Storage::disk('public')->exists($tf->bukti_transfer_url)),
                                    'status'      => strtolower($tf->status_verifikasi),
                                ];
                            @endphp
                            <tr class="hover:bg-surface-container-low/60 transition-colors">
                                <td class="p-4 align-top">
                                    <p class="font-mono text-xs font-bold text-primary">{{ $tf->nomor_referensi ?? '-' }}</p>
                                    <p class="text-xs text-on-surface-variant mt-0.5">
                                        @if($tf->waktu_transaksi)
                                            {{ \Carbon\Carbon::parse($tf->waktu_transaksi)->format('d M Y, H:i') }}
                                        @else
                                            Waktu tidak tersedia
                                        @endif
                                    </p>
                                </td>
                                <td class="p-4 align-top">
                                    @if(str_contains($jenisRaw, 'FITRAH'))
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs rounded-full bg-emerald-700 text-white font-bold border border-emerald-800/40 shadow-2xs">
                                            <span class="material-symbols-outlined text-[15px] text-white" aria-hidden="true">volunteer_activism</span>
                                            <span class="text-white">Zakat Fitrah</span>
                                        </span>
                                    @elseif(str_contains($jenisRaw, 'MAL') || str_contains($jenisRaw, 'MAAL') || $jenisRaw === 'ZAKAT')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs rounded-full bg-tertiary-container text-on-tertiary-container font-bold border border-outline-variant/40 shadow-2xs">
                                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">account_balance</span>
                                            <span>Zakat Maal</span>
                                        </span>
                                    @elseif(str_contains($jenisRaw, 'INFAK') || str_contains($jenisRaw, 'INFAQ'))
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs rounded-full bg-primary-container text-on-primary-container font-bold border border-outline-variant/40 shadow-2xs">
                                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">payments</span>
                                            <span>Infak</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs rounded-full bg-surface-container-high text-on-surface font-bold border border-outline-variant/40 shadow-2xs">
                                            <span class="material-symbols-outlined text-[15px] text-on-surface-variant" aria-hidden="true">category</span>
                                            <span>{{ $tf->jenis_display ?? strtoupper($tf->jenis_pembayaran) }}</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4 text-center align-top font-mono font-bold text-primary hidden lg:table-cell">
                                    {{ $tf->kode_unik }}
                                </td>
                                <td class="p-4 text-right align-top font-bold text-success whitespace-nowrap">
                                    Rp {{ number_format($tf->nominal, 0, ',', '.') }}
                                </td>
                                <td class="p-4 text-center align-top whitespace-nowrap">
                                    @if($tf->status_verifikasi === 'terverifikasi')
                                        <x-m3.lencana nada="berhasil">Terverifikasi</x-m3.lencana>
                                    @elseif($tf->status_verifikasi === 'ditolak')
                                        <x-m3.lencana nada="galat">Ditolak</x-m3.lencana>
                                    @else
                                        <x-m3.lencana nada="menunggu">Menunggu</x-m3.lencana>
                                    @endif
                                </td>
                                <td class="p-4 text-center align-top whitespace-nowrap">
                                    <x-m3.tombol jenis="kedua" type="button" aria-label="Periksa"
                                        @click="bukaDetail({{ \Illuminate\Support\Js::from($tfPayload) }})" ikon="visibility">
                                        Periksa
                                    </x-m3.tombol>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8">
                                    <x-m3.keadaan-kosong ikon="task" judul="Tidak ada antrean" penjelasan="Tidak ada antrean transfer, semua sudah diverifikasi.">
                                        <x-m3.tombol jenis="kedua" href="{{ $isAdminRoute ? route('admin.zakat.data') : route('marbot.zakat.tatap-muka') }}">
                                            {{ $isAdminRoute ? 'Lihat Data Zakat' : 'Catat Zakat Tatap Muka' }}
                                        </x-m3.tombol>
                                    </x-m3.keadaan-kosong>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-m3.kartu>

        <!-- Modal Review Bukti Transfer (Material Design 3 & Anti-Slop) -->
        <div x-show="openModal"
             x-cloak
             role="dialog"
             aria-modal="true"
             aria-labelledby="dialog-verifikasi-title"
             @keydown.escape.window="tutupModal()"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40 backdrop-blur-xs"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">
            <div @click.away="tutupModal()"
                x-show="openModal"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="bg-surface rounded-[28px] shadow-2xl border border-outline-variant/60 max-w-lg w-full max-h-[90vh] flex flex-col overflow-hidden">

                <!-- Modal Header (Headline M3) -->
                <div class="bg-surface-container-low border-b border-outline-variant/60 px-6 py-4 flex justify-between items-center">
                    <h3 id="dialog-verifikasi-title" class="text-lg font-bold text-primary flex items-center gap-2">
                        <span class="material-symbols-outlined text-[22px]">fact_check</span> Detail Verifikasi Transfer
                    </h3>
                    <button type="button" @click="tutupModal()" class="w-10 h-10 flex items-center justify-center rounded-full text-on-surface-variant hover:text-error hover:bg-surface-container transition-colors cursor-pointer" aria-label="Tutup dialog">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <!-- Modal Content -->
                <div class="p-6 overflow-y-auto flex-1 space-y-5 text-sm">

                    <!-- Info Transaksi -->
                    <div class="bg-surface-container-low p-4 rounded-2xl border border-outline-variant/40 space-y-2.5">
                        <div class="flex justify-between items-center">
                            <span class="text-on-surface-variant text-xs font-semibold uppercase tracking-wider">No. Referensi</span>
                            <span class="font-mono font-bold text-primary text-xs" x-text="selectedData.ref"></span>
                        </div>
                        <div class="flex justify-between items-center border-t border-outline-variant/40 pt-2">
                            <span class="text-on-surface-variant text-xs font-semibold uppercase tracking-wider">Jenis Transaksi</span>
                            <span class="text-xs font-bold text-on-surface uppercase" x-text="selectedData.jenis"></span>
                        </div>
                        <div class="flex justify-between items-center border-t border-outline-variant/40 pt-2">
                            <span class="text-on-surface-variant text-xs font-semibold uppercase tracking-wider">Nominal</span>
                            <span class="font-bold text-success text-sm" x-text="selectedData.nominal"></span>
                        </div>
                        <div class="flex justify-between items-center border-t border-outline-variant/40 pt-2">
                            <span class="text-on-surface-variant text-xs font-semibold uppercase tracking-wider">Status Saat Ini</span>
                            <span class="font-bold uppercase tracking-wider text-[11px] px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface-variant border border-outline-variant/40"
                                x-text="selectedData.status"></span>
                        </div>
                    </div>

                    <!-- Alamat Muzakki -->
                    <div>
                        <span class="text-on-surface-variant block mb-1.5 text-xs font-semibold uppercase tracking-wider">Alamat Muzakki</span>
                        <p class="text-on-surface text-xs whitespace-pre-line bg-surface-container-low p-3 rounded-xl border border-outline-variant/40"
                           x-text="selectedData.alamat || 'Tidak tersedia'"></p>
                    </div>

                    <!-- Bukti Transfer -->
                    <div>
                        <span class="text-on-surface-variant block mb-1.5 text-xs font-semibold uppercase tracking-wider">Bukti Transfer</span>
                        <template x-if="selectedData.buktiExists && selectedData.bukti">
                            <div class="bg-surface-container-low rounded-2xl p-2 border border-outline-variant/40">
                                <img :src="selectedData.bukti" alt="Bukti Transfer"
                                    class="w-full h-64 object-contain rounded-xl">
                            </div>
                        </template>
                        <template x-if="!selectedData.buktiExists || !selectedData.bukti">
                            <div class="w-full h-52 bg-surface-container-low rounded-2xl border border-outline-variant/40 flex items-center justify-center">
                                <div class="text-center p-4">
                                    <span class="material-symbols-outlined text-[40px] text-on-surface-variant mb-2">image_not_supported</span>
                                    <p class="text-xs font-semibold text-on-surface">Bukti transfer tidak tersedia</p>
                                    <p class="text-[11px] text-on-surface-variant mt-0.5">File telah dihapus atau belum diunggah</p>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Override Section -->
                    <div x-data="{ showOverride: false }" class="space-y-3">
                        <x-m3.tombol jenis="teks" type="button" @click="showOverride = !showOverride" class="!text-xs" ikon="admin_panel_settings">
                            Ubah Status Manual
                        </x-m3.tombol>

                        <form :action="'{{ $isAdminRoute ? '/admin/zakat/override/' : '/ui/zakat/override/' }}' + selectedData.id" method="POST" x-show="showOverride" x-transition
                            class="p-4 bg-warning-container/30 border border-warning/20 rounded-2xl space-y-3">
                            @csrf
                            @if($errors->any())
                                <x-m3.keadaan-galat judul="Galat" penjelasan="Periksa isian Anda." />
                            @endif
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1 uppercase tracking-wider">Pilih Status Baru <span class="text-error">*</span></label>
                                <div class="relative">
                                    <select name="status_baru" required
                                        class="w-full min-h-[40px] px-3.5 py-2 border border-outline-variant rounded-xl bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-xs appearance-none pr-10 cursor-pointer">
                                        <option value="" disabled selected>-- Pilih Status --</option>
                                        <option value="ditolak">Ditolak (Tolak Pembayaran)</option>
                                        <option value="terverifikasi">Terverifikasi (Setujui & Masukkan Kas)</option>
                                        <option value="pending">Menunggu Verifikasi (Periksa Ulang)</option>
                                    </select>
                                    <span class="material-symbols-outlined text-[18px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-on-surface-variant mb-1 uppercase tracking-wider">Catatan Ubah Status <span class="text-error">*</span></label>
                                <input type="text" name="catatan_verifikasi" required
                                    placeholder="Contoh: Bukti transfer tidak sesuai"
                                    class="w-full min-h-[40px] px-3.5 py-2 border border-outline-variant rounded-xl bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-xs">
                            </div>
                            <x-m3.tombol jenis="kedua" type="submit" class="w-full" ikon="save">
                                Simpan Catatan
                            </x-m3.tombol>
                        </form>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="bg-surface-container-lowest border-t border-outline-variant/60 px-6 py-4 flex flex-wrap items-center justify-end gap-2">
                    <x-m3.tombol jenis="teks" type="button" @click="tutupModal()">
                        Tutup
                    </x-m3.tombol>

                    <template x-if="selectedData.status === 'pending' && selectedData.bukti">
                        <form :action="'{{ $isAdminRoute ? '/admin/zakat/verifikasi/' : '/posko/zakat/verifikasi/' }}' + selectedData.id" method="POST">
                            @csrf
                            <x-m3.tombol jenis="utama" type="submit" ikon="check_circle">
                                Verifikasi Sekarang
                            </x-m3.tombol>
                        </form>
                    </template>

                    <template x-if="selectedData.status === 'pending' && !selectedData.bukti">
                        <p class="text-xs text-on-surface-variant italic self-center">Menunggu jemaah mengunggah bukti transfer.</p>
                    </template>

                    <template x-if="selectedData.status === 'terverifikasi'">
                        <x-m3.tombol jenis="kedua" href="#" x-bind:href="'/posko/zakat/kuitansi/' + selectedData.id" target="_blank" ikon="download">
                            Unduh Kuitansi PDF
                        </x-m3.tombol>
                    </template>
                </div>
            </div>
        </div>
    </div>
@endsection
