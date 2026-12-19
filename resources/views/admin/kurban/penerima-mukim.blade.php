@extends('layouts.panel')

@section('title', 'Penerima Kurban: Jemaah Mukim - DKM Hub Admin')
@section('page-title', 'Penerima Kurban (Jemaah Mukim)')
@section('page-subtitle', 'Terbitkan surat pengambilan pembagian daging kurban untuk warga mukim')

@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="{ memuat: false }">

    <div x-show="memuat" x-cloak class="mb-4">
        <x-m3.keadaan-memuat baris="3" />
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-primary/70">Modul Kurban</p>
            <h1 class="mt-1 text-2xl sm:text-3xl font-bold text-primary">Penerima dari Jemaah Mukim</h1>
            <p class="mt-1 text-sm text-on-surface-variant">
                Warga mukim (data <span class="font-semibold">Jemaah Mukim</span>) dapat ikut menerima pembagian
                daging kurban bersama dengan data mustahik.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <x-m3.tombol jenis="secondary" ukuran="aksi" href="{{ route('admin.mukim.index') }}" ikon="manage_accounts">
                Kelola Data Mukim
            </x-m3.tombol>
        </div>
    </div>

    @if (session('success'))
        <x-m3.kartu class="bg-success-container border-success text-success mb-6 flex items-center gap-3 p-4">
            <span class="material-symbols-outlined text-[20px]">check_circle</span>
            <span class="text-sm font-semibold">{{ session('success') }}</span>
        </x-m3.kartu>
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

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-m3.kartu class="p-5">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-on-surface-variant">Jemaah Mukim</p>
            <p class="mt-2 text-3xl font-bold text-primary">{{ number_format($statistik['mukim'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-on-surface-variant">{{ number_format($statistik['mukim_jiwa'], 0, ',', '.') }} jiwa terdata</p>
        </x-m3.kartu>
        <x-m3.kartu class="p-5">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-on-surface-variant">Sudah Ambil Daging</p>
            <p class="mt-2 text-3xl font-bold text-success">{{ number_format($statistik['sudah_kupon'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-on-surface-variant">Sudah mengambil daging</p>
        </x-m3.kartu>
        <x-m3.kartu class="p-5">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-on-surface-variant">Belum Menerima</p>
            <p class="mt-2 text-3xl font-bold text-warning">{{ number_format($statistik['belum_kupon'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-on-surface-variant">Masih menunggu pembagian</p>
        </x-m3.kartu>
        <x-m3.kartu class="p-5">
            <p class="text-xs font-bold uppercase tracking-[0.12em] text-on-surface-variant">Surat Pengambilan Mukim</p>
            <p class="mt-2 text-3xl font-bold text-primary">{{ number_format($statistik['kupon_jemaah'], 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-on-surface-variant">{{ number_format($statistik['kupon_aktif'], 0, ',', '.') }} masih aktif</p>
        </x-m3.kartu>
    </div>

    {{-- Pencarian (form terpisah: TIDAK boleh bersarang di dalam form surat pengambilan) --}}
    <form method="GET" action="{{ route('admin.kurban.penerima') }}"
          class="flex flex-wrap items-end gap-3 rounded-2xl border border-outline-variant bg-surface p-4 shadow-sm">
        <div class="flex-1 min-w-[220px]">
            <x-m3.isian class="w-full" nama="q" label="Cari mukim" petunjuk="Nama, kontak, atau alamat" nilai="{{ $cari }}" />
        </div>
        <x-m3.tombol jenis="kedua" type="submit">
            <span class="material-symbols-outlined text-[18px]">search</span>
            Cari
        </x-m3.tombol>
        @if ($cari !== '')
            <a href="{{ route('admin.kurban.penerima') }}" class="inline-flex">
                <x-m3.tombol jenis="teks">Reset</x-m3.tombol>
            </a>
        @endif
    </form>

    {{-- Form terbitkan surat pengambilan --}}
    <form action="{{ route('admin.kurban.penerima.terbitkan') }}" method="POST"
          class="space-y-5 rounded-2xl border border-outline-variant bg-surface p-6 shadow-sm">
        @csrf

        <div class="flex items-center gap-3 pb-4 border-b border-outline-variant">
            <div class="w-10 h-10 rounded-xl bg-primary-container text-on-primary-container flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[20px]">local_activity</span>
            </div>
            <div>
                <h2 class="text-xl font-bold text-primary">Terbitkan Surat Pengambilan untuk Mukim</h2>
                <p class="text-sm text-on-surface-variant">
                    Pilih hewan kurban, lalu centang penerima. Jatah dihitung otomatis dari berat bersih kurban
                    dibagi jumlah penerima terpilih.
                </p>
            </div>
        </div>

        <div class="grid gap-5 md:grid-cols-3">
            <div class="md:col-span-2">
                <label class="block text-sm font-semibold text-on-surface mb-1.5">Hewan Kurban <span class="text-error">*</span></label>
                <select name="kurban_id" required
                        class="w-full min-h-[44px] px-3 py-2.5 rounded-[12px] border border-outline-variant bg-surface text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm">
                    <option value="">- pilih kurban -</option>
                    @foreach ($daftarKurban as $k)
                        <option value="{{ $k->id }}" {{ old('kurban_id') == $k->id ? 'selected' : '' }}>
                            {{ $k->tracking_code }} · {{ ucfirst($k->jenis_hewan) }} {{ $k->tipe_paket }} ·
                            {{ $k->atas_nama }} · berat bersih: {{ (float) $k->berat_bersih > 0 ? number_format((float) $k->berat_bersih, 2, ',', '.') . ' kg' : 'BELUM DIISI' }}
                        </option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-on-surface-variant">Berat bersih diambil dari data kurban; bila belum diisi, penerbitan surat pengambilan tidak dapat diproses.</p>
            </div>
            <div>
                <x-m3.isian class="w-full" nama="masa_berlaku_hari" label="Masa Berlaku Surat (hari)" jenis="number" min="1" max="60" nilai="{{ old('masa_berlaku_hari', 10) }}" />
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <x-m3.tombol jenis="kedua" type="button" onclick="pilihSemua(true)">
                Centang Semua di Halaman Ini
            </x-m3.tombol>
            <x-m3.tombol jenis="kedua" type="button" onclick="pilihSemua(false)">
                Kosongkan Centang
            </x-m3.tombol>
            <label class="flex items-center gap-2 min-h-[44px] text-sm font-semibold text-on-surface cursor-pointer">
                <input type="checkbox" name="semua_mukim" value="1" class="w-5 h-5 rounded border-outline-variant text-primary focus:ring-primary">
                <span>atau terbitkan untuk <strong class="text-primary">SEMUA mukim ({{ number_format($statistik['mukim'], 0, ',', '.') }} orang)</strong></span>
            </label>
            <div class="ml-auto">
                <x-m3.tombol jenis="utama" type="submit">
                    <span class="material-symbols-outlined text-[18px]">send</span>
                    Terbitkan Surat Pengambilan
                </x-m3.tombol>
            </div>
        </div>

        <div class="pt-4 border-t border-outline-variant text-sm font-semibold text-on-surface">
            Daftar calon penerima mukim
            @if ($cari !== '')<span class="text-on-surface-variant font-normal">- hasil pencarian "{{ $cari }}"</span>@endif
        </div>

        <!-- Mobile View (Cards) -->
        <div class="block md:hidden p-4 space-y-3 bg-surface-container-low rounded-xl">
            @forelse ($daftarMukim as $orang)
                @php
                    $kuponAktif = $orang->kupons->firstWhere('status', 'aktif');
                @endphp
                <div class="bg-surface rounded-xl p-4 border border-outline-variant flex flex-col gap-2">
                    <div class="flex justify-between items-start gap-2">
                        <label class="flex items-center gap-3 min-h-[44px] cursor-pointer">
                            <input type="checkbox" name="jemaah_ids[]" value="{{ $orang->id }}"
                                   class="chk-mukim w-5 h-5 rounded border-outline-variant text-primary focus:ring-primary">
                            <span class="font-bold text-on-surface text-sm">{{ $orang->nama }}</span>
                        </label>
                        @if ($kuponAktif)
                            <x-m3.lencana nada="berhasil">
                                Surat aktif: {{ $kuponAktif->code }}
                            </x-m3.lencana>
                        @elseif ($orang->status_penerimaan_kupon === 'sudah_terima')
                            <x-m3.lencana nada="netral">Sudah menerima</x-m3.lencana>
                        @else
                            <x-m3.lencana nada="menunggu">Belum ada surat</x-m3.lencana>
                        @endif
                    </div>
                    <div class="text-xs text-on-surface-variant grid grid-cols-2 gap-2 pt-2 border-t border-outline-variant">
                        <div>
                            <span class="block uppercase tracking-wider text-xs opacity-70">Kontak</span>
                            <span class="text-on-surface">{{ $orang->kontak_tampil ?: '-' }}</span>
                        </div>
                        <div>
                            <span class="block uppercase tracking-wider text-xs opacity-70">Tanggungan</span>
                            <span class="font-semibold text-primary">{{ (int) ($orang->tanggungan ?: 1) }} jiwa</span>
                        </div>
                    </div>
                </div>
            @empty
                <x-m3.keadaan-kosong judul="Belum ada data jemaah mukim" penjelasan="Data jemaah mukim belum tersedia atau tidak cocok dengan pencarian." ikon="inbox">
                    <a href="{{ route('admin.mukim.index') }}" class="inline-flex">
                        <x-m3.tombol jenis="kedua">Kelola Data Mukim</x-m3.tombol>
                    </a>
                </x-m3.keadaan-kosong>
            @endforelse
        </div>

        <!-- Desktop View (Table) -->
        <div class="hidden md:block overflow-x-auto rounded-xl border border-outline-variant">
            <table class="min-w-full text-sm">
                <thead class="bg-surface-container-low text-left text-xs uppercase tracking-wider text-on-surface-variant border-b border-outline-variant">
                    <tr>
                        <th class="px-4 py-3 w-12 text-center">Pilih</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3 hidden lg:table-cell">Kontak</th>
                        <th class="px-4 py-3">Tanggungan</th>
                        <th class="px-4 py-3">Status Pengambilan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant bg-surface">
                    @forelse ($daftarMukim as $orang)
                        @php
                            $kuponAktif = $orang->kupons->firstWhere('status', 'aktif');
                        @endphp
                        <tr class="hover:bg-surface-container-low transition-colors">
                            <td class="px-4 py-3 text-center">
                                <label class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] cursor-pointer">
                                    <input type="checkbox" name="jemaah_ids[]" value="{{ $orang->id }}"
                                           class="chk-mukim w-5 h-5 rounded border-outline-variant text-primary focus:ring-primary"
                                           aria-label="Pilih {{ $orang->nama }}">
                                </label>
                            </td>
                            <td class="px-4 py-3 font-semibold text-on-surface">{{ $orang->nama }}</td>
                            <td class="px-4 py-3 text-on-surface-variant hidden lg:table-cell">{{ $orang->kontak_tampil ?: '-' }}</td>
                            <td class="px-4 py-3 text-on-surface">{{ (int) ($orang->tanggungan ?: 1) }} jiwa</td>
                            <td class="px-4 py-3">
                                @if ($kuponAktif)
                                    <x-m3.lencana nada="berhasil">
                                        Surat aktif: {{ $kuponAktif->code }}
                                    </x-m3.lencana>
                                @elseif ($orang->status_penerimaan_kupon === 'sudah_terima')
                                    <x-m3.lencana nada="netral">Sudah menerima</x-m3.lencana>
                                @else
                                    <x-m3.lencana nada="menunggu">Belum ada surat</x-m3.lencana>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8">
                                <x-m3.keadaan-kosong judul="Belum ada data jemaah mukim" penjelasan="Data jemaah mukim belum tersedia atau tidak cocok dengan pencarian." ikon="inbox">
                                    <a href="{{ route('admin.mukim.index') }}" class="inline-flex">
                                        <x-m3.tombol jenis="kedua">Kelola Data Mukim</x-m3.tombol>
                                    </a>
                                </x-m3.keadaan-kosong>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $daftarMukim->links() }}
    </form>
</div>

<script>
    function pilihSemua(centang) {
        document.querySelectorAll('.chk-mukim').forEach(function (el) { el.checked = centang; });
    }
</script>
@endsection
