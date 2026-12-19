@extends('layouts.portal')

@section('title', 'Transparansi Kas - DKM Hub')
@section('page_header')
    <nav class="pg-crumb" aria-label="Breadcrumb">
        <a href="/">Beranda</a>
        <span class="sep">/</span>
        <span>Transparansi Kas</span>
    </nav>
    <h1 class="pg-title mt-1">Transparansi Kas</h1>
    <p class="pg-sub">Rincian pemasukan & pengeluaran kas masjid, lengkap dengan unduhan laporan.</p>
@endsection

@section('content')
<div class="pg-wrap">
    <!-- Alert Flash Message -->
    @if (session('success'))
        <div class="bg-success-container border border-success/30 text-on-success-container px-4 py-3 rounded-xl relative flex items-center gap-2 mb-6 shadow-sm">
            <span class="material-symbols-outlined text-success text-[20px]">check_circle</span>
            <span class="text-sm font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <x-m3.keadaan-galat judul="Data tidak bisa ditampilkan"
            penjelasan="Penyaring tanggal tidak terbaca. Silakan muat ulang halaman ini."
            ikon="error"
            class="mb-6">
            <x-m3.tombol jenis="kedua" href="{{ url()->current() }}" ikon="refresh">Muat ulang</x-m3.tombol>
        </x-m3.keadaan-galat>
    @endif

    <!-- Header Section -->
    <div class="mb-8 flex flex-col md:flex-row justify-between items-start md:items-end gap-4 pb-4 border-b border-outline-variant/60">
        <div>
            <h2 class="font-serif text-2xl sm:text-3xl font-bold text-primary tracking-tight">Transparansi Keuangan Kas</h2>
            <p class="text-sm text-on-surface-variant font-sans mt-1">Laporan pemasukan dan pengeluaran kas masjid yang selalu diperbarui secara transparan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-m3.tombol jenis="utama" href="{{ route('kas.export.excel') }}" ikon="description">Export Excel</x-m3.tombol>
            <x-m3.tombol jenis="kedua" href="{{ route('kas.export.pdf') }}" ikon="picture_as_pdf" target="_blank">Export PDF</x-m3.tombol>
        </div>
    </div>

    <!-- Summary Metric Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">
        <!-- Saldo Saat Ini -->
        <x-m3.kartu judul="Total Saldo Kas" varian="container">
            <div class="font-serif text-2xl sm:text-3xl font-bold text-on-primary-container mb-1 tabular-nums">
                Rp {{ number_format($totalSaldo ?? 0, 0, ',', '.') }}
            </div>
            <p class="text-xs text-on-primary-container/80 flex items-center gap-1.5 mt-2">
                <span class="material-symbols-outlined text-[15px]">calendar_today</span>
                <span>Saldo per {{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}</span>
            </p>
        </x-m3.kartu>

        <!-- Pemasukan Bulan Ini -->
        <x-m3.kartu judul="Pemasukan Bulan Ini">
            <div class="font-serif text-2xl sm:text-3xl font-bold text-success mb-1 tabular-nums">
                + Rp {{ number_format($pemasukanBulanIni ?? 0, 0, ',', '.') }}
            </div>
            <p class="text-xs text-on-surface-variant flex items-center gap-1.5 mt-2">
                <span class="material-symbols-outlined text-[15px] text-success">arrow_downward</span>
                <span>Pemasukan bulan {{ \Carbon\Carbon::now()->isoFormat('MMMM Y') }}</span>
            </p>
        </x-m3.kartu>

        <!-- Pengeluaran Bulan Ini -->
        <x-m3.kartu judul="Pengeluaran Bulan Ini">
            <div class="font-serif text-2xl sm:text-3xl font-bold text-error mb-1 tabular-nums">
                - Rp {{ number_format($pengeluaranBulanIni ?? 0, 0, ',', '.') }}
            </div>
            <p class="text-xs text-on-surface-variant flex items-center gap-1.5 mt-2">
                <span class="material-symbols-outlined text-[15px] text-error">arrow_upward</span>
                <span>Pengeluaran bulan {{ \Carbon\Carbon::now()->isoFormat('MMMM Y') }}</span>
            </p>
        </x-m3.kartu>
    </div>

    <!-- Riwayat Transaksi Container -->
    <div class="rounded-2xl border border-outline-variant bg-surface-container-lowest overflow-hidden shadow-sm mb-12">
        <!-- Filter Header -->
        <div class="p-4 sm:p-5 border-b border-outline-variant/60 flex flex-wrap justify-between items-center gap-4 bg-surface-container-low/50">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px] text-primary">receipt_long</span>
                <h3 class="font-serif text-lg font-bold text-primary">Riwayat Transaksi</h3>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <form method="GET" action="{{ route('public.kas.index') }}" class="flex items-center gap-2">
                    <select name="tahun" onchange="this.form.submit()"
                            class="border border-outline-variant rounded-xl text-sm min-h-[44px] py-2 px-3 bg-surface-container-lowest text-on-surface focus:ring-2 focus:ring-primary/20 focus:border-primary">
                        <option value="">Semua Tahun</option>
                        @foreach(($daftarTahun ?? []) as $t)
                            <option value="{{ $t }}" {{ (int) ($tahunDipilih ?? 0) === (int) $t ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>
                    <select name="bulan" onchange="this.form.submit()"
                            class="border border-outline-variant rounded-xl text-sm min-h-[44px] py-2 px-3 bg-surface-container-lowest text-on-surface focus:ring-2 focus:ring-primary/20 focus:border-primary">
                        <option value="">Semua Bulan</option>
                        @foreach(range(1, 12) as $b)
                            <option value="{{ $b }}" {{ (int) ($bulanDipilih ?? 0) === $b ? 'selected' : '' }}>
                                {{ \Carbon\Carbon::create(null, $b, 1)->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>
                    @if(!empty($tahunDipilih) || !empty($bulanDipilih))
                        <a href="{{ route('public.kas.index') }}"
                           class="text-xs text-secondary font-semibold underline hover:text-primary px-1">Reset</a>
                    @endif
                </form>
                <span class="text-xs text-on-surface-variant font-medium">
                    {{ method_exists($riwayatTransaksi, 'total') ? $riwayatTransaksi->total() : count($riwayatTransaksi ?? []) }} transaksi tercatat
                    @if(!empty($tahunDipilih)) · tahun {{ $tahunDipilih }} @endif
                    @if(!empty($bulanDipilih)) · bulan {{ \Carbon\Carbon::create(null, $bulanDipilih, 1)->translatedFormat('F') }} @endif
                </span>
            </div>
        </div>

        <!-- Tampilan Mobile (Daftar Kartu Responsif) -->
        <div class="md:hidden flex flex-col p-4 space-y-3 bg-surface-container-low/40">
            @forelse($riwayatTransaksi as $kas)
                <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4 shadow-sm flex flex-col gap-3">
                    <div class="flex justify-between items-center border-b border-outline-variant/60 pb-2.5">
                        <span class="text-xs font-semibold text-on-surface-variant tabular-nums">{{ \Carbon\Carbon::parse($kas->tanggal)->translatedFormat('d M Y') }}</span>
                        @if($kas->kategori === 'pemasukan')
                            <x-m3.lencana nada="berhasil">Pemasukan</x-m3.lencana>
                        @else
                            <x-m3.lencana nada="galat">Pengeluaran</x-m3.lencana>
                        @endif
                    </div>
                    
                    <div class="flex flex-col gap-1">
                        <p class="font-medium text-on-surface text-sm leading-snug">{{ $kas->keterangan }}</p>
                        <div class="flex items-center justify-between mt-2 pt-2 border-t border-outline-variant/40">
                            <span class="uppercase text-[10px] font-bold px-2 py-0.5 rounded-md bg-surface-container text-on-surface-variant border border-outline-variant/60">
                                {{ str_replace('_', ' ', $kas->sumber) }}
                            </span>
                            <span class="font-bold tabular-nums {{ $kas->kategori === 'pemasukan' ? 'text-success' : 'text-error' }} text-base">
                                {{ $kas->kategori === 'pemasukan' ? '+' : '-' }} Rp {{ number_format($kas->nominal, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 pt-2.5 border-t border-outline-variant/60">
                        @if($kas->lampiran_nota_url)
                            <button type="button"
                                onclick="bukaLightbox('{{ asset('storage/' . $kas->lampiran_nota_url) }}')"
                                class="inline-flex items-center gap-1.5 text-xs font-bold text-primary hover:text-primary-container transition-colors min-h-[36px]">
                                <span class="material-symbols-outlined text-[16px]">image</span> Lihat Nota
                            </button>
                        @else
                            <span class="inline-flex items-center gap-1.5 text-xs text-on-surface-variant opacity-70">
                                <span class="material-symbols-outlined text-[16px]">image_not_supported</span> Tanpa Nota
                            </span>
                        @endif

                        @if($kas->auditLogs && $kas->auditLogs->count() > 0)
                            <button type="button"
                                onclick="toggleLog('mob-{{ $kas->id }}')"
                                class="inline-flex items-center gap-1.5 text-xs font-bold text-primary hover:underline ml-auto min-h-[36px]">
                                <span class="material-symbols-outlined text-[16px]">history</span> Riwayat ({{ $kas->auditLogs->count() }})
                            </button>
                        @endif
                    </div>

                    @if($kas->auditLogs && $kas->auditLogs->count() > 0)
                        <div id="log-row-mob-{{ $kas->id }}" class="hidden pt-3 border-t border-outline-variant/60 bg-surface-container-low/60 p-3 rounded-lg mt-1 text-xs">
                            <p class="font-bold text-on-surface-variant uppercase tracking-wider mb-2">Riwayat Perubahan:</p>
                            <ol class="relative border-l border-outline-variant ml-2 space-y-2">
                                @foreach($kas->auditLogs as $log)
                                    <li class="ml-3">
                                        <p class="font-semibold text-on-surface">{{ $log->keterangan_log }}</p>
                                        <p class="text-[10px] text-on-surface-variant mt-0.5">{{ $log->created_at->format('d M Y, H:i') }} · {{ $log->pelaku ? 'Pengurus DKM' : 'Sistem' }}</p>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endif
                </div>
            @empty
                <x-m3.keadaan-kosong judul="Belum ada riwayat transaksi" penjelasan="Belum ada transaksi kas yang dicatat pada periode ini." ikon="account_balance_wallet" />
            @endforelse
        </div>

        <!-- Tampilan Desktop (Tabel Data Standar M3) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant border-b border-outline-variant">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Tanggal</th>
                        <th class="px-5 py-3.5 font-semibold">Keterangan</th>
                        <th class="px-5 py-3.5 font-semibold">Sumber</th>
                        <th class="px-5 py-3.5 font-semibold text-center">Tipe</th>
                        <th class="px-5 py-3.5 font-semibold text-center">Nota</th>
                        <th class="px-5 py-3.5 font-semibold text-center">Log</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/60 text-on-surface">
                    @forelse($riwayatTransaksi as $kas)
                        <tr class="hover:bg-surface-container-low/50 transition-colors">
                            <td class="px-5 py-4 text-xs font-medium text-on-surface-variant whitespace-nowrap tabular-nums">
                                {{ \Carbon\Carbon::parse($kas->tanggal)->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-medium text-on-surface">{{ $kas->keterangan }}</p>
                            </td>
                            <td class="px-5 py-4 text-xs text-on-surface-variant">
                                <span class="uppercase text-[10px] font-bold px-2 py-0.5 rounded-md bg-surface-container text-on-surface-variant border border-outline-variant/60">
                                    {{ str_replace('_', ' ', $kas->sumber) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if($kas->kategori === 'pemasukan')
                                    <x-m3.lencana nada="berhasil">Pemasukan</x-m3.lencana>
                                @else
                                    <x-m3.lencana nada="galat">Pengeluaran</x-m3.lencana>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if($kas->lampiran_nota_url)
                                    <button type="button"
                                        onclick="bukaLightbox('{{ asset('storage/' . $kas->lampiran_nota_url) }}')"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:text-primary-container transition-colors">
                                        <img src="{{ asset('storage/' . $kas->lampiran_nota_url) }}"
                                             alt="Nota #{{ $kas->id }}"
                                             class="w-10 h-10 object-cover rounded-md border border-outline-variant shadow-sm hover:scale-105 transition-transform cursor-zoom-in">
                                    </button>
                                @else
                                    <span class="text-xs text-on-surface-variant opacity-60">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-center">
                                @if($kas->auditLogs && $kas->auditLogs->count() > 0)
                                    <button type="button"
                                        onclick="toggleLog({{ $kas->id }})"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                                        <span class="material-symbols-outlined text-[16px]">history</span>
                                        {{ $kas->auditLogs->count() }}
                                    </button>
                                @else
                                    <span class="text-xs text-on-surface-variant opacity-60">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right font-bold tabular-nums {{ $kas->kategori === 'pemasukan' ? 'text-success' : 'text-error' }} whitespace-nowrap">
                                {{ $kas->kategori === 'pemasukan' ? '+' : '-' }} Rp {{ number_format($kas->nominal, 0, ',', '.') }}
                            </td>
                        </tr>

                        @if($kas->auditLogs && $kas->auditLogs->count() > 0)
                            <tr id="log-row-{{ $kas->id }}" class="hidden bg-surface-container-low border-t border-outline-variant/60">
                                <td colspan="7" class="px-6 py-4">
                                    <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[15px]">timeline</span>
                                        Riwayat Perubahan: Transaksi #KAS-{{ str_pad($kas->id, 3, '0', STR_PAD_LEFT) }}
                                    </p>
                                    <ol class="relative border-l border-outline-variant ml-2 space-y-3">
                                        @foreach($kas->auditLogs as $log)
                                            <li class="ml-4">
                                                <span class="absolute -left-1.5 w-3 h-3 rounded-full {{ $log->aksi === 'created' ? 'bg-success' : ($log->aksi === 'flagged' ? 'bg-error' : 'bg-primary') }}"></span>
                                                <p class="text-xs text-on-surface">
                                                    <span class="font-semibold">{{ $log->keterangan_log }}</span>
                                                </p>
                                                <p class="text-[11px] text-on-surface-variant mt-0.5">
                                                    {{ $log->created_at->format('d M Y, H:i') }} ·
                                                    <span class="font-medium">{{ $log->pelaku ? 'Pengurus DKM' : 'Sistem' }}</span>
                                                </p>
                                            </li>
                                        @endforeach
                                    </ol>
                                </td>
                            </tr>
                        @endif
                    @empty
                    @endforelse
                </tbody>
            </table>
            @if(count($riwayatTransaksi ?? []) === 0)
                <x-m3.keadaan-kosong judul="Belum ada riwayat transaksi" penjelasan="Belum ada transaksi kas yang dicatat pada periode ini." ikon="account_balance_wallet" />
            @endif
        </div>

        @if(method_exists($riwayatTransaksi, 'links'))
            <div class="p-4 border-t border-outline-variant/60 bg-surface-container-low/40">
                {{ $riwayatTransaksi->links() }}
            </div>
        @endif
    </div>

    {{-- Lightbox Modal untuk foto nota --}}
    <div id="lightbox" class="fixed inset-0 z-50 bg-black/80 hidden items-center justify-center p-4" onclick="tutupLightbox()">
        <div class="relative max-w-3xl w-full" onclick="event.stopPropagation()">
            <button onclick="tutupLightbox()" class="absolute -top-10 right-0 text-white flex items-center gap-1 text-sm hover:text-gray-300 transition-colors">
                <span class="material-symbols-outlined">close</span> Tutup
            </button>
            <img id="lightbox-img" src="" alt="Foto Nota" class="w-full max-h-[80vh] object-contain rounded-xl shadow-2xl">
        </div>
    </div>

    <script>
    function bukaLightbox(src) {
        document.getElementById('lightbox-img').src = src;
        const lb = document.getElementById('lightbox');
        lb.classList.remove('hidden');
        lb.classList.add('flex');
    }
    function tutupLightbox() {
        const lb = document.getElementById('lightbox');
        lb.classList.add('hidden');
        lb.classList.remove('flex');
    }
    function toggleLog(id) {
        const row = document.getElementById('log-row-' + id);
        if (row) row.classList.toggle('hidden');
    }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupLightbox(); });
    </script>
</div>
@endsection
