@extends('layouts.panel')

@section('title', 'Kalkulator Pembagian Daging Kurban - DKM Hub Admin')
@section('page-title', 'Kalkulator Pembagian Daging Kurban')
@section('page-subtitle', 'Estimasi karkas, hak pekurban, dan jatah pembagian daging per jiwa untuk warga')

@section('content')
@php
    $settings = app(\App\Services\SettingsService::class);
    $estimasiKambingBiasa = $settings->get('kurban.estimasi.kambing_biasa', 10);
    $estimasiKambingPremium = $settings->get('kurban.estimasi.kambing_premium', 14);
    $estimasiSapiPatungan = $settings->get('kurban.estimasi.sapi_patungan', 17.5);
    $estimasiSapiPerorangan = $settings->get('kurban.estimasi.sapi_perorangan', 122.5);
    $alokasiSapi = $settings->get('kurban.alokasi.sapi', 7);
    $alokasiKambing = $settings->get('kurban.alokasi.kambing', 1);
    $sepertigaPersen = $settings->get('kurban.hak.sepertiga_persen', 33.33);
    $pahaCapKg = $settings->get('kurban.hak.paha_cap_kg', 3.0);
@endphp

<div class="max-w-7xl mx-auto space-y-8" x-data="{ open: false, memuat: false }">

    <div x-show="memuat" x-cloak class="mb-4">
        <x-m3.keadaan-memuat baris="3" />
    </div>

    @if (session('success'))
        <x-m3.notifikasi tipe="success" class="mb-6">
            {{ session('success') }}
        </x-m3.notifikasi>
    @endif

    @if (session('error'))
        <x-m3.keadaan-galat judul="Ada yang belum berhasil" penjelasan="{{ session('error') }}" ikon="error" class="mb-6">
            <x-slot:aksi>
                <x-m3.tombol jenis="kedua" onclick="window.location.reload()">Muat Ulang</x-m3.tombol>
            </x-slot:aksi>
        </x-m3.keadaan-galat>
    @endif

    @if ($errors->any())
        <x-m3.keadaan-galat judul="Isian perlu diperbaiki" penjelasan="Periksa kembali isian berikut, lalu simpan ulang." ikon="error" class="mb-6">
            <ul class="list-disc list-inside text-sm space-y-1 text-left">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <x-slot:aksi>
                <x-m3.tombol jenis="kedua" onclick="window.location.reload()">Muat Ulang</x-m3.tombol>
            </x-slot:aksi>
        </x-m3.keadaan-galat>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-primary tracking-tight">Kalkulator Pembagian Daging Kurban</h1>
            <p class="text-on-surface-variant text-sm mt-1">Estimasi karkas, hak pekurban, dan jatah pembagian daging per jiwa untuk warga.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <x-m3.tombol jenis="outline" ukuran="aksi" href="{{ request()->is('admin*') ? route('admin.kurban.index') : route('kurban.admin') }}" ikon="sapi">
                Manajemen Kurban
            </x-m3.tombol>
        </div>
    </div>

    <!-- Summary Cards Kalkulasi -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <x-m3.kartu class="p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs text-on-surface-variant font-bold uppercase tracking-wider mb-1">Total Daging Bersih</p>
                    <p class="text-2xl font-bold text-primary">{{ $kalkulasi['total_daging_karkas_kg'] }} Kg</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-primary-container/20 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">scale</span>
                </div>
            </div>
            <p class="text-xs text-on-surface-variant mt-3 pt-3 border-t border-outline-variant/50">Dari {{ $kalkulasi['total_hewan'] }} hewan terdaftar</p>
        </x-m3.kartu>

        <x-m3.kartu class="p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs text-on-surface-variant font-bold uppercase tracking-wider mb-1">Hak Pekurban (1/3)</p>
                    <p class="text-2xl font-bold text-warning">{{ $kalkulasi['total_hak_pekurban_kg'] }} Kg</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-warning-container/30 text-warning flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">pie_chart</span>
                </div>
            </div>
            <p class="text-xs text-on-surface-variant mt-3 pt-3 border-t border-outline-variant/50">Total alokasi pekurban</p>
        </x-m3.kartu>

        <x-m3.kartu class="p-5 flex flex-col justify-between">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs text-on-surface-variant font-bold uppercase tracking-wider mb-1">Total Jatah Mustahik</p>
                    <p class="text-2xl font-bold text-success">{{ $kalkulasi['total_daging_mustahik_kg'] }} Kg</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-success-container/30 text-success flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">volunteer_activism</span>
                </div>
            </div>
            <p class="text-xs text-on-surface-variant mt-3 pt-3 border-t border-outline-variant/50">Siap didistribusikan</p>
        </x-m3.kartu>

        <!-- MD3 Tertiary Container for JATAH PER TANGGUNGAN (High-contrast clean white text) -->
        <x-m3.kartu class="bg-primary-container text-on-primary-container border border-outline-variant/40 p-5 flex flex-col justify-between shadow-xs">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-xs text-on-primary-container/70 font-bold uppercase tracking-wider mb-1">Jatah Per Tanggungan</p>
                    <p class="text-2xl lg:text-3xl font-bold text-on-primary-container tracking-tight">&plusmn; {{ $kalkulasi['jatah_per_poin_gram'] }} Gram</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-tertiary/15 text-on-tertiary-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[20px]">group</span>
                </div>
            </div>
            <p class="text-xs text-on-tertiary-container/80 mt-3 pt-3 border-t border-tertiary/15 leading-relaxed font-normal">
                Berdasarkan {{ number_format($kalkulasi['total_penerima_jiwa'] ?? $kalkulasi['total_mustahik_jiwa'], 0, ',', '.') }} total jiwa
                ({{ number_format($kalkulasi['total_mustahik_jiwa'], 0, ',', '.') }} mustahik +
                {{ number_format($kalkulasi['total_jemaah_jiwa'] ?? 0, 0, ',', '.') }} jemaah mukim)
            </p>
        </x-m3.kartu>
    </div>

    <!-- Form Edit Parameter Pembagian Daging & Per Jiwa -->
    <x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs">
        <button type="button" class="w-full p-5 border-b border-outline-variant/60 bg-surface-container-low flex items-center justify-between text-left transition-colors hover:bg-surface-container cursor-pointer" @click="open = !open">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-primary-container/30 text-primary flex items-center justify-center flex-shrink-0 border border-primary/20">
                    <span class="material-symbols-outlined text-[20px]">tune</span>
                </div>
                <div>
                    <h2 class="text-base font-bold text-primary">Edit Parameter Pembagian Daging &amp; Per Jiwa</h2>
                    <p class="text-xs text-on-surface-variant mt-0.5">Atur estimasi berat karkas, alokasi per bagian, dan persentase hak pekurban</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold text-primary hidden sm:inline" x-text="open ? 'Tutup Parameter' : 'Buka Parameter'">Buka Parameter</span>
                <span class="w-8 h-8 rounded-full bg-surface-container-high text-on-surface-variant flex items-center justify-center transition-transform duration-200" :class="open ? 'rotate-180' : ''">
                    <span class="material-symbols-outlined text-[18px]">expand_more</span>
                </span>
            </div>
        </button>

        <form x-show="open" x-cloak method="POST" action="{{ route('admin.pengaturan.sistem.update') }}" class="p-6 bg-surface space-y-6">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <x-m3.isian class="w-full" jenis="number" step="0.1" nama="estimasi_kambing_biasa" label="Estimasi Kambing Biasa (Kg)" nilai="{{ $estimasiKambingBiasa }}" required
                        petunjuk="Perkiraan berat daging bersih dari 1 ekor kambing ukuran standar, setelah dipotong (bukan berat hidup)." />
                </div>
                <div>
                    <x-m3.isian class="w-full" jenis="number" step="0.1" nama="estimasi_kambing_premium" label="Estimasi Kambing Premium (Kg)" nilai="{{ $estimasiKambingPremium }}" required
                        petunjuk="Sama seperti di atas, tapi untuk kambing ukuran lebih besar/gemuk (sering disebut kambing super)." />
                </div>
                <div>
                    <x-m3.isian class="w-full" jenis="number" step="0.1" nama="estimasi_sapi_patungan" label="Estimasi 1 Bagian Sapi (Kg)" nilai="{{ $estimasiSapiPatungan }}" required
                        petunjuk="1 ekor sapi biasanya dibagi 7 orang (patungan). Ini perkiraan jatah daging untuk 1 dari 7 bagian itu." />
                </div>
                <div>
                    <x-m3.isian class="w-full" jenis="number" step="0.1" nama="estimasi_sapi_perorangan" label="Estimasi Sapi Utuh (Kg)" nilai="{{ $estimasiSapiPerorangan }}" required
                        petunjuk="Perkiraan berat daging bersih kalau 1 ekor sapi dikurbankan oleh 1 orang saja (tidak patungan)." />
                </div>
                <div>
                    <x-m3.isian class="w-full" jenis="number" nama="alokasi_sapi" label="Alokasi Orang per Sapi" nilai="{{ $alokasiSapi }}" min="1" required
                        petunjuk="Maksimal berapa orang yang boleh patungan dalam 1 ekor sapi (aturan syariat: maksimal 7 orang)." />
                </div>
                <div>
                    <x-m3.isian class="w-full" jenis="number" nama="alokasi_kambing" label="Alokasi Orang per Kambing" nilai="{{ $alokasiKambing }}" min="1" required
                        petunjuk="Berapa orang per 1 ekor kambing (biasanya 1 kambing = 1 orang, tidak patungan)." />
                </div>
                <div>
                    <x-m3.isian class="w-full" jenis="number" step="0.01" nama="sepertiga_persen" label="Hak Sepertiga (%)" nilai="{{ $sepertigaPersen }}" min="0" max="100" required
                        petunjuk="Bagian daging yang menjadi hak orang yang berkurban (dianjurkan sepertiga/33%), sisanya dibagikan ke warga/mustahik." />
                </div>
                <div>
                    <x-m3.isian class="w-full" jenis="number" step="0.1" nama="paha_cap_kg" label="Maksimal Paha (Kg)" nilai="{{ $pahaCapKg }}" min="0.1" required
                        petunjuk="Batas atas berat 1 potong paha yang dibagikan, supaya pembagian ke tiap warga lebih merata." />
                </div>
            </div>

            <div class="flex justify-end pt-4 border-t border-outline-variant/60">
                <x-m3.tombol jenis="utama" type="submit" ukuran="aksi" ikon="save">
                    Simpan Parameter Daging
                </x-m3.tombol>
            </div>
        </form>
    </x-m3.kartu>

    <!-- Tabel Detail Jatah Per Warga -->
    <x-m3.kartu class="p-0 overflow-hidden border border-outline-variant/60 shadow-xs">
        <div class="p-5 sm:p-6 border-b border-outline-variant/60 bg-surface-container-low flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-base sm:text-lg font-bold text-primary">Simulasi Pembagian Daging Per KK &amp; Tanggungan Jiwa</h2>
                <p class="text-xs text-on-surface-variant mt-0.5">
                    Estimasi jatah daging berdasarkan jumlah jiwa tanggungan tiap keluarga
                    (termasuk {{ number_format($kalkulasi['total_jemaah_kk'] ?? 0, 0, ',', '.') }} KK jemaah mukim dari
                    {{ number_format($kalkulasi['total_penerima_kk'] ?? 0, 0, ',', '.') }} KK total).
                </p>
            </div>
            <x-m3.tombol jenis="kedua" ukuran="aksi" ikon="edit" href="{{ request()->is('admin*') ? route('admin.mustahik.index') : route('mustahik.index') }}">
                Edit Jiwa Warga
            </x-m3.tombol>
        </div>

        <!-- Mobile View (Cards) -->
        <div class="block md:hidden p-4 space-y-3 bg-surface-container-lowest">
            @forelse($daftarMustahik as $mst)
                <div class="bg-surface rounded-2xl p-4 border border-outline-variant/60 shadow-xs flex flex-col gap-2.5">
                    <div class="flex justify-between items-start gap-2">
                        <div>
                            <p class="font-bold text-on-surface text-sm">{{ $mst->nama }}</p>
                            <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider mt-0.5">
                                {{ $mst->kategoriMustahik->nama ?? ($mst->kategori ? ucfirst($mst->kategori) : '-') }}
                            </p>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-surface-container-high text-on-surface-variant">
                            Mustahik
                        </span>
                    </div>
                    <div class="text-xs text-on-surface-variant grid grid-cols-2 gap-2 pt-2.5 border-t border-outline-variant/60">
                        <div>
                            <span class="block uppercase tracking-wider text-[10px] font-bold text-on-surface-variant/80">Tanggungan</span>
                            <span class="font-semibold text-primary flex items-center gap-1 mt-0.5">
                                <span class="material-symbols-outlined text-[14px]">group</span>
                                {{ $mst->tanggungan ?? 1 }} Jiwa
                            </span>
                        </div>
                        <div class="text-right">
                            <span class="block uppercase tracking-wider text-[10px] font-bold text-on-surface-variant/80">Estimasi Daging</span>
                            <span class="font-bold text-primary block mt-0.5 text-sm">
                                {{ number_format(($kalkulasi['jatah_per_poin_gram'] * ($mst->tanggungan ?? 1)) / 1000, 2, ',', '.') }} Kg
                            </span>
                            <span class="text-[11px] text-on-surface-variant font-normal">({{ number_format($kalkulasi['jatah_per_poin_gram'] * ($mst->tanggungan ?? 1), 0, ',', '.') }} Gram)</span>
                        </div>
                    </div>
                </div>
            @empty
                @if(empty($daftarMukim) || $daftarMukim->isEmpty())
                    <x-m3.keadaan-kosong judul="Belum ada data penerima" penjelasan="Belum ada data mustahik maupun jemaah mukim untuk disimulasikan." ikon="inbox">
                        <x-m3.tombol jenis="kedua" ukuran="aksi" ikon="person_add" href="{{ request()->is('admin*') ? route('admin.mustahik.index') : route('mustahik.index') }}">
                            Tambah Data Mustahik
                        </x-m3.tombol>
                    </x-m3.keadaan-kosong>
                @endif
            @endforelse

            {{-- Penerima dari kalangan JEMAAH MUKIM (Mobile) --}}
            @foreach(($daftarMukim ?? collect()) as $mukim)
                @php
                    $jiwaMukim = (int) ($mukim->tanggungan ?: 1);
                @endphp
                <div class="bg-surface rounded-2xl p-4 border border-outline-variant/60 shadow-xs flex flex-col gap-2.5">
                    <div class="flex justify-between items-start gap-2">
                        <div>
                            <p class="font-bold text-on-surface text-sm">{{ $mukim->nama }}</p>
                            <p class="text-xs font-semibold text-secondary uppercase tracking-wider mt-0.5">
                                {{ \App\Models\Jemaah::STATUS[$mukim->status_mukim] ?? 'Mukim' }}
                            </p>
                        </div>
                        <!-- MD3 Tonal Assist Chip -->
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-secondary-container text-on-secondary-container">
                            Jemaah Mukim
                        </span>
                    </div>
                    <div class="text-xs text-on-surface-variant grid grid-cols-2 gap-2 pt-2.5 border-t border-outline-variant/60">
                        <div>
                            <span class="block uppercase tracking-wider text-[10px] font-bold text-on-surface-variant/80">Tanggungan</span>
                            <span class="font-semibold text-primary flex items-center gap-1 mt-0.5">
                                <span class="material-symbols-outlined text-[14px]">group</span>
                                {{ $jiwaMukim }} Jiwa
                            </span>
                        </div>
                        <div class="text-right">
                            <span class="block uppercase tracking-wider text-[10px] font-bold text-on-surface-variant/80">Estimasi Daging</span>
                            <span class="font-bold text-primary block mt-0.5 text-sm">
                                {{ number_format(($kalkulasi['jatah_per_poin_gram'] * $jiwaMukim) / 1000, 2, ',', '.') }} Kg
                            </span>
                            <span class="text-[11px] text-on-surface-variant font-normal">({{ number_format($kalkulasi['jatah_per_poin_gram'] * $jiwaMukim, 0, ',', '.') }} Gram)</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Desktop View (Table) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="bg-surface-container-low text-on-surface-variant text-xs uppercase tracking-wider border-b border-outline-variant/60">
                    <tr>
                        <th class="p-4">Nama KK</th>
                        <th class="p-4">Jenis Penerima</th>
                        <th class="p-4 hidden lg:table-cell">Kategori</th>
                        <th class="p-4 text-center">Tanggungan Jiwa</th>
                        <th class="p-4 text-right">ESTIMASI DAGING DITERIMA</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/60 bg-surface">
                    @forelse($daftarMustahik as $mst)
                        <tr class="hover:bg-surface-container-low transition-colors">
                            <td class="p-4 font-semibold text-on-surface">{{ $mst->nama }}</td>
                            <td class="p-4">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-surface-container-high text-on-surface-variant">
                                    Mustahik
                                </span>
                            </td>
                            <td class="p-4 uppercase text-xs font-bold text-on-surface-variant hidden lg:table-cell">
                                {{ $mst->kategoriMustahik->nama ?? ($mst->kategori ? ucfirst($mst->kategori) : '-') }}
                            </td>
                            <td class="p-4 text-center font-bold text-primary">
                                <span class="inline-flex items-center gap-1 bg-surface-container px-2.5 py-1 rounded-full text-xs text-primary font-semibold">
                                    <span class="material-symbols-outlined text-[14px]">group</span>
                                    {{ $mst->tanggungan ?? 1 }} Jiwa
                                </span>
                            </td>
                            <td class="p-4 text-right font-medium text-on-surface">
                                <span class="font-bold text-primary">{{ number_format(($kalkulasi['jatah_per_poin_gram'] * ($mst->tanggungan ?? 1)) / 1000, 2, ',', '.') }} Kg</span>
                                <span class="block text-xs font-normal text-on-surface-variant">({{ number_format($kalkulasi['jatah_per_poin_gram'] * ($mst->tanggungan ?? 1), 0, ',', '.') }} Gram)</span>
                            </td>
                        </tr>
                    @empty
                        @if(empty($daftarMukim) || $daftarMukim->isEmpty())
                            <tr>
                                <td colspan="5" class="py-8">
                                    <x-m3.keadaan-kosong judul="Belum ada data penerima" penjelasan="Belum ada data mustahik maupun jemaah mukim untuk disimulasikan." ikon="inbox">
                                        <x-m3.tombol jenis="kedua" ukuran="aksi" ikon="person_add" href="{{ request()->is('admin*') ? route('admin.mustahik.index') : route('mustahik.index') }}">
                                            Tambah Data Mustahik
                                        </x-m3.tombol>
                                    </x-m3.keadaan-kosong>
                                </td>
                            </tr>
                        @endif
                    @endforelse

                    {{-- Penerima dari kalangan JEMAAH MUKIM (Desktop) --}}
                    @foreach(($daftarMukim ?? collect()) as $mukim)
                        @php
                            $jiwaMukim = (int) ($mukim->tanggungan ?: 1);
                        @endphp
                        <tr class="hover:bg-surface-container-low transition-colors">
                            <td class="p-4 font-semibold text-on-surface">{{ $mukim->nama }}</td>
                            <td class="p-4">
                                <!-- MD3 Tonal Assist Chip -->
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-secondary-container text-on-secondary-container">
                                    Jemaah Mukim
                                </span>
                            </td>
                            <td class="p-4 uppercase text-xs font-bold text-secondary hidden lg:table-cell">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-surface-container-high text-on-surface-variant">
                                    {{ \App\Models\Jemaah::STATUS[$mukim->status_mukim] ?? 'MUKIM' }}
                                </span>
                            </td>
                            <td class="p-4 text-center font-bold text-primary">
                                <span class="inline-flex items-center gap-1 bg-secondary-container/40 text-on-secondary-container px-2.5 py-1 rounded-full text-xs font-semibold">
                                    <span class="material-symbols-outlined text-[14px]">group</span>
                                    {{ $jiwaMukim }} Jiwa
                                </span>
                            </td>
                            <td class="p-4 text-right font-medium text-on-surface">
                                <span class="font-bold text-primary">{{ number_format(($kalkulasi['jatah_per_poin_gram'] * $jiwaMukim) / 1000, 2, ',', '.') }} Kg</span>
                                <span class="block text-xs font-normal text-on-surface-variant">({{ number_format($kalkulasi['jatah_per_poin_gram'] * $jiwaMukim, 0, ',', '.') }} Gram)</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-m3.kartu>
</div>
@endsection
