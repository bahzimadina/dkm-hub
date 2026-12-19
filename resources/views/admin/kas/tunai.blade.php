@extends('layouts.panel')

@section('title', 'Kas Tunai (Infak Jumatan): DKM Hub')
@section('page-title', 'Kas Tunai')
@section('page-subtitle', 'Kas tunai masjid & infak Jumatan')

@section('content')

@php
    $rupiah = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
@endphp

<div class="max-w-6xl mx-auto"
     x-data="{ modalEdit: false, edit: { id: null, tanggal: '', tipe: 'pemasukan', nominal: '', keterangan: '', url: '' }, showModalSaldo: false, pesanSaldo: '' }"
     data-pesan-saldo="{{ session('dialog_saldo_kurang') }}"
     x-init="pesanSaldo = $el.dataset.pesanSaldo || ''; if (pesanSaldo) { showModalSaldo = true; }">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary/10 text-primary text-xs font-semibold mb-2">
                <span class="material-symbols-outlined text-[16px] text-current leading-none shrink-0">account_balance_wallet</span>
                <span>Modul Marbot: Kas Tunai</span>
            </div>
            <h1 class="text-2xl font-bold text-on-surface">Kas Tunai: {{ $dompet->nama_dompet }}</h1>
            <p class="text-on-surface-variant text-sm mt-1">
                Halaman ini hanya menampilkan <strong>kas tunai</strong> (uang fisik di masjid, termasuk infak Jumatan).
                Rekening bank tidak ditampilkan di sini.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <x-m3.tombol jenis="secondary" ukuran="aksi" href="{{ url('posko/jumatan') }}" ikon="mosque">
                Rekap Infak Jumatan
            </x-m3.tombol>
        </div>
    </div>

    {{-- Flash --}}
    @if (session('success'))
        <div class="mb-4 flex items-start gap-3 rounded-[16px] border border-success bg-success-container p-4 text-success">
            <span class="material-symbols-outlined text-[20px]">check_circle</span>
            <p class="text-sm font-medium">{{ session('success') }}</p>
        </div>
    @endif
    @if (session('error'))
        <div class="mb-4 flex items-start gap-3 rounded-[16px] border border-error bg-error-container p-4 text-error">
            <span class="material-symbols-outlined text-[20px]">error</span>
            <p class="text-sm font-medium">{{ session('error') }}</p>
        </div>
    @endif
    @if ($errors->any())
        <x-m3.keadaan-galat judul="Gagal menyimpan" penjelasan="Periksa isian yang ditandai, lalu coba lagi." class="mb-4">
            <ul class="list-disc list-inside text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-m3.keadaan-galat>
    @endif

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <x-m3.kartu>
            <p class="text-xs text-on-surface-variant mb-1">Saldo kas tunai</p>
            <p class="text-2xl font-bold text-on-surface">{{ $rupiah($saldo) }}</p>
        </x-m3.kartu>
        <x-m3.kartu>
            <p class="text-xs text-on-surface-variant mb-1">Pemasukan bulan ini</p>
            <p class="text-2xl font-bold text-success">{{ $rupiah($pemasukanBulanIni) }}</p>
        </x-m3.kartu>
        <x-m3.kartu>
            <p class="text-xs text-on-surface-variant mb-1">Pengeluaran bulan ini</p>
            <p class="text-2xl font-bold text-error">{{ $rupiah($pengeluaranBulanIni) }}</p>
        </x-m3.kartu>
    </div>

    {{-- Form tambah --}}
    <x-m3.kartu class="mb-6">
        <h3 class="font-bold text-on-surface mb-4">Catat Transaksi Kas Tunai</h3>
        <form method="POST" action="{{ route('marbot.kas.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3.5 items-end">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Tanggal</label>
                <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required
                       class="w-full h-[46px] px-3.5 py-2.5 border border-outline-variant rounded-xl text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary cursor-pointer [color-scheme:light] [&::-webkit-calendar-picker-indicator]:cursor-pointer [&::-webkit-calendar-picker-indicator]:opacity-100 [&::-webkit-calendar-picker-indicator]:brightness-0 [&::-webkit-calendar-picker-indicator]:p-1 [&::-webkit-calendar-picker-indicator]:mr-0.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Jenis</label>
                <div class="relative">
                    <select name="tipe" required
                            class="w-full h-[46px] pl-3.5 pr-10 py-2.5 border border-outline-variant rounded-xl text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary appearance-none cursor-pointer">
                        <option value="pemasukan" {{ old('tipe') === 'pengeluaran' ? '' : 'selected' }}>Pemasukan</option>
                        <option value="pengeluaran" {{ old('tipe') === 'pengeluaran' ? 'selected' : '' }}>Pengeluaran</option>
                    </select>
                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2" aria-hidden="true">expand_more</span>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Nominal (Rp) <span class="text-error">*</span></label>
                <input type="number" name="nominal" value="{{ old('nominal') }}" min="1" placeholder="50000" required
                       class="w-full h-[46px] px-3.5 py-2.5 border border-outline-variant rounded-xl text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
            </div>
            <div>
                <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Keterangan <span class="text-error">*</span></label>
                <input type="text" name="keterangan" value="{{ old('keterangan') }}" maxlength="255" placeholder="mis. Infak Jumatan 12 Sep" required
                       class="w-full h-[46px] px-3.5 py-2.5 border border-outline-variant rounded-xl text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
            </div>
            <div>
                <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Kategori</label>
                <div class="relative">
                    <select name="penanda"
                            class="w-full h-[46px] pl-3.5 pr-10 py-2.5 border border-outline-variant rounded-xl text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary appearance-none cursor-pointer">
                        <option value="umum" {{ old('penanda', 'umum') === 'infak_jumat' ? '' : 'selected' }}>Umum</option>
                        <option value="infak_jumat" {{ old('penanda') === 'infak_jumat' ? 'selected' : '' }}>Infak Jumat</option>
                    </select>
                    <span class="material-symbols-outlined text-[20px] text-on-surface-variant pointer-events-none absolute right-3 top-1/2 -translate-y-1/2" aria-hidden="true">expand_more</span>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-transparent select-none mb-1.5" aria-hidden="true">&nbsp;</label>
                <button type="submit"
                        class="w-full h-[46px] min-h-[46px] inline-flex items-center justify-center gap-2 rounded-full font-bold text-sm bg-primary text-on-primary hover:bg-primary-container active:scale-[0.98] transition-all shadow-xs">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">save</span>
                    <span>Simpan</span>
                </button>
            </div>
        </form>
    </x-m3.kartu>

    @php
        $today = now()->toDateString();
        $startOfWeek = now()->subDays(6)->toDateString();
        $startOfMonth = now()->startOfMonth()->toDateString();
        $isToday = request('start_date') === $today && request('end_date') === $today;
        $isWeek = request('start_date') === $startOfWeek && request('end_date') === $today;
        $isMonth = request('start_date') === $startOfMonth && request('end_date') === $today;
        $isAll = !request('start_date') && !request('end_date') && !request('q');
        $hasFilter = request()->hasAny(['start_date', 'end_date', 'q']);
    @endphp

    {{-- Filter + tabel --}}
    <div id="riwayat-transaksi" class="scroll-mt-20 sm:scroll-mt-24 bg-surface rounded-2xl border border-outline-variant overflow-hidden shadow-xs">
        {{-- M3 Toolbar & Quick Chips --}}
        <div class="p-4 sm:p-5 border-b border-outline-variant bg-surface-container-low/40">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-on-surface text-base">Riwayat Transaksi Kas Tunai</h3>
                        <p class="text-xs text-on-surface-variant">
                            Menampilkan {{ $transaksi->total() }} mutasi tercatat
                            @if ($hasFilter)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-primary-container text-on-primary-container ml-1.5">
                                    Filter aktif
                                </span>
                            @endif
                        </p>
                    </div>
                </div>

                {{-- M3 Filter Chips --}}
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
                    <span class="text-xs font-semibold text-on-surface-variant shrink-0 mr-1 hidden sm:inline">Periode:</span>
                    <a href="{{ route('marbot.kas.index') }}#riwayat-transaksi"
                       class="h-8 px-3.5 rounded-full text-xs font-medium inline-flex items-center gap-1.5 shrink-0 transition-all {{ $isAll ? 'bg-secondary-container text-on-secondary-container font-semibold shadow-2xs' : 'border border-outline-variant text-on-surface-variant hover:bg-surface-container' }}">
                        @if ($isAll)
                            <span class="material-symbols-outlined text-[14px]">check</span>
                        @endif
                        Semua
                    </a>
                    <a href="{{ route('marbot.kas.index', ['start_date' => $today, 'end_date' => $today]) }}#riwayat-transaksi"
                       class="h-8 px-3.5 rounded-full text-xs font-medium inline-flex items-center gap-1.5 shrink-0 transition-all {{ $isToday ? 'bg-secondary-container text-on-secondary-container font-semibold shadow-2xs' : 'border border-outline-variant text-on-surface-variant hover:bg-surface-container' }}">
                        @if ($isToday)
                            <span class="material-symbols-outlined text-[14px]">check</span>
                        @endif
                        Hari Ini
                    </a>
                    <a href="{{ route('marbot.kas.index', ['start_date' => $startOfWeek, 'end_date' => $today]) }}#riwayat-transaksi"
                       class="h-8 px-3.5 rounded-full text-xs font-medium inline-flex items-center gap-1.5 shrink-0 transition-all {{ $isWeek ? 'bg-secondary-container text-on-secondary-container font-semibold shadow-2xs' : 'border border-outline-variant text-on-surface-variant hover:bg-surface-container' }}">
                        @if ($isWeek)
                            <span class="material-symbols-outlined text-[14px]">check</span>
                        @endif
                        7 Hari Terakhir
                    </a>
                    <a href="{{ route('marbot.kas.index', ['start_date' => $startOfMonth, 'end_date' => $today]) }}#riwayat-transaksi"
                       class="h-8 px-3.5 rounded-full text-xs font-medium inline-flex items-center gap-1.5 shrink-0 transition-all {{ $isMonth ? 'bg-secondary-container text-on-secondary-container font-semibold shadow-2xs' : 'border border-outline-variant text-on-surface-variant hover:bg-surface-container' }}">
                        @if ($isMonth)
                            <span class="material-symbols-outlined text-[14px]">check</span>
                        @endif
                        Bulan Ini
                    </a>
                </div>
            </div>

            {{-- Custom Date & Search Form --}}
            <form method="GET" action="{{ route('marbot.kas.index') }}" id="form-filter-kas-tunai"
                  onsubmit="sessionStorage.setItem('scroll_ke_riwayat', '1')"
                  class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end pt-3.5 border-t border-outline-variant/60">
                <div class="lg:col-span-3">
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1.5 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">calendar_today</span>
                        <span>Dari Tanggal</span>
                    </label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}"
                           class="w-full h-[46px] px-3.5 py-2.5 border border-outline-variant rounded-xl text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all cursor-pointer [color-scheme:light] [&::-webkit-calendar-picker-indicator]:cursor-pointer [&::-webkit-calendar-picker-indicator]:opacity-100 [&::-webkit-calendar-picker-indicator]:brightness-0 [&::-webkit-calendar-picker-indicator]:p-1 [&::-webkit-calendar-picker-indicator]:mr-0.5">
                </div>
                <div class="lg:col-span-3">
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1.5 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">event</span>
                        <span>Sampai Tanggal</span>
                    </label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}"
                           class="w-full h-[46px] px-3.5 py-2.5 border border-outline-variant rounded-xl text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all cursor-pointer [color-scheme:light] [&::-webkit-calendar-picker-indicator]:cursor-pointer [&::-webkit-calendar-picker-indicator]:opacity-100 [&::-webkit-calendar-picker-indicator]:brightness-0 [&::-webkit-calendar-picker-indicator]:p-1 [&::-webkit-calendar-picker-indicator]:mr-0.5">
                </div>
                <div class="lg:col-span-4">
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1.5 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">search</span>
                        <span>Cari Keterangan</span>
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[18px] text-on-surface-variant absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="mis. Infak Jumat, beli sabun..."
                               class="w-full h-[46px] pl-10 pr-3.5 py-2.5 border border-outline-variant rounded-xl text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all">
                    </div>
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-transparent select-none mb-1.5" aria-hidden="true">&nbsp;</label>
                    <div class="flex items-center gap-2">
                        <button type="submit"
                                class="flex-1 h-[46px] min-h-[46px] px-4 rounded-full font-bold text-xs bg-primary text-on-primary hover:bg-primary-container active:scale-95 transition-all flex items-center justify-center gap-1.5 shadow-xs">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">tune</span>
                            <span>Terapkan</span>
                        </button>
                        @if ($hasFilter)
                            <a href="{{ route('marbot.kas.index') }}#riwayat-transaksi"
                               class="h-[46px] min-h-[46px] px-3.5 rounded-full font-semibold text-xs border border-outline-variant text-on-surface-variant hover:text-error hover:border-error/30 hover:bg-error-container/30 active:scale-95 transition-all flex items-center justify-center gap-1 shrink-0"
                               title="Reset filter">
                                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">restart_alt</span>
                                <span class="hidden xl:inline">Reset</span>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-surface-container text-on-surface-variant">
                    <tr>
                        <th class="text-left px-4 py-3 font-semibold">Tanggal</th>
                        <th class="text-left px-4 py-3 font-semibold hidden md:table-cell">Jenis</th>
                        <th class="text-right px-4 py-3 font-semibold">Nominal</th>
                        <th class="text-left px-4 py-3 font-semibold">Keterangan</th>
                        <th class="text-center px-4 py-3 font-semibold hidden md:table-cell">Asal</th>
                        <th class="text-right px-4 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($transaksi as $trx)
                        @php $isManual = ($trx->sumber ?? '') === 'manual'; @endphp
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap text-on-surface">
                                {{ \Carbon\Carbon::parse($trx->tanggal)->format('d/m/Y') }}
                                <div class="md:hidden mt-1">
                                    <x-m3.lencana nada="{{ $trx->tipe === 'pemasukan' ? 'berhasil' : 'galat' }}">
                                        {{ $trx->tipe }}
                                    </x-m3.lencana>
                                </div>
                            </td>
                            <td class="px-4 py-3 hidden md:table-cell">
                                <x-m3.lencana nada="{{ $trx->tipe === 'pemasukan' ? 'berhasil' : 'galat' }}">
                                    {{ $trx->tipe }}
                                </x-m3.lencana>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold {{ $trx->tipe === 'pemasukan' ? 'text-success' : 'text-error' }}">
                                {{ $rupiah($trx->nominal) }}
                            </td>
                            <td class="px-4 py-3 text-on-surface">{{ $trx->keterangan }}</td>
                            <td class="px-4 py-3 text-center text-xs text-on-surface-variant hidden md:table-cell">
                                {{ $isManual ? 'Manual' : 'Otomatis' }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if ($isManual)
                                    <button type="button"
                                        @click="edit = { id: {{ $trx->id }}, tanggal: '{{ \Carbon\Carbon::parse($trx->tanggal)->toDateString() }}', tipe: '{{ $trx->tipe }}', nominal: '{{ (int) $trx->nominal }}', keterangan: '{{ addslashes($trx->keterangan) }}', url: '{{ route('marbot.kas.update', $trx->id) }}' }; modalEdit = true"
                                        class="p-2 min-w-[44px] min-h-[44px] rounded-lg text-primary hover:bg-surface-container transition-colors" aria-label="Ubah" title="Ubah">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </button>
                                    <form action="{{ route('marbot.kas.destroy', $trx->id) }}" method="POST" class="inline"
                                          onsubmit="return konfirmasiHapusForm(this, 'Hapus transaksi ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 min-w-[44px] min-h-[44px] rounded-lg text-error hover:bg-error-container transition-colors" aria-label="Hapus" title="Hapus">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                @else
                                    <span class="text-xs text-on-surface-variant flex items-center justify-end h-[44px]">terkunci</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8">
                                <x-m3.keadaan-kosong ikon="receipt_long" judul="Belum ada transaksi" penjelasan="Belum ada transaksi kas tunai." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $transaksi->fragment('riwayat-transaksi')->links() }}
    </div>

    {{-- Modal ubah --}}
    <div x-show="modalEdit" x-transition x-cloak style="background-color: rgba(28,28,24,0.6);" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click.outside="modalEdit = false" class="bg-surface rounded-2xl shadow-xl border border-outline-variant max-w-lg w-full p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-on-surface">Ubah Transaksi Kas Tunai</h3>
                <button type="button" @click="modalEdit = false" class="text-on-surface-variant hover:text-on-surface min-w-[44px] min-h-[44px] flex items-center justify-center rounded-full hover:bg-surface-container">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <form :action="edit.url" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Tanggal</label>
                    <input type="date" name="tanggal" x-model="edit.tanggal" max="{{ now()->toDateString() }}" required
                           class="w-full h-[44px] px-3.5 py-2 border border-outline-variant rounded-xl text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary cursor-pointer [color-scheme:light] [&::-webkit-calendar-picker-indicator]:cursor-pointer [&::-webkit-calendar-picker-indicator]:opacity-100 [&::-webkit-calendar-picker-indicator]:brightness-0 [&::-webkit-calendar-picker-indicator]:p-1 [&::-webkit-calendar-picker-indicator]:mr-0.5">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Jenis</label>
                    <select name="tipe" x-model="edit.tipe" required class="w-full h-[44px] pl-3.5 pr-10 py-2 border border-outline-variant rounded-lg text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                        <option value="pemasukan">Pemasukan</option>
                        <option value="pengeluaran">Pengeluaran</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Nominal (Rp)</label>
                    <input type="number" name="nominal" x-model="edit.nominal" min="1" required
                           class="w-full h-[44px] pl-3.5 pr-10 py-2 border border-outline-variant rounded-lg text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Keterangan</label>
                    <input type="text" name="keterangan" x-model="edit.keterangan" required maxlength="255"
                           class="w-full h-[44px] pl-3.5 pr-10 py-2 border border-outline-variant rounded-lg text-sm bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <x-m3.tombol jenis="teks" type="button" @click="modalEdit = false">Batal</x-m3.tombol>
                    <x-m3.tombol jenis="utama" type="submit">Simpan Perubahan</x-m3.tombol>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL SALDO TIDAK CUKUP (Alpine.js Overlay - Google Material Design 3) --}}
    <div
        x-show="showModalSaldo"
        x-cloak
        class="fixed inset-0 z-[70] flex items-center justify-center bg-black/60 backdrop-blur-xs p-4 overflow-y-auto"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click.self="showModalSaldo = false"
        @keydown.escape.window="showModalSaldo = false"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalSaldoKurangTunaiTitle"
        aria-describedby="modalSaldoKurangTunaiDesc"
    >
        <div
            x-show="showModalSaldo"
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
                <div class="w-12 h-12 rounded-2xl bg-error-container text-error flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[24px]">account_balance_wallet</span>
                </div>
                <div class="min-w-0">
                    <h3 id="modalSaldoKurangTunaiTitle" class="font-serif font-bold text-lg text-on-surface truncate">
                        Saldo Tidak Cukup
                    </h3>
                    <p class="text-xs text-on-surface-variant truncate">
                        Transaksi pengeluaran belum tersimpan
                    </p>
                </div>
            </div>

            <div class="p-6 space-y-4">
                <p id="modalSaldoKurangTunaiDesc" class="text-sm text-on-surface-variant leading-relaxed" x-text="pesanSaldo"></p>

                <div class="p-3.5 rounded-2xl bg-surface-container border border-outline-variant/60 flex items-start gap-2.5 text-xs text-on-surface-variant">
                    <span class="material-symbols-outlined text-error text-[18px] shrink-0 mt-0.5">info</span>
                    <span class="leading-relaxed">
                        Catat pengeluaran paling banyak sebesar saldo kas tunai yang tersedia.
                    </span>
                </div>
            </div>

            <div class="px-6 py-4 border-t border-outline-variant/60 bg-surface-container-low flex items-center justify-end gap-2.5">
                <x-m3.tombol jenis="utama" ukuran="standar" type="button" @click="showModalSaldo = false">
                    Mengerti
                </x-m3.tombol>
            </div>
        </div>
    </div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const target = document.getElementById('riwayat-transaksi');
        if (!target) return;

        const hasFilterQuery = {{ request()->hasAny(['start_date', 'end_date', 'q', 'page']) ? 'true' : 'false' }};
        const hasSessionFlag = sessionStorage.getItem('scroll_ke_riwayat') === '1';
        const hasHash = window.location.hash === '#riwayat-transaksi';

        if (hasSessionFlag || hasHash || hasFilterQuery) {
            sessionStorage.removeItem('scroll_ke_riwayat');
            const preferReduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            setTimeout(function () {
                target.scrollIntoView({ behavior: preferReduceMotion ? 'auto' : 'smooth', block: 'start' });
            }, 60);
        }
    });
</script>
</div>

@endsection
