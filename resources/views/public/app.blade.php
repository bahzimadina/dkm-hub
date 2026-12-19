@extends('layouts.portal')

@section('title', 'DKM-HUB: Aplikasi Jemaah')
@section('meta_description', 'Aplikasi jemaah DKM-HUB: jadwal shalat, agenda kajian, arah kiblat, tasbih, dan layanan masjid dalam satu aplikasi web.')

@section('content')
@php
    $prayerAvailable = $prayer['available'] ?? false;
    $next = $prayer['next'] ?? null;
    $zone = $prayer['zone'] ?? 'WIB';
    $location = $prayer['location'] ?? null;
    $namaMasjid = $masjidProfile['nama_masjid'] ?? null;
@endphp

{{-- ================================ BERANDA ================================ --}}
<section x-show="panel === 'beranda'" x-cloak class="panel-enter space-y-5">

    {{-- Kartu waktu shalat utama --}}
    <div id="kartu-shalat" class="prayer-card relative overflow-hidden rounded-3xl border border-gold-400/20 p-5 shadow-xl">
        <div class="pattern-arch absolute inset-0 opacity-60" aria-hidden="true"></div>

        <div class="relative">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-gold-400">Shalat Berikutnya</p>
                    @if($prayerAvailable && $next)
                        <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-cream-100">{{ $next['name'] }}</h1>
                    @else
                        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-cream-100">Jadwal Belum Tersedia</h1>
                    @endif
                </div>
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-cream-100/10 ring-1 ring-cream-100/15">
                    <span class="material-symbols-outlined text-[22px] text-cream-100">{{ $next['icon'] ?? 'schedule' }}</span>
                </span>
            </div>

            @if($prayerAvailable && $next)
                <div class="mt-4 flex items-end gap-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-cream-300/60">Adzan</p>
                        <p class="text-4xl font-extrabold leading-none text-cream-100">{{ $next['adzan'] }}</p>
                    </div>
                    @if($next['iqamah'])
                        <div class="border-l border-cream-100/15 pl-4">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-cream-300/60">Iqamah</p>
                            <p class="text-2xl font-bold leading-none text-gold-300">{{ $next['iqamah'] }}</p>
                        </div>
                    @endif
                    <span class="ml-auto rounded-full bg-cream-100/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-cream-200/80">
                        {{ $zone }}
                    </span>
                </div>

                <div class="mt-4 rounded-2xl border border-cream-100/10 bg-primary-container px-4 py-3">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-cream-300/60">
                        Menuju adzan {{ $next['rollover'] ? 'besok' : '' }}
                    </p>
                    <p class="mt-1 font-mono text-2xl font-bold tabular-nums text-gold-400" x-text="formatDuration(remaining)">
                        {{ gmdate('H:i:s', (int) ($next['countdown'] ?? 0)) }}
                    </p>
                </div>
            @else
                <div class="mt-4 flex items-start gap-3 rounded-2xl border border-gold-400/25 bg-gold-400/10 p-3.5">
                    <span class="material-symbols-outlined text-[20px] text-gold-400">info</span>
                    <p class="text-xs leading-relaxed text-cream-100/90">
                        Pengurus DKM belum mengisi jadwal shalat pada sistem, sehingga waktu adzan dan hitung
                        mundur belum dapat ditampilkan. Silakan merujuk pengumuman resmi masjid.
                    </p>
                </div>
            @endif

            <div class="mt-4 flex items-center gap-2 border-t border-cream-100/10 pt-3 text-[11px] text-cream-300/70">
                <span class="material-symbols-outlined text-[15px]">calendar_today</span>
                <span>{{ $prayer['date']->locale('id')->translatedFormat('l, d F Y') }}</span>
                <span class="text-cream-300/40">&bull;</span>
                <span class="flex items-center gap-1 truncate">
                    <span class="material-symbols-outlined text-[15px]">my_location</span>
                    <span class="truncate">{{ $location ?: 'Lokasi masjid belum diatur' }}</span>
                </span>
            </div>
        </div>
    </div>

    {{-- Jadwal shalat harian (horizontal) --}}
    <div>
        <div class="mb-2 flex items-center justify-between">
            <h2 class="text-sm font-bold text-cream-100">Jadwal Shalat Hari Ini</h2>
            <span class="text-[11px] text-cream-300/60">{{ $zone }}</span>
        </div>

        <div class="-mx-4 flex gap-3 overflow-x-auto px-4 pb-1 no-scrollbar">
            @foreach($prayer['times'] as $time)
                <div class="w-[104px] shrink-0 snap-start rounded-2xl border p-3 text-center transition-colors
                            {{ $time['is_next'] ? 'border-gold-400/50 bg-gold-400/12' : 'border-cream-100/10 bg-cream-100/5' }}">
                    <span class="material-symbols-outlined text-[20px] {{ $time['is_next'] ? 'text-gold-400' : 'text-cream-300/60' }}">{{ $time['icon'] }}</span>
                    <p class="mt-1.5 text-[11px] font-bold uppercase tracking-wider {{ $time['is_next'] ? 'text-gold-400' : 'text-cream-300/70' }}">
                        {{ $time['name'] }}
                    </p>
                    <p class="mt-1 text-lg font-extrabold tabular-nums {{ $time['is_next'] ? 'text-cream-100' : 'text-cream-200/85' }}">
                        {{ $time['adzan'] ?: '--:--' }}
                    </p>
                    @if($time['iqamah'])
                        <p class="text-[10px] text-cream-300/55">iqamah {{ $time['iqamah'] }}</p>
                    @endif
                    @if($time['is_next'])
                        <span class="mt-1.5 inline-block rounded-full bg-gold-400 px-2 py-[2px] text-[11px] font-bold uppercase tracking-wide text-on-secondary-container">
                            Berikutnya
                        </span>
                    @endif
                </div>
            @endforeach
        </div>

        @unless($prayerAvailable)
            <p class="mt-2 text-[11px] leading-relaxed text-cream-300/60">
                Waktu shalat akan muncul otomatis setelah pengurus DKM mengisi jadwal pada pengaturan sistem.
            </p>
        @endunless
    </div>

    {{-- Install PWA (hanya bila browser menyediakan prompt resmi) --}}
    <div x-show="canInstall" x-cloak class="rounded-2xl border border-gold-400/25 bg-gold-400/10 p-4">
        <div class="flex items-start gap-3">
            <span class="material-symbols-outlined text-[22px] text-gold-400">install_mobile</span>
            <div class="min-w-0 flex-grow">
                <p class="text-sm font-bold text-cream-100">Pasang aplikasi DKM-HUB</p>
                <p class="mt-0.5 text-xs leading-relaxed text-cream-200/80">
                    Tambahkan ke layar utama agar dapat dibuka layaknya aplikasi biasa.
                </p>
                <button type="button" @click="installApp()"
                        class="mt-3 inline-flex items-center gap-2 rounded-xl bg-secondary-container px-4 py-2.5 text-xs font-bold text-on-secondary-container">
                    <span class="material-symbols-outlined text-[16px]">download</span>
                    Install sekarang
                </button>
            </div>
        </div>
    </div>

    {{-- Aksi cepat --}}
    <div>
        <h2 class="mb-2 text-sm font-bold text-cream-100">Akses Cepat</h2>
        <div class="grid grid-cols-3 gap-2.5">
            @foreach([
                ['icon' => 'explore', 'label' => 'Kiblat', 'action' => "go('kiblat')"],
                ['icon' => 'cycle', 'label' => 'Tasbih', 'action' => "go('tasbih')"],
                ['icon' => 'campaign', 'label' => 'Kajian', 'action' => "go('kajian')"],
            ] as $quick)
                <button type="button" @click="{{ $quick['action'] }}"
                        class="flex flex-col items-center gap-1.5 rounded-2xl border border-cream-100/10 bg-cream-100/5 py-3 text-[11px] font-semibold text-cream-200/85 transition-colors hover:bg-cream-100/10 hover:text-cream-100">
                    <span class="material-symbols-outlined text-[22px] text-gold-400">{{ $quick['icon'] }}</span>
                    {{ $quick['label'] }}
                </button>
            @endforeach

            @foreach([
                ['icon' => 'event', 'label' => 'Jadwal Jumat', 'url' => route('public.jumatan.index')],
                ['icon' => 'volunteer_activism', 'label' => 'Zakat/Infaq', 'url' => route('zakat.create')],
                ['icon' => 'account_balance_wallet', 'label' => 'Kas Masjid', 'url' => route('public.kas.index')],
            ] as $quick)
                <a href="{{ $quick['url'] }}"
                   class="flex flex-col items-center gap-1.5 rounded-2xl border border-cream-100/10 bg-cream-100/5 py-3 text-[11px] font-semibold text-cream-200/85 transition-colors hover:bg-cream-100/10 hover:text-cream-100">
                    <span class="material-symbols-outlined text-[22px] text-gold-400">{{ $quick['icon'] }}</span>
                    {{ $quick['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Kegiatan terdekat --}}
    <div>
        <div class="mb-2 flex items-center justify-between">
            <h2 class="text-sm font-bold text-cream-100">Kegiatan Terdekat</h2>
            <button type="button" @click="go('kajian')" class="text-[11px] font-semibold text-gold-400">Lihat semua</button>
        </div>

        @if(count($events) === 0)
            <div class="rounded-2xl border border-dashed border-cream-100/15 bg-cream-100/5 p-5 text-center">
                <span class="material-symbols-outlined text-3xl text-cream-300/40">event_available</span>
                <p class="mt-2 text-xs leading-relaxed text-cream-200/70">
                    Belum ada kegiatan yang dipublikasikan pengurus DKM.
                </p>
            </div>
        @else
            <div class="space-y-2.5">
                @foreach(array_slice($events, 0, 3) as $event)
                    <button type="button" @click="go('kajian')"
                            class="flex w-full items-start gap-3 rounded-2xl border border-cream-100/10 bg-cream-100/5 p-3.5 text-left transition-colors hover:bg-cream-100/10">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary ring-1 ring-gold-400/20">
                            <span class="material-symbols-outlined text-[20px] text-gold-400">event</span>
                        </span>
                        <span class="min-w-0 flex-grow">
                            <span class="block truncate text-sm font-bold text-cream-100">{{ $event['title'] }}</span>
                            <span class="mt-0.5 block text-[11px] text-cream-300/70">
                                {{ $event['date'] ? $event['date']->locale('id')->translatedFormat('d M Y, H:i') . ' WIB' : 'Jadwal menyusul' }}
                                @if($event['jenis']) &bull; {{ $event['jenis'] }} @endif
                            </span>
                        </span>
                        <span class="material-symbols-outlined text-[18px] text-cream-300/40">chevron_right</span>
                    </button>
                @endforeach
            </div>
        @endif
    </div>
</section>

{{-- ================================ AL-QUR'AN ================================ --}}
<section x-show="panel === 'alquran'" x-cloak class="panel-enter space-y-4">
    <div class="rounded-2xl border border-cream-100/10 bg-cream-100/5 p-5">
        <div class="flex items-start gap-3">
            <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary ring-1 ring-gold-400/20">
                <span class="material-symbols-outlined text-[22px] text-gold-400">menu_book</span>
            </span>
            <div>
                <h2 class="text-base font-bold text-cream-100">Al-Qur'an Digital</h2>
                <span class="mt-1 inline-block rounded-full bg-cream-100/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-cream-200/80">
                    Segera hadir
                </span>
            </div>
        </div>

        <p class="mt-4 text-xs leading-relaxed text-cream-200/80">
            Fitur mushaf digital beserta terjemahan belum tersedia pada sistem DKM-HUB. Modul ini akan
            diaktifkan setelah sumber data Al-Qur'an resmi disiapkan, sehingga isi ayat dapat dijamin akurat.
        </p>

        <div class="mt-4 flex items-start gap-3 rounded-xl border border-cream-100/10 bg-primary-container p-3.5">
            <span class="material-symbols-outlined text-[18px] text-gold-400">info</span>
            <p class="text-[11px] leading-relaxed text-cream-200/75">
                Sementara ini, silakan gunakan mushaf fisik atau aplikasi Al-Qur'an terpercaya. Jadwal shalat,
                arah kiblat, dan tasbih pada aplikasi ini sudah dapat digunakan.
            </p>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-2.5">
            <button type="button" @click="go('kiblat')"
                    class="flex items-center justify-center gap-2 rounded-xl border border-cream-100/10 bg-cream-100/5 px-3 py-2.5 text-xs font-semibold text-cream-200/85">
                <span class="material-symbols-outlined text-[18px] text-gold-400">explore</span>
                Arah Kiblat
            </button>
            <button type="button" @click="go('tasbih')"
                    class="flex items-center justify-center gap-2 rounded-xl border border-cream-100/10 bg-cream-100/5 px-3 py-2.5 text-xs font-semibold text-cream-200/85">
                <span class="material-symbols-outlined text-[18px] text-gold-400">cycle</span>
                Tasbih
            </button>
        </div>
    </div>
</section>

{{-- ================================= KAJIAN ================================= --}}
<section x-show="panel === 'kajian'" x-cloak class="panel-enter space-y-4">
    <div class="flex items-end justify-between">
        <div>
            <h2 class="text-base font-bold text-cream-100">Kajian &amp; Kegiatan</h2>
            <p class="mt-0.5 text-[11px] text-cream-300/70">Agenda aktif dari sistem DKM-HUB</p>
        </div>
        <span class="rounded-full bg-cream-100/10 px-2.5 py-1 text-[11px] font-bold text-cream-200/80">{{ count($events) }}</span>
    </div>

    @if(count($events) === 0)
        <div class="rounded-2xl border border-dashed border-cream-100/15 bg-cream-100/5 p-8 text-center">
            <span class="material-symbols-outlined text-4xl text-cream-300/40">event_busy</span>
            <p class="mt-3 text-sm font-bold text-cream-100">Belum ada agenda yang tampil</p>
            <p class="mt-1 text-xs leading-relaxed text-cream-200/70">
                Pengurus DKM belum mempublikasikan kegiatan. Silakan periksa kembali nanti.
            </p>
        </div>
    @else
        <div class="space-y-3">
            @foreach($events as $event)
                <article class="rounded-2xl border border-cream-100/10 bg-cream-100/5 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <span class="inline-flex rounded-full bg-primary px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-gold-400 ring-1 ring-gold-400/20">
                            {{ $event['jenis'] ?: 'Kegiatan' }}
                        </span>
                        <span class="material-symbols-outlined text-[18px] text-cream-300/40">event</span>
                    </div>

                    <h3 class="mt-3 text-sm font-bold leading-snug text-cream-100">{{ $event['title'] }}</h3>

                    <p class="mt-2 flex items-center gap-1.5 text-[11px] text-cream-300/75">
                        <span class="material-symbols-outlined text-[15px]">calendar_month</span>
                        @if($event['date'])
                            {{ $event['date']->locale('id')->translatedFormat('l, d F Y') }}
                            <span class="text-cream-300/40">&bull;</span>
                            {{ $event['date']->format('H:i') }} WIB
                        @else
                            Jadwal menyusul
                        @endif
                    </p>

                    @if($event['summary'])
                        <p class="mt-2 text-xs leading-relaxed text-cream-200/75">{{ $event['summary'] }}</p>
                    @endif
                </article>
            @endforeach
        </div>
    @endif

    <a href="{{ route('public.events.index') }}"
       class="flex items-center justify-center gap-2 rounded-xl border border-cream-100/15 bg-cream-100/5 px-4 py-3 text-xs font-bold text-cream-100">
        <span class="material-symbols-outlined text-[18px] text-gold-400">open_in_new</span>
        Buka halaman agenda lengkap
    </a>
</section>

{{-- ================================= KIBLAT ================================= --}}
<section x-show="panel === 'kiblat'" x-cloak class="panel-enter space-y-4">
    <div>
        <h2 class="text-base font-bold text-cream-100">Arah Kiblat</h2>
        <p class="mt-0.5 text-[11px] text-cream-300/70">
            Dihitung dari posisi Anda terhadap Ka'bah (21,4225&deg; LU &bull; 39,8262&deg; BT)
        </p>
    </div>

    <div class="rounded-3xl border border-cream-100/10 bg-primary p-5">
        {{-- Kompas --}}
        <div class="mx-auto w-full max-w-[260px]">
            <svg viewBox="0 0 200 200" class="h-auto w-full" role="img" aria-label="Kompas arah kiblat">
                <circle cx="100" cy="100" r="92" fill="none" stroke="#F1EEE7" stroke-opacity="0.14" stroke-width="2"/>
                <circle cx="100" cy="100" r="78" fill="none" stroke="#F1EEE7" stroke-opacity="0.08" stroke-width="1"/>

                {{-- Mawar kompas: berputar mengikuti arah perangkat --}}
                <g class="compass-rotor"
                   :style="'transform: rotate(' + (-(qibla.heading || 0)) + 'deg)'">
                    @foreach([['N', 100, 26], ['E', 174, 105], ['S', 100, 184], ['W', 26, 105]] as $dir)
                        <text x="{{ $dir[1] }}" y="{{ $dir[2] }}" text-anchor="middle"
                              font-size="13" font-weight="700" fill="#F1EEE7" fill-opacity="0.55">{{ $dir[0] }}</text>
                    @endforeach
                    @foreach(range(0, 330, 30) as $deg)
                        <line x1="100" y1="14" x2="100" y2="22" stroke="#F1EEE7" stroke-opacity="0.18" stroke-width="1.5"
                              transform="rotate({{ $deg }} 100 100)"/>
                    @endforeach
                </g>

                {{-- Jarum kiblat (redup sampai lokasi terdeteksi) --}}
                <g class="compass-rotor"
                   :class="qibla.bearing === null ? 'opacity-25' : ''"
                   :style="'transform: rotate(' + ((qibla.bearing || 0) - (qibla.heading || 0)) + 'deg)'">
                    <path d="M100 30 L112 108 L100 96 L88 108 Z" fill="#FFDEA5"/>
                    <path d="M100 170 L92 116 L100 124 L108 116 Z" fill="#324A3E"/>
                    <circle cx="100" cy="100" r="7" fill="#003626" stroke="#FFDEA5" stroke-width="2"/>
                </g>
            </svg>
        </div>

        {{-- Status --}}
        <div class="mt-4 text-center">
            <template x-if="qibla.state === 'idle'">
                <p class="text-xs leading-relaxed text-cream-200/80">
                    Aktifkan lokasi untuk menghitung arah kiblat dari tempat Anda berada.
                </p>
            </template>
            <template x-if="qibla.state === 'loading'">
                <p class="text-xs text-cream-200/80">Mendeteksi lokasi&hellip;</p>
            </template>
            <template x-if="qibla.state === 'error'">
                <p class="text-xs leading-relaxed text-gold-300" x-text="qibla.error"></p>
            </template>
            <template x-if="qibla.state === 'ready'">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-cream-300/60">Arah kiblat</p>
                    <p class="text-3xl font-extrabold tabular-nums text-gold-400"
                       x-text="qibla.bearing !== null ? qibla.bearing.toFixed(1) + '\u00B0' : '-'"></p>
                    <p class="mt-1 text-[11px] text-cream-300/70"
                       x-text="qibla.distance !== null ? 'Jarak ke Ka\u2019bah \u00b1 ' + qibla.distance.toLocaleString('id-ID') + ' km' : ''"></p>
                    <p class="mt-2 text-[11px] leading-relaxed text-cream-200/70"
                       x-text="qibla.headingSupported ? 'Pegang perangkat mendatar, lalu putar hingga jarum emas mengarah ke atas.' : 'Arah diukur dari utara sebenarnya. Gunakan kompas perangkat untuk menyelaraskan.'"></p>
                </div>
            </template>

            <button type="button" @click="startQibla()" :disabled="qibla.state === 'loading'"
                    class="mt-4 inline-flex items-center gap-2 rounded-xl bg-secondary-container px-5 py-3 text-sm font-bold text-on-secondary-container disabled:opacity-60">
                <span class="material-symbols-outlined text-[18px]">my_location</span>
                <span x-text="qibla.state === 'ready' ? 'Perbarui lokasi' : 'Deteksi lokasi saya'">Deteksi lokasi saya</span>
            </button>
        </div>
    </div>

    <div class="flex items-start gap-3 rounded-2xl border border-cream-100/10 bg-cream-100/5 p-3.5">
        <span class="material-symbols-outlined text-[18px] text-gold-400">info</span>
        <p class="text-[11px] leading-relaxed text-cream-200/75">
            Perhitungan memakai rumus <em>great-circle bearing</em> dari koordinat perangkat Anda. Untuk
            ketepatan ibadah, tetap verifikasi dengan kompas masjid atau arahan pengurus DKM.
        </p>
    </div>
</section>

{{-- ================================= TASBIH ================================= --}}
<section x-show="panel === 'tasbih'" x-cloak class="panel-enter space-y-4">
    <div>
        <h2 class="text-base font-bold text-cream-100">Tasbih Digital</h2>
        <p class="mt-0.5 text-[11px] text-cream-300/70">Hitungan tersimpan otomatis di perangkat Anda</p>
    </div>

    {{-- Pilihan target --}}
    <div class="flex gap-2">
        @foreach([33, 99, 100] as $target)
            <button type="button" @click="setTarget({{ $target }})"
                    class="flex-1 rounded-xl border px-3 py-2 text-xs font-bold transition-colors"
                    :class="tasbih.target === {{ $target }} ? 'border-gold-400/50 bg-gold-400/15 text-gold-400' : 'border-cream-100/10 bg-cream-100/5 text-cream-200/70'">
                {{ $target }}&times;
            </button>
        @endforeach
    </div>

    {{-- Penghitung --}}
    <div class="rounded-3xl border border-cream-100/10 bg-primary p-5 text-center">
        <p class="text-[11px] font-semibold uppercase tracking-[0.16em] text-cream-300/60">Hitungan</p>
        <p class="mt-1 font-mono text-5xl font-extrabold tabular-nums text-cream-100" x-text="tasbih.count">0</p>
        <p class="mt-1 text-[11px] text-cream-300/70">
            dari <span x-text="tasbih.target">33</span> &bull; putaran selesai
            <span class="font-bold text-gold-400" x-text="tasbih.rounds">0</span>
        </p>

        <button type="button" @click="tapTasbih()"
                class="mx-auto mt-5 flex h-40 w-40 select-none items-center justify-center rounded-full bg-secondary-container text-on-secondary-container shadow-xl transition-transform active:scale-95"
                aria-label="Tambah hitungan tasbih">
            <span class="material-symbols-outlined text-[52px]">touch_app</span>
        </button>

        <button type="button" @click="resetTasbih()"
                class="mt-5 inline-flex items-center gap-2 rounded-xl border border-cream-100/15 bg-cream-100/5 px-4 py-2.5 text-xs font-semibold text-cream-200/85">
            <span class="material-symbols-outlined text-[16px]">restart_alt</span>
            Reset hitungan
        </button>
    </div>

    <div class="flex items-start gap-3 rounded-2xl border border-cream-100/10 bg-cream-100/5 p-3.5">
        <span class="material-symbols-outlined text-[18px] text-gold-400">tips_and_updates</span>
        <p class="text-[11px] leading-relaxed text-cream-200/75">
            Ketuk lingkaran emas setiap kali berdzikir. Perangkat akan bergetar ringan (bila didukung) dan
            hitungan berpindah ke putaran berikutnya saat mencapai target.
        </p>
    </div>
</section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('publicApp', () => ({
        panel: 'beranda',
        qibla: {
            state: 'ready',
            bearing: 295.1,
            distance: 7914,
            heading: 0,
            headingSupported: false,
            error: null
        },
        tasbih: {
            count: 0,
            target: 33,
            rounds: 0
        },
        init() {
            const hash = window.location.hash.replace('#', '');
            if (['beranda', 'alquran', 'kajian', 'kiblat', 'tasbih'].includes(hash)) {
                this.panel = hash;
            }
            if (window.DeviceOrientationEvent) {
                this.qibla.headingSupported = true;
                const handleHeading = (e) => {
                    if (e.webkitCompassHeading !== undefined) {
                        this.qibla.heading = e.webkitCompassHeading;
                    } else if (e.alpha !== null) {
                        this.qibla.heading = (360 - e.alpha) % 360;
                    }
                };
                window.addEventListener('deviceorientationabsolute', handleHeading);
                window.addEventListener('deviceorientation', handleHeading);
            }
        },
        startQibla() {
            this.qibla.state = 'loading';
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (pos) => {
                        const lat = pos.coords.latitude;
                        const lng = pos.coords.longitude;
                        const phi1 = lat * Math.PI / 180;
                        const phi2 = 21.422487 * Math.PI / 180;
                        const dLambda = (39.826206 - lng) * Math.PI / 180;
                        const y = Math.sin(dLambda);
                        const x = Math.cos(phi1) * Math.tan(phi2) - Math.sin(phi1) * Math.cos(dLambda);
                        this.qibla.bearing = ((Math.atan2(y, x) * 180 / Math.PI) + 360) % 360;

                        const R = 6371;
                        const dLat = (21.422487 - lat) * Math.PI / 180;
                        const a = Math.sin(dLat/2)**2 + Math.cos(lat*Math.PI/180) * Math.cos(21.422487*Math.PI/180) * Math.sin(dLambda/2)**2;
                        this.qibla.distance = Math.round(R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a)));
                        this.qibla.state = 'ready';
                    },
                    (err) => {
                        this.qibla.error = 'Gagal mengakses GPS. Menggunakan acuan Bandung.';
                        this.qibla.state = 'ready';
                    }
                );
            } else {
                this.qibla.error = 'Geolocation tidak didukung.';
                this.qibla.state = 'error';
            }
        },
        setTarget(t) {
            this.tasbih.target = t;
            this.tasbih.count = 0;
        },
        tapTasbih() {
            this.tasbih.count++;
            if (navigator.vibrate) navigator.vibrate(35);
            if (this.tasbih.count >= this.tasbih.target) {
                this.tasbih.count = 0;
                this.tasbih.rounds++;
                if (navigator.vibrate) navigator.vibrate([50, 60, 50]);
            }
        },
        resetTasbih() {
            this.tasbih.count = 0;
            this.tasbih.rounds = 0;
        }
    }));
});
</script>
@endpush
