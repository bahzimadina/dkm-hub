@extends('layouts.panel')

@section('title', 'Manajemen Shalat Jumat: Admin DKM Hub')
@section('page-title', 'Manajemen Shalat Jumat')
@section('page-subtitle', 'Kelola jadwal petugas, rekap infak, dan buat flyer promosi untuk Jumat mendatang.')

@section('content')
<!-- Alert Flash Message -->
@if (session('success'))
<div class="bg-success-container border border-success-container text-success px-4 py-3 rounded-lg relative flex items-center gap-2 mb-8 shadow-sm">
    <span class="material-symbols-outlined text-success">check_circle</span>
    <span class="text-sm font-medium">{{ session('success') }}</span>
</div>
@endif

@if ($errors->any())
<div class="bg-error-container border border-error-container text-error px-4 py-3 rounded-lg mb-8 shadow-sm">
    <ul class="list-disc list-inside text-sm">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

@unless(request()->is('admin*'))
<div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4">
    <div>
        <h1 class="text-3xl font-bold text-primary mb-2">Manajemen Shalat Jumat</h1>
        <p class="text-text-muted">Kelola jadwal petugas, rekap infak, dan buat flyer promosi untuk Jumat mendatang.</p>
    </div>
</div>
@endunless

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    
    <!-- Kolom 1 & 2: Jadwal & Keuangan -->
    <div class="lg:col-span-2 flex flex-col gap-6">
        
        <!-- Jadwal Petugas Section (Dinamis dari Database) -->
        <section class="bg-surface rounded-xl border border-border p-6 shadow-sm">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-6">
                <h2 class="text-xl font-bold text-primary">Jadwal Petugas Terdaftar</h2>
                <div class="flex items-center gap-2 w-full sm:w-auto justify-between sm:justify-end">
                    <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-2">
                        <select name="tanggal" onchange="this.form.submit()" class="px-3 py-1.5 border border-border rounded-lg text-sm bg-background text-text-main focus:outline-none focus:ring-1 focus:ring-primary">
                            <option value="semua" {{ $selectedTanggal == 'semua' ? 'selected' : '' }}>Semua Tanggal</option>
                            @foreach($daftarTanggal as $tgl)
                                <option value="{{ $tgl }}" {{ $selectedTanggal == $tgl ? 'selected' : '' }}>
                                    {{ $tgl }} {{ $tgl == $fridayDate ? '(Minggu Ini)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                    <a href="{{ request()->is('admin*') ? url('admin/petugas') : route('petugas.index') }}" class="flex items-center gap-2 text-primary border border-border rounded-lg px-3 py-1.5 hover:bg-background transition-colors text-sm font-medium">
                        <span class="material-symbols-outlined text-[18px]">edit</span> Kelola Petugas
                    </a>
                </div>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @php
                    $filteredPetugas = ($selectedTanggal && $selectedTanggal !== 'semua')
                        ? $jadwalPetugas->where('tanggal_jadwal', $selectedTanggal)
                        : $jadwalPetugas;
                @endphp
                @forelse($filteredPetugas as $petugas)
                <div class="flex items-start gap-4 p-4 border border-border rounded-lg bg-background/30">
                    <div class="w-12 h-12 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold shrink-0">
                        {{ strtoupper(substr($petugas->nama, 0, 1)) }}
                    </div>
                    <div>
                        <p class="text-xs font-bold text-text-muted uppercase tracking-wider mb-1">{{ $petugas->jabatan }}</p>
                        <p class="font-semibold text-text-main">{{ $petugas->nama }}</p>
                        <p class="text-xs text-text-muted flex items-center gap-1 mt-1">
                            <span class="material-symbols-outlined text-[14px]">call</span> {{ $petugas->kontak ?? '-' }}
                        </p>
                        <p class="text-[10px] text-text-muted mt-1 font-medium">
                            Jadwal: {{ $petugas->tanggal_jadwal }}
                        </p>
                    </div>
                </div>
                @empty
                <div class="col-span-2 p-4 border border-dashed border-border rounded-lg text-center text-sm text-text-muted">
                    Belum ada petugas terdaftar. Silakan tambah data di menu <a href="{{ request()->is('admin*') ? route('admin.petugas.index') : route('petugas.index') }}" class="text-primary font-bold underline">Kelola Petugas</a>.
                </div>
                @endforelse
            </div>
        </section>

        <!-- Rekap Infak Jumat Section -->
        <section class="bg-surface rounded-xl border border-border p-6 shadow-sm">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-primary">Rekap Infak Jumat</h2>
                <span class="text-xs font-semibold bg-background text-text-muted px-3 py-1 rounded-full border border-border">
                    {{ $infakTerakhir ? 'Jumat (' . $infakTerakhir->tanggal . ')' : 'Belum Ada Data' }}
                </span>
            </div>

            @if(!empty($tanggalKembar))
            {{-- Perbaikan 2026-09-18: tanggal dengan lebih dari satu baris rekap
                 (data lama), tekan "Hitung ulang rekap dari kas tunai" untuk
                 menggabungkannya, atau simpan rekap tanggal itu lagi. --}}
            <div class="mb-4 p-3 rounded-lg border border-secondary-container bg-warning-container text-amber-800 text-xs">
                Ada {{ count($tanggalKembar) }} tanggal dengan lebih dari satu baris rekap
                ({{ implode(', ', array_keys($tanggalKembar)) }}). Angka di bawah sudah dijumlahkan;
                tekan "Hitung ulang rekap dari kas tunai" untuk menggabungkannya menjadi satu baris per tanggal.
            </div>
            @endif
            
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                <div class="p-4 bg-primary/5 border border-primary/20 rounded-lg">
                    <p class="text-xs text-text-muted font-medium mb-1">Total Terkumpul</p>
                    <p class="text-2xl font-bold text-primary">
                        Rp {{ number_format($totalRekapTerakhir ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <div class="p-4 border border-border rounded-lg bg-background/30">
                    <p class="text-xs text-text-muted font-medium mb-1 flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">payments</span> Kotak Amal (Tunai)
                    </p>
                    <p class="text-lg font-semibold text-text-main">
                        Rp {{ number_format($totalTunaiTerakhir ?? ($infakTerakhir->jumlah_tunai ?? 0), 0, ',', '.') }}
                    </p>
                    @if(($tambahanOtomatisTerakhir ?? 0) > 0)
                        {{-- Poin 2 (2026-09-17): termasuk catatan tunai marbot/chat yang
                             belum masuk rekap manual (dihitung otomatis dari kas). --}}
                        <p class="text-[11px] text-text-muted mt-1">
                            termasuk Rp {{ number_format($tambahanOtomatisTerakhir, 0, ',', '.') }} dari catatan petugas
                        </p>
                    @endif
                </div>
                <div class="p-4 border border-border rounded-lg bg-background/30">
                    <p class="text-xs text-text-muted font-medium mb-1 flex items-center gap-1">
                        <span class="material-symbols-outlined text-[14px]">account_balance</span> Transfer Bank
                    </p>
                    <p class="text-lg font-semibold text-text-main">
                        Rp {{ number_format($totalTransferTerakhir ?? 0, 0, ',', '.') }}
                    </p>
                </div>
            </div>

            <!-- Poin 2 (2026-09-17): hitung ulang rekap dari kas tunai -->
            @hasrole('super_admin')
            <form action="{{ route('admin.jumatan.rekap.hitung-ulang') }}" method="POST" class="mb-4">
                @csrf
                <button type="submit"
                        class="w-full text-sm font-semibold border border-primary/40 text-primary rounded-lg py-2.5 hover:bg-primary/5 transition-colors flex justify-center items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">refresh</span>
                    Hitung ulang rekap dari kas tunai
                    <span class="text-[11px] font-normal text-text-muted">(entri bertanda “Infak Jumat”)</span>
                </button>
            </form>
            @endhasrole
            
            <!-- Form Entri Infak Baru (Hanya Super Admin) -->
            @hasrole('super_admin')
            <form action="{{ route('infak.store') }}" method="POST" class="p-4 border border-border rounded-lg bg-background/50 space-y-4">
                @csrf
                <h3 class="text-sm font-bold text-primary">Input Rekap Infak Baru</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-text-muted mb-1">Tanggal Jumat <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal" required class="w-full px-3 py-2 text-sm border border-border bg-surface rounded text-on-surface focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-white transition-all [&::-webkit-calendar-picker-indicator]:opacity-100 [&::-webkit-calendar-picker-indicator]:brightness-0 [&::-webkit-calendar-picker-indicator]:cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-text-muted mb-1">Jumlah Tunai (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" name="jumlah_tunai" required min="0" placeholder="0" class="w-full px-3 py-2 border border-border rounded text-sm bg-surface text-on-surface">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-text-muted mb-1">Jumlah Transfer (Rp) <span class="text-red-500">*</span></label>
                        <input type="number" name="jumlah_transfer" required min="0" placeholder="0" class="w-full px-3 py-2 border border-border rounded text-sm bg-surface text-on-surface">
                    </div>
                </div>
                <button type="submit" class="w-full text-sm font-semibold bg-primary text-surface rounded-lg py-2.5 hover:bg-primary-light transition-colors flex justify-center items-center gap-2 shadow-sm">
                    <span class="material-symbols-outlined text-[18px]">add_circle</span> Simpan Infak Jumat
                </button>
                <p class="text-[11px] text-text-muted">
                    Satu tanggal hanya punya satu baris rekap. Kalau tanggalnya sudah pernah diisi
                    (mis. setoran kedua), nilainya ditambahkan ke baris tanggal tersebut.
                </p>
            </form>
            @endhasrole

            <!-- Tabel Riwayat Rekap Infak Lengkap -->
            @if(isset($riwayatInfak) && $riwayatInfak->count() > 0)
            <div class="mt-6">
                <h3 class="text-sm font-bold text-primary mb-3">Riwayat Rekap Infak</h3>
                <div class="overflow-x-auto rounded-lg border border-border">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-background text-text-muted text-xs uppercase border-b border-border">
                            <tr>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Total Terkumpul</th>
                                <th class="px-4 py-3">Tunai</th>
                                <th class="px-4 py-3">Transfer</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @foreach($riwayatInfak as $infak)
                            @php($tunaiBaris = ($infak->jumlah_tunai ?? 0) + ($infak->kas_tunai_otomatis ?? 0))
                            <tr class="hover:bg-background/40">
                                <td class="px-4 py-3 font-medium text-text-main">{{ $infak->tanggal }}</td>
                                <td class="px-4 py-3 font-semibold text-primary">
                                    Rp {{ number_format($tunaiBaris + ($infak->jumlah_transfer ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-text-muted">
                                    Rp {{ number_format($tunaiBaris, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-text-muted">
                                    Rp {{ number_format($infak->jumlah_transfer ?? 0, 0, ',', '.') }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">
                    {{ $riwayatInfak->withQueryString()->links() }}
                </div>
            </div>
            @endif
        </section>
    </div>

    <!-- Kolom 3: Flyer Generation -->
    <div class="lg:col-span-1" x-data="flyerManager()">
        <section class="bg-surface rounded-xl border border-border p-6 shadow-sm flex flex-col">
            <h2 class="text-xl font-bold text-primary mb-2">Auto-Generate Flyer</h2>
            <p class="text-sm text-text-muted mb-4">Preview dan unduh materi promosi untuk Shalat Jumat mendatang.</p>
            
            <!-- Pilih Jadwal Tanggal -->
            <div class="mb-4">
                <label class="block text-xs font-semibold text-text-muted mb-1">Pilih Jadwal Jumat:</label>
                <select 
                    x-model="selectedDate" 
                    @change="onDateChange($event.target.value)" 
                    class="w-full px-3 py-2 border border-border rounded-lg text-sm bg-background text-text-main focus:outline-none focus:ring-1 focus:ring-primary">
                    <template x-for="tgl in availableDates" :key="tgl">
                        <option :value="tgl" x-text="tgl"></option>
                    </template>
                </select>
            </div>

            <!-- Flyer Card Preview (Persis Ukuran & Proporsi Marbot Asli & PDF) -->
            <div id="flyerCard" class="bg-[#1e293b] border border-slate-700/80 rounded-2xl mb-6 p-6 text-center text-white flex flex-col justify-center gap-4 shadow-xl relative overflow-hidden">
                <div class="absolute top-0 left-0 right-0 h-1.5" style="background-color: {{ $warnaFlyer['aksen'] ?? '#E9C176' }};"></div>

                <div class="pt-1">
                    <div class="inline-block text-[10px] font-bold tracking-[0.2em] mb-2 px-3 py-0.5 rounded-full"
                         style="color: {{ $warnaFlyer['aksen'] ?? '#E9C176' }}; border: 1px solid {{ $warnaFlyer['aksen_tipis'] ?? 'rgba(233, 193, 118, 0.4)' }}; background-color: {{ $warnaFlyer['aksen_tipis'] ?? 'rgba(233, 193, 118, 0.1)' }};">
                        JUM'AT BERKAH
                    </div>
                    <h3 class="text-2xl font-bold mb-1 tracking-wide text-white">Shalat Jum'at</h3>
                    <p class="text-xs text-slate-300 mb-1">{{ \App\Models\Setting::get('masjid.nama') ?: 'DKM Hub Masjid' }}</p>
                    <p class="text-xs font-semibold" style="color: {{ $warnaFlyer['aksen'] ?? '#fcd34d' }};" x-text="selectedDate ? 'Tanggal: ' + selectedDate : ''"></p>
                </div>

                <!-- List Petugas Dinamis Berdasarkan Tanggal Jadwal Terpilih -->
                <div class="space-y-2">
                    <template x-for="p in currentPetugasList" :key="p.id">
                        <div class="bg-white/10 backdrop-blur-sm p-3 rounded-xl border border-white/15 text-left shadow-sm">
                            <p class="text-[10px] font-bold uppercase tracking-wider" style="color: {{ $warnaFlyer['aksen'] ?? '#fbbf24' }};" x-text="p.jabatan"></p>
                            <p class="font-bold text-sm text-slate-100" x-text="p.nama"></p>
                        </div>
                    </template>

                    <div x-show="currentPetugasList.length === 0" class="bg-white/10 backdrop-blur-sm p-3 rounded-xl border border-white/15 text-center" x-cloak>
                        <p class="text-xs text-slate-300 font-medium">Petugas belum diatur pada jadwal ini</p>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-700/60 text-[10px] text-slate-400 tracking-wider">
                    {{ \App\Models\Setting::get('masjid.nama') ?: 'DKM Hub' }} &bull; Sistem Informasi Masjid
                </div>

                <div class="absolute bottom-0 left-0 right-0 h-1.5" style="background-color: {{ $warnaFlyer['aksen'] ?? '#E9C176' }};"></div>
            </div>
            
            <div class="flex flex-col gap-3 mt-auto">
                <button type="button" @click="downloadFlyer()" class="w-full text-sm font-semibold bg-primary text-surface rounded-lg py-3 hover:bg-primary-light transition-colors flex justify-center items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">download</span> Download Flyer (PNG)
                </button>
                {{-- FR-JUM-04: Server-side PDF download --}}
                <a
                    :href="selectedDate ? '/ui/jumatan/' + selectedDate + '/flyer' : '#'"
                    :class="!selectedDate ? 'opacity-50 pointer-events-none' : ''"
                    class="w-full text-sm font-semibold bg-amber-700 text-white rounded-lg py-3 hover:bg-amber-800 transition-colors flex justify-center items-center gap-2 text-center"
                    target="_blank"
                >
                    <span class="material-symbols-outlined text-[18px]">picture_as_pdf</span> Download PDF
                </a>
            </div>
        </section>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
function flyerManager() {
    const allPetugas = @json($jadwalPetugas ?? []);
    
    // Ambil tanggal unik dari daftar petugas
    const dates = [...new Set(allPetugas.map(p => p.tanggal_jadwal))].filter(Boolean);
    const initialDate = dates.length > 0 ? dates[0] : '';

    return {
        allPetugas: allPetugas,
        availableDates: dates,
        selectedDate: initialDate,
        currentPetugasList: [],

        init() {
            this.updatePetugasList(this.selectedDate);
        },

        onDateChange(date) {
            this.selectedDate = date;
            this.updatePetugasList(date);
        },

        updatePetugasList(date) {
            this.currentPetugasList = this.allPetugas.filter(p => p.tanggal_jadwal === date);
        },

        async downloadFlyer() {
            const el = document.getElementById('flyerCard');
            if (!el) return;
            try {
                const canvas = await html2canvas(el, {
                    scale: 2,
                    backgroundColor: '#1e293b',
                    logging: false,
                    useCORS: true
                });
                const link = document.createElement('a');
                link.download = `Flyer-Jumat-${this.selectedDate || 'DKM'}.png`;
                link.href = canvas.toDataURL('image/png');
                link.click();
            } catch(e) {
                console.error(e);
                alert('Gagal mendownload flyer.');
            }
        }
    };
}
</script>
@endsection