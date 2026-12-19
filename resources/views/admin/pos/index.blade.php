@extends('layouts.panel')

@section('title', 'Master Data Akun (COA): DKM Hub Admin')
@section('page-title', 'Master Data Akun')
@section('page-subtitle', 'Kelola bagan akun standar (COA) untuk klasifikasi pemasukan dan pengeluaran kas')

@section('content')

@if (session('success'))
<div class="bg-success-container border border-success/30 text-on-success-container px-4 py-3 rounded-xl flex items-center gap-2.5 mb-6 shadow-xs">
    <span class="material-symbols-outlined text-success text-[20px]">check_circle</span>
    <span class="text-sm font-medium">{{ session('success') }}</span>
</div>
@endif

@if (session('error'))
    <x-m3.keadaan-galat judul="Ada yang belum berhasil" penjelasan="{{ session('error') }}" ikon="error" class="mb-6" />
@endif

<div x-data="{
    search: '',
    kategori: 'semua',
    items: @js($akuns->map(fn($a) => ['id' => $a->id, 'kode' => $a->kode, 'nama' => $a->nama, 'kategori' => $a->kategori])),
    get filteredCount() {
        const q = this.search.toLowerCase().trim();
        return this.items.filter(item => {
            const matchKat = (this.kategori === 'semua' || item.kategori.toLowerCase() === this.kategori.toLowerCase());
            const matchSearch = !q || item.kode.toLowerCase().includes(q) || item.nama.toLowerCase().includes(q);
            return matchKat && matchSearch;
        }).length;
    },
    matches(kode, nama, kat) {
        const q = this.search.toLowerCase().trim();
        const matchKat = (this.kategori === 'semua' || kat.toLowerCase() === this.kategori.toLowerCase());
        const matchSearch = !q || kode.toLowerCase().includes(q) || nama.toLowerCase().includes(q);
        return matchKat && matchSearch;
    }
}">

    {{-- Breadcrumbs & Header Title --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="flex items-center gap-1.5 text-xs text-on-surface-variant mb-1">
                <a href="{{ url('admin/dashboard') }}" class="hover:text-primary transition-colors">Dashboard</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a href="{{ route('admin.kas.index') }}" class="hover:text-primary transition-colors">Keuangan Kas</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-on-surface font-medium">Master Akun (COA)</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-on-surface tracking-tight">Master Data Bagan Akun (COA)</h1>
            <p class="text-xs sm:text-sm text-on-surface-variant mt-0.5">
                Total <span class="font-semibold text-on-surface">{{ $akuns->count() }} akun</span> terdaftar
                <span x-show="search || kategori !== 'semua'" x-cloak class="text-primary font-medium">
                    (menampilkan <span x-text="filteredCount"></span> akun tersaring)
                </span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <x-m3.tombol jenis="utama" ukuran="aksi" href="{{ route('admin.kas_akun.create') }}" ikon="add">
                Tambah Akun
            </x-m3.tombol>
        </div>
    </div>

    {{-- Top Toolbar: Search + Category Filter Tabs + Tambah Akun Button --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-4">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1 min-w-0">
            {{-- Live Search Input --}}
            <div class="relative flex-1 max-w-md">
                <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px] pointer-events-none">
                    search
                </span>
                <input type="text"
                       x-model="search"
                       placeholder="Cari kode atau nama akun..."
                       class="w-full min-h-[44px] pl-10 pr-9 py-2 rounded-xl border border-outline-variant hover:border-outline bg-surface text-on-surface placeholder:text-on-surface-variant/60 text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all">
                <button type="button"
                        x-show="search"
                        x-cloak
                        @click="search = ''"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-on-surface p-1 rounded-full cursor-pointer"
                        aria-label="Bersihkan pencarian">
                    <span class="material-symbols-outlined text-[16px]">close</span>
                </button>
            </div>

            {{-- Category Filter Tabs --}}
            <div class="inline-flex p-1 rounded-xl bg-surface-container border border-outline-variant/60 shrink-0 gap-1 overflow-x-auto" role="tablist">
                <button type="button"
                        @click="kategori = 'semua'"
                        :class="kategori === 'semua' ? 'bg-surface text-primary font-bold shadow-xs' : 'text-on-surface-variant hover:text-on-surface font-medium'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 whitespace-nowrap cursor-pointer"
                        role="tab">
                    <span>Semua</span>
                    <span class="text-[11px] px-1.5 py-0.2 rounded-full" :class="kategori === 'semua' ? 'bg-primary/10 text-primary' : 'bg-surface-container-high text-on-surface-variant'">{{ $akuns->count() }}</span>
                </button>
                <button type="button"
                        @click="kategori = 'pemasukan'"
                        :class="kategori === 'pemasukan' ? 'bg-surface text-success font-bold shadow-xs' : 'text-on-surface-variant hover:text-on-surface font-medium'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 whitespace-nowrap cursor-pointer"
                        role="tab">
                    <span class="w-2 h-2 rounded-full bg-success"></span>
                    <span>Pemasukan</span>
                    <span class="text-[11px] px-1.5 py-0.2 rounded-full" :class="kategori === 'pemasukan' ? 'bg-success/15 text-success' : 'bg-surface-container-high text-on-surface-variant'">{{ $akuns->where('kategori', 'pemasukan')->count() }}</span>
                </button>
                <button type="button"
                        @click="kategori = 'pengeluaran'"
                        :class="kategori === 'pengeluaran' ? 'bg-surface text-error font-bold shadow-xs' : 'text-on-surface-variant hover:text-on-surface font-medium'"
                        class="px-3 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5 whitespace-nowrap cursor-pointer"
                        role="tab">
                    <span class="w-2 h-2 rounded-full bg-error"></span>
                    <span>Pengeluaran</span>
                    <span class="text-[11px] px-1.5 py-0.2 rounded-full" :class="kategori === 'pengeluaran' ? 'bg-error/15 text-error' : 'bg-surface-container-high text-on-surface-variant'">{{ $akuns->where('kategori', 'pengeluaran')->count() }}</span>
                </button>
            </div>
        </div>

        {{-- + Tambah Akun Action Button --}}
        <div class="shrink-0">
            <x-m3.tombol jenis="utama" href="{{ route('admin.kas_akun.create') }}" ikon="add" class="w-full sm:w-auto">
                Tambah Akun
            </x-m3.tombol>
        </div>
    </div>

    {{-- Akun Table Container --}}
    <div class="rounded-2xl border border-outline-variant/60 bg-surface-container-lowest overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse hidden md:table">
                <thead>
                    <tr class="bg-surface-container-low/70 border-b border-outline-variant/60">
                        <th scope="col" class="px-5 py-3.5 text-left text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Kode Akun</th>
                        <th scope="col" class="px-5 py-3.5 text-left text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Nama Akun</th>
                        <th scope="col" class="px-5 py-3.5 text-left text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Kategori</th>
                        <th scope="col" class="px-5 py-3.5 text-right text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/40">
                    @forelse($akuns as $akun)
                    <tr x-show="matches('{{ $akun->kode }}', '{{ addslashes($akun->nama) }}', '{{ $akun->kategori }}')"
                        class="hover:bg-surface-container-low/50 transition-colors">
                        <td class="px-5 py-3.5 align-middle">
                            <span class="font-mono text-xs font-bold text-primary bg-surface-container-high px-2.5 py-1 rounded-lg inline-block">
                                {{ $akun->kode }}
                            </span>
                        </td>
                        <td class="px-5 py-3.5 align-middle font-medium text-on-surface">
                            {{ $akun->nama }}
                        </td>
                        <td class="px-5 py-3.5 align-middle">
                            @if(strtolower($akun->kategori) === 'pemasukan')
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tracking-wide bg-success-container text-on-success-container border border-success/20">
                                    <span class="material-symbols-outlined text-[14px]">arrow_downward</span>
                                    Pemasukan
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold tracking-wide bg-error-container text-on-error-container border border-error/20">
                                    <span class="material-symbols-outlined text-[14px]">arrow_upward</span>
                                    Pengeluaran
                                </span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 align-middle text-right">
                            <div class="flex items-center justify-end gap-1">
                                <a href="{{ route('admin.kas_akun.edit', $akun->id) }}"
                                   class="w-9 h-9 rounded-full hover:bg-surface-container-high text-on-surface-variant hover:text-primary flex items-center justify-center transition-colors"
                                   title="Ubah Akun"
                                   aria-label="Ubah Akun {{ $akun->nama }}">
                                    <span class="material-symbols-outlined text-[18px]">edit</span>
                                </a>
                                <button type="button"
                                        onclick="konfirmasiHapus('{{ route('admin.kas_akun.destroy', $akun->id) }}', '{{ addslashes($akun->nama) }} ({{ $akun->kode }})')"
                                        class="w-9 h-9 rounded-full hover:bg-surface-container-high text-on-surface-variant hover:text-error flex items-center justify-center transition-colors cursor-pointer"
                                        title="Hapus Akun"
                                        aria-label="Hapus Akun {{ $akun->nama }}">
                                    <span class="material-symbols-outlined text-[18px]">delete</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-5 py-12">
                            <x-m3.keadaan-kosong judul="Belum Ada Akun Kas" penjelasan="Belum ada data master akun kas yang terdaftar.">
                                <x-m3.tombol jenis="kedua" href="{{ route('admin.kas_akun.create') }}">Tambah Akun</x-m3.tombol>
                            </x-m3.keadaan-kosong>
                        </td>
                    </tr>
                    @endforelse

                    {{-- Empty State when Search/Filter returns zero results --}}
                    @if($akuns->isNotEmpty())
                    <tr x-show="filteredCount === 0" x-cloak>
                        <td colspan="4" class="px-5 py-12 text-center">
                            <x-m3.keadaan-kosong ikon="search_off" judul="Tidak Ada Akun yang Cocok" penjelasan="Tidak ada akun kas yang sesuai dengan kata kunci pencarian atau filter kategori saat ini.">
                                <button type="button" @click="search = ''; kategori = 'semua'" class="mt-2 text-xs font-semibold text-primary underline hover:opacity-80 cursor-pointer">
                                    Bersihkan Pencarian & Filter
                                </button>
                            </x-m3.keadaan-kosong>
                        </td>
                    </tr>
                    @endif
                </tbody>
            </table>

            <!-- Mobile Cards -->
            <div class="md:hidden flex flex-col divide-y divide-outline-variant/40">
                @forelse($akuns as $akun)
                    <div x-show="matches('{{ $akun->kode }}', '{{ addslashes($akun->nama) }}', '{{ $akun->kategori }}')"
                         class="p-4 hover:bg-surface-container-low/50 transition-colors">
                        <div class="flex items-start justify-between gap-3 mb-2.5">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 mb-1.5">
                                    <span class="font-mono text-xs font-bold text-primary bg-surface-container-high px-2.5 py-1 rounded-lg inline-block">
                                        {{ $akun->kode }}
                                    </span>
                                </div>
                                <h3 class="font-bold text-on-surface text-base truncate">{{ $akun->nama }}</h3>
                            </div>
                            <div class="shrink-0">
                                @if(strtolower($akun->kategori) === 'pemasukan')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-success-container text-on-success-container border border-success/20">
                                        Pemasukan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-error-container text-on-error-container border border-error/20">
                                        Pengeluaran
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-1 pt-2.5 border-t border-outline-variant/30">
                            <a href="{{ route('admin.kas_akun.edit', $akun->id) }}"
                               class="w-9 h-9 rounded-full hover:bg-surface-container-high text-on-surface-variant hover:text-primary flex items-center justify-center transition-colors"
                               aria-label="Ubah Akun {{ $akun->nama }}">
                                <span class="material-symbols-outlined text-[18px]">edit</span>
                            </a>
                            <button type="button"
                                    onclick="konfirmasiHapus('{{ route('admin.kas_akun.destroy', $akun->id) }}', '{{ addslashes($akun->nama) }} ({{ $akun->kode }})')"
                                    class="w-9 h-9 rounded-full hover:bg-surface-container-high text-on-surface-variant hover:text-error flex items-center justify-center transition-colors cursor-pointer"
                                    aria-label="Hapus Akun {{ $akun->nama }}">
                                <span class="material-symbols-outlined text-[18px]">delete</span>
                            </button>
                        </div>
                    </div>
                @empty
                    <div class="p-8">
                        <x-m3.keadaan-kosong judul="Belum Ada Akun Kas" penjelasan="Belum ada data master akun kas yang terdaftar.">
                            <x-m3.tombol jenis="kedua" href="{{ route('admin.kas_akun.create') }}">Tambah Akun</x-m3.tombol>
                        </x-m3.keadaan-kosong>
                    </div>
                @endforelse

                @if($akuns->isNotEmpty())
                <div x-show="filteredCount === 0" x-cloak class="p-8">
                    <x-m3.keadaan-kosong ikon="search_off" judul="Tidak Ada Akun yang Cocok" penjelasan="Tidak ada akun kas yang sesuai dengan kata kunci pencarian atau filter kategori saat ini.">
                        <button type="button" @click="search = ''; kategori = 'semua'" class="mt-2 text-xs font-semibold text-primary underline hover:opacity-80 cursor-pointer">
                            Bersihkan Pencarian & Filter
                        </button>
                    </x-m3.keadaan-kosong>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<x-m3.dialog id="modal-hapus" judul="Konfirmasi Hapus Akun">
    <p class="text-sm text-on-surface-variant">Apakah Anda yakin ingin menghapus akun ini? Data yang terkait mungkin akan terpengaruh.</p>
    <x-slot name="aksi">
        <div class="flex flex-row justify-end gap-2 w-full">
            <x-m3.tombol jenis="teks" onclick="document.getElementById('modal-hapus').close()">Batal</x-m3.tombol>
            <x-m3.tombol jenis="bahaya" onclick="document.getElementById('form-hapus').submit()">Hapus</x-m3.tombol>
        </div>
    </x-slot>
</x-m3.dialog>

<form id="form-hapus" action="" method="POST" class="hidden">
    @csrf
    @method('DELETE')
</form>

<script>
    function konfirmasiHapus(url, nama = '') {
        document.getElementById('form-hapus').action = url;
        const modal = document.getElementById('modal-hapus');
        if (modal && typeof modal.show === 'function') {
            modal.show();
        }
    }
</script>

@endsection
