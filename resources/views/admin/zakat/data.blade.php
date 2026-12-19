@extends('layouts.panel')

@section('title', 'Data Zakat - DKM Hub Admin')
@section('page-title', 'Data Zakat')
@section('page-subtitle', 'Daftar lengkap pendaftaran zakat fitrah, maal, dan infak transfer')

@section('content')
    @php
        // Payload rincian zakat utk modal Alpine.js (hindari string-building JS
        // mentah seperti versi lama -- lebih mudah dirawat & konsisten dgn
        // pola F-UI-12: overlay Alpine.js, bukan <md-dialog> yg rapuh).
        $buildDetailPayload = function ($zakat) {
            $tf = $zakat->transaksiTransfer;
            return [
                'id' => $zakat->id,
                'jenis' => strtoupper($zakat->jenis ?? 'infak'),
                'nama' => $zakat->nama_jiwa_keluarga ?: 'Hamba Allah',
                'alamat' => $zakat->alamat ?: '-',
                'nominal' => $zakat->nominal,
                'beratBerasKg' => $zakat->berat_beras_kg,
                'tanggal' => $zakat->tanggal ? \Carbon\Carbon::parse($zakat->tanggal)->translatedFormat('d F Y') : '-',
                'statusKey' => $tf ? ($tf->status_verifikasi ?? 'menunggu') : null,
                'transfer' => $tf ? [
                    'nomorReferensi' => $tf->nomor_referensi,
                    'rekeningTujuan' => $tf->rekening_tujuan,
                    'buktiTransferUrl' => $tf->bukti_transfer_url,
                ] : null,
            ];
        };
    @endphp
    <div x-data="{
        showDetailModal: false,
        detailData: null,
        showCatatModal: false,
        openDetail(data) {
            this.detailData = data;
            this.showDetailModal = true;
        },
        closeDetail() {
            this.showDetailModal = false;
            this.detailData = null;
        },
        trapFocus(event, panel) {
            if (!panel) return;
            const focusable = panel.querySelectorAll(
                'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])'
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
    }" @keydown.escape.window="showDetailModal = false; showCatatModal = false">
    <div class="space-y-6">
        {{-- ============================ HEADER ============================ --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-primary mb-1">Data Zakat</h1>
                <p class="text-on-surface-variant text-sm">Daftar lengkap pendaftaran zakat fitrah, maal, dan infak transfer</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <x-m3.tombol jenis="utama" ukuran="aksi" type="button" ikon="add_circle" @click="showCatatModal = true">
                    Catat Zakat Tatap Muka
                </x-m3.tombol>
                <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ route('admin.zakat.index') }}" ikon="arrow_back">
                    Kembali
                </x-m3.tombol>
            </div>
        </div>

        {{-- ============================ PESAN HASIL AKSI ============================ --}}
        @if (session('success'))
            <x-m3.kartu class="bg-success-container/30 border border-success/30">
                <div class="flex items-start gap-3">
                    <span class="material-symbols-outlined text-success text-[24px]">check_circle</span>
                    <p class="text-base font-semibold text-success">{{ session('success') }}</p>
                </div>
            </x-m3.kartu>
        @endif

        @if (session('error'))
            <x-m3.keadaan-galat judul="Ada yang belum berhasil" penjelasan="{{ session('error') }}" ikon="error"></x-m3.keadaan-galat>
        @endif

        @if ($errors->any())
            <x-m3.keadaan-galat judul="Isian perlu diperbaiki" penjelasan="Periksa kembali isian berikut, lalu simpan ulang." ikon="error">
                <ul class="list-disc list-inside text-sm space-y-1 text-left">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-m3.keadaan-galat>
        @endif

        {{-- ============================ PENYARING ============================ --}}
        <x-m3.kartu judul="Penyaring Data">
            <form method="GET" action="{{ route('admin.zakat.data') }}" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                {{-- Jenis Zakat --}}
                <div>
                    <label for="filterJenis" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">Jenis Penerimaan</label>
                    <div class="relative">
                        <select id="filterJenis" name="jenis" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm appearance-none pr-10 cursor-pointer">
                            <option value="">Semua Jenis</option>
                            <option value="fitrah" {{ request('jenis') === 'fitrah' ? 'selected' : '' }}>Zakat Fitrah</option>
                            <option value="maal" {{ request('jenis') === 'maal' ? 'selected' : '' }}>Zakat Maal</option>
                            <option value="infak" {{ request('jenis') === 'infak' ? 'selected' : '' }}>Infak</option>
                        </select>
                        <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                    </div>
                </div>

                {{-- Tanggal Dari --}}
                <div>
                    <label for="tanggalDari" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">Tanggal Dari</label>
                    <div class="relative">
                        <input type="text" id="tanggalDari"
                            placeholder="dd/mm/yyyy"
                            value="{{ request('tanggal_dari') ? \Carbon\Carbon::parse(request('tanggal_dari'))->format('d/m/Y') : '' }}"
                            class="w-full min-h-[44px] pl-3.5 pr-12 rounded-xl border border-outline-variant bg-surface text-on-surface text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            maxlength="10"
                            pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}"
                            readonly>
                        <button type="button" id="calendarBtnDari" aria-label="Pilih tanggal mulai"
                            class="absolute right-1 top-1/2 -translate-y-1/2 min-w-[40px] min-h-[40px] flex items-center justify-center rounded-full text-on-surface-variant hover:bg-surface-container transition-colors">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">calendar_month</span>
                        </button>
                        <input type="date" id="nativeDateDari" tabindex="-1" aria-hidden="true"
                            class="absolute opacity-0 pointer-events-none w-full h-full">
                        <input type="hidden" name="tanggal_dari" id="tanggalDariHidden"
                            value="{{ request('tanggal_dari') }}">
                    </div>
                </div>

                {{-- Tanggal Sampai --}}
                <div>
                    <label for="tanggalSampai" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">Tanggal Sampai</label>
                    <div class="relative">
                        <input type="text" id="tanggalSampai"
                            placeholder="dd/mm/yyyy"
                            value="{{ request('tanggal_sampai') ? \Carbon\Carbon::parse(request('tanggal_sampai'))->format('d/m/Y') : '' }}"
                            class="w-full min-h-[44px] pl-3.5 pr-12 rounded-xl border border-outline-variant bg-surface text-on-surface text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            maxlength="10"
                            pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}"
                            readonly>
                        <button type="button" id="calendarBtnSampai" aria-label="Pilih tanggal akhir"
                            class="absolute right-1 top-1/2 -translate-y-1/2 min-w-[40px] min-h-[40px] flex items-center justify-center rounded-full text-on-surface-variant hover:bg-surface-container transition-colors">
                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">calendar_month</span>
                        </button>
                        <input type="date" id="nativeDateSampai" tabindex="-1" aria-hidden="true"
                            class="absolute opacity-0 pointer-events-none w-full h-full">
                        <input type="hidden" name="tanggal_sampai" id="tanggalSampaiHidden"
                            value="{{ request('tanggal_sampai') }}">
                    </div>
                </div>

                {{-- Status Transfer --}}
                <div>
                    <label for="filterStatus" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">Status Transfer</label>
                    <div class="relative">
                        <select id="filterStatus" name="status" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm appearance-none pr-10 cursor-pointer">
                            <option value="">Semua Status</option>
                            <option value="no_transfer" {{ request('status') === 'no_transfer' ? 'selected' : '' }}>Tanpa Transfer</option>
                            <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Menunggu</option>
                            <option value="terverifikasi" {{ request('status') === 'terverifikasi' ? 'selected' : '' }}>Terverifikasi</option>
                            <option value="ditolak" {{ request('status') === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                        </select>
                        <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                    </div>
                </div>

                {{-- Tindakan Penyaring --}}
                <div class="md:col-span-2 lg:col-span-4 flex flex-col sm:flex-row gap-2 pt-1">
                    <x-m3.tombol jenis="utama" type="submit" ikon="filter_list" class="w-full sm:w-auto">
                        Terapkan Penyaring
                    </x-m3.tombol>
                    <x-m3.tombol jenis="teks" type="button" ikon="refresh" class="w-full sm:w-auto"
                        onclick="resetFilters(); window.location.href='{{ route('admin.zakat.data') }}'">
                        Bersihkan
                    </x-m3.tombol>
                </div>
            </form>
        </x-m3.kartu>

        {{-- ============================ DAFTAR DATA ============================ --}}
        <x-m3.kartu>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4">
                <h2 class="text-lg font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">receipt_long</span>
                    Daftar Zakat
                </h2>
                <x-m3.lencana nada="netral">Total: {{ $zakats->total() }} data</x-m3.lencana>
            </div>

            {{-- ---------- Tampilan ponsel: satu data satu kartu ---------- --}}
            <div class="md:hidden space-y-3">
                @forelse($zakats as $zakat)
                    <div class="p-4 border border-outline-variant/60 rounded-2xl bg-surface-container-lowest space-y-3 shadow-xs">
                        <div class="flex justify-between items-start gap-3">
                            <div class="min-w-0">
                                <p class="font-mono text-xs font-bold text-primary"><span class="sr-only">Nomor data zakat </span>#{{ $zakat->id }}</p>
                                <p class="font-semibold text-on-surface mt-0.5 break-words">{{ $zakat->nama_jiwa_keluarga }}</p>
                                @if($zakat->alamat)
                                    <p class="text-xs text-on-surface-variant mt-0.5 break-words">{{ Str::limit($zakat->alamat, 40) }}</p>
                                @endif
                            </div>
                            <div class="shrink-0">
                                @if($zakat->jenis === 'fitrah' || $zakat->jenis === 'zakat_fitrah')
                                    <span class="inline-block px-2.5 py-1 text-xs font-bold uppercase rounded-full bg-success-container text-success border border-success/20">Fitrah</span>
                                @elseif($zakat->jenis === 'maal' || $zakat->jenis === 'zakat_mal')
                                    <span class="inline-block px-2.5 py-1 text-xs font-bold uppercase rounded-full bg-tertiary-container text-on-tertiary-container border border-outline-variant/40">Maal</span>
                                @elseif($zakat->jenis === 'infak')
                                    <span class="inline-block px-2.5 py-1 text-xs font-bold uppercase rounded-full bg-primary-container text-on-primary-container border border-outline-variant/40">Infak</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex items-end justify-between gap-3 border-t border-outline-variant/50 pt-3">
                            <div>
                                <p class="text-xs text-on-surface-variant">Nominal</p>
                                @if($zakat->nominal)
                                    <p class="font-bold text-success">Rp {{ number_format($zakat->nominal, 0, ',', '.') }}</p>
                                @else
                                    <p class="text-sm text-on-surface-variant">-</p>
                                @endif
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-on-surface-variant">Tanggal</p>
                                <p class="text-sm text-on-surface">{{ \Carbon\Carbon::parse($zakat->tanggal)->format('d M Y') }}</p>
                            </div>
                        </div>

                        @if($zakat->berat_beras_kg)
                            <div class="border-t border-outline-variant/30 pt-2 text-right">
                                <p class="text-sm text-on-surface">
                                    Beras: <span class="font-mono font-bold text-on-surface">{{ $zakat->berat_beras_kg }} kg</span>
                                    @if($zakat->nilai_beras)
                                        <span class="text-xs text-on-secondary-container font-semibold">(setara Rp {{ number_format($zakat->nilai_beras, 0, ',', '.') }})</span>
                                    @endif
                                </p>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            @if($zakat->transaksiTransfer)
                                @if($zakat->transaksiTransfer->status_verifikasi === 'terverifikasi')
                                    <x-m3.lencana nada="berhasil">Terverifikasi</x-m3.lencana>
                                @elseif($zakat->transaksiTransfer->status_verifikasi === 'ditolak')
                                    <x-m3.lencana nada="galat">Ditolak</x-m3.lencana>
                                @else
                                    <x-m3.lencana nada="menunggu">Menunggu</x-m3.lencana>
                                @endif
                            @else
                                <x-m3.lencana nada="netral">Tanpa transfer</x-m3.lencana>
                            @endif
                        </div>

                        <div class="flex flex-col sm:flex-row gap-2 pt-2">
                            <button type="button" @click="openDetail({{ \Illuminate\Support\Js::from($buildDetailPayload($zakat)) }})"
                                class="min-h-[40px] px-3.5 py-2 rounded-xl bg-secondary-container text-on-secondary-container hover:bg-secondary-container/80 transition-colors text-xs font-semibold inline-flex items-center justify-center gap-1.5 shadow-xs">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                                Rincian
                            </button>
                            @if($zakat->transaksiTransfer && $zakat->transaksiTransfer->status_verifikasi === 'terverifikasi')
                                <a href="{{ route('zakat.kuitansi', $zakat->transaksiTransfer->id) }}" target="_blank"
                                    class="min-h-[40px] px-3.5 py-2 rounded-xl border border-outline-variant text-primary hover:bg-surface-container transition-colors text-xs font-semibold inline-flex items-center justify-center gap-1.5">
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">description</span>
                                    Kuitansi
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-m3.keadaan-kosong ikon="search_off" judul="Belum ada data yang cocok" penjelasan="Coba ubah atau bersihkan penyaring di atas untuk melihat data lain.">
                        <x-m3.tombol jenis="kedua" href="{{ route('admin.zakat.data') }}">Tampilkan semua data</x-m3.tombol>
                    </x-m3.keadaan-kosong>
                @endforelse
            </div>

            {{-- ---------- Tampilan lebar: tabel ---------- --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="bg-surface-container-low text-on-surface-variant text-xs uppercase tracking-wider font-semibold">
                            <th class="p-4 border-b border-outline-variant hidden lg:table-cell">ID</th>
                            <th class="p-4 border-b border-outline-variant">Muzakki</th>
                            <th class="p-4 border-b border-outline-variant text-center">Jenis</th>
                            <th class="p-4 border-b border-outline-variant text-right">Nominal</th>
                            <th class="p-4 border-b border-outline-variant text-right hidden xl:table-cell">Berat Beras</th>
                            <th class="p-4 border-b border-outline-variant">Tanggal</th>
                            <th class="p-4 border-b border-outline-variant text-center">Status Transfer</th>
                            <th class="p-4 border-b border-outline-variant text-center">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/60 text-on-surface">
                        @forelse($zakats as $zakat)
                            <tr class="hover:bg-surface-container-low/60 transition-colors">
                                <td class="p-4 font-mono text-xs text-primary font-bold hidden lg:table-cell">
                                    #{{ $zakat->id }}
                                </td>
                                <td class="p-4">
                                    <p class="font-semibold text-on-surface">{{ $zakat->nama_jiwa_keluarga }}</p>
                                    @if($zakat->alamat)
                                        <p class="text-xs text-on-surface-variant mt-0.5">{{ Str::limit($zakat->alamat, 40) }}</p>
                                    @endif
                                </td>
                                <td class="p-4 text-center whitespace-nowrap">
                                    @if($zakat->jenis === 'fitrah' || $zakat->jenis === 'zakat_fitrah')
                                        <span class="px-2.5 py-1 text-xs rounded-full bg-success-container text-success font-bold uppercase border border-success/20">Fitrah</span>
                                    @elseif($zakat->jenis === 'maal' || $zakat->jenis === 'zakat_mal')
                                        <span class="px-2.5 py-1 text-xs rounded-full bg-tertiary-container text-on-tertiary-container font-bold uppercase border border-tertiary/20">Maal</span>
                                    @elseif($zakat->jenis === 'infak')
                                        <span class="px-2.5 py-1 text-xs rounded-full bg-primary-container text-on-primary-container font-bold uppercase border border-primary/20">Infak</span>
                                    @endif
                                </td>
                                <td class="p-4 text-right whitespace-nowrap">
                                    @if($zakat->nominal)
                                        <span class="font-bold text-success">Rp {{ number_format($zakat->nominal, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-on-surface-variant text-xs">-</span>
                                    @endif
                                </td>
                                <td class="p-4 text-right whitespace-nowrap hidden xl:table-cell">
                                    @if($zakat->berat_beras_kg)
                                        <span class="font-mono font-bold text-on-surface">{{ $zakat->berat_beras_kg }} kg</span>
                                        @if($zakat->nilai_beras)
                                            <p class="text-xs text-on-secondary-container font-semibold mt-0.5">
                                                setara Rp {{ number_format($zakat->nilai_beras, 0, ',', '.') }}
                                                @if($zakat->harga_beras_per_kg)
                                                    <span class="font-normal text-on-surface-variant">(Rp {{ number_format($zakat->harga_beras_per_kg, 0, ',', '.') }}/kg)</span>
                                                @endif
                                            </p>
                                        @endif
                                    @else
                                        <span class="text-on-surface-variant text-xs">-</span>
                                    @endif
                                </td>
                                <td class="p-4 whitespace-nowrap">
                                    <p class="text-sm">{{ \Carbon\Carbon::parse($zakat->tanggal)->format('d M Y') }}</p>
                                </td>
                                <td class="p-4 text-center whitespace-nowrap">
                                    @if($zakat->transaksiTransfer)
                                        @if($zakat->transaksiTransfer->status_verifikasi === 'terverifikasi')
                                            <x-m3.lencana nada="berhasil">Terverifikasi</x-m3.lencana>
                                        @elseif($zakat->transaksiTransfer->status_verifikasi === 'ditolak')
                                            <x-m3.lencana nada="galat">Ditolak</x-m3.lencana>
                                        @else
                                            <x-m3.lencana nada="menunggu">Menunggu</x-m3.lencana>
                                        @endif
                                    @else
                                        <x-m3.lencana nada="netral">Tanpa transfer</x-m3.lencana>
                                    @endif
                                </td>
                                <td class="p-4 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-2">
                                        <button type="button" @click="openDetail({{ \Illuminate\Support\Js::from($buildDetailPayload($zakat)) }})"
                                            class="min-h-[38px] px-3.5 py-1.5 bg-secondary-container text-on-secondary-container hover:bg-secondary-container/80 text-xs font-semibold rounded-xl inline-flex items-center gap-1.5 transition-colors shadow-xs">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">visibility</span>
                                            Rincian
                                        </button>

                                        @if($zakat->transaksiTransfer && $zakat->transaksiTransfer->status_verifikasi === 'terverifikasi')
                                            <a href="{{ route('zakat.kuitansi', $zakat->transaksiTransfer->id) }}" target="_blank"
                                                class="min-h-[38px] px-3.5 py-1.5 border border-outline-variant text-primary hover:bg-surface-container text-xs font-semibold rounded-xl inline-flex items-center gap-1.5 transition-colors">
                                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">description</span>
                                                Kuitansi
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-4">
                                    <x-m3.keadaan-kosong ikon="search_off" judul="Belum ada data yang cocok" penjelasan="Coba ubah atau bersihkan penyaring di atas untuk melihat data lain.">
                                        <x-m3.tombol jenis="kedua" href="{{ route('admin.zakat.data') }}">Tampilkan semua data</x-m3.tombol>
                                    </x-m3.keadaan-kosong>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $zakats->links() }}
        </x-m3.kartu>
    </div>

    {{-- ============================ DIALOG RINCIAN (Alpine.js overlay) ============================ --}}
    <div
        x-show="showDetailModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
        x-transition.opacity
        @click.self="closeDetail()"
        @keydown.tab="trapFocus($event, $refs.detailModalPanel)"
        role="dialog"
        aria-modal="true"
        aria-labelledby="detailModalTitle"
    >
        <div
            x-ref="detailModalPanel"
            x-show="showDetailModal"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="bg-surface-container-lowest rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto"
            @click.stop
        >
            <div class="px-6 py-4 border-b border-outline-variant/60 flex items-center justify-between sticky top-0 bg-surface-container-lowest">
                <h2 id="detailModalTitle" class="font-serif font-semibold text-xl text-on-surface">Rincian Zakat</h2>
                <button type="button" class="w-9 h-9 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container transition-colors" @click="closeDetail()" aria-label="Tutup">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <div class="p-6" x-show="detailData">
                <div class="grid grid-cols-2 gap-3.5 bg-surface-container-low p-4 rounded-2xl border border-outline-variant/60 text-xs">
                    <div>
                        <span class="text-on-surface-variant font-semibold block mb-0.5">Nomor Data</span>
                        <p class="font-mono font-bold text-primary text-sm" x-text="'#' + (detailData?.id ?? '-')"></p>
                    </div>
                    <div>
                        <span class="text-on-surface-variant font-semibold block mb-0.5">Jenis Transaksi</span>
                        <p class="font-bold uppercase text-on-surface" x-text="detailData?.jenis ?? 'INFAK'"></p>
                    </div>
                    <div class="col-span-2 border-t border-outline-variant/60 pt-2">
                        <span class="text-on-surface-variant font-semibold block mb-0.5">Nama Muzakki / Munfiq</span>
                        <p class="font-bold text-on-surface text-sm" x-text="detailData?.nama"></p>
                    </div>
                    <div class="col-span-2">
                        <span class="text-on-surface-variant font-semibold block mb-0.5">Alamat</span>
                        <p class="text-on-surface font-medium" x-text="detailData?.alamat"></p>
                    </div>
                    <div class="border-t border-outline-variant/60 pt-2">
                        <span class="text-on-surface-variant font-semibold block mb-0.5">Nominal Uang</span>
                        <p class="font-bold text-success text-sm" x-text="detailData?.nominal ? 'Rp ' + Number(detailData.nominal).toLocaleString('id-ID') : '-'"></p>
                    </div>
                    <div class="border-t border-outline-variant/60 pt-2 text-right">
                        <span class="text-on-surface-variant font-semibold block mb-0.5">Berat Beras</span>
                        <p class="font-mono font-bold text-on-surface text-sm" x-text="detailData?.beratBerasKg ? detailData.beratBerasKg + ' kg' : '-'"></p>
                    </div>
                    <div class="border-t border-outline-variant/60 pt-2">
                        <span class="text-on-surface-variant font-semibold block mb-0.5">Tanggal Transaksi</span>
                        <p class="font-medium text-on-surface" x-text="detailData?.tanggal"></p>
                    </div>
                    <div class="border-t border-outline-variant/60 pt-2">
                        <span class="text-on-surface-variant font-semibold block mb-0.5">Status Pembayaran</span>
                        <div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase border"
                                :class="{
                                    'bg-success-container text-success border-success/20': detailData?.statusKey === 'terverifikasi',
                                    'bg-error-container text-error border-error/20': detailData?.statusKey === 'ditolak',
                                    'bg-secondary-container text-on-secondary-container border-outline-variant/40': detailData?.statusKey === 'menunggu',
                                    'bg-surface-container-high text-on-surface-variant border-outline-variant/40': !detailData?.statusKey,
                                }"
                                x-text="detailData?.statusKey === 'terverifikasi' ? 'Terverifikasi' : (detailData?.statusKey === 'ditolak' ? 'Ditolak' : (detailData?.statusKey === 'menunggu' ? 'Menunggu' : 'Tanpa transfer'))"
                            ></span>
                        </div>
                    </div>
                    <template x-if="detailData?.transfer">
                        <div class="col-span-2 border-t border-outline-variant/60 pt-3 mt-1 space-y-2">
                            <p class="font-bold text-xs text-on-surface uppercase tracking-wider">Informasi Transfer Bank</p>
                            <div class="grid grid-cols-2 gap-2 bg-surface-container-low p-3 rounded-xl text-xs">
                                <div>
                                    <span class="text-on-surface-variant font-semibold block">Nomor Referensi</span>
                                    <p class="font-mono font-bold text-primary" x-text="detailData.transfer.nomorReferensi || '-'"></p>
                                </div>
                                <div>
                                    <span class="text-on-surface-variant font-semibold block">Rekening Tujuan</span>
                                    <p class="font-medium text-on-surface" x-text="detailData.transfer.rekeningTujuan || '-'"></p>
                                </div>
                                <template x-if="detailData.transfer.buktiTransferUrl">
                                    <div class="col-span-2 pt-1">
                                        <span class="text-on-surface-variant font-semibold block mb-1">Bukti Transfer</span>
                                        <a :href="detailData.transfer.buktiTransferUrl" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-2 min-h-[40px] bg-primary text-on-primary rounded-xl text-xs font-bold shadow-xs">
                                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">visibility</span>
                                            Lihat bukti transfer
                                        </a>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="px-6 pb-6 flex flex-row justify-end gap-2">
                <x-m3.tombol jenis="teks" type="button" @click="closeDetail()">Tutup</x-m3.tombol>
            </div>
        </div>
    </div>

    {{-- ============================ DIALOG CATAT TATAP MUKA (Alpine.js overlay) ============================ --}}
    <div
        x-show="showCatatModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
        x-transition.opacity
        @click.self="showCatatModal = false"
        @keydown.tab="trapFocus($event, $refs.catatModalPanel)"
        role="dialog"
        aria-modal="true"
        aria-labelledby="catatModalTitle"
    >
        <div
            x-ref="catatModalPanel"
            x-show="showCatatModal"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            class="bg-surface-container-lowest rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto"
            @click.stop
        >
            <div class="px-6 py-4 border-b border-outline-variant/60 flex items-center justify-between sticky top-0 bg-surface-container-lowest">
                <h2 id="catatModalTitle" class="font-serif font-semibold text-xl text-on-surface">Catat Zakat / Infak Tatap Muka</h2>
                <button type="button" class="w-9 h-9 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container transition-colors" @click="showCatatModal = false" aria-label="Tutup">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>

            <form action="{{ route('admin.zakat.store-direct') }}" method="POST" class="space-y-4 text-sm p-6">
                @csrf
                <div>
                    <label for="directJenis" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">Jenis Penerimaan</label>
                    <div class="relative">
                        <select id="directJenis" name="jenis" required class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm appearance-none pr-10 cursor-pointer">
                            <option value="fitrah">Zakat Fitrah</option>
                            <option value="maal">Zakat Maal</option>
                            <option value="infak">Infak</option>
                        </select>
                        <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Nama Muzakki / Munfiq <span class="text-error">*</span></label>
                    <input type="text" name="nama_jiwa_keluarga" x-ref="catatNamaInput" required placeholder="Nama lengkap jemaah"
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Alamat</label>
                    <input type="text" name="alamat" placeholder="Alamat jemaah (opsional)"
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Uang Tunai (Rp)</label>
                        <input type="number" name="nominal" min="0" placeholder="0"
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Beras (kg)</label>
                        <input type="number" name="berat_beras_kg" step="0.01" min="0" placeholder="0"
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Tanggal Pembayaran <span class="text-error">*</span></label>
                    <input type="date" name="tanggal" value="{{ date('Y-m-d') }}" required
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                </div>

                <div class="pt-3 border-t border-outline-variant flex flex-row justify-end gap-2">
                    <x-m3.tombol jenis="teks" type="button" @click="showCatatModal = false">Batal</x-m3.tombol>
                    <x-m3.tombol jenis="utama" type="submit">Simpan Pembayaran</x-m3.tombol>
                </div>
            </form>
        </div>
    </div>
    </div>

    {{-- ============================ SKRIP ============================ --}}
    <script>
        // Konversi DD/MM/YYYY ke YYYY-MM-DD
        function convertToISO(ddmmyyyy) {
            if (!ddmmyyyy || ddmmyyyy.length !== 10) return '';
            const parts = ddmmyyyy.split('/');
            if (parts.length !== 3) return '';

            const day = parts[0].padStart(2, '0');
            const month = parts[1].padStart(2, '0');
            const year = parts[2];

            if (day < 1 || day > 31 || month < 1 || month > 12 || year < 1900 || year > 2100) {
                return '';
            }

            return year + '-' + month + '-' + day;
        }

        // Konversi YYYY-MM-DD ke DD/MM/YYYY
        function convertToDDMMYYYY(isoDate) {
            if (!isoDate) return '';
            const parts = isoDate.split('-');
            if (parts.length !== 3) return '';

            const year = parts[0];
            const month = parts[1];
            const day = parts[2];

            return day + '/' + month + '/' + year;
        }

        // Penampil tanggal: kolom isian tampil + penunjuk tanggal bawaan peranti
        function setupDatePicker(displayInputId, nativeInputId, hiddenInputId, calendarBtnId) {
            const displayInput = document.getElementById(displayInputId);
            const nativeInput = document.getElementById(nativeInputId);
            const hiddenInput = document.getElementById(hiddenInputId);
            const calendarBtn = document.getElementById(calendarBtnId);

            if (!displayInput || !nativeInput) return;

            function openDatePicker() {
                if (nativeInput.showPicker) {
                    nativeInput.showPicker();
                } else {
                    nativeInput.click();
                }
            }

            displayInput.addEventListener('click', openDatePicker);
            if (calendarBtn) { calendarBtn.addEventListener('click', openDatePicker); }

            nativeInput.addEventListener('change', function() {
                if (this.value) {
                    const ddmmyyyy = convertToDDMMYYYY(this.value);
                    displayInput.value = ddmmyyyy;
                    hiddenInput.value = this.value;
                } else {
                    displayInput.value = '';
                    hiddenInput.value = '';
                }
            });

            if (displayInput.value) {
                const isoDate = convertToISO(displayInput.value);
                if (isoDate) {
                    nativeInput.value = isoDate;
                    hiddenInput.value = isoDate;
                }
            }
        }

        window.addEventListener('DOMContentLoaded', function() {
            setupDatePicker('tanggalDari', 'nativeDateDari', 'tanggalDariHidden', 'calendarBtnDari');
            setupDatePicker('tanggalSampai', 'nativeDateSampai', 'tanggalSampaiHidden', 'calendarBtnSampai');
        });

        // Bersihkan penyaring
        function resetFilters() {
            document.getElementById('tanggalDari').value = '';
            document.getElementById('nativeDateDari').value = '';
            document.getElementById('tanggalDariHidden').value = '';

            document.getElementById('tanggalSampai').value = '';
            document.getElementById('nativeDateSampai').value = '';
            document.getElementById('tanggalSampaiHidden').value = '';

            document.querySelector('select[name="jenis"]').value = '';
            document.querySelector('select[name="status"]').value = '';
        }
    </script>
@endsection
