@extends('layouts.panel')

@section('title', 'Pendataan Mustahik Kurban - DKM Hub')
@section('page-title', 'Pendataan Mustahik')
@section('page-subtitle', 'Data Warga Penerima Kurban')

@section('content')
<div x-data="mustahikPageModals()" @keydown.escape.window="closeEdit(); closeDelete(); closeQr()">
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-primary mb-1">Data Penerima Kurban</h1>
            <p class="text-on-surface-variant text-sm">Pendataan warga yang berhak menerima daging kurban dan zakat</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <x-m3.lencana nada="netral">
                Total: {{ count($daftarMustahik ?? []) }} Penerima Terdaftar
            </x-m3.lencana>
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

    @if ($errors->any())
        <x-m3.keadaan-galat judul="Isian perlu diperbaiki" penjelasan="Periksa kembali isian berikut, lalu simpan ulang." ikon="error">
            <ul class="list-disc list-inside text-sm space-y-1 text-left">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-m3.keadaan-galat>
    @endif

    <!-- Metric KPI Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-m3.kartu class="p-5">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Total Penerima</span>
                <div class="w-10 h-10 rounded-xl bg-primary-container/40 text-primary flex items-center justify-center shrink-0 border border-primary/20">
                    <span class="material-symbols-outlined text-[20px]">groups</span>
                </div>
            </div>
            <p class="text-3xl font-bold text-primary">{{ count($daftarMustahik ?? []) }}</p>
            <p class="mt-2 text-xs text-on-surface-variant">Jumlah penerima yang terdaftar</p>
        </x-m3.kartu>

        <x-m3.kartu class="p-5">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Sudah Terima Surat</span>
                <div class="w-10 h-10 rounded-xl bg-success-container/40 text-success flex items-center justify-center shrink-0 border border-success/20">
                    <span class="material-symbols-outlined text-[20px]">check_circle</span>
                </div>
            </div>
            <p class="text-3xl font-bold text-success">{{ collect($daftarMustahik)->where('status_penerimaan_kupon', 'sudah_terima')->count() }}</p>
            <p class="mt-2 text-xs text-on-surface-variant">Surat sudah diserahkan ke warga</p>
        </x-m3.kartu>

        <x-m3.kartu class="p-5">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Belum Terima Surat</span>
                <div class="w-10 h-10 rounded-xl bg-warning-container/50 text-warning flex items-center justify-center shrink-0 border border-warning/20">
                    <span class="material-symbols-outlined text-[20px]">pending_actions</span>
                </div>
            </div>
            <p class="text-3xl font-bold text-warning">{{ collect($daftarMustahik)->where('status_penerimaan_kupon', '!=', 'sudah_terima')->count() }}</p>
            <p class="mt-2 text-xs text-on-surface-variant">Masih perlu penyerahan surat</p>
        </x-m3.kartu>
    </div>

    <!-- Form Pendaftaran Baru Card -->
    <x-m3.kartu judul="Form Pendaftaran Baru">
        <p class="text-xs text-on-surface-variant mb-5">Tambah data warga yang berhak menerima bantuan / kurban.</p>

        <form action="{{ request()->is('admin*') ? route('admin.mustahik.store') : route('mustahik.store') }}" method="POST" class="space-y-5">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Nama Lengkap Penerima <span class="text-error">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Contoh: Bp. Ahmad Fauzi"
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Kategori Mustahik <span class="text-error">*</span></label>
                    <div class="relative">
                        <select name="kategori_mustahik_id" required
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm appearance-none pr-10 cursor-pointer">
                            @forelse($kategoriAktif ?? [] as $kategori)
                                <option value="{{ $kategori->id }}" @selected(old('kategori_mustahik_id') == $kategori->id)>{{ $kategori->nama }}</option>
                            @empty
                                <option value="">Belum ada kategori aktif, tambah di menu Kategori Mustahik</option>
                            @endforelse
                        </select>
                        <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                    </div>
                    <p class="mt-1.5 text-xs text-on-surface-variant">Kategori diambil dari pengaturan kategori aktif</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Tanggungan (Jumlah Jiwa) <span class="text-error">*</span></label>
                    <input type="number" name="tanggungan" value="1" min="1" max="50" required placeholder="1"
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">No. Telepon / WA (Opsional)</label>
                    <input type="text" name="kontak" value="{{ old('kontak') }}" placeholder="08123456789"
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Alamat Lengkap / Identitas <span class="text-error">*</span></label>
                <textarea name="alamat" rows="2" required placeholder="Contoh: RT 02 / RW 05 Desa Sukamaju"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">{{ old('alamat') }}</textarea>
            </div>

            <div class="pt-2 flex justify-end">
                <x-m3.tombol jenis="utama" type="submit" ikon="person_add">Tambah Data Penerima</x-m3.tombol>
            </div>
        </form>
    </x-m3.kartu>

    <!-- Table Card -->
    <x-m3.kartu class="p-0 overflow-hidden">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 px-6 py-4 border-b border-outline-variant/60 bg-surface-container-low">
            <h3 class="text-base font-bold text-primary flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">format_list_bulleted</span>
                Daftar Penerima Terdaftar
            </h3>
            <span class="text-xs font-semibold bg-surface px-3 py-1.5 rounded-full border border-outline-variant/60 text-on-surface-variant">
                Total: {{ count($daftarMustahik ?? []) }} Penerima
            </span>
        </div>

        <!-- Mobile View (Cards) -->
        <div class="block md:hidden p-4 space-y-3 bg-surface-container-lowest">
            @forelse($daftarMustahik as $mst)
                @php
                    $kuponKurban = $mst->getOrCreateKupon();
                    $statusKuponStr = $kuponKurban ? $kuponKurban->checkAndUpdateStatus() : 'aktif';

                    if ($statusKuponStr === 'digunakan' || $mst->status_penerimaan_kupon === 'sudah_terima') {
                        $statusLabel = 'Sudah Ditukarkan';
                        $statusBadgeNada = 'berhasil';
                        $modalStatus = 'digunakan';
                    } elseif ($statusKuponStr === 'hangus') {
                        $statusLabel = 'Hangus / Expired';
                        $statusBadgeNada = 'galat';
                        $modalStatus = 'hangus';
                    } else {
                        $statusLabel = 'Aktif (Belum Diambil)';
                        $statusBadgeNada = 'menunggu';
                        $modalStatus = 'aktif';
                    }
                @endphp
                <div class="p-4 border border-outline-variant/60 rounded-2xl bg-surface space-y-3 shadow-xs">
                    <div class="flex justify-between items-start gap-2">
                        <div>
                            <p class="font-bold text-on-surface text-sm">{{ $mst->nama }}</p>
                            <span class="font-mono text-xs font-semibold text-primary mt-0.5 inline-block">
                                {{ $kuponKurban->code }}
                            </span>
                        </div>
                        <x-m3.lencana nada="{{ $statusBadgeNada }}">{{ $statusLabel }}</x-m3.lencana>
                    </div>
                    
                    <div class="text-xs text-on-surface-variant grid grid-cols-2 gap-2 bg-surface-container-low p-3 rounded-xl">
                        <div>
                            <span class="block uppercase tracking-wider mb-0.5 text-on-surface-variant">Kategori</span>
                            <span class="font-bold text-primary uppercase">{{ $mst->kategoriMustahik->nama ?? ($mst->kategori ? ucfirst($mst->kategori) : '-') }}</span>
                        </div>
                        <div>
                            <span class="block uppercase tracking-wider mb-0.5 text-on-surface-variant">Tanggungan</span>
                            <span class="font-semibold text-on-surface">{{ $mst->tanggungan ?? 1 }} Jiwa</span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-outline-variant/60 flex flex-wrap items-center justify-end gap-1.5">
                        <button type="button" aria-label="QR Surat"
                            class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                            @click="openQr({
                                nama: {{ \Illuminate\Support\Js::from($mst->nama) }},
                                kodeMustahik: {{ \Illuminate\Support\Js::from($mst->kode_kupon) }},
                                kuponCode: {{ \Illuminate\Support\Js::from($kuponKurban->code) }},
                                statusKupon: {{ \Illuminate\Support\Js::from($modalStatus) }},
                                kategori: {{ \Illuminate\Support\Js::from($mst->kategoriMustahik->nama ?? $mst->kategori ?? '-') }},
                                alamat: {{ \Illuminate\Support\Js::from($mst->alamat) }},
                                cetakUrl: {{ \Illuminate\Support\Js::from(request()->is('admin*') ? route('admin.mustahik.cetak-kupon', $mst->id) : route('mustahik.cetak-kupon', $mst->id)) }}
                            })">
                            <span class="material-symbols-outlined text-[18px]">qr_code_2</span>
                        </button>
                        
                        <a href="{{ request()->is('admin*') ? route('admin.mustahik.cetak-kupon', $mst->id) : route('mustahik.cetak-kupon', $mst->id) }}" target="_blank"
                            class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                            aria-label="Cetak Surat Pengambilan">
                            <span class="material-symbols-outlined text-[18px]">print</span>
                        </a>

                        <button type="button" aria-label="Edit Data"
                            class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                            @click="openEdit({
                                id: {{ $mst->id }},
                                nama: {{ \Illuminate\Support\Js::from($mst->nama) }},
                                kategori_mustahik_id: {{ \Illuminate\Support\Js::from($mst->kategori_mustahik_id) }},
                                tanggungan: {{ (int) ($mst->tanggungan ?? 1) }},
                                kontak: {{ \Illuminate\Support\Js::from($mst->kontak ?? '') }},
                                alamat: {{ \Illuminate\Support\Js::from($mst->alamat) }},
                                status_penerimaan_kupon: {{ \Illuminate\Support\Js::from($mst->status_penerimaan_kupon ?? 'belum_terima') }},
                                actionUrl: {{ \Illuminate\Support\Js::from(request()->is('admin*') ? route('admin.mustahik.update', $mst->id) : route('mustahik.update', $mst->id)) }}
                            })">
                            <span class="material-symbols-outlined text-[18px]">edit</span>
                        </button>

                        <button type="button" aria-label="Hapus Data"
                            class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-error hover:bg-error-container/40 transition-colors"
                            @click="openDelete({
                                nama: {{ \Illuminate\Support\Js::from($mst->nama) }},
                                actionUrl: {{ \Illuminate\Support\Js::from(request()->is('admin*') ? route('admin.mustahik.destroy', $mst->id) : route('mustahik.destroy', $mst->id)) }}
                            })">
                            <span class="material-symbols-outlined text-[18px] text-error">delete</span>
                        </button>
                    </div>
                </div>
            @empty
                <x-m3.keadaan-kosong judul="Belum ada data penerima terdaftar" penjelasan="Gunakan form di atas untuk menambah data penerima" ikon="inbox">
                    <x-m3.tombol jenis="kedua" type="button" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })">
                        <span class="material-symbols-outlined">person_add</span>
                        Tambah Penerima
                    </x-m3.tombol>
                </x-m3.keadaan-kosong>
            @endforelse
        </div>

        <!-- Desktop View (Table) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant font-semibold border-b border-outline-variant">
                        <th class="p-4">ID Mustahik</th>
                        <th class="p-4">Kode Pengambilan</th>
                        <th class="p-4">Nama Warga</th>
                        <th class="p-4 text-center">Jiwa</th>
                        <th class="p-4">Kategori</th>
                        <th class="p-4 hidden xl:table-cell">Alamat</th>
                        <th class="p-4 text-center">Status Pengambilan</th>
                        <th class="p-4 text-center whitespace-nowrap">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/60 text-on-surface">
                    @forelse($daftarMustahik as $mst)
                    @php
                        $kuponKurban = $mst->getOrCreateKupon();
                        $statusKuponStr = $kuponKurban ? $kuponKurban->checkAndUpdateStatus() : 'aktif';

                        if ($statusKuponStr === 'digunakan' || $mst->status_penerimaan_kupon === 'sudah_terima') {
                            $statusLabel = 'Sudah Ditukarkan';
                            $statusBadgeNada = 'berhasil';
                            $modalStatus = 'digunakan';
                        } elseif ($statusKuponStr === 'hangus') {
                            $statusLabel = 'Hangus / Expired';
                            $statusBadgeNada = 'galat';
                            $modalStatus = 'hangus';
                        } else {
                            $statusLabel = 'Aktif (Belum Diambil)';
                            $statusBadgeNada = 'menunggu';
                            $modalStatus = 'aktif';
                        }
                    @endphp
                    <tr class="hover:bg-surface-container-low/60 transition-colors">
                        <td class="p-4 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-bold text-primary bg-primary/10 px-2 py-0.5 rounded-md border border-primary/20">#KBN-{{ str_pad($mst->id, 3, '0', STR_PAD_LEFT) }}</span>
                                @if($mst->kode_kupon)
                                    <span class="text-[11px] font-mono text-on-surface-variant bg-surface-container px-2 py-0.5 rounded-md border border-outline-variant/60 inline-flex items-center gap-1" title="Kode Kartu Identitas Mustahik">
                                        <span class="material-symbols-outlined text-[13px] text-on-surface-variant" aria-hidden="true">badge</span>
                                        <span>{{ $mst->kode_kupon }}</span>
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="p-4 whitespace-nowrap">
                            <div class="text-xs font-mono bg-surface-container text-on-surface px-3 py-1 rounded-full border border-outline-variant/60 inline-flex items-center gap-1.5 font-bold shadow-2xs hover:border-primary/40 transition-colors" title="Kode Surat Pengambilan Daging Kurban">
                                <span class="material-symbols-outlined text-[15px] text-primary" aria-hidden="true">qr_code_2</span>
                                <span class="tracking-wide">{{ $kuponKurban->code }}</span>
                            </div>
                        </td>
                        <td class="p-4 font-semibold">{{ $mst->nama }}</td>
                        <td class="p-4 text-center whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 bg-primary text-on-primary px-3 py-1 rounded-full text-xs font-semibold shadow-2xs">
                                <span class="material-symbols-outlined text-[14px] text-white" aria-hidden="true">group</span>
                                <span class="text-white font-medium">{{ $mst->tanggungan ?? 1 }} Jiwa</span>
                            </span>
                        </td>
                        <td class="p-4 whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold uppercase tracking-wider bg-surface-container text-on-surface border border-outline-variant/50">
                                {{ $mst->kategoriMustahik->nama ?? ($mst->kategori ? ucfirst($mst->kategori) : '-') }}
                            </span>
                        </td>
                        <td class="p-4 text-on-surface-variant text-xs max-w-[200px] truncate hidden xl:table-cell" title="{{ $mst->alamat }}">{{ $mst->alamat ?: '-' }}</td>
                        <td class="p-4 whitespace-nowrap text-center">
                            <x-m3.lencana nada="{{ $statusBadgeNada }}">{{ $statusLabel }}</x-m3.lencana>
                        </td>
                        <td class="p-4 text-center whitespace-nowrap">
                            <div class="inline-flex items-center justify-center gap-1">
                                <button type="button" aria-label="QR Surat" title="QR Surat"
                                    class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                                    @click="openQr({
                                        nama: {{ \Illuminate\Support\Js::from($mst->nama) }},
                                        kodeMustahik: {{ \Illuminate\Support\Js::from($mst->kode_kupon) }},
                                        kuponCode: {{ \Illuminate\Support\Js::from($kuponKurban->code) }},
                                        statusKupon: {{ \Illuminate\Support\Js::from($modalStatus) }},
                                        kategori: {{ \Illuminate\Support\Js::from($mst->kategoriMustahik->nama ?? $mst->kategori ?? '-') }},
                                        alamat: {{ \Illuminate\Support\Js::from($mst->alamat) }},
                                        cetakUrl: {{ \Illuminate\Support\Js::from(request()->is('admin*') ? route('admin.mustahik.cetak-kupon', $mst->id) : route('mustahik.cetak-kupon', $mst->id)) }}
                                    })">
                                    <span class="material-symbols-outlined text-[18px]">qr_code_2</span>
                                </button>

                                <a href="{{ request()->is('admin*') ? route('admin.mustahik.cetak-kupon', $mst->id) : route('mustahik.cetak-kupon', $mst->id) }}" target="_blank"
                                    class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                                    aria-label="Cetak Surat Pengambilan" title="Cetak Surat">
                                    <span class="material-symbols-outlined text-[18px]">print</span>
                                </a>

                                <button type="button" aria-label="Edit Data" title="Edit Data"
                                    class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                                    @click="openEdit({
                                        id: {{ $mst->id }},
                                        nama: {{ \Illuminate\Support\Js::from($mst->nama) }},
                                        kategori_mustahik_id: {{ \Illuminate\Support\Js::from($mst->kategori_mustahik_id) }},
                                        tanggungan: {{ (int) ($mst->tanggungan ?? 1) }},
                                        kontak: {{ \Illuminate\Support\Js::from($mst->kontak ?? '') }},
                                        alamat: {{ \Illuminate\Support\Js::from($mst->alamat) }},
                                        status_penerimaan_kupon: {{ \Illuminate\Support\Js::from($mst->status_penerimaan_kupon ?? 'belum_terima') }},
                                        actionUrl: {{ \Illuminate\Support\Js::from(request()->is('admin*') ? route('admin.mustahik.update', $mst->id) : route('mustahik.update', $mst->id)) }}
                                    })">
                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                </button>

                                <button type="button" aria-label="Hapus Data" title="Hapus Data"
                                    class="w-9 h-9 rounded-full inline-flex items-center justify-center text-on-surface-variant hover:text-error hover:bg-error-container/40 transition-colors"
                                    @click="openDelete({
                                        nama: {{ \Illuminate\Support\Js::from($mst->nama) }},
                                        actionUrl: {{ \Illuminate\Support\Js::from(request()->is('admin*') ? route('admin.mustahik.destroy', $mst->id) : route('mustahik.destroy', $mst->id)) }}
                                    })">
                                    <span class="material-symbols-outlined text-[18px] text-error">delete</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="p-8 text-center">
                            <x-m3.keadaan-kosong judul="Belum ada data penerima terdaftar" penjelasan="Gunakan form di atas untuk menambah data penerima" ikon="inbox">
                                <x-m3.tombol jenis="kedua" type="button" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })">
                                    <span class="material-symbols-outlined">person_add</span>
                                    Tambah Penerima
                                </x-m3.tombol>
                            </x-m3.keadaan-kosong>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-m3.kartu>
</div>

<!-- ===== MODAL EDIT MUSTAHIK (Alpine.js overlay, F-UI-12 audit) =====
     Sebelumnya pakai komponen x-m3-dialog (md-dialog / Material Web
     custom element) yang HANYA merender sebagai overlay kalau Material
     Web JS berhasil ter-load (production build). Saat dev-server Vite
     aktif atau custom element gagal registrasi, kontennya tampil INLINE
     di tata letak utama halaman walau 0 data mustahik / tombol belum
     diklik. Diganti markup Alpine.js murni (fixed inset-0 + backdrop)
     yang tidak bergantung pada Web Components sama sekali. -->
<div
    x-show="showEditModal"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
    x-transition.opacity
    @click.self="closeEdit()"
    @keydown.tab="trapFocus($event, $refs.editModalPanel)"
    role="dialog"
    aria-modal="true"
    aria-labelledby="editMustahikModalTitle"
>
    <div
        x-ref="editModalPanel"
        x-show="showEditModal"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        class="bg-surface-container-lowest rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto"
        @click.stop
    >
        <div class="px-6 py-4 border-b border-outline-variant/60 flex items-center justify-between sticky top-0 bg-surface-container-lowest">
            <h2 id="editMustahikModalTitle" class="font-serif font-semibold text-xl text-on-surface">Ubah Data Penerima</h2>
            <button type="button" class="w-9 h-9 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container transition-colors" @click="closeEdit()" aria-label="Tutup">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <form id="editMustahikForm" method="POST" :action="editData.actionUrl" class="space-y-4 p-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Nama -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Nama Lengkap Penerima <span class="text-error">*</span></label>
                    <input type="text" name="nama" x-ref="editNamaInput" x-model="editData.nama" required
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                </div>

                <!-- Kategori (dinamis: FR-MUS-01) -->
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">
                        Kategori Mustahik <span class="text-error">*</span>
                    </label>
                    <div class="relative">
                        <select
                            name="kategori_mustahik_id"
                            x-model="editData.kategori_mustahik_id"
                            required
                            class="w-full min-h-[44px] px-3.5 py-2.5 border border-outline-variant rounded-xl text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary appearance-none pr-10 cursor-pointer"
                        >
                            @foreach($kategoriAktif ?? [] as $kategori)
                                <option value="{{ $kategori->id }}">{{ $kategori->nama }}</option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                    </div>
                </div>

                <!-- Tanggungan (Jumlah Jiwa) -->
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Tanggungan (Jumlah Jiwa) <span class="text-error">*</span></label>
                    <input type="number" name="tanggungan" x-model.number="editData.tanggungan" min="1" max="50" required
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                </div>

                <!-- Status penerimaan kupon -->
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">
                        Status Pengambilan <span class="text-error">*</span>
                    </label>
                    <div class="relative">
                        <select
                            name="status_penerimaan_kupon"
                            x-model="editData.status_penerimaan_kupon"
                            required
                            class="w-full min-h-[44px] px-3.5 py-2.5 border border-outline-variant rounded-xl text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary appearance-none pr-10 cursor-pointer"
                        >
                            <option value="belum_terima">Belum Terima Surat</option>
                            <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                            <option value="sudah_terima">Sudah Terima Surat</option>
                        </select>
                        <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2">expand_more</span>
                    </div>
                </div>

                <!-- Kontak -->
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">No. Telepon / WA (Opsional)</label>
                    <input type="text" name="kontak" x-model="editData.kontak"
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors">
                </div>

                <!-- Alamat -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Alamat Lengkap / Identitas <span class="text-error">*</span></label>
                    <textarea name="alamat" x-model="editData.alamat" rows="2" required
                        class="w-full px-3.5 py-2.5 rounded-xl border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm transition-colors"></textarea>
                </div>
            </div>

            <div class="flex flex-row justify-end gap-2 pt-4 border-t border-outline-variant/60">
                <x-m3.tombol jenis="teks" type="button" @click="closeEdit()">Batal</x-m3.tombol>
                <x-m3.tombol jenis="utama" type="submit">Simpan Perubahan</x-m3.tombol>
            </div>
        </form>
    </div>
</div>

<!-- ===== MODAL PREVIEW QR KUPON (Alpine.js overlay, F-UI-12 audit) =====
     Sebelumnya pakai x-m3-dialog (md-dialog) yang sama rapuhnya dengan
     modal Edit/Hapus: leak ke tata letak utama saat Web Component
     gagal registrasi (dev-server Vite / mixed-content). -->
<div
    x-show="showQrModal"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
    x-transition.opacity
    @click.self="closeQr()"
    @keydown.tab="trapFocus($event, $refs.qrModalPanel)"
    role="dialog"
    aria-modal="true"
    aria-labelledby="qrPreviewModalTitle"
>
    <div
        x-ref="qrModalPanel"
        x-show="showQrModal"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        class="bg-surface-container-lowest rounded-2xl shadow-2xl w-full max-w-md max-h-[90vh] overflow-y-auto"
        @click.stop
    >
        <div class="px-6 py-4 border-b border-outline-variant/60 flex items-center justify-between sticky top-0 bg-surface-container-lowest">
            <h2 id="qrPreviewModalTitle" class="font-serif font-semibold text-xl text-on-surface">Surat Pengambilan</h2>
            <button type="button" class="w-9 h-9 rounded-full flex items-center justify-center text-on-surface-variant hover:bg-surface-container transition-colors" @click="closeQr()" aria-label="Tutup">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <div class="text-center space-y-4 p-6">
            <!-- Badges -->
            <div class="flex items-center justify-center gap-2 flex-wrap">
                <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-primary text-on-primary uppercase" x-text="qrData.kategori"></span>
                <span class="px-2.5 py-1 text-xs font-bold rounded-full uppercase"
                    :class="{
                        'bg-success-container text-success border border-success/20': qrData.statusKupon === 'digunakan',
                        'bg-error-container text-error border border-error/20': qrData.statusKupon === 'hangus',
                        'bg-secondary-container text-on-secondary-container border border-outline-variant/40': qrData.statusKupon !== 'digunakan' && qrData.statusKupon !== 'hangus',
                    }"
                    x-text="qrData.statusKupon === 'digunakan' ? '✓ SUDAH DITUKARKAN' : (qrData.statusKupon === 'hangus' ? '✕ KEDALUWARSA' : '⏱ AKTIF (BELUM DIAMBIL)')"
                ></span>
            </div>

            <!-- Nama Warga -->
            <div>
                <h4 class="text-xl font-bold text-primary" x-text="qrData.nama"></h4>
                <p class="text-xs text-on-surface-variant mt-0.5" x-text="qrData.alamat"></p>
            </div>

            <!-- QR Display -->
            <div class="bg-surface p-4 rounded-2xl border border-outline-variant inline-block shadow-inner mx-auto my-2">
                <div x-ref="qrImgContainer" class="mx-auto flex justify-center w-[180px] h-[180px]"></div>
            </div>

            <!-- Kode Box -->
            <div class="bg-surface-container-low p-3.5 rounded-2xl border border-outline-variant/60 space-y-2 text-left">
                <div class="flex justify-between items-center text-xs">
                    <span class="text-on-surface-variant font-medium">Kode QR Pengambilan (Posko):</span>
                    <span class="font-mono font-bold text-success text-xs" x-text="qrData.kuponCode || '(Belum terdistribusi)'"></span>
                </div>
                <div class="flex justify-between items-center text-xs pt-2 border-t border-outline-variant/40">
                    <span class="text-on-surface-variant font-medium">Kartu Identitas Mustahik:</span>
                    <span class="font-mono font-semibold text-primary text-xs" x-text="qrData.kodeMustahik"></span>
                </div>
            </div>
        </div>

        <div class="px-6 pb-6 flex flex-row justify-end gap-2 border-t border-outline-variant/60 pt-4">
            <x-m3.tombol jenis="teks" type="button" @click="copyQrCodeText()" aria-label="Salin Kode">
                <span class="material-symbols-outlined text-[16px]">content_copy</span>
                <span x-text="qrCopyLabel">Salin Kode</span>
            </x-m3.tombol>
            <x-m3.tombol jenis="kedua" type="button" href="#" x-bind:href="qrData.cetakUrl" target="_blank" aria-label="Cetak Surat Pengambilan">
                <span class="material-symbols-outlined">print</span> Cetak Surat
            </x-m3.tombol>
        </div>
    </div>
</div>

<!-- ===== MODAL HAPUS MUSTAHIK (Alpine.js overlay, F-UI-12 audit) ===== -->
<div
    x-show="showDeleteModal"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
    x-transition.opacity
    @click.self="closeDelete()"
    @keydown.tab="trapFocus($event, $refs.deleteModalPanel)"
    role="dialog"
    aria-modal="true"
    aria-labelledby="hapusWargaModalTitle"
>
    <div
        x-ref="deleteModalPanel"
        x-show="showDeleteModal"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        class="bg-surface-container-lowest rounded-2xl shadow-2xl w-full max-w-md"
        @click.stop
    >
        <div class="px-6 py-4 border-b border-outline-variant/60">
            <h2 id="hapusWargaModalTitle" class="font-serif font-semibold text-xl text-on-surface">Hapus Data Penerima</h2>
        </div>
        <div class="p-6">
            <p class="text-sm text-on-surface-variant">
                Data <span class="font-semibold text-on-surface" x-text="deleteData.nama"></span>
                akan dihapus dari daftar penerima dan tidak bisa dikembalikan.
            </p>
        </div>
        <div class="px-6 pb-6 flex flex-row justify-end gap-2">
            <x-m3.tombol jenis="teks" type="button" x-ref="deleteCancelBtn" @click="closeDelete()">Batal</x-m3.tombol>
            <x-m3.tombol jenis="bahaya" type="button" @click="confirmDelete()">Hapus</x-m3.tombol>
        </div>
    </div>
</div>

<!-- Form hapus tersembunyi, dikirim lewat confirmDelete() -->
<form id="hapusWargaForm" method="POST" :action="deleteData.actionUrl" class="hidden">
    @csrf
    @method('DELETE')
</form>
</div>

<script src="{{ asset('vendor/qrcodejs-1.0.0.min.js') }}"></script>
<script>
    function mustahikPageModals() {
        return {
            showEditModal: false,
            showDeleteModal: false,
            showQrModal: false,
            qrInstance: null,
            qrCopyLabel: 'Salin Kode',
            editData: {
                id: null,
                nama: '',
                kategori_mustahik_id: '',
                tanggungan: 1,
                kontak: '',
                alamat: '',
                status_penerimaan_kupon: 'belum_terima',
                actionUrl: '',
            },
            deleteData: {
                nama: '',
                actionUrl: '',
            },
            qrData: {
                nama: '',
                kodeMustahik: '',
                kuponCode: '',
                statusKupon: '',
                kategori: '',
                alamat: '',
                cetakUrl: '#',
            },

            openEdit(data) {
                this.editData = { ...this.editData, ...data };
                this.editData.kategori_mustahik_id = String(this.editData.kategori_mustahik_id ?? '');
                this.showEditModal = true;
                this.$nextTick(() => this.$refs.editNamaInput?.focus());
            },
            closeEdit() {
                this.showEditModal = false;
            },

            openDelete(data) {
                this.deleteData = { ...this.deleteData, ...data };
                this.showDeleteModal = true;
                this.$nextTick(() => this.$refs.deleteCancelBtn?.focus());
            },
            closeDelete() {
                this.showDeleteModal = false;
            },
            confirmDelete() {
                this.$nextTick(() => document.getElementById('hapusWargaForm').submit());
            },

            openQr(data) {
                this.qrData = { ...this.qrData, ...data };
                this.qrData.cetakUrl = this.qrData.cetakUrl || '#';
                this.showQrModal = true;
                this.qrCopyLabel = 'Salin Kode';
                this.$nextTick(() => this.renderQr());
            },
            closeQr() {
                this.showQrModal = false;
            },
            renderQr() {
                const container = this.$refs.qrImgContainer;
                if (!container || typeof QRCode === 'undefined') return;
                container.innerHTML = '';
                const activeCode = this.qrData.kuponCode || this.qrData.kodeMustahik;
                const warnaToken = (nama, cadangan) => {
                    const v = getComputedStyle(document.documentElement).getPropertyValue(nama).trim();
                    return v || cadangan;
                };
                this.qrInstance = new QRCode(container, {
                    text: activeCode,
                    width: 180,
                    height: 180,
                    colorDark: warnaToken('--color-primary', 'black'),
                    colorLight: warnaToken('--color-surface-container-lowest', 'white'),
                    correctLevel: QRCode.CorrectLevel.H,
                });
            },
            copyQrCodeText() {
                const activeCode = this.qrData.kuponCode || this.qrData.kodeMustahik;
                if (!activeCode) return;
                navigator.clipboard.writeText(activeCode).then(() => {
                    this.qrCopyLabel = 'Tersalin!';
                    setTimeout(() => this.qrCopyLabel = 'Salin Kode', 2000);
                });
            },

            // Focus trap sederhana (tanpa dependency tambahan): kunci Tab
            // agar berputar di dalam panel modal, bukan kabur ke elemen
            // di belakang backdrop.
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
        };
    }
</script>
@endsection
