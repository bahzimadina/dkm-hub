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

<!-- Modal Hapus Akun (Alpine.js) -->
<div
    x-data="{ show: false, nama: '', url: '' }"
    @buka-hapus-akun.window="url = $event.detail.url; nama = $event.detail.nama; show = true"
    x-show="show"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @click.self="show = false"
    @keydown.escape.window="show = false"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modalHapusAkunTitle"
>
    <div
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="bg-surface-container-lowest rounded-3xl shadow-2xl border border-outline-variant/60 w-full max-w-md overflow-hidden my-auto"
        @click.stop
    >
        <div class="px-6 py-5 flex items-center gap-3.5 border-b border-outline-variant/60 bg-surface-container-lowest">
            <div class="w-10 h-10 rounded-2xl bg-error-container text-error flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">delete</span>
            </div>
            <div>
                <h3 id="modalHapusAkunTitle" class="font-serif font-bold text-lg text-on-surface">Konfirmasi Hapus Akun</h3>
                <p class="text-xs text-on-surface-variant">Tindakan ini tidak dapat dibatalkan</p>
            </div>
        </div>
        <div class="p-6">
            <p class="text-sm text-on-surface-variant leading-relaxed">
                Apakah Anda yakin ingin menghapus akun <span class="font-bold text-on-surface" x-text="nama"></span>? Data yang terkait mungkin akan terpengaruh.
            </p>
        </div>
        <form :action="url" method="POST" class="px-6 py-4 border-t border-outline-variant/60 bg-surface-container-low flex items-center justify-end gap-2.5">
            @csrf
            @method('DELETE')
            <x-m3.tombol jenis="teks" type="button" @click="show = false">
                Batal
            </x-m3.tombol>
            <x-m3.tombol jenis="bahaya" type="submit" ikon="delete">
                Hapus
            </x-m3.tombol>
        </form>
    </div>
</div>

<script>
    function konfirmasiHapus(url, nama = '') {
        window.dispatchEvent(new CustomEvent('buka-hapus-akun', {
            detail: { url, nama }
        }));
    }
</script>

@endsection
