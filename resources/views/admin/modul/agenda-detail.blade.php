@extends('layouts.panel')

@section('title', 'Detail Agenda: DKM Hub Admin')

@section('content')
<div class="space-y-6" x-data="{ tab: 'keuangan', memuat: false }">

    {{-- Keadaan Memuat (transisi) --}}
    <div x-show="memuat" x-cloak class="mb-4">
        <x-m3.keadaan-memuat baris="3" />
    </div>

    {{-- Notifikasi / Galat --}}
    @if(session('success'))
        <x-m3.kartu class="bg-success-container border-success text-success mb-4 flex items-center gap-3 p-4">
            <span class="material-symbols-outlined text-[20px]">check_circle</span>
            <span class="text-sm font-semibold">{{ session('success') }}</span>
        </x-m3.kartu>
    @endif

    @if(isset($errors) && $errors->any())
        <x-m3.keadaan-galat judul="Isian belum sesuai" penjelasan="{{ $errors->first() }}" ikon="error" class="mb-4">
            <x-m3.tombol jenis="kedua" onclick="window.location.reload()">Muat Ulang</x-m3.tombol>
        </x-m3.keadaan-galat>
    @endif

    {{-- Kepala halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <nav class="mb-1 flex items-center gap-2 text-xs text-on-surface-variant">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-primary transition-colors">Beranda</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <a href="{{ url('/admin/modul/agenda') }}" class="hover:text-primary transition-colors">Agenda</a>
                <span class="material-symbols-outlined text-[14px]">chevron_right</span>
                <span class="text-on-surface font-medium">Detail</span>
            </nav>
            <h1 class="text-2xl font-bold text-on-surface">{{ $event->nama }}</h1>
            <p class="mt-1 text-sm text-on-surface-variant">
                {{ $event->jenis ?: 'Kegiatan' }} &bull;
                {{ $event->tanggal_mulai ? $event->tanggal_mulai->translatedFormat('d F Y H:i') : 'tanggal belum diisi' }}
                @if($event->lokasi) &bull; {{ $event->lokasi }} @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            @if($event->tampil_di_publik)
                @php $__slug = $event->slug ?? \Illuminate\Support\Str::slug($event->nama ?? '') ?: ('event-' . $event->id); @endphp
                <x-m3.tombol jenis="secondary" ukuran="aksi" href="{{ route('public.events.show', ['slug' => $__slug]) }}" target="_blank" ikon="visibility">
                    Lihat halaman publik
                </x-m3.tombol>
            @endif
            <x-m3.tombol jenis="utama" ukuran="aksi" href="{{ route('events.edit', $event) }}" ikon="edit">
                Edit agenda
            </x-m3.tombol>
        </div>
    </div>

    {{-- Pemilih tampilan: Keuangan / Dokumentasi --}}
    <div class="flex gap-2 border-b border-outline-variant">
        <button type="button" @click="tab = 'keuangan'"
                :class="tab === 'keuangan' ? 'border-primary text-primary font-bold' : 'border-transparent text-on-surface-variant hover:text-on-surface font-semibold'"
                class="border-b-2 px-5 py-3 text-sm transition-colors flex items-center gap-2">
            <span class="material-symbols-outlined text-[18px]">payments</span>
            Laporan Keuangan
        </button>
        <button type="button" @click="tab = 'dokumentasi'"
                :class="tab === 'dokumentasi' ? 'border-primary text-primary font-bold' : 'border-transparent text-on-surface-variant hover:text-on-surface font-semibold'"
                class="border-b-2 px-5 py-3 text-sm transition-colors flex items-center gap-2">
            <span class="material-symbols-outlined text-[18px]">photo_library</span>
            Dokumentasi
            <span class="ml-1 rounded-full bg-surface-container-high px-2 py-0.5 text-xs font-bold text-on-surface">{{ count($event->galeri ?? []) + ($event->gambar_url ? 1 : 0) }}</span>
        </button>
    </div>

    {{-- ======================== KEUANGAN ======================== --}}
    <div x-show="tab === 'keuangan'" x-cloak class="space-y-6">
        {{-- Kartu Ringkasan Keuangan MD3 --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-outline-variant bg-surface-container-low p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Transaksi</p>
                    <span class="material-symbols-outlined text-primary text-[20px]">receipt_long</span>
                </div>
                <p class="mt-2 text-2xl font-bold text-on-surface">{{ number_format($ringkas['jumlah'] ?? $ringkas['total_transaksi'] ?? 0, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-on-surface-variant">Arus kas tercatat</p>
            </div>

            <div class="rounded-2xl border border-success/20 bg-success-container p-5 text-on-success-container shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-success">Pemasukan</p>
                    <span class="material-symbols-outlined text-success text-[20px]">trending_up</span>
                </div>
                <p class="mt-2 text-2xl font-bold text-success">Rp {{ number_format($ringkas['pemasukan'] ?? $ringkas['total_masuk'] ?? 0, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-on-success-container/70">Penerimaan & donasi</p>
            </div>

            <div class="rounded-2xl border border-error/20 bg-error-container p-5 text-on-error-container shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-error">Pengeluaran</p>
                    <span class="material-symbols-outlined text-error text-[20px]">trending_down</span>
                </div>
                <p class="mt-2 text-2xl font-bold text-error">Rp {{ number_format($ringkas['pengeluaran'] ?? $ringkas['total_keluar'] ?? 0, 0, ',', '.') }}</p>
                <p class="mt-1 text-xs text-on-error-container/70">Biaya pelaksanaan</p>
            </div>

            <div class="rounded-2xl border border-primary/20 bg-primary p-5 text-on-primary shadow-xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-on-primary/80">Saldo Agenda</p>
                    <span class="material-symbols-outlined text-on-primary text-[20px]">account_balance_wallet</span>
                </div>
                <p class="mt-2 text-2xl font-bold text-on-primary">
                    {{ ($ringkas['saldo'] ?? $saldoAgenda ?? 0) < 0 ? '-' : '' }}Rp {{ number_format(abs($ringkas['saldo'] ?? $saldoAgenda ?? 0), 0, ',', '.') }}
                </p>
                <p class="mt-1 text-xs text-on-primary/70">Net kas agenda</p>
            </div>
        </div>

        {{-- Komposisi per Akun (COA) --}}
        @if($perAkun->isNotEmpty())
        <div class="overflow-hidden rounded-2xl border border-outline-variant bg-surface shadow-xs">
            <div class="border-b border-outline-variant px-5 py-3.5 bg-surface-container-low flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-on-surface">Komposisi per Akun (COA)</h2>
                    <p class="text-xs text-on-surface-variant">Sebaran pos anggaran pemasukan & pengeluaran agenda</p>
                </div>
                <span class="text-xs font-semibold text-on-surface-variant">{{ $perAkun->count() }} akun terlibat</span>
            </div>

            <!-- Tampilan Ponsel (Kartu) -->
            <div class="block md:hidden divide-y divide-outline-variant bg-surface-container-low">
                @foreach($perAkun as $akun)
                    <div class="p-4 space-y-2 bg-surface">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="font-mono text-xs font-bold text-primary bg-surface-container-high px-2 py-0.5 rounded-md">{{ $akun->kode }}</span>
                                <p class="font-bold text-on-surface text-sm mt-1">{{ $akun->nama }}</p>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-surface-container-high text-on-surface-variant">{{ $akun->jumlah }} transaksi</span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-xs pt-1">
                            <div>
                                <span class="text-on-surface-variant block">Pemasukan</span>
                                @if($akun->masuk > 0)
                                    <span class="font-semibold text-success">Rp {{ number_format($akun->masuk, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-on-surface-variant">Rp 0</span>
                                @endif
                            </div>
                            <div>
                                <span class="text-on-surface-variant block">Pengeluaran</span>
                                @if($akun->keluar > 0)
                                    <span class="font-semibold text-error">Rp {{ number_format($akun->keluar, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-on-surface-variant">Rp 0</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Tampilan Desktop (Tabel) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-surface-container-low text-left text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                        <tr>
                            <th class="px-5 py-3.5">Kode</th>
                            <th class="px-5 py-3.5">Nama Akun</th>
                            <th class="px-5 py-3.5 text-right">Pemasukan</th>
                            <th class="px-5 py-3.5 text-right">Pengeluaran</th>
                            <th class="px-5 py-3.5 text-center hidden lg:table-cell">Transaksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant bg-surface">
                        @foreach($perAkun as $akun)
                            <tr class="hover:bg-surface-container-low transition-colors">
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <span class="font-mono text-xs font-bold text-primary bg-surface-container-high px-2.5 py-1 rounded-md">{{ $akun->kode }}</span>
                                </td>
                                <td class="px-5 py-3.5 font-medium text-on-surface">{{ $akun->nama }}</td>
                                <td class="px-5 py-3.5 text-right font-medium">
                                    @if($akun->masuk > 0)
                                        <span class="text-success font-semibold">Rp {{ number_format($akun->masuk, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-on-surface-variant">Rp 0</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right font-medium">
                                    @if($akun->keluar > 0)
                                        <span class="text-error font-semibold">Rp {{ number_format($akun->keluar, 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-on-surface-variant">Rp 0</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center text-on-surface-variant hidden lg:table-cell">
                                    <span class="inline-flex items-center justify-center min-w-[28px] px-2 py-0.5 rounded-full text-xs font-semibold bg-surface-container-high text-on-surface-variant">{{ $akun->jumlah }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Rincian Transaksi Agenda --}}
        <div class="overflow-hidden rounded-2xl border border-outline-variant bg-surface shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-outline-variant px-5 py-3.5 bg-surface-container-low">
                <div>
                    <h2 class="text-sm font-bold text-on-surface">Rincian Transaksi Agenda</h2>
                    <p class="text-xs text-on-surface-variant">Daftar arus kas yang terhubung ke agenda ini</p>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-surface-container-high text-on-surface">
                    Menampilkan {{ $transaksi->count() }} dari {{ $transaksi->total() }} transaksi
                </span>
            </div>

            <!-- Tampilan Ponsel (Kartu) -->
            <div class="block md:hidden divide-y divide-outline-variant bg-surface-container-low">
                @forelse($transaksi as $kas)
                    <div class="p-4 space-y-2 bg-surface">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs text-on-surface-variant">
                                    {{ $kas->tanggal ? \Illuminate\Support\Carbon::parse($kas->tanggal)->format('d/m/Y') : '-' }}
                                </p>
                                <p class="text-sm font-semibold text-on-surface">{{ $kas->keterangan }}</p>
                            </div>
                            <span class="text-sm font-bold whitespace-nowrap {{ $kas->tipe === 'pemasukan' ? 'text-success' : 'text-error' }}">
                                {{ $kas->tipe === 'pemasukan' ? '+' : '-' }} Rp {{ number_format($kas->nominal, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs text-on-surface-variant pt-2 border-t border-outline-variant">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                @if($kas->akun?->kode)
                                    <span class="font-mono text-xs font-semibold bg-surface-container-high px-2 py-0.5 rounded text-on-surface">{{ $kas->akun->kode }}</span>
                                @endif
                                <span>{{ $kas->dompet?->nama_dompet ?? '-' }}</span>
                            </div>
                            @if($kas->lampiran_nota_url)
                                <a href="{{ asset('storage/' . $kas->lampiran_nota_url) }}" target="_blank" class="inline-flex items-center gap-1 font-semibold text-primary underline min-h-[36px]">
                                    <span class="material-symbols-outlined text-[16px]">visibility</span>
                                    Lihat Bukti
                                </a>
                            @else
                                <span class="text-on-surface-variant">-</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-8">
                        <x-m3.keadaan-kosong judul="Belum ada transaksi" penjelasan="Belum ada transaksi kas yang bertaut ke agenda ini." ikon="receipt_long">
                            <x-m3.tombol jenis="kedua" href="{{ route('admin.kas.index') }}">Buka Halaman Kas</x-m3.tombol>
                        </x-m3.keadaan-kosong>
                    </div>
                @endforelse
            </div>

            <!-- Tampilan Desktop (Tabel) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-surface-container-low text-left text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                        <tr>
                            <th class="px-5 py-3.5">Tanggal</th>
                            <th class="px-5 py-3.5">Keterangan</th>
                            <th class="px-5 py-3.5 hidden lg:table-cell">Akun</th>
                            <th class="px-5 py-3.5">Rekening/Kas</th>
                            <th class="px-5 py-3.5 text-right">Nominal</th>
                            <th class="px-5 py-3.5 text-center">Bukti</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant bg-surface">
                        @forelse($transaksi as $kas)
                            <tr class="hover:bg-surface-container-low transition-colors">
                                <td class="whitespace-nowrap px-5 py-3.5 text-on-surface">
                                    {{ $kas->tanggal ? \Illuminate\Support\Carbon::parse($kas->tanggal)->format('d/m/Y') : '-' }}
                                </td>
                                <td class="px-5 py-3.5 text-on-surface font-medium max-w-xs md:max-w-md truncate" title="{{ $kas->keterangan }}">
                                    {{ $kas->keterangan }}
                                </td>
                                <td class="px-5 py-3.5 text-on-surface-variant hidden lg:table-cell whitespace-nowrap">
                                    @if($kas->akun?->kode)
                                        <span class="font-mono text-xs font-bold bg-surface-container-high text-primary px-2.5 py-1 rounded-md" title="{{ $kas->akun->nama }}">
                                            {{ $kas->akun->kode }}
                                        </span>
                                    @else
                                        <span class="text-xs text-on-surface-variant">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-on-surface-variant whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 text-xs text-on-surface font-medium bg-surface-container px-2.5 py-1 rounded-lg">
                                        <span class="material-symbols-outlined text-[14px] text-on-surface-variant">account_balance_wallet</span>
                                        {{ $kas->dompet?->nama_dompet ?? '-' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold {{ $kas->tipe === 'pemasukan' ? 'text-success' : 'text-error' }}">
                                    {{ $kas->tipe === 'pemasukan' ? '+' : '-' }} Rp {{ number_format($kas->nominal, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                    @if($kas->lampiran_nota_url)
                                        <a href="{{ asset('storage/' . $kas->lampiran_nota_url) }}" target="_blank" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline px-2.5 py-1 rounded-lg hover:bg-surface-container-high transition-colors">
                                            <span class="material-symbols-outlined text-[16px]">visibility</span>
                                            Lihat
                                        </a>
                                    @else
                                        <span class="text-xs text-on-surface-variant">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <x-m3.keadaan-kosong judul="Belum ada transaksi" penjelasan="Belum ada transaksi kas yang bertaut ke agenda ini." ikon="receipt_long">
                                        <x-m3.tombol jenis="kedua" href="{{ route('admin.kas.index') }}">Buka Halaman Kas</x-m3.tombol>
                                    </x-m3.keadaan-kosong>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transaksi->hasPages())
                {{ $transaksi->links() }}
            @endif
        </div>
    </div>

    {{-- ======================== DOKUMENTASI ======================== --}}
    <div x-show="tab === 'dokumentasi'" x-cloak class="space-y-4">
        @php
            $fotos = collect($event->galeri ?? []);
            if ($event->gambar_url) { $fotos = $fotos->prepend($event->gambar_url); }
            $fotos = $fotos->unique()->values();
        @endphp

        {{-- Unggah dokumentasi langsung dari halaman ini --}}
        <form method="POST" action="{{ route('admin.modul.agenda.dokumentasi.unggah', $event) }}"
              enctype="multipart/form-data" class="rounded-2xl border border-outline-variant bg-surface p-5 shadow-xs">
            @csrf
            <h3 class="text-sm font-bold text-on-surface">Tambah Dokumentasi</h3>
            <p class="mt-1 text-xs text-on-surface-variant">
                Bisa pilih beberapa foto sekaligus (JPG/PNG/WEBP/HEIC, maks 6 MB per foto).
                Foto pertama yang diunggah otomatis menjadi sampul agenda.
            </p>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <input type="file" id="input-dokumentasi" name="dokumentasi[]" multiple accept="image/*"
                       class="block w-full max-w-md rounded-lg border border-outline-variant bg-surface px-3 py-2 text-sm text-on-surface">
                <x-m3.tombol jenis="kedua" type="submit" ikon="upload">
                    Unggah Foto
                </x-m3.tombol>
            </div>
        </form>

        @if($fotos->isEmpty())
            <x-m3.keadaan-kosong judul="Belum ada dokumentasi foto" penjelasan="Gunakan formulir di atas untuk menambahkan foto kegiatan agenda ini." ikon="photo_library">
                <x-m3.tombol jenis="kedua" onclick="document.getElementById('input-dokumentasi').click()">Pilih Foto</x-m3.tombol>
            </x-m3.keadaan-kosong>
        @else
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($fotos as $foto)
                    <div class="overflow-hidden rounded-2xl border border-outline-variant bg-surface shadow-xs">
                        <a href="{{ asset('storage/' . $foto) }}" target="_blank" class="block">
                            <img src="{{ asset('storage/' . $foto) }}" alt="Dokumentasi {{ $event->nama }}"
                                 class="h-48 w-full object-cover transition hover:scale-[1.02]">
                        </a>
                        <div class="flex items-center justify-between gap-2 px-3 py-2">
                            <span class="text-xs font-semibold {{ $event->gambar_url === $foto ? 'text-success' : 'text-on-surface-variant' }}">
                                {{ $event->gambar_url === $foto ? 'Sampul agenda' : 'Dokumentasi' }}
                            </span>
                            <x-m3.tombol jenis="teks" type="button" onclick="bukaDialogHapusFoto({{ \Illuminate\Support\Js::from($foto) }})" class="text-error" aria-label="Hapus Foto">
                                <span class="material-symbols-outlined text-[18px]">delete</span>
                                Hapus
                            </x-m3.tombol>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Modal Hapus Foto (Alpine.js) -->
    <div
        x-data="{ showHapusFoto: false, berkas: '' }"
        @buka-hapus-foto.window="berkas = $event.detail.berkas; showHapusFoto = true"
        x-show="showHapusFoto"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4 overflow-y-auto"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click.self="showHapusFoto = false"
        @keydown.escape.window="showHapusFoto = false"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalHapusFotoTitle"
    >
        <div
            x-show="showHapusFoto"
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
                    <h3 id="modalHapusFotoTitle" class="font-serif font-bold text-lg text-on-surface">Hapus Foto Dokumentasi</h3>
                    <p class="text-xs text-on-surface-variant">Tindakan ini tidak dapat dibatalkan</p>
                </div>
            </div>
            <div class="p-6">
                <p class="text-sm text-on-surface-variant leading-relaxed">
                    Foto dokumentasi ini akan dihapus dan tidak dapat dikembalikan. Lanjutkan?
                </p>
            </div>
            <form method="POST" action="{{ route('admin.modul.agenda.dokumentasi.hapus', $event) }}" class="px-6 py-4 border-t border-outline-variant/60 bg-surface-container-low flex items-center justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <input type="hidden" name="berkas" :value="berkas">
                <x-m3.tombol jenis="teks" type="button" @click="showHapusFoto = false">
                    Batal
                </x-m3.tombol>
                <x-m3.tombol jenis="bahaya" type="submit" ikon="delete">
                    Hapus
                </x-m3.tombol>
            </form>
        </div>
    </div>
</div>

<script>
    function bukaDialogHapusFoto(berkas) {
        window.dispatchEvent(new CustomEvent('buka-hapus-foto', {
            detail: { berkas }
        }));
    }
</script>

<style>[x-cloak] { display: none !important; }</style>
@endsection
