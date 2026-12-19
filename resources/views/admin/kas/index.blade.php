@extends('layouts.panel')
@section('title', 'Manajemen Kas & Rekening: Admin DKM Hub')
@section('page-title', 'Keuangan Kas Masjid')
@section('page-subtitle', 'Kelola arus kas, laporan, rekening, dan catatan keuangan')

@push('styles')
    <script src="{{ asset('vendor/chartjs-4.4.0.min.js') }}"></script>
@endpush

@section('content')

@php
    $formatRp = function ($val) {
        $v = (float) $val;
        $dec = (fmod($v, 1) != 0.0) ? 2 : 0;
        return number_format($v, $dec, ',', '.');
    };
@endphp

<!-- 1. STATISTIK GLOBAL & REKENING (GRID) -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div class="flex items-center gap-3">
        <h2 class="text-xl font-bold text-primary flex items-center gap-2">
            <span class="material-symbols-outlined text-[22px] text-current leading-none shrink-0">account_balance_wallet</span>
            <span>Ringkasan Kas &amp; Rekening</span>
        </h2>
    </div>
    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <x-m3.tombol jenis="secondary" ukuran="aksi" href="{{ route('admin.rekap-keuangan.index') }}" ikon="query_stats">
            Rekap Keuangan
        </x-m3.tombol>
        <x-m3.tombol jenis="utama" ukuran="aksi" onclick="bukaModalDompet()" ikon="add">
            Tambah Rekening
        </x-m3.tombol>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <!-- Card Total Keseluruhan -->
    <div class="bg-primary text-on-primary rounded-[16px] p-5 border border-outline-variant relative overflow-hidden h-full flex flex-col justify-between">
        <div class="relative z-10">
            <p class="text-xs font-semibold mb-1 uppercase tracking-wider">Total Keseluruhan</p>
            <h3 class="text-2xl font-bold mb-2">Rp {{ $formatRp($totalSaldo) }}</h3>
            <p class="text-xs flex items-center gap-1 opacity-90">
                <span class="material-symbols-outlined text-[14px]">info</span> Dari {{ $dompets->count() }} rekening aktif
            </p>
            <p class="text-xs flex items-center gap-1 mt-1 opacity-90">
                <span class="material-symbols-outlined text-[14px]">calendar_today</span> Saldo per {{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}
            </p>
        </div>
    </div>

    <!-- Looping Rekening -->
    @forelse($dompets as $dompet)
    <x-m3.kartu class="h-full flex flex-col justify-between">
        <div class="flex items-start justify-between gap-2 mb-4">
            <div class="flex items-center gap-2 min-w-0">
                <div class="w-8 h-8 shrink-0 rounded-[8px] bg-surface-container text-on-surface-variant flex items-center justify-center border border-outline-variant">
                    <span class="material-symbols-outlined text-[16px]">
                        {{ $dompet->tipe_akun == 'tunai' ? 'payments' : ($dompet->tipe_akun == 'rekening' ? 'account_balance' : ($dompet->tipe_akun == 'kencleng' ? 'volunteer_activism' : 'phone_iphone')) }}
                    </span>
                </div>
                <div class="min-w-0">
                    <h4 class="font-bold text-on-surface text-sm leading-snug line-clamp-2 break-words" title="{{ $dompet->nama_dompet }}">{{ $dompet->nama_dompet }}</h4>
                    <p class="text-xs text-on-surface-variant uppercase font-semibold tracking-wider truncate">{{ str_replace('digital', 'Uang digital (ovo/Dana)', $dompet->tipe_akun) }}</p>
                    @if($dompet->nomor_rekening)
                        <p class="mt-0.5 text-sm font-medium text-on-surface-variant truncate" title="Nomor identitas bank">
                            {{ $dompet->nomor_rekening }}@if($dompet->atas_nama) - {{ \Illuminate\Support\Str::limit($dompet->atas_nama, 22) }}@endif
                        </p>
                    @endif
                </div>
            </div>
            <button onclick='editDompet({{ $dompet->id }}, @json($dompet->nama_dompet), @json($dompet->tipe_akun), @json($dompet->keterangan), @json($dompet->nomor_rekening), @json($dompet->atas_nama))' 
                    class="shrink-0 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-full text-on-surface-variant hover:text-primary hover:bg-surface-container transition-colors"
                    aria-label="Ubah Rekening">
                <span class="material-symbols-outlined text-[20px]">edit_square</span>
            </button>
        </div>
        <div class="mt-auto">
            <p class="text-xs text-on-surface-variant mb-0.5">Saldo</p>
            <h3 class="text-xl font-bold {{ $dompet->saldo < 0 ? 'text-error' : 'text-primary' }}">Rp {{ $formatRp($dompet->saldo) }}</h3>
            <p class="text-xs text-on-surface-variant mt-1">per {{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}</p>
        </div>
    </x-m3.kartu>
    @empty
    <div class="col-span-full xl:col-span-3">
        <x-m3.keadaan-kosong ikon="account_balance_wallet" judul="Belum ada rekening" penjelasan="Belum ada kas atau rekening yang terdaftar.">
            <x-m3.tombol jenis="kedua" onclick="bukaModalDompet()" ikon="add">Tambah Rekening</x-m3.tombol>
        </x-m3.keadaan-kosong>
    </div>
    @endforelse
</div>

{{-- PARENT GRID: STICKY FORM (OPTION A) & RIWAYAT TRANSAKSI --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start mb-8">
    
    <!-- 3. FORM INPUT TRANSAKSI (STICKY COLUMN) -->
    <div class="lg:col-span-4 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto pr-1">
        <x-m3.kartu id="form-catat-transaksi" judul="Catat Transaksi">
            @if(session('success'))
                <div class="bg-success-container text-success p-4 rounded-[16px] border border-success mb-6 flex items-start gap-3">
                    <span class="material-symbols-outlined mt-0.5 text-[20px]">check_circle</span>
                    <p class="text-sm font-medium">{{ session('success') }}</p>
                </div>
            @endif
            
            @if($errors->any())
                <x-m3.keadaan-galat judul="Gagal menyimpan" penjelasan="Periksa isian yang ditandai, lalu simpan lagi." class="mb-6">
                    <ul class="list-disc ml-4 mt-1 text-xs text-error space-y-1 text-left">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-m3.keadaan-galat>
            @endif

            <form action="{{ route('admin.kas.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 mt-4">
                @csrf
                
                <!-- Pilihan Kas/Rekening -->
                <div>
                    <label for="dompet_id" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">
                        Pilih Kas/Rekening <span class="text-error">*</span>
                    </label>
                    <div class="relative">
                        <select name="dompet_id" id="dompet_id" required 
                                class="w-full min-h-[48px] pl-3.5 pr-10 py-2.5 rounded-[12px] border border-outline-variant hover:border-outline bg-surface text-on-surface text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all appearance-none cursor-pointer">
                            <option value="">-- Pilih --</option>
                            @foreach($dompets as $dompet)
                                <option value="{{ $dompet->id }}" {{ (string) old('dompet_id') === (string) $dompet->id ? 'selected' : '' }}>
                                    {{ $dompet->nama_dompet }} ({{ ucfirst($dompet->tipe_akun == 'digital' ? 'uang digital' : $dompet->tipe_akun) }})
                                </option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]">
                            expand_more
                        </span>
                    </div>
                </div>

                <!-- Pilihan Akun (COA) -->
                <div>
                    <label for="akun_id" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">
                        Akun (COA) <span class="text-xs font-normal text-on-surface-variant normal-case tracking-normal">(opsional)</span>
                    </label>
                    <div class="relative">
                        <select name="akun_id" id="akun_id" 
                                class="w-full min-h-[48px] pl-3.5 pr-10 py-2.5 rounded-[12px] border border-outline-variant hover:border-outline bg-surface text-on-surface text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all appearance-none cursor-pointer">
                            <option value="">-- Tanpa Akun --</option>
                            @foreach($akuns as $akun)
                                <option value="{{ $akun->id }}" {{ (string) old('akun_id') === (string) $akun->id ? 'selected' : '' }}>
                                    {{ $akun->kode }}, {{ $akun->nama }} ({{ ucfirst($akun->kategori) }})
                                </option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]">
                            expand_more
                        </span>
                    </div>
                    @if($akuns->isEmpty())
                        <p class="mt-1.5 text-xs text-secondary flex items-center gap-1">
                            <span class="material-symbols-outlined text-[16px]">warning</span>
                            Belum ada akun. <a href="{{ route('admin.kas_akun.create') }}" class="underline hover:text-primary">Tambah sekarang</a>
                        </p>
                    @endif
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
                    <div>
                        <label for="tanggal" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">
                            Tanggal <span class="text-error">*</span>
                        </label>
                        <div class="relative">
                            <input type="date" name="tanggal" id="tanggal" 
                                   value="{{ old('tanggal', date('Y-m-d')) }}" 
                                   required 
                                   class="w-full min-h-[48px] pl-3.5 pr-4 py-2.5 rounded-[12px] border border-outline-variant hover:border-outline bg-surface text-on-surface text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all cursor-pointer [&::-webkit-calendar-picker-indicator]:cursor-pointer [&::-webkit-calendar-picker-indicator]:mr-1 [&::-webkit-calendar-picker-indicator]:p-1">
                        </div>
                        @error('tanggal')
                            <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="kategori" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">
                            Tipe <span class="text-error">*</span>
                        </label>
                        <div class="relative">
                            <select name="kategori" id="kategori" required 
                                    class="w-full min-h-[48px] pl-3.5 pr-10 py-2.5 rounded-[12px] border border-outline-variant hover:border-outline bg-surface text-on-surface text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all appearance-none cursor-pointer">
                                <option value="pemasukan" {{ old('kategori') == 'pemasukan' ? 'selected' : '' }}>Pemasukan</option>
                                <option value="pengeluaran" {{ old('kategori') == 'pengeluaran' ? 'selected' : '' }}>Pengeluaran</option>
                            </select>
                            <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]">
                                expand_more
                            </span>
                        </div>
                        @error('kategori')
                            <p class="text-xs text-error mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <x-m3.isian nama="nominal" label="Nominal (Rp)" nilai="{{ old('nominal') }}" jenis="number" min="1" petunjuk="Contoh: 500000" required />
                </div>

                <div>
                    <label for="event_id" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">
                        Masuk laporan agenda <span class="text-xs font-normal text-on-surface-variant normal-case tracking-normal">(opsional)</span>
                    </label>
                    <div class="relative">
                        <select name="event_id" id="event_id" 
                                class="w-full min-h-[48px] pl-3.5 pr-10 py-2.5 rounded-[12px] border border-outline-variant hover:border-outline bg-surface text-on-surface text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all appearance-none cursor-pointer">
                            <option value="">- Tanpa agenda (kas umum) -</option>
                            @foreach(($daftarAgenda ?? collect()) as $agenda)
                                <option value="{{ $agenda->id }}" {{ (string) old('event_id') === (string) $agenda->id ? 'selected' : '' }}>
                                    {{ \Illuminate\Support\Str::limit($agenda->nama, 48) }}
                                </option>
                            @endforeach
                        </select>
                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]">
                            expand_more
                        </span>
                    </div>
                    <p class="mt-1.5 text-xs text-on-surface-variant">Kalau dipilih, transaksi ini otomatis masuk laporan keuangan agenda tersebut.</p>
                </div>

                <div>
                    <x-m3.isian nama="keterangan" label="Keterangan" nilai="{{ old('keterangan') }}" petunjuk="Contoh: Sedekah Jumat" required />
                </div>

                <div>
                    <x-m3.isian nama="sumber" label="Sumber/Event" nilai="{{ old('sumber') }}" petunjuk="Opsional (cth: Kotak Amal)" />
                </div>

                <!-- Upload Nota -->
                <div class="border-t border-outline-variant pt-4 mt-4">
                    <label class="block text-sm font-semibold text-on-surface-variant mb-2 flex items-center justify-between">
                        <span class="uppercase tracking-wider">Bukti/Nota <span class="text-error">*</span></span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-error-container text-on-error-container border border-error/20">
                            Wajib
                        </span>
                    </label>
                    
                    <div class="relative group cursor-pointer">
                        <input type="file" name="lampiran_nota" id="lampiran_nota" accept="image/png, image/jpeg, image/jpg, image/webp" 
                               class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10" onchange="previewNota(this)" required>
                        
                        <div class="w-full border-2 border-dashed border-outline-variant rounded-xl p-4 flex flex-col items-center justify-center gap-2 bg-surface-container group-hover:border-primary transition-colors">
                            <span class="material-symbols-outlined text-on-surface-variant group-hover:text-primary transition-colors">add_photo_alternate</span>
                            <div class="text-center">
                                <p class="text-sm text-on-surface-variant" id="nama-file">Klik untuk upload (Maks 2MB)</p>
                            </div>
                            <img id="preview-nota" class="hidden mt-2 max-h-24 rounded-[12px] object-cover border border-outline-variant">
                        </div>
                    </div>
                </div>

                <div class="pt-2">
                    <x-m3.tombol jenis="utama" type="submit" ikon="save" class="w-full">
                        Simpan Transaksi
                    </x-m3.tombol>
                </div>
            </form>
        </x-m3.kartu>
    </div>

    {{-- 4. RIWAYAT TRANSAKSI (GRAFIK & TABEL DENGAN FILTER) --}}
    <div class="lg:col-span-8 space-y-6">

        <!-- 2. GRAFIK KEUANGAN (Chart.js) -->
        <x-m3.kartu>
            <div class="flex flex-col md:flex-row justify-between md:items-center gap-4 mb-4">
                <h2 class="text-lg font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">bar_chart</span>
                    Arus Kas (30 Hari Terakhir)
                </h2>
                <div class="flex items-center gap-4 text-sm">
                    <div class="flex items-center gap-1.5 text-on-surface-variant">
                        <span class="w-3 h-3 rounded-full bg-success-container border border-success"></span> Pemasukan
                    </div>
                    <div class="flex items-center gap-1.5 text-on-surface-variant">
                        <span class="w-3 h-3 rounded-full bg-error-container border border-error"></span> Pengeluaran
                    </div>
                </div>
            </div>
            <div class="relative" style="height: 300px;" id="grafik-container">
                <x-m3.keadaan-memuat baris="3" id="grafik-memuat" class="absolute inset-0 z-10" />
                <canvas id="kasChart" class="w-full h-full relative"></canvas>
            </div>
        </x-m3.kartu>

        {{-- TABEL RIWAYAT TRANSAKSI DENGAN FILTER --}}
        <x-m3.kartu id="tabel-riwayat">
            @php
                $hasFilter = request()->hasAny(['dompet_id', 'kategori', 'akun_id', 'tanggal_mulai', 'tanggal_selesai', 'keterangan', 'tahun', 'bulan']);
            @endphp
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-3">
                <h2 class="text-base sm:text-lg font-bold text-primary flex items-center gap-2 whitespace-nowrap">
                    <span class="material-symbols-outlined text-[20px]">list_alt</span>
                    Riwayat Transaksi
                </h2>
                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar sm:flex-wrap sm:justify-end w-full sm:w-auto">
                    <x-m3.tombol jenis="kedua" href="{{ route('admin.rekap-keuangan.index') }}" ikon="analytics" 
                                 class="shrink-0 !px-3.5 sm:!px-4 !py-2 !min-h-[38px] text-xs sm:text-sm shadow-2xs hover:shadow-xs whitespace-nowrap" 
                                 title="Lihat Rekap Keuangan per Event & Kategori">
                        Rekap
                    </x-m3.tombol>
                    @if($hasFilter)
                        <x-m3.lencana nada="menunggu" class="shrink-0 !py-1.5 !px-3 text-xs whitespace-nowrap">
                            <span class="material-symbols-outlined text-[15px]">filter_alt</span>
                            Filter Aktif
                        </x-m3.lencana>
                        <a href="{{ route('admin.kas.index') }}" 
                           class="inline-flex items-center justify-center gap-1 min-h-[38px] shrink-0 text-error hover:bg-error-container text-xs sm:text-sm font-semibold px-3 py-1.5 rounded-full transition-colors border border-error/20 whitespace-nowrap">
                            <span class="material-symbols-outlined text-[16px]">close</span> Reset
                        </a>
                    @endif
                    <x-m3.tombol jenis="kedua" href="{{ route('admin.kas.export.pdf', request()->query()) }}" target="_blank" ikon="picture_as_pdf" 
                                 class="shrink-0 !px-3.5 sm:!px-4 !py-2 !min-h-[38px] text-xs sm:text-sm shadow-2xs hover:shadow-xs whitespace-nowrap">
                        PDF
                    </x-m3.tombol>
                    <x-m3.tombol jenis="kedua" href="{{ route('admin.kas.export.excel', request()->query()) }}" target="_blank" ikon="table_view" 
                                 class="shrink-0 !px-3.5 sm:!px-4 !py-2 !min-h-[38px] text-xs sm:text-sm shadow-2xs hover:shadow-xs whitespace-nowrap">
                        Excel
                    </x-m3.tombol>
                    <x-m3.tombol jenis="kedua" type="button" onclick="toggleFilter()" id="btn-toggle-filter" ikon="tune" 
                                 class="shrink-0 !px-3.5 sm:!px-4 !py-2 !min-h-[38px] text-xs sm:text-sm shadow-2xs hover:shadow-xs whitespace-nowrap">
                        Filter
                    </x-m3.tombol>
                </div>
            </div>

            {{-- Filter Panel (collapsible card) --}}
            <div id="filter-panel" class="{{ $hasFilter ? '' : 'hidden' }} bg-surface-container-low rounded-2xl p-4 sm:p-5 border border-outline-variant/60 mb-5">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-outline-variant/40">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary text-[20px]" aria-hidden="true">tune</span>
                        <h3 class="text-sm font-semibold text-on-surface">Filter Transaksi</h3>
                        @if($hasFilter)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-secondary-container text-on-secondary-container">
                                <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                                Filter Aktif
                            </span>
                        @endif
                    </div>
                    <button type="button" onclick="toggleFilter()" class="text-on-surface-variant hover:text-on-surface text-xs font-medium flex items-center gap-1 min-h-[36px] px-2.5 py-1 rounded-lg hover:bg-surface-container transition-colors" title="Tutup panel filter">
                        <span class="material-symbols-outlined text-[18px]">expand_less</span>
                        <span class="hidden sm:inline">Tutup</span>
                    </button>
                </div>

                <form id="filter-form" method="GET" action="{{ route('admin.kas.index') }}" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5">
                        {{-- Filter: Dompet / Kas --}}
                        <div class="sm:col-span-1 lg:col-span-4">
                            <label for="filter-dompet" class="block text-xs font-semibold text-on-surface-variant mb-1.5 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">account_balance_wallet</span>
                                <span>Kas / Rekening</span>
                            </label>
                            <div class="relative">
                                <select id="filter-dompet" name="dompet_id" onchange="this.form.submit()"
                                        class="w-full min-h-[44px] pl-3.5 pr-10 py-2.5 rounded-xl border border-outline-variant hover:border-outline bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm appearance-none cursor-pointer transition-colors">
                                    <option value="">Semua Kas</option>
                                    @foreach($dompets as $dompet)
                                        <option value="{{ $dompet->id }}" {{ request('dompet_id') == $dompet->id ? 'selected' : '' }}>
                                            {{ $dompet->nama_dompet }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]" aria-hidden="true">expand_more</span>
                            </div>
                        </div>

                        {{-- Filter: Tipe Transaksi --}}
                        <div class="sm:col-span-1 lg:col-span-3">
                            <label for="filter-kategori" class="block text-xs font-semibold text-on-surface-variant mb-1.5 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">swap_vert</span>
                                <span>Tipe Transaksi</span>
                            </label>
                            <div class="relative">
                                <select id="filter-kategori" name="kategori" onchange="this.form.submit()"
                                        class="w-full min-h-[44px] pl-3.5 pr-10 py-2.5 rounded-xl border border-outline-variant hover:border-outline bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm appearance-none cursor-pointer transition-colors">
                                    <option value="">Semua Tipe</option>
                                    <option value="pemasukan" {{ request('kategori') == 'pemasukan' ? 'selected' : '' }}>Pemasukan (Masuk)</option>
                                    <option value="pengeluaran" {{ request('kategori') == 'pengeluaran' ? 'selected' : '' }}>Pengeluaran (Keluar)</option>
                                </select>
                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]" aria-hidden="true">expand_more</span>
                            </div>
                        </div>

                        {{-- Filter: Akun (COA) --}}
                        <div class="sm:col-span-2 lg:col-span-5">
                            <label for="filter-akun" class="block text-xs font-semibold text-on-surface-variant mb-1.5 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">category</span>
                                <span>Akun (COA)</span>
                            </label>
                            <div class="relative">
                                <select id="filter-akun" name="akun_id" onchange="this.form.submit()"
                                        class="w-full min-h-[44px] pl-3.5 pr-10 py-2.5 rounded-xl border border-outline-variant hover:border-outline bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm appearance-none cursor-pointer transition-colors truncate">
                                    <option value="">Semua Akun</option>
                                    @foreach($akuns as $akun)
                                        <option value="{{ $akun->id }}" {{ request('akun_id') == $akun->id ? 'selected' : '' }}>
                                            {{ $akun->kode }} - {{ $akun->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]" aria-hidden="true">expand_more</span>
                            </div>
                        </div>

                        {{-- Filter: Tahun --}}
                        <div class="sm:col-span-1 lg:col-span-3">
                            <label for="filter-tahun" class="block text-xs font-semibold text-on-surface-variant mb-1.5 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">calendar_month</span>
                                <span>Tahun</span>
                            </label>
                            <div class="relative">
                                <select id="filter-tahun" name="tahun" onchange="this.form.submit()"
                                        class="w-full min-h-[44px] pl-3.5 pr-10 py-2.5 rounded-xl border border-outline-variant hover:border-outline bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm appearance-none cursor-pointer transition-colors">
                                    <option value="">Semua Tahun</option>
                                    @foreach(($daftarTahun ?? collect()) as $t)
                                        <option value="{{ $t }}" {{ (int) request('tahun') === (int) $t ? 'selected' : '' }}>{{ $t }}</option>
                                    @endforeach
                                </select>
                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]" aria-hidden="true">expand_more</span>
                            </div>
                        </div>

                        {{-- Filter: Bulan --}}
                        <div class="sm:col-span-1 lg:col-span-3">
                            <label for="filter-bulan" class="block text-xs font-semibold text-on-surface-variant mb-1.5 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">date_range</span>
                                <span>Bulan</span>
                            </label>
                            <div class="relative">
                                <select id="filter-bulan" name="bulan" onchange="this.form.submit()"
                                        class="w-full min-h-[44px] pl-3.5 pr-10 py-2.5 rounded-xl border border-outline-variant hover:border-outline bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm appearance-none cursor-pointer transition-colors">
                                    <option value="">Semua Bulan</option>
                                    @foreach(range(1, 12) as $b)
                                        <option value="{{ $b }}" {{ (int) request('bulan') === $b ? 'selected' : '' }}>
                                            {{ \Carbon\Carbon::create(null, $b, 1)->translatedFormat('F') }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]" aria-hidden="true">expand_more</span>
                            </div>
                        </div>

                        {{-- Filter: Tanggal Mulai --}}
                        <div class="sm:col-span-1 lg:col-span-3">
                            <label for="filter-tanggal-mulai" class="block text-xs font-semibold text-on-surface-variant mb-1.5 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">calendar_today</span>
                                <span>Tanggal Mulai</span>
                            </label>
                            <input id="filter-tanggal-mulai" type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}"
                                   class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant hover:border-outline bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm cursor-pointer transition-colors [color-scheme:light] [&::-webkit-calendar-picker-indicator]:cursor-pointer [&::-webkit-calendar-picker-indicator]:opacity-100 [&::-webkit-calendar-picker-indicator]:brightness-0 [&::-webkit-calendar-picker-indicator]:p-1">
                        </div>

                        {{-- Filter: Tanggal Selesai --}}
                        <div class="sm:col-span-1 lg:col-span-3">
                            <label for="filter-tanggal-selesai" class="block text-xs font-semibold text-on-surface-variant mb-1.5 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">event</span>
                                <span>Tanggal Selesai</span>
                            </label>
                            <input id="filter-tanggal-selesai" type="date" name="tanggal_selesai" value="{{ request('tanggal_selesai') }}"
                                   class="w-full min-h-[44px] px-3.5 py-2.5 rounded-xl border border-outline-variant hover:border-outline bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm cursor-pointer transition-colors [color-scheme:light] [&::-webkit-calendar-picker-indicator]:cursor-pointer [&::-webkit-calendar-picker-indicator]:opacity-100 [&::-webkit-calendar-picker-indicator]:brightness-0 [&::-webkit-calendar-picker-indicator]:p-1">
                        </div>

                        {{-- Filter: Keterangan (Pencarian Kata Kunci) --}}
                        <div class="sm:col-span-2 lg:col-span-12">
                            <label for="filter-keterangan" class="block text-xs font-semibold text-on-surface-variant mb-1.5 flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">search</span>
                                <span>Pencarian Keterangan</span>
                            </label>
                            <div class="relative">
                                <span class="material-symbols-outlined text-[18px] text-on-surface-variant absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
                                <input type="text" id="filter-keterangan" name="keterangan" value="{{ request('keterangan') }}" placeholder="Cari kata kunci keterangan transaksi..."
                                       class="w-full min-h-[44px] pl-10 pr-10 py-2.5 rounded-xl border border-outline-variant hover:border-outline bg-surface text-on-surface placeholder:text-on-surface-variant/60 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 text-sm transition-colors">
                                @if(request('keterangan'))
                                    <a href="{{ route('admin.kas.index', request()->except('keterangan')) }}" class="absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-error transition-colors p-1" title="Hapus pencarian">
                                        <span class="material-symbols-outlined text-[18px]">cancel</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Aksi Filter --}}
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-3 border-t border-outline-variant/50">
                        <p class="text-xs text-on-surface-variant flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">info</span>
                            <span>Filter otomatis menyesuaikan tabel transaksi dan berkas ekspor.</span>
                        </p>
                        <div class="flex items-center gap-2.5 justify-end">
                            @if($hasFilter)
                                <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ route('admin.kas.index') }}" ikon="restart_alt">
                                    Bersihkan Filter
                                </x-m3.tombol>
                            @endif
                            <x-m3.tombol jenis="utama" ukuran="aksi" type="submit" ikon="filter_alt">
                                Terapkan Filter
                            </x-m3.tombol>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Tampilan Ponsel (Daftar Kartu) -->
            <div class="md:hidden space-y-3">
                @forelse($riwayatTransaksi as $kas)
                    <div class="p-4 border border-outline-variant rounded-[16px] bg-surface relative">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <p class="text-xs text-on-surface-variant mb-0.5">{{ \Carbon\Carbon::parse($kas->tanggal)->format('d M Y') }}</p>
                                <p class="text-sm text-on-surface-variant flex items-center gap-1 font-medium">
                                    <span class="material-symbols-outlined text-[16px]">account_balance_wallet</span>
                                    {{ $kas->dompet->nama_dompet ?? '-' }}
                                </p>
                            </div>
                            <x-m3.lencana nada="{{ $kas->kategori === 'pemasukan' ? 'berhasil' : 'galat' }}">
                                {{ $kas->kategori === 'pemasukan' ? 'MASUK' : 'KELUAR' }}
                            </x-m3.lencana>
                        </div>

                        <div class="mb-3">
                            <p class="font-bold text-on-surface text-sm">{{ $kas->keterangan }}</p>
                            @if($kas->akun)
                                <p class="text-xs text-on-surface-variant mt-0.5">{{ $kas->akun->kode }} - {{ $kas->akun->nama }}</p>
                            @endif
                        </div>

                        <!-- Info Detail & Lampiran Nota -->
                        <div class="flex items-center justify-between text-xs text-on-surface-variant border-t border-outline-variant pt-2 mt-2">
                            <div class="flex items-center gap-2">
                                <span class="uppercase font-semibold tracking-wider bg-surface-container px-2 py-0.5 rounded text-on-surface">
                                    {{ str_replace('_', ' ', $kas->sumber) }}
                                </span>
                                
                                @if($kas->lampiran_nota_url)
                                    <button type="button" onclick="bukaLightbox('{{ asset('storage/' . $kas->lampiran_nota_url) }}')"
                                            class="text-primary flex items-center gap-0.5 font-medium hover:underline min-h-[44px]">
                                        <span class="material-symbols-outlined text-sm">receipt_long</span> Bukti
                                    </button>
                                @endif
                                
                                <button type="button" onclick="toggleLog({{ $kas->id }})" 
                                        class="text-primary flex items-center gap-0.5 font-medium hover:underline min-h-[44px]">
                                    <span class="material-symbols-outlined text-sm">history</span> Jejak ({{ $kas->auditLogs->count() }})
                                </button>
                            </div>
                            <span class="font-bold {{ $kas->kategori === 'pemasukan' ? 'text-success' : 'text-error' }}">
                                {{ $kas->kategori === 'pemasukan' ? '+' : '-' }} Rp {{ $formatRp($kas->nominal) }}
                            </span>
                        </div>
                        
                        <!-- Accordion Log Mobile -->
                        <div id="log-row-mobile-{{ $kas->id }}" class="hidden mt-3 pt-3 border-t border-outline-variant/60">
                            <div class="bg-surface p-3.5 rounded-xl border border-outline-variant/70 shadow-xs">
                                <div class="flex items-center justify-between pb-2.5 mb-3 border-b border-outline-variant/60">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 rounded-md bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">history</span>
                                        </div>
                                        <h4 class="text-xs font-bold text-on-surface uppercase tracking-wider">Jejak Audit Transaksi</h4>
                                    </div>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-surface-container text-on-surface-variant border border-outline-variant/50">
                                        {{ $kas->auditLogs->count() }} aktivitas
                                    </span>
                                </div>
                                <div class="relative pl-5 space-y-3 before:absolute before:left-[9px] before:top-2 before:bottom-2 before:w-[2px] before:bg-outline-variant/60">
                                    @foreach($kas->auditLogs as $log)
                                    <div class="relative flex items-start gap-2.5">
                                        <div class="absolute -left-5 top-0.5 w-[20px] h-[20px] rounded-full flex items-center justify-center shrink-0 ring-4 ring-surface
                                            {{ $log->aksi === 'created' ? 'bg-success text-on-success' : 'bg-primary text-on-primary' }}">
                                            <span class="material-symbols-outlined text-[12px]" aria-hidden="true">
                                                {{ $log->aksi === 'created' ? 'add' : 'edit' }}
                                            </span>
                                        </div>
                                        <div class="min-w-0 flex-1 bg-surface-container-low/70 rounded-xl p-2.5 border border-outline-variant/40">
                                            <p class="text-xs font-semibold text-on-surface leading-snug">{{ $log->keterangan_log }}</p>
                                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-1 text-[11px] text-on-surface-variant">
                                                <span class="inline-flex items-center gap-1 font-medium text-on-surface">
                                                    <span class="material-symbols-outlined text-[13px] text-on-surface-variant" aria-hidden="true">person</span>
                                                    {{ $log->pelaku->nama ?? 'Sistem' }}
                                                </span>
                                                <span class="text-outline-variant/80">&bull;</span>
                                                <span class="inline-flex items-center gap-1">
                                                    <span class="material-symbols-outlined text-[13px] text-on-surface-variant" aria-hidden="true">schedule</span>
                                                    {{ \Carbon\Carbon::parse($log->created_at)->translatedFormat('d M Y, H:i') }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <x-m3.keadaan-kosong ikon="receipt_long" judul="Belum ada transaksi" penjelasan="Belum ada transaksi yang cocok dengan penyaring ini. Catat transaksi baru lewat formulir di atas.">
                        <x-m3.tombol jenis="kedua" href="#form-catat-transaksi">Catat Transaksi</x-m3.tombol>
                    </x-m3.keadaan-kosong>
                @endforelse
            </div>

            <!-- Tampilan Desktop (Tabel) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-surface-container text-on-surface-variant text-xs uppercase tracking-wider">
                            <th class="px-4 py-3 font-semibold border-b border-outline-variant">Tanggal & Kas</th>
                            <th class="px-4 py-3 font-semibold border-b border-outline-variant">Keterangan</th>
                            <th class="px-4 py-3 font-semibold border-b border-outline-variant hidden lg:table-cell">Akun</th>
                            <th class="px-4 py-3 font-semibold border-b border-outline-variant text-center">Tipe</th>
                            <th class="px-4 py-3 font-semibold border-b border-outline-variant text-center">Bukti</th>
                            <th class="px-4 py-3 font-semibold border-b border-outline-variant text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant text-sm">
                        @forelse($riwayatTransaksi as $kas)
                        <tr class="hover:bg-surface-container-low transition-colors group">
                            <td class="p-4 align-top">
                                <p class="font-semibold text-on-surface text-xs">{{ \Carbon\Carbon::parse($kas->tanggal)->format('d M Y') }}</p>
                                <p class="text-sm text-on-surface-variant mt-0.5 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-sm">account_balance_wallet</span>
                                    {{ $kas->dompet->nama_dompet ?? '-' }}
                                </p>
                            </td>
                            <td class="p-4 align-top">
                                <p class="font-bold text-primary text-sm mb-1">{{ $kas->keterangan }}</p>
                                <div class="flex items-center gap-2">
                                    <span class="uppercase text-xs font-bold px-1.5 py-0.5 rounded bg-surface-container text-on-surface">
                                        {{ str_replace('_', ' ', $kas->sumber) }}
                                    </span>
                                    <button type="button" onclick="toggleLog({{ $kas->id }})" class="text-sm text-primary hover:underline flex items-center gap-0.5 font-medium">
                                        <span class="material-symbols-outlined text-sm">history</span> Jejak ({{ $kas->auditLogs->count() }})
                                    </button>
                                </div>
                            </td>
                            <td class="p-4 align-top hidden lg:table-cell">
                                @if($kas->akun)
                                    <div class="flex flex-col gap-0.5">
                                        <span class="text-xs font-bold text-primary">{{ $kas->akun->kode }}</span>
                                        <span class="text-sm text-on-surface-variant">{{ $kas->akun->nama }}</span>
                                    </div>
                                @else
                                    <span class="text-sm text-on-surface-variant italic">-</span>
                                @endif
                            </td>
                            <td class="p-4 text-center align-top">
                                <x-m3.lencana nada="{{ $kas->kategori === 'pemasukan' ? 'berhasil' : 'galat' }}">
                                    {{ $kas->kategori === 'pemasukan' ? 'MASUK' : 'KELUAR' }}
                                </x-m3.lencana>
                            </td>
                            <td class="p-4 text-center align-top">
                                @if($kas->lampiran_nota_url)
                                    <button type="button" onclick="bukaLightbox('{{ asset('storage/' . $kas->lampiran_nota_url) }}')"
                                            class="inline-flex items-center justify-center relative group/img min-w-[44px] min-h-[44px]" aria-label="Lihat Bukti">
                                        <div style="background-color: rgba(28,28,24,0.6);" class="absolute inset-0 rounded-[6px] opacity-0 group-hover/img:opacity-100 flex items-center justify-center transition-opacity">
                                            <span class="material-symbols-outlined text-surface-container-lowest text-[16px]">zoom_in</span>
                                        </div>
                                        <img src="{{ asset('storage/' . $kas->lampiran_nota_url) }}" alt="Nota" class="w-8 h-8 object-cover rounded border border-outline-variant shadow-sm">
                                    </button>
                                @else
                                    <span class="text-xs text-on-surface-variant">-</span>
                                @endif
                            </td>
                            <td class="p-4 text-right align-top font-bold {{ $kas->kategori === 'pemasukan' ? 'text-success' : 'text-error' }} whitespace-nowrap">
                                {{ $kas->kategori === 'pemasukan' ? '+' : '-' }} Rp {{ $formatRp($kas->nominal) }}
                            </td>
                        </tr>
                        
                        <!-- Accordion Log Desktop -->
                        <tr id="log-row-{{ $kas->id }}" class="hidden bg-surface-container-lowest">
                            <td colspan="6" class="p-4 border-t border-outline-variant/60">
                                <div class="max-w-xl bg-surface p-4 sm:p-5 rounded-2xl border border-outline-variant/70 shadow-xs">
                                    <div class="flex items-center justify-between pb-3 mb-3.5 border-b border-outline-variant/60">
                                        <div class="flex items-center gap-2.5">
                                            <div class="w-7 h-7 rounded-lg bg-primary-container text-on-primary-container flex items-center justify-center shrink-0">
                                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">history</span>
                                            </div>
                                            <div>
                                                <h4 class="text-xs font-bold text-on-surface uppercase tracking-wider">Jejak Audit Transaksi</h4>
                                                <p class="text-[11px] text-on-surface-variant">#KAS-{{ str_pad($kas->id, 4, '0', STR_PAD_LEFT) }} &bull; {{ $kas->keterangan }}</p>
                                            </div>
                                        </div>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-surface-container text-on-surface-variant border border-outline-variant/50">
                                            {{ $kas->auditLogs->count() }} aktivitas
                                        </span>
                                    </div>
                                    <div class="relative pl-6 space-y-3.5 before:absolute before:left-[11px] before:top-2 before:bottom-2 before:w-[2px] before:bg-outline-variant/60">
                                        @foreach($kas->auditLogs as $log)
                                        <div class="relative flex items-start gap-3">
                                            <div class="absolute -left-6 top-0.5 w-[22px] h-[22px] rounded-full flex items-center justify-center shrink-0 ring-4 ring-surface
                                                {{ $log->aksi === 'created' ? 'bg-success text-on-success' : 'bg-primary text-on-primary' }}">
                                                <span class="material-symbols-outlined text-[13px]" aria-hidden="true">
                                                    {{ $log->aksi === 'created' ? 'add' : 'edit' }}
                                                </span>
                                            </div>
                                            <div class="min-w-0 flex-1 bg-surface-container-low/70 rounded-xl p-3 border border-outline-variant/40 hover:border-outline-variant transition-colors">
                                                <p class="text-xs sm:text-sm font-semibold text-on-surface leading-snug">
                                                    {{ $log->keterangan_log }}
                                                </p>
                                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 mt-1 text-[11px] text-on-surface-variant">
                                                    <span class="inline-flex items-center gap-1 font-medium text-on-surface">
                                                        <span class="material-symbols-outlined text-[13px] text-on-surface-variant" aria-hidden="true">person</span>
                                                        {{ $log->pelaku->nama ?? 'Sistem' }}
                                                    </span>
                                                    <span class="text-outline-variant/80">&bull;</span>
                                                    <span class="inline-flex items-center gap-1">
                                                        <span class="material-symbols-outlined text-[13px] text-on-surface-variant" aria-hidden="true">schedule</span>
                                                        {{ \Carbon\Carbon::parse($log->created_at)->translatedFormat('d M Y, H:i') }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-8">
                                <x-m3.keadaan-kosong ikon="receipt_long" judul="Belum ada transaksi" penjelasan="Belum ada transaksi yang cocok dengan penyaring ini. Catat transaksi baru lewat formulir di atas.">
                                    <x-m3.tombol jenis="kedua" href="#form-catat-transaksi">Catat Transaksi</x-m3.tombol>
                                </x-m3.keadaan-kosong>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            {{ $riwayatTransaksi->links() }}
        </x-m3.kartu>
    </div>
</div>

{{-- MODAL CRUD DOMPET --}}
<div id="modal-dompet" style="background-color: rgba(28,28,24,0.6);" class="fixed inset-0 z-50 hidden items-center justify-center p-4 opacity-0 transition-opacity duration-300">
    <div class="bg-surface rounded-3xl w-full max-w-md shadow-2xl overflow-hidden transform scale-95 transition-transform duration-300 border border-outline-variant" id="modal-dompet-content">
        <div class="p-5 border-b border-outline-variant flex items-center justify-between bg-surface-container-lowest">
            <h3 class="font-bold text-primary text-lg flex items-center gap-2" id="modal-title">
                <span class="material-symbols-outlined">add_card</span> Tambah Rekening
            </h3>
            <button type="button" onclick="tutupModalDompet()" class="min-w-[44px] min-h-[44px] flex items-center justify-center rounded-full text-on-surface-variant hover:text-error hover:bg-surface-container transition-colors" aria-label="Tutup">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>
        
        <form id="form-dompet" method="POST" action="{{ route('admin.kas.dompet.store') }}" class="p-5 space-y-4">
            @csrf
            <input type="hidden" name="_method" id="method-dompet" value="POST">
            
            <div>
                <x-m3.isian nama="nama_dompet" id="input-nama-dompet" label="Nama kas atau rekening" petunjuk="Cth: Rekening BSI DKM" required />
            </div>
            
            <div>
                <label for="input-tipe-akun" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">Tipe Akun <span class="text-error">*</span></label>
                <div class="relative">
                    <select name="tipe_akun" id="input-tipe-akun" required class="w-full min-h-[48px] pl-3.5 pr-10 py-2.5 rounded-[12px] border border-outline-variant hover:border-outline bg-surface text-on-surface text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all appearance-none cursor-pointer">
                        <option value="tunai">Kas Tunai (Fisik)</option>
                        <option value="rekening">Rekening Bank</option>
                        <option value="kencleng">Kotak Amal / Kencleng</option>
                        <option value="digital">Uang digital (ovo/Dana)</option>
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]">expand_more</span>
                </div>
            </div>
            
            <div>
                <label for="pilih-bank" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">Bank (opsional)</label>
                <div class="relative">
                    <select id="pilih-bank" onchange="isiNamaDariBank()" class="w-full min-h-[48px] pl-3.5 pr-10 py-2.5 rounded-[12px] border border-outline-variant hover:border-outline bg-surface text-on-surface text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all appearance-none cursor-pointer">
                        <option value="">- pilih bank untuk mengisi nama rekening -</option>
                        @foreach(config('bank.daftar', []) as $kode => $bank)
                            <option value="{{ $kode }}" data-nama="{{ $bank['singkat'] }}">{{ $bank['nama'] }}</option>
                        @endforeach
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]">expand_more</span>
                </div>
            </div>

            <div>
                <x-m3.isian nama="nomor_rekening" id="input-nomor-rekening" label="Nomor Identitas Bank / Nomor Rekening" inputmode="numeric" petunjuk="Hanya angka; spasi/tanda hubung otomatis dibersihkan. Dipakai di laporan & info rekening." />
            </div>

            <div>
                <x-m3.isian nama="atas_nama" id="input-atas-nama" label="Atas Nama Rekening" petunjuk="Cth: Margodemaz Putra Kusuma" />
            </div>

            <div>
                <label for="input-keterangan" class="block text-xs font-semibold text-on-surface-variant mb-1.5 uppercase tracking-wider">Keterangan Tambahan</label>
                <textarea name="keterangan" id="input-keterangan" rows="2" placeholder="Catatan opsional..."
                          class="w-full min-h-[48px] px-3.5 py-2.5 rounded-[12px] border border-outline-variant hover:border-outline bg-surface text-on-surface text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all"></textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-outline-variant mt-6">
                <!-- Tombol Hapus hanya muncul saat edit -->
                <x-m3.tombol jenis="teks" type="button" id="btn-hapus-dompet" onclick="hapusDompet()" class="hidden mr-auto text-error" ikon="delete">
                    Hapus
                </x-m3.tombol>

                <x-m3.tombol jenis="teks" type="button" onclick="tutupModalDompet()">
                    Batal
                </x-m3.tombol>
                <x-m3.tombol jenis="utama" type="submit">
                    Simpan
                </x-m3.tombol>
            </div>
        </form>
        
        <!-- Form Delete Hidden -->
        <form id="form-delete-dompet" method="POST" action="" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>

<!-- MODAL HAPUS REKENING (Alpine.js Overlay - Google Material Design 3) -->
<div
    x-data="modalHapusDompet()"
    @buka-modal-hapus-dompet.window="buka($event.detail)"
    @tutup-modal-hapus-dompet.window="tutup()"
    x-show="showModal"
    x-cloak
    class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-xs p-4 overflow-y-auto"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @click.self="tutup()"
    @keydown.escape.window="tutup()"
    @keydown.tab="trapFocus($event)"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modalHapusDompetTitle"
    aria-describedby="modalHapusDompetDesc"
>
    <div
        x-ref="modalPanel"
        x-show="showModal"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="bg-surface-container-lowest rounded-3xl shadow-2xl border border-outline-variant/60 w-full max-w-md overflow-hidden my-auto"
        @click.stop
    >
        <!-- Header Dialog M3 -->
        <div class="px-6 py-5 flex items-center gap-3.5 border-b border-outline-variant/60 bg-surface-container-lowest">
            <div class="w-12 h-12 rounded-2xl bg-error-container text-error flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[24px]">delete</span>
            </div>
            <div class="min-w-0">
                <h3 id="modalHapusDompetTitle" class="font-serif font-bold text-lg text-on-surface truncate">
                    Hapus Rekening Kas?
                </h3>
                <p class="text-xs text-on-surface-variant truncate">
                    Konfirmasi penonaktifan atau penghapusan rekening
                </p>
            </div>
        </div>

        <!-- Body Dialog -->
        <div class="p-6 space-y-4">
            <p id="modalHapusDompetDesc" class="text-sm text-on-surface-variant leading-relaxed">
                Apakah Anda yakin ingin menghapus atau menonaktifkan rekening <strong class="text-on-surface font-semibold" x-text="dompetData.nama || 'ini'"></strong>?
            </p>

            <template x-if="dompetData.nomor">
                <div class="px-4 py-2.5 rounded-2xl bg-surface-container-low border border-outline-variant/40 flex items-center justify-between text-xs">
                    <span class="text-on-surface-variant font-medium">Nomor Rekening:</span>
                    <span class="font-mono font-semibold text-on-surface" x-text="dompetData.nomor"></span>
                </div>
            </template>

            <!-- Warning Callout M3 (Anti-Slop, informative, high contrast) -->
            <div class="p-3.5 rounded-2xl bg-surface-container border border-outline-variant/60 flex items-start gap-2.5 text-xs text-on-surface-variant">
                <span class="material-symbols-outlined text-error text-[18px] shrink-0 mt-0.5">info</span>
                <span class="leading-relaxed">
                    Rekening yang telah memiliki riwayat transaksi tidak dapat dihapus untuk menjaga keutuhan catatan pembukuan kas.
                </span>
            </div>
        </div>

        <!-- Footer Actions M3 -->
        <div class="px-6 py-4 border-t border-outline-variant/60 bg-surface-container-low flex items-center justify-end gap-2.5">
            <x-m3.tombol jenis="teks" ukuran="standar" type="button" x-ref="batalBtn" @click="tutup()">
                Batal
            </x-m3.tombol>
            <x-m3.tombol jenis="bahaya" ukuran="standar" type="button" @click="konfirmasiHapus()" ikon="delete">
                Hapus Rekening
            </x-m3.tombol>
        </div>
    </div>
</div>

<!-- MODAL SALDO TIDAK CUKUP (Alpine.js Overlay - Google Material Design 3) -->
<div
    x-data="modalSaldoKurang()"
    data-pesan="{{ session('dialog_saldo_kurang') }}"
    x-show="showModal"
    x-cloak
    x-init="pesan = $el.dataset.pesan || ''; if (pesan) { showModal = true; $nextTick(() => $refs.okBtn && $refs.okBtn.focus()); }"
    class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-4 overflow-y-auto"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @click.self="tutup()"
    @keydown.escape.window="tutup()"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modalSaldoKurangTitle"
    aria-describedby="modalSaldoKurangDesc"
>
    <div
        x-show="showModal"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="bg-surface-container-lowest rounded-3xl shadow-2xl border border-outline-variant/60 w-full max-w-md overflow-hidden my-auto"
        @click.stop
    >
        <!-- Header Dialog M3 -->
        <div class="px-6 py-5 flex items-center gap-3.5 border-b border-outline-variant/60 bg-surface-container-lowest">
            <div class="w-12 h-12 rounded-2xl bg-error-container text-error flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[24px]">account_balance_wallet</span>
            </div>
            <div class="min-w-0">
                <h3 id="modalSaldoKurangTitle" class="font-serif font-bold text-lg text-on-surface truncate">
                    Saldo Tidak Cukup
                </h3>
                <p class="text-xs text-on-surface-variant truncate">
                    Transaksi pengeluaran belum tersimpan
                </p>
            </div>
        </div>

        <!-- Body Dialog -->
        <div class="p-6 space-y-4">
            <p id="modalSaldoKurangDesc" class="text-sm text-on-surface-variant leading-relaxed" x-text="pesan"></p>

            <!-- Warning Callout M3 (Anti-Slop, informative, high contrast) -->
            <div class="p-3.5 rounded-2xl bg-surface-container border border-outline-variant/60 flex items-start gap-2.5 text-xs text-on-surface-variant">
                <span class="material-symbols-outlined text-error text-[18px] shrink-0 mt-0.5">info</span>
                <span class="leading-relaxed">
                    Catat pengeluaran paling banyak sebesar saldo kas yang tersedia pada rekening tersebut.
                </span>
            </div>
        </div>

        <!-- Footer Actions M3 -->
        <div class="px-6 py-4 border-t border-outline-variant/60 bg-surface-container-low flex items-center justify-end gap-2.5">
            <x-m3.tombol jenis="utama" ukuran="standar" type="button" x-ref="okBtn" @click="tutup()">
                Mengerti
            </x-m3.tombol>
        </div>
    </div>
</div>

{{-- Lightbox --}}
<div id="lightbox" style="background-color: rgba(28,28,24,0.6);" class="fixed inset-0 z-[100] hidden items-center justify-center p-4" onclick="tutupLightbox()">
    <div class="relative max-w-4xl w-full" onclick="event.stopPropagation()">
        <button onclick="tutupLightbox()" class="absolute -top-14 right-0 bg-surface-container-lowest text-on-surface hover:bg-surface-container min-h-[44px] px-4 rounded-full border border-outline-variant transition-colors flex items-center gap-1.5 text-sm font-semibold" aria-label="Tutup">
            <span class="material-symbols-outlined">close</span> Tutup
        </button>
        <img id="lightbox-img" src="" alt="Foto Nota" class="w-full max-h-[85vh] object-contain rounded-[16px]">
    </div>
</div>

@endsection

@push('scripts')
<script>
// Chart.js Setup
setTimeout(() => {
    const el = document.getElementById('kasChart');
    if (!el) return;
    const ctx = el.getContext('2d');
    const loadingEl = document.getElementById('grafik-memuat');
    if (loadingEl) loadingEl.remove();

    // Palet warna kanonik Material 3 (Design System DKM-HUB)
    const WARNA = {
        masuk: '#1B6D4F',       // success
        keluar: '#BA1A1A',      // error
        grid: '#C0C9C2' + '33', // outline-variant (20% opasitas)
        garis: '#C0C9C2'        // outline-variant
    };

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: {!! json_encode($chartLabels) !!},
            datasets: [
                {
                    label: 'Pemasukan',
                    data: {!! json_encode($chartPemasukan) !!},
                    borderColor: WARNA.masuk,
                    backgroundColor: WARNA.masuk + '1A', // hex with alpha
                    borderWidth: 2,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Pengeluaran',
                    data: {!! json_encode($chartPengeluaran) !!},
                    borderColor: WARNA.keluar,
                    backgroundColor: WARNA.keluar + '1A',
                    borderWidth: 2,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    tension: 0.4,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': Rp ' + new Intl.NumberFormat('id-ID').format(context.raw);
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    border: { dash: [4, 4], color: 'transparent' },
                    grid: { color: WARNA.grid },
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + (value/1000) + 'K';
                        },
                        font: { size: 12 }
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 12 } },
                    border: { color: WARNA.garis }
                }
            },
            interaction: { mode: 'nearest', axis: 'x', intersect: false }
        }
    });
}, 100);

// UI Interactions
function previewNota(input) {
    const preview = document.getElementById('preview-nota');
    const label   = document.getElementById('nama-file');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            preview.src = e.target.result;
            preview.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
        label.textContent = input.files[0].name;
    }
}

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
document.addEventListener('keydown', e => { if (e.key === 'Escape') tutupLightbox(); });

function toggleLog(id) {
    // For Desktop
    const row = document.getElementById('log-row-' + id);
    if(row) row.classList.toggle('hidden');
    
    // For Mobile
    const rowMobile = document.getElementById('log-row-mobile-' + id);
    if(rowMobile) rowMobile.classList.toggle('hidden');
}

function toggleFilter() {
    const panel = document.getElementById('filter-panel');
    panel.classList.toggle('hidden');
}

// Debounce Filter Keterangan
let timerKeterangan;
const inputKet = document.getElementById('filter-keterangan');
if (inputKet) {
    inputKet.addEventListener('keyup', function(e) {
        if (e.key === 'Enter') return;
        clearTimeout(timerKeterangan);
        timerKeterangan = setTimeout(() => {
            document.getElementById('filter-form').submit();
        }, 600);
    });
}

function isiNamaDariBank() {
    var pilih = document.getElementById('pilih-bank');
    var opsi = pilih.options[pilih.selectedIndex];
    var namaBank = opsi ? opsi.getAttribute('data-nama') : null;
    var inputNama = document.getElementById('input-nama-dompet');
    var inputTipe = document.getElementById('input-tipe-akun');
    var inputNomor = document.getElementById('input-nomor-rekening');
    if (namaBank && namaBank !== 'Lainnya') {
        inputNama.value = 'Rekening ' + namaBank;
        inputTipe.value = 'rekening';
    }
    if (inputNomor) { inputNomor.focus(); }
}

// Modal Dompet Logic
const modalDompet = document.getElementById('modal-dompet');
const modalContent = document.getElementById('modal-dompet-content');
const formDompet = document.getElementById('form-dompet');
const formDelete = document.getElementById('form-delete-dompet');
let currentDompet = { id: null, nama: '', tipe: '', ket: '', nomor: '', atasNama: '' };

function bukaModalDompet() {
    currentDompet = { id: null, nama: '', tipe: 'tunai', ket: '', nomor: '', atasNama: '' };
    // Mode Tambah
    document.getElementById('modal-title').innerHTML = '<span class="material-symbols-outlined">add_card</span> Tambah Rekening';
    formDompet.action = "{{ route('admin.kas.dompet.store') }}";
    document.getElementById('method-dompet').value = "POST";
    
    // Reset form
    document.getElementById('input-nama-dompet').value = '';
    document.getElementById('input-tipe-akun').value = 'tunai';
    document.getElementById('input-keterangan').value = '';
    document.getElementById('input-nomor-rekening').value = '';
    document.getElementById('input-atas-nama').value = '';
    document.getElementById('pilih-bank').value = '';
    
    document.getElementById('btn-hapus-dompet').classList.add('hidden');
    
    tampilkanModal();
}

function editDompet(id, nama, tipe, ket, nomor, atasNama) {
    currentDompet = { id, nama, tipe, ket, nomor, atasNama };
    // Mode Edit
    document.getElementById('modal-title').innerHTML = '<span class="material-symbols-outlined">edit_square</span> Edit Rekening';
    formDompet.action = `/admin/kas/dompet/${id}`;
    document.getElementById('method-dompet').value = "PUT";
    
    // Isi form
    document.getElementById('input-nama-dompet').value = nama;
    document.getElementById('input-tipe-akun').value = tipe;
    document.getElementById('input-keterangan').value = ket || '';
    document.getElementById('input-nomor-rekening').value = nomor || '';
    document.getElementById('input-atas-nama').value = atasNama || '';
    document.getElementById('pilih-bank').value = '';
    
    // Setup delete
    formDelete.action = `/admin/kas/dompet/${id}`;
    document.getElementById('btn-hapus-dompet').classList.remove('hidden');
    
    tampilkanModal();
}

function hapusDompet() {
    const nama = currentDompet.nama || document.getElementById('input-nama-dompet')?.value || 'Rekening';
    const nomor = currentDompet.nomor || document.getElementById('input-nomor-rekening')?.value || '';
    const tipe = currentDompet.tipe || document.getElementById('input-tipe-akun')?.value || '';

    window.dispatchEvent(new CustomEvent('buka-modal-hapus-dompet', {
        detail: {
            id: currentDompet.id,
            nama: nama,
            nomor: nomor,
            tipe: tipe
        }
    }));
}

function modalSaldoKurang() {
    return {
        showModal: false,
        pesan: '',
        tutup() {
            this.showModal = false;
        }
    };
}

function modalHapusDompet() {
    return {
        showModal: false,
        dompetData: {
            id: null,
            nama: '',
            nomor: '',
            tipe: ''
        },
        buka(detail) {
            this.dompetData = {
                id: detail.id,
                nama: detail.nama,
                nomor: detail.nomor,
                tipe: detail.tipe
            };
            if (detail.id && formDelete) {
                formDelete.action = `/admin/kas/dompet/${detail.id}`;
            }
            this.showModal = true;
            this.$nextTick(() => {
                this.$refs.batalBtn?.focus();
            });
        },
        tutup() {
            this.showModal = false;
        },
        konfirmasiHapus() {
            this.showModal = false;
            tutupModalDompet();
            if (formDelete) {
                formDelete.submit();
            }
        },
        trapFocus(event) {
            const panel = this.$refs.modalPanel;
            if (!panel) return;
            const focusable = panel.querySelectorAll(
                'button:not([disabled]), [tabindex]:not([tabindex="-1"])'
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
        }
    };
}

function tampilkanModal() {
    modalDompet.classList.remove('hidden');
    modalDompet.classList.add('flex');
    setTimeout(() => {
        modalDompet.classList.remove('opacity-0');
        modalContent.classList.remove('scale-95');
    }, 10);
}

function tutupModalDompet() {
    window.dispatchEvent(new CustomEvent('tutup-modal-hapus-dompet'));
    modalDompet.classList.add('opacity-0');
    modalContent.classList.add('scale-95');
    setTimeout(() => {
        modalDompet.classList.add('hidden');
        modalDompet.classList.remove('flex');
    }, 300);
}
</script>
@endpush
