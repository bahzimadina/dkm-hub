@extends('layouts.portal')

@section('title', 'Jadwal Petugas Shalat Jumat - DKM Hub')
@section('page_header')
    <nav class="pg-crumb" aria-label="Breadcrumb">
        <a href="/">Beranda</a>
        <span class="sep">/</span>
        <span>Jadwal Petugas Jumat</span>
    </nav>
    <h1 class="pg-title mt-1">Jadwal Petugas Jumat</h1>
    <p class="pg-sub">Imam, khatib, muazin, dan bilal untuk shalat Jumat pekan ini.</p>
@endsection

@section('content')
<div class="pg-wrap">
    <div class="max-w-5xl mx-auto">
        <!-- Header Hero Banner M3 (grad-hero berpadu dengan tema dinamis) -->
        <div class="relative overflow-hidden rounded-3xl grad-hero text-white p-6 sm:p-8 shadow-xs border border-white/10 mb-8">
            <div class="relative flex flex-col items-start gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/15 text-white border border-white/20 mb-2">
                    <span class="material-symbols-outlined text-[15px]">calendar_today</span>
                    <span>Minggu Berjalan · {{ \Carbon\Carbon::parse($startOfWeek)->translatedFormat('d M') }} - {{ \Carbon\Carbon::parse($endOfWeek)->translatedFormat('d M Y') }}</span>
                </span>
                
                <h1 class="font-serif text-2xl sm:text-4xl font-bold tracking-tight text-white">
                    Jadwal Petugas Shalat Jumat
                </h1>
                <p class="text-sm sm:text-base leading-relaxed text-white/90 max-w-2xl">
                    Informasi resmi susunan petugas shalat Jumat di Masjid untuk pelaksanaan Jumat, <span class="font-semibold text-gold-softdim">{{ $tanggalJumat->translatedFormat('d F Y') }}</span>.
                </p>
            </div>
        </div>

        <!-- Main Schedule Cards -->
        @if($jadwalPetugas->isEmpty())
            <x-m3.keadaan-kosong 
                ikon="event_busy" 
                judul="Belum Ada Jadwal untuk Minggu Ini" 
                penjelasan="Susunan petugas shalat Jumat untuk tanggal {{ $tanggalJumat->translatedFormat('d F Y') }} sedang dipersiapkan oleh pengurus DKM."
                class="mb-10">
                <div class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-outline-variant/60 bg-surface-container text-on-surface-variant text-xs font-medium">
                    <span class="material-symbols-outlined text-[16px] text-primary">update</span>
                    Halaman ini diperbarui secara otomatis ketika jadwal telah ditetapkan.
                </div>
            </x-m3.keadaan-kosong>
        @else
            <!-- Grid Petugas (Mobile First) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-10">
                @foreach($jadwalPetugas as $p)
                    @php
                        $roleConfig = [
                            'khatib' => [
                                'title' => 'Khatib',
                                'icon'  => 'record_voice_over',
                                'desc'  => 'Penyampai Khutbah Jumat'
                            ],
                            'imam' => [
                                'title' => 'Imam',
                                'icon'  => 'mosque',
                                'desc'  => 'Pemimpin Shalat Berjamaah'
                            ],
                            'muazin' => [
                                'title' => 'Muazin',
                                'icon'  => 'volume_up',
                                'desc'  => 'Pengumandang Adzan'
                            ],
                            'bilal' => [
                                'title' => 'Bilal',
                                'icon'  => 'campaign',
                                'desc'  => 'Pemandu Rangkaian Shalat'
                            ],
                        ];
                        $cfg = $roleConfig[strtolower($p->jabatan)] ?? [
                            'title' => ucfirst($p->jabatan),
                            'icon'  => 'person',
                            'desc'  => 'Petugas Jumat'
                        ];
                    @endphp

                    <x-m3.kartu class="flex flex-col justify-between h-full group hover:border-primary/40 transition-colors">
                        <div>
                            <!-- Header Role Badge -->
                            <div class="flex items-center justify-between gap-2 mb-5">
                                <x-m3.lencana nada="netral">
                                    <span class="material-symbols-outlined text-[15px]">{{ $cfg['icon'] }}</span>
                                    {{ $cfg['title'] }}
                                </x-m3.lencana>
                                <span class="text-xs font-semibold text-on-surface-variant tabular-nums">
                                    {{ \Carbon\Carbon::parse($p->tanggal_jadwal)->translatedFormat('d M') }}
                                </span>
                            </div>

                            <!-- Petugas Avatar / Photo -->
                            <div class="flex justify-center mb-4">
                                @if($p->foto_url && \Illuminate\Support\Facades\Storage::disk('public')->exists($p->foto_url))
                                    <div class="relative w-24 h-24 rounded-full p-1 bg-surface-container-high border border-outline-variant/60 shadow-sm">
                                        <img src="{{ asset('storage/' . $p->foto_url) }}" alt="{{ $p->nama }}" class="w-full h-full rounded-full object-cover">
                                    </div>
                                @elseif($p->foto_url)
                                    <div class="relative w-24 h-24 rounded-full p-1 bg-surface-container-high border border-outline-variant/60 shadow-sm">
                                        <img src="{{ \Illuminate\Support\Str::startsWith($p->foto_url, ['http://', 'https://', '/']) ? $p->foto_url : asset($p->foto_url) }}" alt="{{ $p->nama }}" class="w-full h-full rounded-full object-cover">
                                    </div>
                                @else
                                    <div class="w-24 h-24 rounded-full flex items-center justify-center text-3xl font-bold bg-surface-container-high text-on-surface-variant border border-outline-variant/60">
                                        {{ strtoupper(substr($p->nama, 0, 1)) }}
                                    </div>
                                @endif
                            </div>

                            <!-- Petugas Info -->
                            <div class="text-center">
                                <h2 class="text-base sm:text-lg font-serif font-bold text-on-surface line-clamp-2">
                                    {{ $p->nama }}
                                </h2>
                                <p class="text-xs text-on-surface-variant mt-1">{{ $cfg['desc'] }}</p>
                            </div>
                        </div>

                        <!-- Kontak / Footer -->
                        <div class="mt-6 pt-4 border-t border-outline-variant/60 text-center">
                            @if($p->kontak)
                                <x-m3.tombol jenis="kedua" href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $p->kontak) }}" target="_blank" rel="noopener noreferrer" class="w-full text-xs min-h-[44px]" ikon="chat">
                                    Hubungi Petugas
                                </x-m3.tombol>
                            @else
                                <span class="text-xs font-semibold text-on-surface-variant/80 flex items-center justify-center gap-1.5 py-2">
                                    <span class="material-symbols-outlined text-[16px] text-success">verified</span>
                                    Terkonfirmasi DKM
                                </span>
                            @endif
                        </div>
                    </x-m3.kartu>
                @endforeach
            </div>
        @endif

        <!-- Sunnah & Panduan Shalat Jumat Card -->
        <x-m3.kartu judul="Sunnah Hari Jumat untuk Jemaah" subjudul="Amalan yang dianjurkan sebelum dan saat menghadiri shalat Jumat">
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <div class="p-4 rounded-xl border border-outline-variant/60 bg-surface-container-low">
                    <div class="font-serif font-bold flex items-center gap-2 mb-1.5 text-on-surface text-sm">
                        <span class="material-symbols-outlined text-[18px] text-primary">water_drop</span>
                        Mandi &amp; Bersuci
                    </div>
                    <p class="text-xs leading-relaxed text-on-surface-variant">Mandi sunnah Jumat, memotong kuku, dan memakai wewangian terbaik.</p>
                </div>

                <div class="p-4 rounded-xl border border-outline-variant/60 bg-surface-container-low">
                    <div class="font-serif font-bold flex items-center gap-2 mb-1.5 text-on-surface text-sm">
                        <span class="material-symbols-outlined text-[18px] text-primary">schedule</span>
                        Datang Lebih Awal
                    </div>
                    <p class="text-xs leading-relaxed text-on-surface-variant">Bersegera ke masjid untuk mendapatkan shaf utama dan shalat tahiyyatul masjid.</p>
                </div>

                <div class="p-4 rounded-xl border border-outline-variant/60 bg-surface-container-low">
                    <div class="font-serif font-bold flex items-center gap-2 mb-1.5 text-on-surface text-sm">
                        <span class="material-symbols-outlined text-[18px] text-primary">hearing</span>
                        Mendengar Khutbah
                    </div>
                    <p class="text-xs leading-relaxed text-on-surface-variant">Menyimak khutbah dengan tenang tanpa berbicara dan tidak bermain ponsel.</p>
                </div>

                <div class="p-4 rounded-xl border border-outline-variant/60 bg-surface-container-low">
                    <div class="font-serif font-bold flex items-center gap-2 mb-1.5 text-on-surface text-sm">
                        <span class="material-symbols-outlined text-[18px] text-primary">auto_stories</span>
                        Membaca Al-Kahfi
                    </div>
                    <p class="text-xs leading-relaxed text-on-surface-variant">Memperbanyak shalawat kepada Nabi Muhammad SAW dan membaca QS. Al-Kahfi.</p>
                </div>
            </div>
        </x-m3.kartu>
    </div>
</div>
@endsection
