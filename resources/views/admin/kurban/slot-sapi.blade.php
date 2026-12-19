@extends('layouts.panel')

@section('title', 'Slot Sapi Kurban - DKM Hub Admin')
@section('page-title', 'Slot Sapi Kurban')
@section('page-subtitle', 'Alokasi multi-slot shohibul per ekor sapi dan penanganan sapi gantung')

@section('content')
<div x-data="{ memuat: false }" class="space-y-6">

    <div x-show="memuat" x-cloak class="mb-4">
        <x-m3.keadaan-memuat baris="3" />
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

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <x-m3.kartu class="p-5">
            <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Kapasitas slot per ekor sapi</p>
            <p class="text-2xl font-bold text-on-surface">{{ $kuota ?: 0 }} <span class="text-sm font-medium text-on-surface-variant">slot</span></p>
            <p class="text-xs text-on-surface-variant mt-1">Sumber: Pengaturan Sistem (alokasi sapi)</p>
        </x-m3.kartu>
        <x-m3.kartu class="p-5">
            <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Total ekor sapi terdata</p>
            <p class="text-2xl font-bold text-on-surface">{{ $daftarSapi->count() ?: 0 }}</p>
            <p class="text-xs text-on-surface-variant mt-1">Seluruh kelompok sapi</p>
        </x-m3.kartu>
        <x-m3.kartu class="p-5">
            <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Sapi gantung (belum penuh)</p>
            <p class="text-2xl font-bold text-warning">{{ $sapiGantung->count() ?: 0 }}</p>
            <p class="text-xs text-on-surface-variant mt-1">Memerlukan penanganan atau subsidi</p>
        </x-m3.kartu>
    </div>

    {{-- Usulan penempatan --}}
    <x-m3.kartu class="p-6 mb-6">
        <h2 class="text-base sm:text-lg font-bold text-primary mb-1">Usulan Penempatan Slot</h2>
        <p class="text-xs text-on-surface-variant mb-4">Sistem mengusulkan ekor sapi (pilihan terbaik berdasarkan sisa slot) atau membuka ekor baru bila tidak ada yang cukup. Usulan ini dapat disetujui atau diubah oleh pengurus.</p>

        <form method="GET" action="{{ request()->is('admin*') ? route('admin.kurban.slot-sapi') : route('kurban.slot-sapi') }}" class="flex flex-wrap items-end gap-3.5">
            <div class="w-full sm:w-64">
                <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Jumlah Slot Dibutuhkan</label>
                <input type="number" name="usulan_jumlah" min="1" max="{{ $kuota }}" value="{{ request('usulan_jumlah', '') }}" placeholder="Contoh: 1 atau 2"
                    class="w-full h-[46px] min-h-[46px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60">
            </div>
            <div>
                <label class="block text-xs font-semibold text-transparent select-none mb-1.5" aria-hidden="true">&nbsp;</label>
                <button type="submit" class="h-[46px] min-h-[46px] px-5 rounded-full font-bold text-sm border border-outline text-on-surface bg-surface hover:bg-surface-container-high transition-colors inline-flex items-center gap-2 cursor-pointer shadow-xs">
                    <span class="material-symbols-outlined text-[18px]">recommend</span>
                    <span>Minta Usulan</span>
                </button>
            </div>
        </form>

        @if ($usulan)
            @isset($usulan['error'])
                <div class="mt-4 p-4 rounded-xl bg-error-container text-error text-sm">
                    {{ $usulan['error'] }}
                </div>
            @else
                <div class="mt-4 rounded-xl border border-success-container bg-success-container p-4 text-sm text-on-surface">
                    <p class="font-semibold text-success flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">check_circle</span>
                        Usulan: {{ $usulan['kelompok'] }}
                        <span class="text-xs font-medium text-success">({{ $usulan['jenis'] === 'sapi_ada' ? 'sapi yang ada' : 'buka sapi baru' }})</span>
                    </p>
                    <p class="text-on-surface-variant mt-1">{{ $usulan['alasan'] }}</p>
                    <p class="text-on-surface-variant mt-1">
                        Sisa slot: {{ $usulan['sisa_sebelum'] }} &rarr; {{ $usulan['sisa_sesudah'] }}
                        ({{ $usulan['jumlah_slot'] }} slot ditempatkan)
                    </p>
                    @if (! empty($usulan['alternatif']))
                        <p class="text-xs text-on-surface-variant mt-2">Alternatif lain:
                            @foreach ($usulan['alternatif'] as $alt)
                                <span class="inline-block px-2 py-0.5 rounded bg-surface border border-outline-variant mr-1">{{ $alt['kelompok'] }} (sisa {{ $alt['sisa'] }})</span>
                            @endforeach
                        </p>
                    @endif
                </div>
            @endisset
        @endif
    </x-m3.kartu>

    {{-- Form alokasi slot baru -- HANYA super_admin (backend juga dikunci sama,
         lihat routes/web.php grup posko/kurban/slot-sapi). Marbot cuma boleh
         lihat usulan & status (ketentuan PRD sejak awal), jadi form ini tidak
         pernah boleh dirender untuk marbot sama sekali -- bukan cuma disabled,
         supaya tidak menampilkan aksi yang kelihatan bisa dipakai padahal
         backend-nya selalu menolak (403). --}}
    @if (auth()->user()->hasRole('super_admin'))
    <x-m3.kartu class="p-6 mb-6">
        <div class="flex items-center gap-2 mb-4">
            <span class="material-symbols-outlined text-primary text-[22px]">group_add</span>
            <h2 class="text-base sm:text-lg font-bold text-primary">Tempatkan Slot Shohibul</h2>
        </div>
        <form method="POST" action="{{ route('kurban.slot-sapi.alokasi') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 items-end">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-on-surface-variant mb-1.5 truncate" title="Kelompok Sapi">
                    Kelompok Sapi <span class="font-normal text-on-surface-variant/70 text-[11px]">(opsional)</span>
                </label>
                <input type="text" name="kelompok" value="{{ old('kelompok', $usulan['kelompok'] ?? '') }}" placeholder="Kosong = ekor baru"
                    class="w-full h-[46px] min-h-[46px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60 placeholder:text-on-surface-variant/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-on-surface-variant mb-1.5 truncate" title="Nama Shohibul">
                    Nama Shohibul <span class="text-error">*</span>
                </label>
                <input type="text" name="nama_shohibul" value="{{ old('nama_shohibul', '') }}" placeholder="Nama shohibul" required
                    class="w-full h-[46px] min-h-[46px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60 placeholder:text-on-surface-variant/50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-on-surface-variant mb-1.5 truncate" title="Jumlah Slot">
                    Jumlah Slot <span class="text-error">*</span>
                </label>
                <input type="number" name="jumlah_slot" min="1" max="{{ $kuota }}" value="{{ old('jumlah_slot', 1) }}" required
                    class="w-full h-[46px] min-h-[46px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60">
            </div>
            <div>
                <label class="block text-xs font-semibold text-on-surface-variant mb-1.5 truncate" title="Opsi Daging">
                    Opsi Daging
                </label>
                <div class="relative">
                    <select name="opsi_daging" class="w-full h-[46px] min-h-[46px] pl-3.5 pr-10 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60 appearance-none cursor-pointer">
                        <option value="sepertiga" {{ old('opsi_daging') == 'sepertiga' ? 'selected' : '' }}>Sepertiga (1/3)</option>
                        <option value="paha" {{ old('opsi_daging') == 'paha' ? 'selected' : '' }}>Paha (Maksimal)</option>
                        <option value="diserahkan" {{ old('opsi_daging') == 'diserahkan' ? 'selected' : '' }}>Diserahkan Semua</option>
                    </select>
                    <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]" aria-hidden="true">expand_more</span>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-transparent select-none mb-1.5" aria-hidden="true">&nbsp;</label>
                <button type="submit" class="w-full h-[46px] min-h-[46px] px-5 rounded-full font-bold text-sm bg-primary text-on-primary hover:bg-primary-container active:scale-[0.98] transition-all inline-flex items-center justify-center gap-2 shadow-xs cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">add_task</span>
                    <span>Alokasikan</span>
                </button>
            </div>
        </form>
    </x-m3.kartu>
    @else
    <x-m3.kartu class="p-5 mb-6 flex items-center gap-3 bg-surface-container-low">
        <span class="material-symbols-outlined text-on-surface-variant text-[22px]">info</span>
        <p class="text-sm text-on-surface-variant">Penempatan slot shohibul hanya bisa dilakukan pengurus. Bapak/Ibu bisa melihat usulan dan status di bawah ini.</p>
    </x-m3.kartu>
    @endif

    {{-- Daftar sapi --}}
    <x-m3.kartu class="p-0 overflow-hidden mb-6">
        <div class="px-5 py-4 border-b border-outline-variant bg-surface">
            <h2 class="text-base font-bold text-primary flex items-center gap-2">
                <span class="material-symbols-outlined text-[20px]">format_list_bulleted</span>
                Status Slot per Ekor Sapi
            </h2>
        </div>
        @if ($daftarSapi->isEmpty())
            <div class="p-6">
                <x-m3.keadaan-kosong judul="Belum ada slot sapi" penjelasan="Belum ada data slot atau kelompok sapi yang ditempatkan." ikon="sapi">
                    <x-m3.tombol jenis="kedua" onclick="document.querySelector('input[name=nama_shohibul]')?.focus()">
                        Tambah Shohibul
                    </x-m3.tombol>
                </x-m3.keadaan-kosong>
            </div>
        @else
            <div class="divide-y divide-outline-variant bg-surface">
                @foreach ($daftarSapi as $sapi)
                    <div class="px-5 py-4 hover:bg-surface-container-low transition-colors">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="font-semibold text-on-surface">{{ $sapi['kelompok'] }}</span>
                            @if ($sapi['is_full'])
                                <x-m3.lencana nada="berhasil">PENUH {{ $sapi['terisi'] }}/{{ $sapi['kuota'] }}</x-m3.lencana>
                            @else
                                <x-m3.lencana nada="menunggu">GANTUNG {{ $sapi['terisi'] }}/{{ $sapi['kuota'] }}</x-m3.lencana>
                            @endif
                            <span class="text-xs text-on-surface-variant">sisa {{ $sapi['sisa'] }} slot</span>
                            <a href="{{ route('admin.kurban.slot-sapi', ['kelompok' => $sapi['kelompok']]) }}" class="ml-auto">
                                <x-m3.tombol jenis="teks" aria-label="Kelola Kelompok {{ $sapi['kelompok'] }}">
                                    <span class="material-symbols-outlined text-[18px]">settings</span> Kelola
                                </x-m3.tombol>
                            </a>
                        </div>
                        <div class="mt-3 h-2 bg-surface-container-high rounded-full overflow-hidden">
                            <div class="h-full bg-primary" style="width: {{ $sapi['kuota'] > 0 ? round(($sapi['terisi'] / $sapi['kuota']) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-m3.kartu>

    @if ($terpilih)
        @php($sisa = $terpilih['sisa'])
        <x-m3.kartu class="p-0 overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-outline-variant bg-surface">
                <h2 class="text-base font-bold text-primary">Detail {{ $terpilih['kelompok'] }} ({{ $terpilih['terisi'] }}/{{ $terpilih['kuota'] }} slot)</h2>
            </div>

            <!-- Mobile View (Cards) -->
            <div class="block md:hidden p-4 space-y-3 bg-surface-container-low">
                @forelse ($terpilih['slots'] as $slot)
                    <div class="bg-surface rounded-xl p-4 border border-outline-variant flex flex-col gap-2">
                        <div class="flex justify-between items-start gap-2">
                            <div>
                                <span class="text-xs font-mono font-bold text-primary">Slot {{ $slot->nomor_slot ?? '-' }}</span>
                                <p class="font-bold text-on-surface text-sm">{{ $slot->nama_shohibul }}</p>
                            </div>
                            <x-m3.lencana nada="netral">{{ $slot->status }}</x-m3.lencana>
                        </div>
                        <div class="text-xs text-on-surface-variant grid grid-cols-2 gap-2 pt-2 border-t border-outline-variant">
                            <div>
                                <span class="block uppercase tracking-wider text-xs opacity-70">Jumlah</span>
                                <span class="font-semibold text-on-surface">{{ $slot->jumlah_slot }} slot</span>
                            </div>
                            <div>
                                <span class="block uppercase tracking-wider text-xs opacity-70">Opsi Daging</span>
                                <span class="font-semibold text-on-surface capitalize">{{ $slot->opsi_daging }}</span>
                            </div>
                        </div>
                    </div>
                @empty
                    <x-m3.keadaan-kosong judul="Belum ada slot" penjelasan="Kelompok ini belum memiliki slot shohibul." ikon="inbox">
                        <x-m3.tombol jenis="kedua" onclick="document.querySelector('input[name=nama_shohibul]')?.focus()">
                            Tambah Shohibul
                        </x-m3.tombol>
                    </x-m3.keadaan-kosong>
                @endforelse
            </div>

            <!-- Desktop View (Table) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead class="bg-surface-container-low text-on-surface-variant text-xs uppercase tracking-wider border-b border-outline-variant">
                        <tr>
                            <th class="px-5 py-3">Slot</th>
                            <th class="px-5 py-3">Shohibul</th>
                            <th class="px-5 py-3">Jumlah</th>
                            <th class="px-5 py-3 hidden lg:table-cell">Opsi Daging</th>
                            <th class="px-5 py-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant bg-surface">
                        @forelse ($terpilih['slots'] as $slot)
                            <tr class="hover:bg-surface-container-low transition-colors">
                                <td class="px-5 py-3 font-mono font-semibold text-primary text-xs">{{ $slot->nomor_slot ?? '-' }}</td>
                                <td class="px-5 py-3 font-semibold text-on-surface">{{ $slot->nama_shohibul }}</td>
                                <td class="px-5 py-3 text-on-surface">{{ $slot->jumlah_slot }} slot</td>
                                <td class="px-5 py-3 text-on-surface capitalize hidden lg:table-cell">{{ $slot->opsi_daging }}</td>
                                <td class="px-5 py-3 text-right">
                                    <x-m3.lencana nada="netral">{{ $slot->status }}</x-m3.lencana>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8">
                                    <x-m3.keadaan-kosong judul="Belum ada slot" penjelasan="Kelompok ini belum memiliki slot shohibul." ikon="inbox">
                                        <x-m3.tombol jenis="kedua" onclick="document.querySelector('input[name=nama_shohibul]')?.focus()">
                                            Tambah Shohibul
                                        </x-m3.tombol>
                                    </x-m3.keadaan-kosong>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-5 border-t border-outline-variant">
                @if (auth()->user()->hasRole('super_admin'))
                {{-- Subsidi sisa slot --}}
                <form method="POST" action="{{ route('kurban.slot-sapi.subsidi') }}" class="space-y-4 bg-surface-container-low p-5 rounded-2xl border border-outline-variant flex flex-col justify-between shadow-xs">
                    @csrf
                    <input type="hidden" name="kelompok" value="{{ $terpilih['kelompok'] }}">
                    <div class="space-y-3">
                        <div>
                            <h3 class="font-bold text-on-surface text-sm flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[18px] text-primary">volunteer_activism</span>
                                Subsidi Slot Kosong
                            </h3>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed">Tutup sisa {{ $sisa }} slot atas nama Hamba Allah (hak daging diserahkan ke mustahik).</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Nama Donatur (Opsional)</label>
                            <input type="text" name="nama_donatur" placeholder="Hamba Allah"
                                class="w-full h-[46px] min-h-[46px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60 placeholder:text-on-surface-variant/50">
                        </div>
                    </div>
                    <div class="pt-3 border-t border-outline-variant/60">
                        <button type="submit" class="w-full h-[44px] min-h-[44px] px-4 rounded-full font-bold text-sm border border-outline text-on-surface bg-surface hover:bg-surface-container-high transition-colors inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:pointer-events-none" {{ $sisa <= 0 ? 'disabled' : '' }}>
                            <span class="material-symbols-outlined text-[18px]">volunteer_activism</span>
                            <span>Subsidi Sisa Slot</span>
                        </button>
                    </div>
                </form>

                {{-- Konversi ke kambing --}}
                <form method="POST" action="{{ route('kurban.slot-sapi.konversi') }}" class="space-y-4 bg-surface-container-low p-5 rounded-2xl border border-outline-variant flex flex-col justify-between shadow-xs">
                    @csrf
                    <input type="hidden" name="kelompok" value="{{ $terpilih['kelompok'] }}">
                    <div class="space-y-3">
                        <div>
                            <h3 class="font-bold text-on-surface text-sm flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[18px] text-primary">swap_horiz</span>
                                Konversi Slot ke Kambing
                            </h3>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed">1 slot sapi menjadi 1 ekor kambing (pendaftaran baru).</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Jumlah Slot</label>
                            <input type="number" name="jumlah_slot" min="1" max="{{ $kuota }}" value="1"
                                class="w-full h-[46px] min-h-[46px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Paket Kambing</label>
                            <div class="relative">
                                <select name="tipe_paket" class="w-full h-[46px] min-h-[46px] pl-3.5 pr-10 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60 appearance-none cursor-pointer">
                                    <option value="standar">Kambing standar</option>
                                    <option value="premium">Kambing premium</option>
                                </select>
                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]" aria-hidden="true">expand_more</span>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Status Pembayaran</label>
                            <div class="relative">
                                <select name="status_pembayaran" class="w-full h-[46px] min-h-[46px] pl-3.5 pr-10 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60 appearance-none cursor-pointer">
                                    <option value="belum_bayar">Belum bayar</option>
                                    <option value="menunggu_verifikasi">Menunggu verifikasi</option>
                                    <option value="lunas">Lunas</option>
                                </select>
                                <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant text-[20px]" aria-hidden="true">expand_more</span>
                            </div>
                        </div>
                    </div>
                    <div class="pt-3 border-t border-outline-variant/60">
                        <button type="submit" class="w-full h-[44px] min-h-[44px] px-4 rounded-full font-bold text-sm border border-outline text-on-surface bg-surface hover:bg-surface-container-high transition-colors inline-flex items-center justify-center gap-2 cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">swap_horiz</span>
                            <span>Konversi</span>
                        </button>
                    </div>
                </form>

                {{-- Reshuffle slot --}}
                <form method="POST" action="{{ route('kurban.slot-sapi.reshuffle') }}" class="space-y-4 bg-surface-container-low p-5 rounded-2xl border border-outline-variant flex flex-col justify-between shadow-xs">
                    @csrf
                    <input type="hidden" name="kelompok_asal" value="{{ $terpilih['kelompok'] }}">
                    <div class="space-y-3">
                        <div>
                            <h3 class="font-bold text-on-surface text-sm flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[18px] text-primary">move_up</span>
                                Pindahkan atau Pecah Slot
                            </h3>
                            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed">Pindahkan slot dari {{ $terpilih['kelompok'] }} ke ekor sapi lain.</p>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Kelompok Tujuan <span class="text-error">*</span></label>
                            <input type="text" name="kelompok_tujuan" placeholder="Contoh: SAPI-2026-02" required
                                class="w-full h-[46px] min-h-[46px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60 placeholder:text-on-surface-variant/50">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-on-surface-variant mb-1.5">Jumlah Slot <span class="text-error">*</span></label>
                            <input type="number" name="jumlah_slot" min="1" max="{{ $kuota }}" value="1" required
                                class="w-full h-[46px] min-h-[46px] px-3.5 py-2.5 rounded-xl border border-outline bg-surface text-on-surface text-sm transition-all focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 hover:border-on-surface-variant/60">
                        </div>
                    </div>
                    <div class="pt-3 border-t border-outline-variant/60">
                        <button type="submit" class="w-full h-[44px] min-h-[44px] px-4 rounded-full font-bold text-sm border border-outline text-on-surface bg-surface hover:bg-surface-container-high transition-colors inline-flex items-center justify-center gap-2 cursor-pointer">
                            <span class="material-symbols-outlined text-[18px]">move_up</span>
                            <span>Pindahkan</span>
                        </button>
                    </div>
                </form>
                @else
                <x-m3.kartu class="p-5 bg-surface-container-low flex flex-col items-center justify-center text-center gap-2 md:col-span-3">
                    <span class="material-symbols-outlined text-on-surface-variant text-[22px]">info</span>
                    <p class="text-sm text-on-surface-variant">Subsidi, konversi, dan pemindahan slot hanya bisa dilakukan pengurus.</p>
                </x-m3.kartu>
                @endif
            </div>
        </x-m3.kartu>
    @endif

</div>
@endsection
