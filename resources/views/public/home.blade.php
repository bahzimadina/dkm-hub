@extends('layouts.portal')

@section('title', 'DKM-HUB: Portal Masjid & Layanan Umat')
@section('meta_description', 'DKM-HUB: jadwal shalat berjamaah, jadwal petugas shalat Jumat, agenda kegiatan masjid, layanan zakat & infak, kurban, serta transparansi kas masjid.')

@section('content')
@php
    // Semua data diambil dari sistem yang sudah ada. Tidak ada alamat, rekening,
    // QRIS, kontak, atau jadwal yang dikarang bila sumbernya belum tersedia.
    $namaMasjid = $masjidProfile['nama_masjid'] ?? null;
    $alamatMasjid = $masjidProfile['alamat_masjid'] ?? null;
    $kontakMasjid = $masjidProfile['kontak_masjid'] ?? null;

    $hijriDate = isset($islamicReminder) ? data_get($islamicReminder, 'hijri_date') : null;

    $prayerAvailable = $prayer['available'] ?? false;
    $nextPrayer = $prayer['next'] ?? null;
    $prayerZone = $prayer['zone'] ?? 'WIB';
    $prayerTimes = $prayer['times'] ?? [];
    $prayerExtras = $prayer['extras'] ?? [];
    $prayerLocation = $prayer['location'] ?? null;

    // Subjudul section jadwal, disusun di sini agar tidak muncul spasi sebelum koma.
    $jadwalSubtitle = 'Waktu shalat berjamaah di ' . ($namaMasjid ?: 'masjid')
        . ($prayerLocation ? ', ' . $prayerLocation : '');

    $visi = $visiMisi['visi'] ?? '';
    $misi = $visiMisi['misi'] ?? [];
    $isKurbanActive = $kurbanActive ?? app(\App\Services\KurbanService::class)->isRegistrationAvailable();

    // Empat layanan utama untuk jamaah, semuanya anchor ke section di beranda ini.
    $layanan = [
        [
            'icon' => 'schedule',
            'title' => 'Jadwal Shalat',
            'tagline' => 'Berjamaah tepat waktu',
            'desc' => 'Waktu shalat berjamaah di masjid.',
            'anchor' => 'jadwal-shalat',
        ],
        [
            'icon' => 'campaign',
            'title' => 'Kajian & Kegiatan',
            'tagline' => 'Informasi kegiatan jamaah',
            'desc' => 'Kajian, agenda, dan kegiatan masjid yang dipublikasikan pengurus DKM.',
            'anchor' => 'kegiatan',
        ],
        [
            'icon' => 'receipt_long',
            'title' => 'Laporan Keuangan',
            'tagline' => 'Pencatatan kas masjid secara terbuka',
            'desc' => 'Saldo, pemasukan, dan pengeluaran kas masjid.',
            'anchor' => 'transparansi',
        ],
        [
            'icon' => 'volunteer_activism',
            'title' => 'Zakat & Kurban',
            'tagline' => 'Amanah dan tertib',
            'desc' => 'Layanan zakat, infak, sedekah, dan kurban.',
            'anchor' => 'zakat-kurban',
        ],
    ];

    // Data kegiatan untuk drawer detail & modal galeri MD3 (dipakai Alpine lewat window.__dkmEvents).
    $eventsForDrawer = collect($events)->map(function ($event) {
        $tanggal = $event['date']
            ? $event['date']->locale('id')->translatedFormat('l, d F Y') . ' • ' . $event['date']->format('H:i') . ' WIB'
            : 'Jadwal menyusul';

        return [
            'id' => $event['id'] ?? null,
            'title' => $event['title'],
            'jenis' => $event['jenis'] ?: 'Kegiatan',
            'category' => $event['category'] ?? 'Kegiatan',
            'year' => $event['year'] ?? (string) now()->year,
            'tanggal' => $tanggal,
            'date_formatted' => $event['date_formatted'] ?? ($event['date'] ? $event['date']->locale('id')->translatedFormat('d F Y') : 'Jadwal menyusul'),
            'time_formatted' => $event['time_formatted'] ?? ($event['date'] ? $event['date']->format('H:i') . ' WIB' : ''),
            'lokasi' => $event['lokasi'] ?? ($namaMasjid ?: 'Masjid Utama'),
            'ringkasan' => $event['summary'] ?? '',
            'deskripsi' => $event['description'] ?: '',
            'gambar' => $event['gambar'] ?? null,
            'photos' => $event['photos'] ?? [],
            'galeri_count' => $event['galeri_count'] ?? (is_array($event['galeri'] ?? null) ? count($event['galeri']) : 0),
        ];
    })->values()->all();

    $availableYears = collect($eventsForDrawer)->pluck('year')->filter()->unique()->values()->all();
    rsort($availableYears);

    $availableCategories = collect($eventsForDrawer)->pluck('category')->filter()->unique()->values()->all();
    sort($availableCategories);
@endphp

{{-- ================================ HERO ================================ --}}
<section id="beranda" class="relative overflow-hidden bg-primary min-h-[88vh] flex items-center justify-center pt-24 pb-16 px-4 sm:px-6 lg:px-8">
    <div class="absolute inset-0 grad-hero"></div>

    {{-- Ornamen lengkung masjid (dekorasi orisinal DKM-HUB), aksen emas tipis --}}
    <div class="decor-float absolute inset-0 pointer-events-none opacity-[0.12] flex items-center justify-center" aria-hidden="true">
        <svg class="w-full max-w-3xl h-auto" fill="none" viewBox="0 0 480 320">
            <path d="M240 18c-72 50-114 112-114 184v118h228V202c0-72-42-134-114-184Z" stroke="var(--color-gold-softdim, #E9C176)" stroke-width="2.5"/>
            <path d="M240 62c-56 40-90 90-90 148v92h180v-92c0-58-34-108-90-148Z" stroke="var(--color-gold-softdim, #E9C176)" stroke-width="1.6" stroke-dasharray="6 5"/>
            <path d="M240 104c-40 30-64 66-64 106v70h128v-70c0-40-24-76-64-106Z" stroke="var(--color-gold-softdim, #E9C176)" stroke-width="1" opacity="0.75"/>
            <circle cx="240" cy="132" r="26" stroke="var(--color-brand-softer, #87BEA6)" stroke-width="1.4" stroke-dasharray="4 4"/>
        </svg>
    </div>

    <div class="relative z-10 max-w-5xl mx-auto w-full text-center flex flex-col items-center">
        <div class="flex flex-col items-center">
            <div class="hero-anim w-24 h-24 sm:w-28 sm:h-28 rounded-full bg-white/95 p-2 shadow-xl border-2 border-gold-softdim/40 flex items-center justify-center mb-6 overflow-hidden" style="--hero-delay: 90ms">
                @if (!empty($logoMasjidUrl))
                    <img src="{{ $logoMasjidUrl }}" alt="Logo {{ $namaMasjid }}" class="w-full h-full object-cover rounded-full" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='block';">
                    <svg viewBox="0 0 512 512" class="w-full h-full" style="display: none;" role="img" aria-label="Lambang {{ $namaMasjid ?: 'DKM-HUB' }}">
                        <ellipse cx="256" cy="286" rx="100" ry="100" fill="#003626"/>
                        <rect x="168" y="286" width="176" height="130" rx="10" fill="#003626"/>
                        <ellipse cx="256" cy="120" rx="46" ry="46" fill="#E9C176"/>
                        <ellipse cx="274" cy="112" rx="40" ry="40" fill="#FFFFFF"/>
                        <rect x="234" y="364" width="44" height="52" fill="#FCF9F2"/>
                        <rect x="192" y="342" width="26" height="30" fill="#FCF9F2" opacity=".6"/>
                        <rect x="294" y="342" width="26" height="30" fill="#FCF9F2" opacity=".6"/>
                    </svg>
                @else
                    <svg viewBox="0 0 512 512" class="w-full h-full" role="img" aria-label="Lambang {{ $namaMasjid ?: 'DKM-HUB' }}">
                        <ellipse cx="256" cy="286" rx="100" ry="100" fill="#003626"/>
                        <rect x="168" y="286" width="176" height="130" rx="10" fill="#003626"/>
                        <ellipse cx="256" cy="120" rx="46" ry="46" fill="#E9C176"/>
                        <ellipse cx="274" cy="112" rx="40" ry="40" fill="#FFFFFF"/>
                        <rect x="234" y="364" width="44" height="52" fill="#FCF9F2"/>
                        <rect x="192" y="342" width="26" height="30" fill="#FCF9F2" opacity=".6"/>
                        <rect x="294" y="342" width="26" height="30" fill="#FCF9F2" opacity=".6"/>
                    </svg>
                @endif
            </div>

            <h1 class="hero-anim font-serif text-3xl sm:text-5xl lg:text-6xl font-bold tracking-tight mb-4 text-white leading-tight" style="--hero-delay: 180ms">
                Melayani <span class="text-gold-softdim italic">Umat</span>,
                Menjaga <span class="text-gold-softdim italic">Amanah</span>,
                Menebar <span class="text-gold-softdim italic">Manfaat</span>
            </h1>

            <p class="hero-anim text-base sm:text-xl text-surface-low/90 max-w-2xl font-light leading-relaxed mb-9" style="--hero-delay: 260ms">
                {{ $namaMasjid ?: 'DKM-HUB' }} menyatukan informasi dan pelayanan masjid dalam satu portal: jadwal ibadah,
                agenda kegiatan, layanan zakat dan kurban, hingga transparansi kas masjid.
            </p>

            <div class="hero-anim flex flex-wrap items-center justify-center gap-3 sm:gap-4 mb-12" style="--hero-delay: 340ms">
                <a href="#donasi" @click.prevent="go('donasi')"
                   class="inline-flex items-center gap-2 min-h-[44px] px-6 py-3 rounded-full bg-secondary-fixed text-on-secondary-fixed hover:bg-secondary-fixed-dim font-bold text-sm sm:text-base shadow-sm transition-all duration-200 hover:-translate-y-0.5 active:scale-95">
                    <span class="material-symbols-outlined text-[20px]">volunteer_activism</span>
                    <span>Dukung Kami / Donasi</span>
                </a>
                <a href="#kegiatan" @click.prevent="go('kegiatan')"
                   class="inline-flex items-center gap-2 min-h-[44px] px-6 py-3 rounded-full bg-white/12 hover:bg-white/20 text-white font-semibold text-sm sm:text-base backdrop-blur-md border border-white/25 shadow-xs transition-all duration-200 hover:-translate-y-0.5 active:scale-95">
                    <span class="material-symbols-outlined text-[20px] text-secondary-fixed">campaign</span>
                    <span>Program &amp; Kegiatan</span>
                </a>
                <a href="#jadwal-shalat" @click.prevent="go('jadwal-shalat')"
                   class="inline-flex items-center gap-2 min-h-[44px] px-5 py-3 rounded-full bg-white/5 hover:bg-white/12 text-white/90 font-medium text-sm sm:text-base border border-white/20 transition-all duration-200 hover:-translate-y-0.5 active:scale-95">
                    <span class="material-symbols-outlined text-[20px]">schedule</span>
                    <span>Jadwal Shalat</span>
                </a>
            </div>

            <div class="hero-anim grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 w-full max-w-4xl text-left" style="--hero-delay: 420ms">
                @foreach([
                    ['icon' => 'mosque', 'title' => 'Jadwal Shalat', 'desc' => 'Berjamaah tepat waktu'],
                    ['icon' => 'auto_stories', 'title' => 'Kajian & Kegiatan', 'desc' => 'Rutin untuk jemaah'],
                    ['icon' => 'receipt_long', 'title' => 'Laporan Keuangan', 'desc' => 'Tercatat & terbuka'],
                    ['icon' => 'volunteer_activism', 'title' => 'Zakat & Kurban', 'desc' => 'Amanah & tertib'],
                ] as $chip)
                    <div class="p-4 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 hover:bg-white/15 hover:border-white/25 transition-all duration-200">
                        <span class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-secondary-fixed mb-2.5">
                            <span class="material-symbols-outlined text-[24px]">{{ $chip['icon'] }}</span>
                        </span>
                        <div class="font-bold text-sm text-white">{{ $chip['title'] }}</div>
                        <div class="text-xs text-white/70 mt-0.5">{{ $chip['desc'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ============================ JADWAL SHALAT ============================ --}}
<section id="jadwal-shalat" class="py-20 px-4 sm:px-6 lg:px-8 bg-surface">
    <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-2xl mx-auto reveal reveal-title">
            <h2 class="font-serif text-2xl sm:text-4xl font-bold text-primary tracking-tight">Jadwal Shalat Berjamaah</h2>
            <p class="text-sm sm:text-base text-ink-soft leading-relaxed">
                {{ $jadwalSubtitle }} &bull; <span x-text="liveHijriDate ? liveHijriDate : '{{ $hijriDate }}'">{{ $hijriDate }}</span>
            </p>
        </div>

        @if($prayerAvailable)
            {{-- ======================= JADWAL TERSEDIA ======================= --}}

            {{-- Kartu utama: shalat berikutnya + hitung mundur real-time --}}
            @if($nextPrayer)
                <div class="mt-10 reveal">
                    <div class="next-glow relative overflow-hidden rounded-3xl grad-hero p-6 text-white sm:p-8">
                        <div class="pattern-arch absolute inset-0 opacity-50" aria-hidden="true"></div>

                        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                            <div class="flex items-center gap-4">
                                <span class="w-14 h-14 shrink-0 rounded-2xl bg-white/10 ring-1 ring-white/20 flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[28px] text-gold-softdim"
                                          x-text="currentPrayer ? currentPrayer.icon : '{{ $nextPrayer['icon'] }}'">{{ $nextPrayer['icon'] }}</span>
                                </span>
                                <div>
                                    <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-gold-softdim">Shalat berikutnya</p>
                                    <p class="font-serif text-2xl font-bold leading-tight"
                                       x-text="currentPrayer ? currentPrayer.name : '{{ $nextPrayer['name'] }}'">{{ $nextPrayer['name'] }}</p>
                                    <p class="mt-0.5 text-xs text-brand-soft">
                                        <span x-text="currentPrayer ? currentPrayer.label : '{{ $nextPrayer['label'] }}'">{{ $nextPrayer['label'] }}</span> &bull; {{ $prayerZone }} &bull;
                                        <span x-text="currentPrayer && currentPrayer.rollover ? 'Besok' : 'Hari ini'">@if($nextPrayer['rollover'])Besok@else Hari ini @endif</span>, {{ $nextPrayer['at']->locale('id')->translatedFormat('d F Y') }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-end gap-6">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-soft">Adzan</p>
                                    <p class="time-figure time-in text-4xl font-extrabold leading-none" style="--time-delay:120ms"
                                       x-text="currentPrayer ? currentPrayer.adzan : '{{ $nextPrayer['adzan'] }}'">{{ $nextPrayer['adzan'] }}</p>
                                </div>
                                <div class="border-l border-white/15 pl-6">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-soft">Iqamah</p>
                                    <p class="time-figure time-in text-2xl font-bold leading-none text-gold-softdim" style="--time-delay:200ms"
                                       x-text="currentPrayer ? currentPrayer.iqamah : '{{ $nextPrayer['iqamah'] ?: date('H:i', strtotime($nextPrayer['adzan'] . ' +10 minutes')) }}'">{{ $nextPrayer['iqamah'] ?: date('H:i', strtotime($nextPrayer['adzan'] . ' +10 minutes')) }}</p>
                                </div>
                                <div class="border-l border-white/15 pl-6">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-soft">Menuju adzan</p>
                                    <p class="time-figure font-mono text-2xl font-bold leading-none text-gold-softdim"
                                       x-show="!adzanReached" x-text="formatDuration(remaining)">{{ gmdate('H:i:s', (int) $nextPrayer['countdown']) }}</p>
                                    <p class="text-sm font-semibold leading-none text-gold-softdim" x-show="adzanReached" x-cloak>Waktu adzan telah masuk</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Waktu tambahan (Imsak/Terbit) --}}
            @if(count($prayerExtras) > 0)
                <div class="mt-5 flex flex-wrap justify-center gap-3 reveal">
                    @foreach($prayerExtras as $extra)
                        <span class="inline-flex items-center gap-2 rounded-full border border-surface-high bg-white px-4 py-2 text-sm text-ink-soft shadow-sm">
                            <span class="material-symbols-outlined text-[18px] text-primary">{{ $extra['icon'] }}</span>
                            {{ $extra['name'] }}
                            <strong class="time-figure font-bold text-ink"
                                    x-text="getPrayerTime('{{ $extra['key'] }}', '{{ $extra['time'] }}')">{{ $extra['time'] }}</strong>
                            <span class="text-[11px] text-ink-soft">{{ $prayerZone }}</span>
                        </span>
                    @endforeach
                </div>
            @endif

            {{-- Kartu lima waktu shalat --}}
            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5 sm:gap-5">
                @foreach($prayerTimes as $index => $time)
                    <div class="reveal [--reveal-delay:{{ $index * 90 }}ms] group relative flex flex-col items-center rounded-2xl sm:rounded-3xl border bg-surface-container-lowest p-5 text-center shadow-xs transition-all duration-300 hover:-translate-y-1 hover:shadow-md"
                         :class="isNextPrayer('{{ $time['key'] }}') ? 'border-primary ring-2 ring-primary/20 shadow-md' : 'border-outline-variant/40 hover:border-primary/30'">
                        <span class="icon-box w-12 h-12 rounded-2xl flex items-center justify-center transition-colors"
                              :class="isNextPrayer('{{ $time['key'] }}') ? 'bg-primary text-on-primary' : 'bg-surface-container text-primary'">
                            <span class="material-symbols-outlined text-[24px]">{{ $time['icon'] }}</span>
                        </span>

                        <h3 class="font-serif text-base font-bold text-primary mt-3">{{ $time['name'] }}</h3>
                        <p class="text-[11px] text-ink-soft">{{ $time['label'] }}</p>

                        <p class="time-figure time-in mt-2 text-3xl font-extrabold tracking-tight text-ink"
                           style="--time-delay:{{ $index * 90 + 120 }}ms"
                           x-text="getPrayerTime('{{ $time['key'] }}', '{{ $time['adzan'] }}')">{{ $time['adzan'] }}</p>
                        <span class="mt-0.5 text-[11px] font-semibold uppercase tracking-wider text-ink-soft">{{ $prayerZone }}</span>

                        <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-surface-container px-2.5 py-0.5 text-[11px] font-medium text-ink-soft">
                            <span class="material-symbols-outlined text-[13px] text-primary">groups</span>
                            <span>iqamah</span>
                            <span x-text="formatIqamahTime(getPrayerTime('{{ $time['key'] }}', '{{ $time['adzan'] }}'))">{{ $time['iqamah'] ?: date('H:i', strtotime($time['adzan'] . ' +10 minutes')) }}</span>
                        </span>

                        <span x-show="isNextPrayer('{{ $time['key'] }}')"
                              class="mt-3 inline-block rounded-full bg-primary px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-on-primary">Berikutnya</span>
                    </div>
                @endforeach
            </div>

            {{-- Pintasan ke jadwal lengkap PWA --}}
            <div class="mt-8 flex flex-wrap justify-center items-center gap-3 reveal">
                <a href="{{ route('app.jadwal-sholat') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-surface-container-lowest border border-outline-variant/60 text-xs font-semibold text-primary hover:bg-surface-container transition-all shadow-xs hover:-translate-y-0.5 active:scale-95">
                    <span class="material-symbols-outlined text-[18px]">calendar_month</span>
                    <span>Jadwal Sholat 30 Hari Lengkap di Aplikasi Jemaah</span>
                    <span class="material-symbols-outlined text-[16px]">chevron_right</span>
                </a>
            </div>
        @else
            {{-- ================== BELUM ADA DATA (placeholder rapi) ==================
                 Tidak menampilkan kartu berisi garis/dash, agar tidak terlihat seperti bug. --}}
            <div class="mt-10 reveal">
                <div class="relative overflow-hidden rounded-3xl border border-surface-high bg-white p-8 text-center shadow-sm sm:p-12">
                    <span class="material-symbols-outlined pointer-events-none absolute -right-6 -bottom-8 text-[150px] text-primary/5" aria-hidden="true">schedule</span>

                    <div class="relative mx-auto max-w-xl">
                        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-surface-container text-primary">
                            <span class="material-symbols-outlined text-[32px]">schedule</span>
                        </span>

                        <h3 class="font-serif mt-5 text-xl font-bold text-primary">Jadwal shalat belum diatur</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-soft">
                            Jadwal shalat berjamaah belum dipublikasikan melalui sistem. Silakan merujuk
                            pengumuman resmi pengurus DKM di masjid.
                        </p>

                        <div class="mt-6 flex flex-wrap justify-center gap-2">
                            @foreach($prayerTimes as $time)
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-surface-high bg-surface px-3 py-1.5 text-xs font-semibold text-ink-soft">
                                    <span class="material-symbols-outlined text-[16px] text-primary">{{ $time['icon'] }}</span>
                                    {{ $time['name'] }}
                                </span>
                            @endforeach
                        </div>

                        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-surface-high bg-surface-low px-5 py-4 text-left text-xs leading-relaxed text-ink-soft">
                            <span class="material-symbols-outlined text-[18px] text-primary">info</span>
                            <p>
                                Sementara ini silakan merujuk pengumuman resmi pengurus DKM di masjid.
                                Seluruh waktu pada sistem mengikuti zona waktu {{ $prayerZone }}.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Panel tambahan (expandable, tetap di halaman ini) --}}
        <div class="mt-6 reveal">
            <div class="overflow-hidden rounded-2xl border border-surface-high bg-white shadow-sm">
                <button type="button" @click="showScheduleNotes = !showScheduleNotes"
                        class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left transition-colors hover:bg-surface-low focus-ring"
                        :aria-expanded="showScheduleNotes ? 'true' : 'false'">
                    <span class="flex items-center gap-3">
                        <span class="material-symbols-outlined text-[20px] text-primary">help</span>
                        <span class="text-sm font-semibold text-primary">Catatan &amp; sumber jadwal</span>
                    </span>
                    <span class="material-symbols-outlined text-[20px] text-ink-soft transition-transform duration-300"
                          :class="showScheduleNotes ? 'rotate-180' : ''">expand_more</span>
                </button>

                <div x-show="showScheduleNotes" x-transition x-cloak class="border-t border-outline-variant/30 px-5 py-4">
                    <ul class="flex flex-col gap-3 text-sm text-ink-soft">
                        @foreach([
                            'Jadwal mengikuti data yang diisi pengurus DKM pada pengaturan sistem, bukan perkiraan aplikasi.',
                            'Seluruh waktu ditampilkan dalam zona waktu ' . $prayerZone . ' (Asia/Jakarta).',
                            'Iqamah adalah jeda setelah adzan dan hanya tampil bila pengurus mengisinya.',
                            'Jadwal dapat menyesuaikan hasil hisab yang berlaku di wilayah masjid.',
                        ] as $note)
                            <li class="flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-[16px] text-primary mt-0.5">check_circle</span>
                                <span class="leading-relaxed">{{ $note }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="mt-8 flex flex-wrap justify-center gap-3 reveal">
            <a href="#layanan" @click.prevent="go('layanan')"
               class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-primary text-on-primary text-sm font-semibold hover:bg-primary/90 shadow-sm transition-all hover:-translate-y-0.5 focus-ring">
                <span class="material-symbols-outlined text-[18px]">grid_view</span>
                Lihat Layanan Masjid
            </a>
            <a href="#kontak" @click.prevent="go('kontak')"
               class="inline-flex items-center gap-2 px-5 py-3 rounded-full border border-surface-high bg-white text-primary text-sm font-semibold hover:bg-surface transition-colors focus-ring">
                <span class="material-symbols-outlined text-[18px]">pin_drop</span>
                Lokasi &amp; Kontak
            </a>
        </div>
    </div>
</section>

{{-- ============================ TENTANG MASJID ============================ --}}
<section id="tentang" class="py-20 px-4 sm:px-6 lg:px-8 bg-surface-low">
    <div class="max-w-7xl mx-auto">
        <div class="grid gap-12 lg:grid-cols-2 lg:items-center">
            <div class="reveal">
                <h2 class="font-serif text-2xl sm:text-4xl font-bold text-primary tracking-tight">Tentang {{ $namaMasjid ?: 'DKM-HUB' }}</h2>
                <p class="text-sm sm:text-base text-ink-soft leading-relaxed">
                    Masjid bukan hanya tempat shalat, tetapi juga pusat pembinaan umat. {{ $namaMasjid ?: 'DKM-HUB' }} hadir
                    sebagai portal publik yang menghimpun informasi dan layanan masjid agar jemaah lebih
                    mudah mengikuti jadwal ibadah, kegiatan, serta layanan sosial masjid.
                </p>
                <p class="mt-4 text-sm sm:text-base text-ink-soft leading-relaxed">
                    Seluruh pencatatan, mulai dari jadwal petugas Jumat, agenda kegiatan, pengajuan zakat
                    dan kurban, hingga kas masjid, dikelola pengurus melalui satu sistem yang tertib dan
                    dapat ditinjau kembali.
                </p>

                <div class="mt-7 flex flex-wrap gap-3">
                    <a href="#visi-misi" @click.prevent="go('visi-misi')"
                       class="inline-flex items-center gap-2 min-h-[44px] px-5 py-3 rounded-full bg-primary text-on-primary hover:bg-primary-container hover:text-on-primary-container text-sm font-semibold shadow-xs transition-all hover:-translate-y-0.5">
                        <span class="material-symbols-outlined text-[18px]">flag</span>
                        Visi &amp; Misi
                    </a>
                    <a href="#transparansi" @click.prevent="go('transparansi')"
                       class="inline-flex items-center gap-2 min-h-[44px] px-5 py-3 rounded-full bg-secondary-container text-on-secondary-container hover:bg-secondary-fixed text-sm font-bold shadow-xs transition-all hover:-translate-y-0.5 focus-ring">
                        <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                        Laporan Keuangan
                    </a>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach([
                    ['icon' => 'schedule', 'title' => 'Informasi Ibadah', 'desc' => 'Jadwal shalat berjamaah dan susunan petugas shalat Jumat yang selalu diperbarui.'],
                    ['icon' => 'campaign', 'title' => 'Kegiatan Umat', 'desc' => 'Agenda kajian, peringatan hari besar Islam, dan program masjid untuk jemaah.'],
                    ['icon' => 'volunteer_activism', 'title' => 'Layanan ZIS', 'desc' => 'Zakat, infak, sedekah, dan kurban yang dicatat serta diverifikasi pengurus.'],
                    ['icon' => 'verified_user', 'title' => 'Tata Kelola', 'desc' => 'Kas masjid tercatat rapi dan dapat ditinjau melalui halaman transparansi.'],
                ] as $index => $item)
                    <div class="reveal [--reveal-delay:{{ $index * 80 }}ms] group p-6 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm transition-all hover:-translate-y-1 hover:shadow-md">
                        <span class="icon-box w-11 h-11 rounded-xl bg-primary/8 text-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[22px]">{{ $item['icon'] }}</span>
                        </span>
                        <h3 class="font-serif text-base font-bold text-primary mt-4">{{ $item['title'] }}</h3>
                        <p class="text-sm text-ink-soft leading-relaxed mt-1.5">{{ $item['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

{{-- ============================== VISI & MISI ============================== --}}
<section id="visi-misi" class="py-16 sm:py-20 px-4 sm:px-6 lg:px-8 bg-surface">
    <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-2xl mx-auto reveal reveal-title">
            <h2 class="font-serif text-2xl sm:text-4xl font-bold text-primary tracking-tight">Visi &amp; Misi</h2>
            <p class="text-sm sm:text-base text-ink-soft leading-relaxed mt-2">
                Pedoman pengurus DKM dalam melayani jemaah dan membangun kemakmuran masjid.
            </p>
        </div>

        <div class="mt-10 grid gap-6 lg:grid-cols-12 lg:items-stretch">
            <div class="lg:col-span-5 reveal">
                <div class="h-full p-8 sm:p-10 rounded-2xl bg-primary text-surface-low shadow-sm relative overflow-hidden">
                    <span class="material-symbols-outlined absolute -right-4 -bottom-6 text-[140px] text-white/5" aria-hidden="true">format_quote</span>
                    <div class="relative">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-[0.16em] text-gold-softdim">
                            <span class="material-symbols-outlined text-[16px]">format_quote</span>
                            Visi
                        </span>
                        <blockquote class="font-serif italic text-lg sm:text-xl leading-relaxed text-white mt-4">
                            &ldquo;{{ $visi }}&rdquo;
                        </blockquote>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7 reveal [--reveal-delay:90ms]">
                <div class="h-full p-8 sm:p-10 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm">
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-[0.16em] text-primary">
                        <span class="material-symbols-outlined text-[16px]">checklist</span>
                        Misi
                    </span>

                    <ol class="mt-6 flex flex-col gap-4">
                        @foreach($misi as $index => $poin)
                            <li class="flex items-start gap-4">
                                <span class="w-8 h-8 shrink-0 rounded-full bg-secondary-container text-on-secondary-container font-bold text-sm flex items-center justify-center">
                                    {{ $index + 1 }}
                                </span>
                                <span class="text-sm sm:text-base text-ink-soft leading-relaxed pt-1">{{ $poin }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ============================== LAYANAN ============================== --}}
<section id="layanan" class="relative overflow-hidden py-20 px-4 sm:px-6 lg:px-8 bg-surface-low">
    <div class="relative max-w-7xl mx-auto">
        <div class="text-center max-w-2xl mx-auto reveal reveal-title">
            
            <h2 class="font-serif text-2xl sm:text-4xl font-bold text-primary tracking-tight">Layanan Masjid untuk Jemaah</h2>
            <p class="text-sm sm:text-base text-ink-soft leading-relaxed">
                Empat layanan utama yang bisa jemaah akses langsung dari halaman ini.
            </p>
        </div>

        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4 reveal reveal-group">
            @foreach($layanan as $index => $item)
                <a href="#{{ $item['anchor'] }}" @click.prevent="go('{{ $item['anchor'] }}')"
                   class="reveal reveal-scale [--reveal-delay:{{ $index * 90 }}ms] group flex flex-col p-6 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:shadow-lg hover:border-primary/40">
                    <div class="flex items-start justify-between gap-3">
                        <span class="icon-box w-12 h-12 rounded-2xl bg-primary text-on-primary flex items-center justify-center shadow-sm">
                            <span class="material-symbols-outlined text-[24px]">{{ $item['icon'] }}</span>
                        </span>
                        <span class="material-symbols-outlined text-line/50 transition-all duration-300 group-hover:translate-x-0.5 group-hover:text-primary">south</span>
                    </div>

                    <h3 class="font-serif text-lg font-bold text-primary mt-4 group-hover:text-primary transition-colors">{{ $item['title'] }}</h3>
                    <p class="mt-1 text-xs font-bold uppercase tracking-wider text-secondary">{{ $item['tagline'] }}</p>
                    <p class="mt-2 text-sm text-ink-soft leading-relaxed flex-grow">{{ $item['desc'] }}</p>

                    <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-primary">
                        Buka
                        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ============================== KEGIATAN ============================== --}}
<section id="kegiatan" class="py-20 px-4 sm:px-6 lg:px-8 bg-surface">

    <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-2xl mx-auto reveal reveal-title">
            <h2 class="font-serif text-2xl sm:text-4xl font-bold text-primary tracking-tight">Program &amp; Kegiatan Masjid</h2>
            <p class="text-sm sm:text-base text-ink-soft leading-relaxed">
                Tiga pilar pelayanan yang berjalan berdampingan dengan agenda kegiatan masjid.
            </p>
        </div>

        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 reveal reveal-group">
            @foreach([
                ['icon' => 'mosque', 'label' => 'Pilar 1', 'title' => 'Ibadah & Jadwal', 'desc' => 'Shalat berjamaah lima waktu, jadwal petugas shalat Jumat, serta pengingat hari besar Islam.'],
                ['icon' => 'auto_stories', 'label' => 'Pilar 2', 'title' => 'Pembinaan & Kajian', 'desc' => 'Agenda kajian dan kegiatan pendidikan yang dipublikasikan untuk seluruh jemaah.'],
                ['icon' => 'volunteer_activism', 'label' => 'Pilar 3', 'title' => 'Sosial & ZISWAF', 'desc' => 'Penyaluran zakat, infak, sedekah, dan kurban secara tertib serta tepat sasaran.'],
            ] as $index => $pilar)
                <div class="reveal [--reveal-delay:{{ $index * 80 }}ms] group p-6 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm transition-all hover:-translate-y-1 hover:shadow-md {{ $index === 2 ? 'sm:col-span-2 lg:col-span-1' : '' }}">
                    <div class="flex items-center justify-between">
                        <span class="icon-box w-12 h-12 rounded-2xl bg-primary/8 text-primary flex items-center justify-center">
                            <span class="material-symbols-outlined text-[24px]">{{ $pilar['icon'] }}</span>
                        </span>
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-secondary">{{ $pilar['label'] }}</span>
                    </div>
                    <h3 class="font-serif text-lg font-bold text-primary mt-4">{{ $pilar['title'] }}</h3>
                    <p class="text-sm text-ink-soft leading-relaxed mt-1.5">{{ $pilar['desc'] }}</p>
                </div>
            @endforeach
        </div>

        <div x-data="{
            events: @js($eventsForDrawer),
            selectedYear: 'semua',
            selectedCategory: 'semua',
            galleryModalOpen: false,
            activeEvent: null,
            activePhotoIndex: 0,
            lightboxOpen: false,

            get filteredEvents() {
                return this.events.filter(e => {
                    const matchYear = this.selectedYear === 'semua' || String(e.year) === String(this.selectedYear);
                    const matchCat = this.selectedCategory === 'semua' || e.category === this.selectedCategory;
                    return matchYear && matchCat;
                });
            },

            scrollRail(direction) {
                const rail = this.$refs.agendaRail;
                if (!rail) return;
                const amount = rail.clientWidth * 0.75;
                rail.scrollBy({
                    left: direction === 'next' ? amount : -amount,
                    behavior: window.__dkmReducedMotion ? 'auto' : 'smooth'
                });
            },

            openModal(event) {
                this.activeEvent = event;
                this.galleryModalOpen = true;
                this.lightboxOpen = false;
                document.body.style.overflow = 'hidden';
            },

            closeModal() {
                this.galleryModalOpen = false;
                this.lightboxOpen = false;
                this.activeEvent = null;
                document.body.style.overflow = '';
            },

            openLightbox(index) {
                this.activePhotoIndex = index;
                this.lightboxOpen = true;
            },

            closeLightbox() {
                this.lightboxOpen = false;
            },

            prevPhoto() {
                if (!this.activeEvent || !this.activeEvent.photos || !this.activeEvent.photos.length) return;
                this.activePhotoIndex = (this.activePhotoIndex - 1 + this.activeEvent.photos.length) % this.activeEvent.photos.length;
            },

            nextPhoto() {
                if (!this.activeEvent || !this.activeEvent.photos || !this.activeEvent.photos.length) return;
                this.activePhotoIndex = (this.activePhotoIndex + 1) % this.activeEvent.photos.length;
            }
        }"
        @dkm-open-agenda.window="openModal($event.detail)"
        class="mt-12 reveal">

        {{-- Header Agenda Rail & Navigasi Scroll --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between mb-6">
            <div>
                <h3 class="font-serif text-xl sm:text-2xl font-bold text-primary tracking-tight">Agenda &amp; Dokumentasi Kegiatan</h3>
                <p class="text-xs sm:text-sm text-ink-soft mt-1 leading-relaxed">
                    Jadwal kegiatan jemaah, syiar dakwah, dan arsip foto dokumentasi program {{ $namaMasjid ?: 'masjid' }}.
                </p>
            </div>

            {{-- Kontrol Navigasi Rel Horisontal --}}
            <div class="flex items-center gap-2 self-start sm:self-auto">
                <button type="button"
                        @click="scrollRail('prev')"
                        class="w-11 h-11 rounded-full border border-outline-variant bg-surface-container-lowest text-ink-soft hover:bg-surface-container hover:text-primary flex items-center justify-center transition-colors focus-ring cursor-pointer"
                        aria-label="Geser agenda ke kiri">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">chevron_left</span>
                </button>
                <button type="button"
                        @click="scrollRail('next')"
                        class="w-11 h-11 rounded-full border border-outline-variant bg-surface-container-lowest text-ink-soft hover:bg-surface-container hover:text-primary flex items-center justify-center transition-colors focus-ring cursor-pointer"
                        aria-label="Geser agenda ke kanan">
                    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">chevron_right</span>
                </button>
                <a href="{{ route('public.events.index') }}"
                   class="hidden md:inline-flex items-center gap-1 min-h-[44px] px-4 py-2 rounded-full border border-outline-variant bg-surface-container-lowest text-xs font-semibold text-primary hover:bg-surface-container transition-colors focus-ring">
                    <span>Semua Arsip</span>
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">arrow_outward</span>
                </a>
            </div>
        </div>

        {{-- 1. MD3 Filter Chips (Tahun & Kategori) --}}
        <div class="mb-6 space-y-3.5">
            {{-- Filter Baris 1: Tahun --}}
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter berdasarkan tahun">
                <span class="inline-flex items-center gap-1 text-xs font-bold uppercase tracking-wider text-on-surface-variant pr-1">
                    <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">calendar_today</span>
                    <span>Tahun</span>
                </span>
                <button type="button"
                        @click="selectedYear = 'semua'"
                        :class="selectedYear === 'semua'
                            ? 'bg-secondary-container text-on-secondary-container border-secondary/40 font-bold shadow-xs'
                            : 'bg-surface-container-lowest text-on-surface-variant border-outline-variant hover:bg-surface-container-low font-medium'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[38px] rounded-full text-xs font-sans border transition-all duration-200 focus-ring cursor-pointer"
                        :aria-pressed="selectedYear === 'semua' ? 'true' : 'false'">
                    <span x-show="selectedYear === 'semua'" class="material-symbols-outlined text-[16px]" aria-hidden="true">check</span>
                    <span>Semua Tahun</span>
                </button>
                @foreach($availableYears as $yr)
                    <button type="button"
                            @click="selectedYear = '{{ $yr }}'"
                            :class="selectedYear === '{{ $yr }}'
                                ? 'bg-secondary-container text-on-secondary-container border-secondary/40 font-bold shadow-xs'
                                : 'bg-surface-container-lowest text-on-surface-variant border-outline-variant hover:bg-surface-container-low font-medium'"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[38px] rounded-full text-xs font-sans border transition-all duration-200 focus-ring cursor-pointer"
                            :aria-pressed="selectedYear === '{{ $yr }}' ? 'true' : 'false'">
                        <span x-show="selectedYear === '{{ $yr }}'" class="material-symbols-outlined text-[16px]" aria-hidden="true">check</span>
                        <span>{{ $yr }}</span>
                    </button>
                @endforeach
            </div>

            {{-- Filter Baris 2: Kategori --}}
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter berdasarkan kategori">
                <span class="inline-flex items-center gap-1 text-xs font-bold uppercase tracking-wider text-on-surface-variant pr-1">
                    <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">label</span>
                    <span>Kategori</span>
                </span>
                <button type="button"
                        @click="selectedCategory = 'semua'"
                        :class="selectedCategory === 'semua'
                            ? 'bg-primary-container text-on-primary-container border-primary-container font-bold shadow-xs'
                            : 'bg-surface-container-lowest text-on-surface-variant border-outline-variant hover:bg-surface-container-low font-medium'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[38px] rounded-full text-xs font-sans border transition-all duration-200 focus-ring cursor-pointer"
                        :aria-pressed="selectedCategory === 'semua' ? 'true' : 'false'">
                    <span x-show="selectedCategory === 'semua'" class="material-symbols-outlined text-[16px]" aria-hidden="true">check</span>
                    <span>Semua Kategori</span>
                </button>
                @foreach($availableCategories as $cat)
                    <button type="button"
                            @click="selectedCategory = '{{ $cat }}'"
                            :class="selectedCategory === '{{ $cat }}'
                                ? 'bg-primary-container text-on-primary-container border-primary-container font-bold shadow-xs'
                                : 'bg-surface-container-lowest text-on-surface-variant border-outline-variant hover:bg-surface-container-low font-medium'"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[38px] rounded-full text-xs font-sans border transition-all duration-200 focus-ring cursor-pointer"
                            :aria-pressed="selectedCategory === '{{ $cat }}' ? 'true' : 'false'">
                        <span x-show="selectedCategory === '{{ $cat }}'" class="material-symbols-outlined text-[16px]" aria-hidden="true">check</span>
                        <span>{{ $cat }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- 2. Horizontal Scrollable Rail --}}
        <div class="relative">
            <div x-ref="agendaRail"
                 class="flex gap-5 overflow-x-auto pb-4 pt-1 scroll-smooth snap-x snap-mandatory focus:outline-none [-ms-overflow-style:none] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
                 tabindex="0"
                 role="region"
                 aria-label="Daftar rel kartu agenda">
                <template x-for="(item, index) in filteredEvents" :key="item.id || index">
                    <article class="snap-start shrink-0 w-[285px] sm:w-[325px] md:w-[340px] flex flex-col rounded-2xl bg-surface-container-lowest border border-outline-variant/60 shadow-xs transition-all duration-300 hover:-translate-y-1 hover:shadow-md overflow-hidden">
                        {{-- Thumbnail 16:9 --}}
                        <div class="relative aspect-video w-full overflow-hidden bg-surface-container-low border-b border-outline-variant/40">
                            <template x-if="item.gambar">
                                <img :src="'/storage/' + item.gambar"
                                     :alt="item.title"
                                     loading="lazy"
                                     class="h-full w-full object-cover">
                            </template>
                            <template x-if="!item.gambar">
                                <div class="flex h-full w-full flex-col items-center justify-center gap-1.5 text-on-surface-variant/70">
                                    <span class="material-symbols-outlined text-3xl" aria-hidden="true">event</span>
                                    <span class="text-xs font-medium">Dokumentasi Masjid</span>
                                </div>
                            </template>

                            {{-- Lencana Tahun --}}
                            <span class="absolute top-2.5 left-2.5 inline-flex items-center rounded-md bg-surface-container-lowest/90 backdrop-blur-xs px-2 py-0.5 text-[11px] font-bold text-ink-soft border border-outline-variant/60"
                                  x-text="item.year"></span>

                            {{-- Lencana Jumlah Galeri Foto --}}
                            <template x-if="item.photos && item.photos.length > 1">
                                <span class="absolute bottom-2.5 right-2.5 inline-flex items-center gap-1 rounded-full bg-brand-deep/80 backdrop-blur-xs px-2.5 py-1 text-xs font-semibold text-white">
                                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">photo_library</span>
                                    <span x-text="item.photos.length + ' Foto'"></span>
                                </span>
                            </template>
                        </div>

                        {{-- Isi Kartu --}}
                        <div class="flex flex-col flex-grow p-5 gap-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex rounded-full bg-primary-fixed text-primary px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider"
                                      x-text="item.category"></span>
                                <span class="text-[11px] text-ink-soft font-medium flex items-center gap-1" x-show="item.lokasi">
                                    <span class="material-symbols-outlined text-[14px] text-primary" aria-hidden="true">location_on</span>
                                    <span x-text="item.lokasi"></span>
                                </span>
                            </div>

                            <h4 class="font-serif text-base sm:text-lg font-bold text-primary leading-snug line-clamp-2"
                                x-text="item.title"></h4>

                            <p class="flex items-center gap-1.5 text-xs text-ink-soft font-medium">
                                <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">calendar_month</span>
                                <span x-text="item.date_formatted + (item.time_formatted ? ' • ' + item.time_formatted : '')"></span>
                            </p>

                            <p class="text-xs sm:text-sm text-ink-soft leading-relaxed line-clamp-2"
                               x-text="item.ringkasan"></p>

                            <div class="mt-auto pt-2 border-t border-outline-variant/40 flex items-center justify-between">
                                <button type="button"
                                        @click="openModal(item)"
                                        class="inline-flex items-center gap-1.5 min-h-[44px] text-left text-xs sm:text-sm font-bold text-primary hover:text-gold transition-colors focus-ring cursor-pointer">
                                    <span>Lihat detail &amp; galeri</span>
                                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                                </button>
                            </div>
                        </div>
                    </article>
                </template>
            </div>

            {{-- Empty State (bila tidak ada kartu yang cocok dengan filter) --}}
            <div x-show="filteredEvents.length === 0" x-cloak class="p-10 sm:p-12 rounded-2xl border border-dashed border-outline-variant bg-surface-container-lowest text-center my-2">
                <span class="material-symbols-outlined text-5xl text-outline" aria-hidden="true">event_busy</span>
                <h4 class="font-serif text-lg font-bold text-primary mt-3">Tidak ada agenda yang cocok</h4>
                <p class="mx-auto mt-1 max-w-md text-xs sm:text-sm text-ink-soft leading-relaxed">
                    Tidak ditemukan kegiatan untuk filter tahun dan kategori yang dipilih.
                </p>
                <button type="button"
                        @click="selectedYear = 'semua'; selectedCategory = 'semua'"
                        class="mt-4 inline-flex items-center gap-1.5 min-h-[44px] px-4 py-2 rounded-full border border-outline text-xs font-semibold text-primary hover:bg-surface-container transition-colors focus-ring cursor-pointer">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">refresh</span>
                    <span>Tampilkan Semua Agenda</span>
                </button>
            </div>
        </div>

        {{-- 3. MD3 Gallery Modal --}}
        <div x-show="galleryModalOpen"
             x-cloak
             class="fixed inset-0 z-[80] flex items-center justify-center p-4 sm:p-6"
             role="dialog"
             aria-modal="true"
             :aria-labelledby="activeEvent ? 'agenda-title-' + activeEvent.id : ''">

            {{-- Backdrop --}}
            <div x-show="galleryModalOpen"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="closeModal()"
                 class="fixed inset-0 bg-brand-deep/60 backdrop-blur-xs"></div>

            {{-- Wadah Dialog Modal --}}
            <div x-show="galleryModalOpen"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-4"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-4"
                 class="relative w-full max-w-3xl max-h-[90vh] flex flex-col rounded-3xl bg-surface border border-outline-variant shadow-2xl overflow-hidden z-10">

                {{-- Kepala Modal --}}
                <div class="flex items-start justify-between gap-4 border-b border-outline-variant/60 bg-surface-container-lowest px-5 py-4 sm:px-6">
                    <div class="min-w-0 flex-grow">
                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                            <span class="inline-flex rounded-full bg-primary-fixed text-primary px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider"
                                  x-text="activeEvent ? activeEvent.category : ''"></span>
                            <span class="inline-flex rounded-md bg-surface-container-high px-2 py-0.5 text-[11px] font-bold text-on-surface-variant"
                                  x-text="activeEvent ? activeEvent.year : ''"></span>
                        </div>
                        <h3 :id="activeEvent ? 'agenda-title-' + activeEvent.id : ''"
                            class="font-serif text-lg sm:text-2xl font-bold text-primary leading-snug"
                            x-text="activeEvent ? activeEvent.title : ''"></h3>
                    </div>

                    <button type="button"
                            @click="closeModal()"
                            class="w-11 h-11 shrink-0 rounded-full flex items-center justify-center text-ink-soft hover:bg-surface-container hover:text-primary transition-colors focus-ring cursor-pointer"
                            aria-label="Tutup rincian kegiatan">
                        <span class="material-symbols-outlined text-[22px]" aria-hidden="true">close</span>
                    </button>
                </div>

                {{-- Isi Modal (Bisa Digulir) --}}
                <div class="flex-grow overflow-y-auto px-5 py-5 sm:px-6 space-y-5">
                    {{-- Baris Meta: Tanggal, Waktu, Lokasi --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs sm:text-sm text-ink-soft">
                        <div class="flex items-center gap-2.5 p-3 rounded-xl bg-surface-container-low border border-outline-variant/50">
                            <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">calendar_month</span>
                            <div>
                                <span class="block text-[11px] font-bold text-on-surface-variant uppercase tracking-wider">Tanggal &amp; Waktu</span>
                                <span class="font-medium text-primary" x-text="activeEvent ? (activeEvent.date_formatted + (activeEvent.time_formatted ? ' • ' + activeEvent.time_formatted : '')) : ''"></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2.5 p-3 rounded-xl bg-surface-container-low border border-outline-variant/50">
                            <span class="material-symbols-outlined text-[20px] text-primary" aria-hidden="true">location_on</span>
                            <div>
                                <span class="block text-[11px] font-bold text-on-surface-variant uppercase tracking-wider">Lokasi</span>
                                <span class="font-medium text-primary" x-text="activeEvent ? activeEvent.lokasi : '{{ addslashes($namaMasjid ?: 'Masjid Utama') }}'"></span>
                            </div>
                        </div>
                    </div>

                    {{-- Deskripsi Rinci --}}
                    <div class="space-y-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-on-surface-variant flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">description</span>
                            <span>Deskripsi Kegiatan</span>
                        </h4>
                        <p class="text-xs sm:text-sm text-ink-soft leading-relaxed whitespace-pre-line"
                           x-text="activeEvent ? (activeEvent.deskripsi || 'Belum ada rincian deskripsi tambahan untuk kegiatan ini.') : ''"></p>
                    </div>

                    {{-- Grid Galeri Foto Dokumentasi --}}
                    <div class="space-y-3 pt-2 border-t border-outline-variant/40">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-on-surface-variant flex items-center gap-1.5">
                                <span class="material-symbols-outlined text-[16px] text-primary" aria-hidden="true">photo_library</span>
                                <span>Galeri Dokumentasi</span>
                            </h4>
                            <span class="text-xs font-semibold text-primary"
                                  x-show="activeEvent && activeEvent.photos && activeEvent.photos.length > 0"
                                  x-text="(activeEvent ? activeEvent.photos.length : 0) + ' Foto Tersedia'"></span>
                        </div>

                        <template x-if="activeEvent && activeEvent.photos && activeEvent.photos.length > 0">
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                <template x-for="(photo, pIdx) in activeEvent.photos" :key="pIdx">
                                    <div @click="openLightbox(pIdx)"
                                         class="group aspect-video sm:aspect-square rounded-xl overflow-hidden border border-outline-variant/60 bg-surface-container-low relative cursor-pointer shadow-2xs hover:shadow-md transition-all">
                                        <img :src="photo.url"
                                             :alt="photo.caption || activeEvent.title"
                                             class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                                             loading="lazy">
                                        <div class="absolute inset-0 bg-primary/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-on-primary">
                                            <span class="material-symbols-outlined text-2xl" aria-hidden="true">zoom_in</span>
                                        </div>
                                        <span class="absolute bottom-1.5 left-1.5 inline-flex items-center rounded-sm bg-brand-deep/75 px-1.5 py-0.5 text-[10px] font-medium text-white"
                                              x-text="photo.caption"></span>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <template x-if="!activeEvent || !activeEvent.photos || activeEvent.photos.length === 0">
                            <div class="rounded-xl border border-dashed border-outline-variant bg-surface-container-low p-6 text-center">
                                <span class="material-symbols-outlined text-4xl text-outline" aria-hidden="true">photo_camera</span>
                                <p class="mt-2 text-xs sm:text-sm font-semibold text-primary">Belum ada dokumentasi foto</p>
                                <p class="mt-0.5 text-[11px] text-ink-soft">Foto kegiatan ini belum diunggah ke arsip dokumentasi.</p>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Tombol Tindakan Modal --}}
                <div class="border-t border-outline-variant/60 px-5 py-3.5 bg-surface-container-low flex items-center justify-end gap-2.5">
                    <button type="button"
                            @click="closeModal()"
                            class="min-h-[44px] px-5 py-2 rounded-full border border-outline text-xs sm:text-sm font-semibold text-primary hover:bg-surface-container transition-colors focus-ring cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        {{-- 4. Lightbox Penampil Foto Layar Penuh --}}
        <div x-show="lightboxOpen"
             x-cloak
             class="fixed inset-0 z-[90] flex items-center justify-center p-3 sm:p-5 bg-black/90 backdrop-blur-md"
             role="dialog"
             aria-modal="true"
             aria-label="Penampil foto dokumentasi perbesaran">
            <div class="relative w-full max-w-4xl max-h-[92vh] flex flex-col items-center">
                {{-- Bar Kontrol Atas --}}
                <div class="w-full flex items-center justify-between text-white/90 mb-3 px-2">
                    <span class="text-xs sm:text-sm font-medium"
                          x-text="activeEvent && activeEvent.photos ? 'Foto ' + (activePhotoIndex + 1) + ' dari ' + activeEvent.photos.length : ''"></span>
                    <button type="button"
                            @click="closeLightbox()"
                            class="w-11 h-11 rounded-full flex items-center justify-center text-white/90 hover:text-white hover:bg-white/10 transition-colors focus-ring cursor-pointer"
                            aria-label="Tutup penampil foto">
                        <span class="material-symbols-outlined text-2xl" aria-hidden="true">close</span>
                    </button>
                </div>

                {{-- Foto Tampil --}}
                <div class="relative max-h-[75vh] w-full flex items-center justify-center overflow-hidden rounded-2xl bg-black/40">
                    <template x-if="activeEvent && activeEvent.photos && activeEvent.photos[activePhotoIndex]">
                        <img :src="activeEvent.photos[activePhotoIndex].url"
                             :alt="activeEvent.photos[activePhotoIndex].caption"
                             class="max-h-[75vh] max-w-full object-contain rounded-xl">
                    </template>

                    {{-- Navigasi Sebelumnya / Berikutnya --}}
                    <template x-if="activeEvent && activeEvent.photos && activeEvent.photos.length > 1">
                        <div>
                            <button type="button"
                                    @click="prevPhoto()"
                                    class="absolute left-2.5 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 text-white hover:bg-black/80 flex items-center justify-center transition-colors focus-ring cursor-pointer"
                                    aria-label="Foto sebelumnya">
                                <span class="material-symbols-outlined text-2xl" aria-hidden="true">chevron_left</span>
                            </button>
                            <button type="button"
                                    @click="nextPhoto()"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 w-11 h-11 rounded-full bg-black/60 text-white hover:bg-black/80 flex items-center justify-center transition-colors focus-ring cursor-pointer"
                                    aria-label="Foto berikutnya">
                                <span class="material-symbols-outlined text-2xl" aria-hidden="true">chevron_right</span>
                            </button>
                        </div>
                    </template>
                </div>

                {{-- Keterangan Foto --}}
                <div class="mt-2 text-center text-xs sm:text-sm text-white/80">
                    <p x-text="activeEvent && activeEvent.photos && activeEvent.photos[activePhotoIndex] ? activeEvent.photos[activePhotoIndex].caption : ''"></p>
                </div>
            </div>
        </div>
    </div>
</div>
</section>

{{-- =================== LAPORAN KEUANGAN & TRANSPARANSI KAS =================== --}}
{{-- Anchor kanonik: #transparansi. Hanya punya SATU pintu masuk menu, yaitu dropdown
     Tentang → "Laporan Keuangan". Item "Transparansi Kas" sudah dihapus dari dropdown
     Layanan supaya tidak ada dua menu yang menampilkan section yang sama.
     Selain menu, section ini juga ditaut kartu layanan "Laporan Keuangan" (#layanan),
     chip hero, CTA di section Donasi, tombol di section Tentang, quick link di section
     Kontak, dan link footer, semua ke #transparansi, tetap di halaman beranda.
     Data dibaca READ-ONLY dari modul Kas; tidak ada nominal yang dikarang. --}}
<section id="transparansi" class="relative overflow-hidden py-20 px-4 sm:px-6 lg:px-8 bg-surface-low">
    @php
        $rupiah = function ($value) {
            $val = (float) $value;
            $decimals = (fmod($val, 1) != 0.0) ? 2 : 0;
            return 'Rp ' . number_format($val, $decimals, ',', '.');
        };

        // Persentase gaya Indonesia (koma desimal); nilai yang sangat kecil
        // ditulis "<0,1" agar tidak tampil sebagai "0%" yang menyesatkan.
        $persen = function ($value) {
            $value = (float) $value;

            return $value > 0 && $value < 0.1 ? '<0,1' : number_format($value, 1, ',', '.');
        };

        $financeAvailable = (bool) ($finance['available'] ?? false);
        $financeTotals = $finance['totals'] ?? [];
        $financeStatus = $finance['status'] ?? [];
        $financeCategories = $finance['categories'] ?? ['income' => [], 'expense' => [], 'grouped_by' => null];

        $summaryCards = [
            [
                'icon' => 'account_balance_wallet',
                'label' => 'Saldo Kas Terkini',
                'value' => $financeTotals['balance'] ?? 0,
                'note' => 'Total saldo seluruh rekening kas',
                'featured' => true,
            ],
            [
                'icon' => 'trending_up',
                'label' => 'Total Pemasukan',
                'value' => $financeTotals['income'] ?? 0,
                'note' => ($financeTotals['income_count'] ?? 0) . ' transaksi tercatat',
                'box' => 'bg-success-container text-on-success-container',
            ],
            [
                'icon' => 'trending_down',
                'label' => 'Total Pengeluaran',
                'value' => $financeTotals['expense'] ?? 0,
                'note' => ($financeTotals['expense_count'] ?? 0) . ' transaksi tercatat',
                'box' => 'bg-secondary-container text-on-secondary-container',
            ],
            [
                'icon' => 'account_balance_wallet',
                'label' => 'Arus Kas Bersih',
                'value' => $financeTotals['net'] ?? 0,
                'note' => ! empty($financeTotals['net_label'])
                    ? 'Bulan ' . $financeTotals['net_label']
                    : 'Bulan terakhir yang tercatat',
                'box' => 'bg-surface-container text-primary',
            ],
        ];
    @endphp

    <div class="relative max-w-7xl mx-auto">
        {{-- Judul + keterangan periode --}}
        <div class="text-center max-w-2xl mx-auto reveal reveal-title">
            <h2 class="font-serif text-2xl sm:text-4xl font-bold text-primary tracking-tight">Laporan Keuangan &amp; Transparansi Kas</h2>
            <p class="text-sm sm:text-base text-ink-soft leading-relaxed">
                Ringkasan kas masjid yang tercatat pada sistem. Dapat ditinjau siapa saja tanpa perlu masuk sistem.
            </p>

            @if($financeAvailable && ! empty($finance['period']['label']))
                <p class="mt-4 inline-flex flex-wrap items-center justify-center gap-2 rounded-full border border-outline-variant/60 bg-surface-container-lowest px-4 py-2 text-xs font-semibold text-primary shadow-sm">
                    <span class="material-symbols-outlined text-[16px] text-secondary">calendar_month</span>
                    <span>Periode laporan: {{ $finance['period']['label'] }}</span>
                </p>
            @endif
        </div>

        @if(! $financeAvailable)
            {{-- Placeholder jujur: tidak ada nominal/rekening/tanggal yang dikarang --}}
            <div class="reveal mt-10 mx-auto flex max-w-3xl items-start gap-4 rounded-2xl border border-surface-high bg-white px-6 py-6">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-surface-mid text-primary">
                    <span class="material-symbols-outlined text-[22px]">hourglass_empty</span>
                </span>
                <div>
                    <h3 class="font-serif text-base font-bold text-primary">Laporan keuangan belum tersedia</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink-soft">
                        Pengurus DKM belum mencatat transaksi kas pada sistem, sehingga ringkasan saldo,
                        pemasukan, dan pengeluaran belum dapat ditampilkan. Bagian ini akan terisi otomatis
                        setelah pencatatan kas dilakukan.
                    </p>
                </div>
            </div>
        @else
            {{-- Kartu ringkasan: saldo, pemasukan, pengeluaran, arus kas bersih --}}
            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($summaryCards as $index => $card)
                    <div class="reveal [--reveal-delay:{{ $index * 90 }}ms] group relative overflow-hidden rounded-2xl border p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md {{ ! empty($card['featured']) ? 'border-primary bg-primary text-on-primary' : 'border-surface-high bg-white hover:border-primary/40' }}">
                        @if(! empty($card['featured']))
                            <span class="material-symbols-outlined pointer-events-none absolute -bottom-6 -right-4 text-[110px] text-white/5 transition-transform duration-500 ease-out group-hover:scale-110" aria-hidden="true">account_balance_wallet</span>
                        @endif

                        <div class="relative">
                            <span class="icon-box flex h-11 w-11 items-center justify-center rounded-xl transition-transform duration-300 group-hover:scale-105 {{ ! empty($card['featured']) ? 'bg-white/10 text-gold-softdim' : $card['box'] }}">
                                <span class="material-symbols-outlined text-[22px]">{{ $card['icon'] }}</span>
                            </span>
                            <p class="mt-4 text-[11px] font-bold uppercase tracking-[0.12em] {{ ! empty($card['featured']) ? 'text-surface-high/70' : 'text-ink-soft' }}">{{ $card['label'] }}</p>
                            <p class="mt-1.5 font-serif text-xl font-bold tabular-nums sm:text-2xl {{ ! empty($card['featured']) ? 'text-white' : 'text-primary' }}">{{ $rupiah($card['value']) }}</p>
                            <p class="mt-1 text-xs leading-relaxed {{ ! empty($card['featured']) ? 'text-surface-high/75' : 'text-ink-soft' }}">{{ $card['note'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Rincian saldo per rekening/kas + status pembaruan data --}}
            <div class="mt-6 grid gap-6 lg:grid-cols-12">
                @php
                    $walletCount = count($finance['wallets'] ?? []);
                @endphp
                <div x-data="{ showAll: false }"
                     class="reveal flex flex-col justify-between rounded-2xl border border-surface-high bg-white p-6 sm:p-7 lg:col-span-7">
                    <div>
                        <div class="flex items-start gap-3">
                            <span class="icon-box flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-mid text-primary">
                                <span class="material-symbols-outlined text-[20px]">account_balance</span>
                            </span>
                            <div>
                                <h3 class="font-serif text-base font-bold text-primary">Rincian Saldo per Rekening &amp; Kas</h3>
                                <p class="mt-0.5 text-xs leading-relaxed text-ink-soft">
                                    Saldo dihitung dari seluruh transaksi yang tercatat pada tiap rekening kas.
                                </p>
                            </div>
                        </div>

                        <div class="mt-5 flex flex-col gap-3">
                            @forelse($finance['wallets'] as $wallet)
                                <div class="group flex flex-col gap-3 rounded-xl border border-outline-variant/30 bg-surface-container-low p-4 transition-all duration-300 hover:border-primary/40 hover:bg-white sm:flex-row sm:items-center sm:justify-between"
                                     @if($loop->index >= 3) x-show="showAll" x-cloak x-transition @endif>
                                    <div class="flex items-start gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary transition-transform duration-300 group-hover:scale-105">
                                            <span class="material-symbols-outlined text-[20px]">{{ $wallet['icon'] }}</span>
                                        </span>
                                        <div>
                                            <p class="text-sm font-bold text-primary">{{ $wallet['name'] }}</p>
                                            <p class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-ink-soft">
                                                <span class="rounded-full bg-surface-mid px-2 py-0.5 font-semibold text-primary">{{ $wallet['type_label'] }}</span>
                                                @if(! empty($wallet['account']))
                                                    <span class="tabular-nums">{{ $wallet['account'] }}</span>
                                                @endif
                                                <span>{{ $wallet['transactions'] }} transaksi</span>
                                                @unless($wallet['active'])
                                                    <span class="rounded-full bg-surface-higher px-2 py-0.5 font-semibold">Tidak aktif</span>
                                                @endunless
                                            </p>
                                        </div>
                                    </div>
                                    <div class="sm:text-right">
                                        <p class="font-serif text-base font-bold tabular-nums text-primary">{{ $rupiah($wallet['balance']) }}</p>
                                        <p class="mt-0.5 text-[11px] text-ink-soft">
                                            Masuk {{ $rupiah($wallet['income']) }} · Keluar {{ $rupiah($wallet['expense']) }}
                                        </p>
                                    </div>
                                </div>
                            @empty
                                <p class="rounded-xl bg-surface-low px-4 py-4 text-sm text-ink-soft">
                                    Belum ada rekening kas yang terdaftar pada sistem.
                                </p>
                            @endforelse
                        </div>
                    </div>

                    @if($walletCount > 3)
                        <div class="mt-5 pt-4 border-t border-outline-variant/30 flex justify-center">
                            <button type="button"
                                    @click="showAll = !showAll"
                                    class="inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-full px-4 py-2.5 text-sm font-semibold text-primary transition-colors hover:bg-surface-container-low active:bg-surface-container focus-ring"
                                    :aria-expanded="showAll ? 'true' : 'false'">
                                <span x-text="showAll ? 'Lihat Lebih Sedikit' : 'Lihat Semua'">Lihat Semua</span>
                                <span class="material-symbols-outlined text-[20px]"
                                      x-text="showAll ? 'expand_less' : 'expand_more'">expand_more</span>
                            </button>
                        </div>
                    @endif
                </div>

                <div class="reveal [--reveal-delay:90ms] rounded-2xl border border-surface-high bg-white p-6 sm:p-7 lg:col-span-5">
                    <div class="flex items-center gap-3">
                        <span class="icon-box flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-surface-container text-primary">
                            <span class="material-symbols-outlined text-[20px]">update</span>
                        </span>
                        <h3 class="font-serif text-base font-bold text-primary">Status Pembaruan Data</h3>
                    </div>

                    <dl class="mt-5 flex flex-col gap-3 text-sm">
                        <div class="flex items-center justify-between gap-3 border-b border-outline-variant/30 pb-3">
                            <dt class="text-ink-soft">Transaksi terakhir</dt>
                            <dd class="font-semibold text-primary">{{ $financeStatus['last_label'] ?? 'Belum ada' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-b border-outline-variant/30 pb-3">
                            <dt class="text-ink-soft">Transaksi tercatat</dt>
                            <dd class="font-semibold tabular-nums text-primary">{{ $financeStatus['transactions'] ?? 0 }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-b border-outline-variant/30 pb-3">
                            <dt class="text-ink-soft">Dompet kas</dt>
                            <dd class="font-semibold tabular-nums text-primary">{{ $financeStatus['wallets'] ?? 0 }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-ink-soft">Ditandai anomali</dt>
                            <dd class="font-semibold tabular-nums text-primary">{{ $financeStatus['flagged'] ?? 0 }}</dd>
                        </div>
                    </dl>

                    <p class="mt-5 flex items-start gap-2 rounded-xl bg-surface-low px-3.5 py-3 text-[11px] leading-relaxed text-ink-soft">
                        <span class="material-symbols-outlined shrink-0 text-[16px] text-primary">sync</span>
                        <span>Angka pada halaman ini dihitung langsung dari buku kas setiap halaman dibuka, bukan salinan manual.</span>
                    </p>
                </div>
            </div>

            {{-- Ringkasan kategori pemasukan & pengeluaran --}}
            <div class="mt-6 grid gap-6 lg:grid-cols-2">
                @foreach([
                    ['key' => 'income', 'title' => 'Ringkasan Kategori Pemasukan', 'icon' => 'south_west', 'tone' => 'bg-primary', 'badge' => 'bg-success-container text-on-success-container', 'empty' => 'Belum ada pemasukan yang tercatat.'],
                    ['key' => 'expense', 'title' => 'Ringkasan Kategori Pengeluaran', 'icon' => 'north_east', 'tone' => 'bg-secondary', 'badge' => 'bg-secondary-container text-on-secondary-container', 'empty' => 'Belum ada pengeluaran yang tercatat.'],
                ] as $index => $block)
                    @php
                        $categories = $financeCategories[$block['key']] ?? [];
                        $totalCategories = count($categories);
                    @endphp
                    <div x-data="{ showAll: false }"
                         class="reveal [--reveal-delay:{{ $index * 90 }}ms] flex flex-col justify-between rounded-2xl border border-surface-high bg-white p-6 sm:p-7">
                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="icon-box flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $block['badge'] }}">
                                        <span class="material-symbols-outlined text-[20px]">{{ $block['icon'] }}</span>
                                    </span>
                                    <h3 class="font-serif text-base font-bold text-primary">{{ $block['title'] }}</h3>
                                </div>
                                @if($totalCategories > 0)
                                    <span class="rounded-full bg-surface-low px-2.5 py-1 text-xs font-semibold tabular-nums text-ink-soft">
                                        {{ $totalCategories }} kategori
                                    </span>
                                @endif
                            </div>

                            @if(empty($categories))
                                <p class="mt-5 rounded-xl bg-surface-low px-4 py-4 text-sm text-ink-soft">{{ $block['empty'] }}</p>
                            @else
                                <div class="mt-5 flex flex-col gap-4">
                                    @foreach($categories as $catIndex => $category)
                                        <div class="group"
                                             @if($catIndex >= 3) x-show="showAll" x-cloak x-transition @endif>
                                            <div class="flex items-baseline justify-between gap-3">
                                                <span class="text-sm font-semibold text-primary">{{ $category['name'] }}</span>
                                                <span class="font-serif text-sm font-bold tabular-nums text-primary">{{ $rupiah($category['amount']) }}</span>
                                            </div>
                                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-surface-mid">
                                                <span class="block h-full rounded-full transition-all duration-500 {{ $block['tone'] }}"
                                                      style="width: {{ max(2, (float) $category['share']) }}%"></span>
                                            </div>
                                            <p class="mt-1 text-[11px] text-ink-soft">
                                                {{ $category['count'] }} transaksi · {{ $persen($category['share']) }}% dari total {{ $block['key'] === 'income' ? 'pemasukan' : 'pengeluaran' }}
                                            </p>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        @if($totalCategories > 3)
                            <div class="mt-5 pt-4 border-t border-outline-variant/30">
                                <button type="button"
                                        @click="showAll = !showAll"
                                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-outline-variant/30 bg-surface-container-low-low/50 px-4 py-2.5 text-xs font-semibold text-primary transition-all hover:bg-surface-low focus-ring"
                                        :aria-expanded="showAll ? 'true' : 'false'">
                                    <span x-text="showAll ? 'Tampilkan lebih sedikit (3 teratas)' : 'Lihat semua ringkasan ({{ $totalCategories }} kategori)'">
                                        Lihat semua ringkasan ({{ $totalCategories }} kategori)
                                    </span>
                                    <span class="material-symbols-outlined text-[18px] transition-transform duration-300"
                                          :class="showAll ? 'rotate-180' : ''">expand_more</span>
                                </button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <p class="reveal mt-4 text-center text-[11px] leading-relaxed text-ink-soft">
                Pengelompokan mengikuti akun/kategori yang tercatat pada buku kas{{ ($financeCategories['grouped_by'] ?? null) === 'kanal' ? '; karena akun rinci belum diisi, dipakai kanal pencatatan' : '' }}.
            </p>

            {{-- Catatan transparansi & sumber data + CTA --}}
            <div class="mt-6 grid gap-6 lg:grid-cols-12 lg:items-center">
                <div class="reveal rounded-2xl border border-surface-high bg-white px-6 py-5 lg:col-span-7">
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined shrink-0 text-[20px] text-primary">shield</span>
                        <div class="text-sm leading-relaxed text-ink-soft">
                            <p class="font-semibold text-primary">Catatan transparansi &amp; sumber data</p>
                            <p class="mt-1.5">
                                Angka pada bagian ini diambil langsung dari {{ $finance['source'] ?? 'buku kas masjid' }} dan
                                hanya menampilkan ringkasan. Rincian transaksi lengkap dikelola serta ditinjau pengurus DKM,
                                dan nomor rekening ditampilkan sebagian. Bila terdapat perbedaan, laporan resmi pengurus
                                yang berlaku.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="reveal [--reveal-delay:90ms] flex flex-wrap gap-3 lg:col-span-5 lg:justify-end">
                    <a href="#donasi" @click.prevent="go('donasi')"
                       class="inline-flex items-center gap-2 min-h-[44px] rounded-full bg-primary-container px-6 py-3 text-sm font-bold text-on-secondary-fixed shadow-xs transition-all hover:-translate-y-0.5 hover:bg-secondary-fixed-dim focus-ring active:scale-95">
                        <span class="material-symbols-outlined text-[20px]">volunteer_activism</span>
                        <span>Dukung Kami / Donasi</span>
                    </a>
                    <a href="{{ route('public.kas.index') }}"
                       class="inline-flex items-center gap-2 min-h-[44px] rounded-full bg-primary px-5 py-3 text-sm font-bold text-on-primary shadow-xs transition-all hover:-translate-y-0.5 hover:bg-primary-container hover:text-on-primary-container focus-ring active:scale-95">
                        <span class="material-symbols-outlined text-[18px]">open_in_new</span>
                        <span>Lihat Laporan Lengkap</span>
                    </a>
                    <a href="#transparansi" @click.prevent="openDrawer('kas')" role="button" aria-haspopup="dialog"
                       class="inline-flex items-center gap-2 min-h-[44px] rounded-full border border-outline-variant bg-surface-container-lowest px-5 py-3 text-sm font-semibold text-primary transition-colors hover:bg-surface-container-low focus-ring active:scale-95">
                        <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                        <span>Cara Pencatatan Kas</span>
                    </a>
                </div>
            </div>
        @endif
    </div>
</section>

{{-- =========================== ZAKAT & KURBAN =========================== --}}
{{-- Section TERPISAH dari #donasi. Anchor #zakat-kurban sekarang benar-benar milik
     section ini, sehingga tombol "Zakat & Kurban" dan tombol "Donasi" tidak pernah
     mendarat di tempat yang sama. Tidak ada rekening/nominal yang dikarang. --}}
<section id="zakat-kurban" class="py-20 px-4 sm:px-6 lg:px-8 bg-surface">
    <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-2xl mx-auto reveal reveal-title">
            
            <h2 class="font-serif text-2xl sm:text-4xl font-bold text-primary tracking-tight">Zakat &amp; Kurban</h2>
            <p class="text-sm sm:text-base text-ink-soft leading-relaxed">
                Layanan zakat, infak, sedekah, dan kurban yang diajukan melalui sistem lalu
                dicatat dan diverifikasi oleh amil serta panitia DKM.
            </p>
        </div>

        <div class="mt-10 grid gap-6 lg:grid-cols-2">
            <div class="reveal group relative overflow-hidden rounded-2xl bg-surface-container-lowest border border-outline-variant/40 p-8 shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:shadow-lg hover:border-primary/40">
                <span class="material-symbols-outlined pointer-events-none absolute -bottom-6 -right-4 text-[140px] text-primary/5 transition-transform duration-500 ease-out group-hover:scale-110">payments</span>
                <div class="relative">
                    <span class="icon-box w-12 h-12 rounded-2xl bg-surface-container text-primary flex items-center justify-center transition-transform duration-300 group-hover:-rotate-6">
                        <span class="material-symbols-outlined text-[24px]">payments</span>
                    </span>
                    <h3 class="font-serif text-lg font-bold text-primary mt-4">Zakat, Infak &amp; Sedekah</h3>
                    <p class="text-sm text-ink-soft leading-relaxed mt-2">
                        Ajukan zakat maal maupun zakat fitrah, serta infak dan sedekah. Sistem menyediakan
                        langkah pengajuan dan unggah bukti pembayaran untuk diverifikasi amil.
                    </p>
                    {{-- href menunjuk ke anchor section yang benar; klik ditangani drawer
                         dalam halaman ini sehingga jemaah tetap berada di beranda. --}}
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="{{ route('zakat.create') }}"
                           class="inline-flex items-center gap-2 min-h-[44px] px-5 py-3 rounded-full bg-primary text-on-primary text-sm font-bold shadow-xs transition-all hover:-translate-y-0.5 hover:bg-primary-container hover:text-on-primary-container focus-ring active:scale-95">
                            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                            Ajukan Sekarang
                        </a>
                        <a href="#zakat-kurban" @click.prevent="openDrawer('zakat')" role="button" aria-haspopup="dialog"
                           class="inline-flex items-center gap-2 min-h-[44px] px-5 py-3 rounded-full border border-outline-variant bg-surface-container-lowest text-sm font-semibold text-primary transition-colors hover:bg-surface-container-low hover:text-on-primary-container focus-ring active:scale-95">
                            <span class="material-symbols-outlined text-[18px]">help</span>
                            Panduan &amp; Rekening
                        </a>
                    </div>
                </div>
            </div>

            <div class="reveal [--reveal-delay:90ms] group relative overflow-hidden rounded-2xl bg-surface-container-lowest border border-outline-variant/40 p-8 shadow-sm transition-all duration-300 hover:-translate-y-1.5 hover:shadow-lg hover:border-secondary/40">
                <x-icon-sapi class="pointer-events-none absolute -bottom-6 -right-4 w-36 h-36 text-primary/5 transition-transform duration-500 ease-out group-hover:scale-110" />
                <div class="relative">
                    <span class="icon-box w-12 h-12 rounded-2xl bg-secondary-container text-on-secondary-container flex items-center justify-center transition-transform duration-300 group-hover:-rotate-6">
                        <x-icon-sapi class="w-6 h-6" />
                    </span>
                    <h3 class="font-serif text-lg font-bold text-primary mt-4">Kurban</h3>
                    <p class="text-sm text-ink-soft leading-relaxed mt-2">
                        Daftar sebagai shohibul qurban dan pantau distribusi melalui surat pengambilan digital yang
                        diterbitkan panitia kurban masjid.
                    </p>
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        @if($isKurbanActive)
                            <a href="{{ route('kurban.public.create') }}"
                               class="inline-flex items-center gap-2 min-h-[44px] px-5 py-3 rounded-full bg-primary text-on-primary text-sm font-bold shadow-xs transition-all hover:-translate-y-0.5 hover:bg-primary-container hover:text-on-primary-container focus-ring active:scale-95">
                                <span class="material-symbols-outlined text-[18px]">app_registration</span>
                                Daftar Kurban
                            </a>
                        @endif
                        <a href="{{ route('kurban.tracking') }}"
                           class="inline-flex items-center gap-2 min-h-[44px] px-5 py-3 rounded-full border border-outline-variant bg-surface-container-lowest text-sm font-semibold text-primary transition-colors hover:bg-surface-container-low focus-ring active:scale-95">
                            <span class="material-symbols-outlined text-[18px]">qr_code_scanner</span>
                            Cek Status Kurban
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-surface-high bg-white px-5 py-4 text-sm text-ink-soft reveal">
            <span class="material-symbols-outlined text-[20px] text-primary">shield</span>
            <p class="leading-relaxed">
                Informasi rekening, QRIS, atau kanal pembayaran resmi hanya ditampilkan pada halaman
                pengajuan di sistem. Hindari bertransaksi melalui tautan yang tidak resmi.
            </p>
        </div>
    </div>
</section>

{{-- =============================== DONASI =============================== --}}
{{-- Section tersendiri dengan anchor #donasi: BUKAN #zakat-kurban.
     Hanya memuat penjelasan kanal donasi; tidak ada nomor rekening, QRIS,
     nominal, atau data keuangan yang dikarang. --}}
<section id="donasi" class="relative overflow-hidden py-20 px-4 sm:px-6 lg:px-8 bg-surface-low">
    <div class="relative max-w-7xl mx-auto">
        <div class="text-center max-w-2xl mx-auto reveal reveal-title">
            <h2 class="font-serif text-2xl sm:text-4xl font-bold text-primary tracking-tight">Donasi Masjid</h2>
            <p class="text-sm sm:text-base text-ink-soft leading-relaxed">
                Dukung operasional dan program masjid. Seluruh donasi disalurkan melalui kanal resmi
                DKM dan tercatat pada sistem.
            </p>
        </div>

        <div class="mt-10 grid gap-5 sm:grid-cols-3">
            @foreach([
                ['icon' => 'volunteer_activism', 'title' => 'Salurkan Infaq', 'desc' => 'Infak dan sedekah harian untuk operasional serta pemeliharaan masjid.'],
                ['icon' => 'receipt_long', 'title' => 'Tercatat & Terverifikasi', 'desc' => 'Setiap donasi dicatat pengurus dan dapat ditinjau pada laporan kas.'],
                ['icon' => 'gpp_good', 'title' => 'Kanal Resmi Saja', 'desc' => 'Kanal pembayaran resmi hanya ditampilkan pada halaman pengajuan di sistem.'],
            ] as $index => $item)
                <div class="reveal [--reveal-delay:{{ $index * 90 }}ms] group flex flex-col p-6 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md hover:border-secondary/40">
                    <span class="icon-box w-12 h-12 rounded-2xl bg-primary text-on-primary flex items-center justify-center shadow-sm transition-transform duration-300 group-hover:scale-105">
                        <span class="material-symbols-outlined text-[24px]">{{ $item['icon'] }}</span>
                    </span>
                    <h3 class="font-serif text-base font-bold text-primary mt-4 group-hover:text-primary transition-colors">{{ $item['title'] }}</h3>
                    <p class="mt-2 text-sm text-ink-soft leading-relaxed flex-grow">{{ $item['desc'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Kanal Pembayaran Resmi (QRIS di kiri, Transfer Bank di kanan) --}}
        <div class="mt-10 max-w-4xl mx-auto rounded-3xl bg-surface-container-lowest border border-outline-variant/60 shadow-sm overflow-hidden reveal" x-data="{ copied: false }">
            {{-- Header Kanal --}}
            <div class="bg-surface-container-low px-6 py-4 border-b border-outline-variant/50 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-secondary-container text-on-secondary-container">
                        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">verified</span>
                        <span>Kanal Resmi Infaq &amp; Shadaqah</span>
                    </span>
                    <span class="text-xs text-ink-soft font-medium">Bebas Biaya Admin</span>
                </div>
                <div class="flex items-center gap-1.5 text-xs text-ink-soft">
                    <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse" aria-hidden="true"></span>
                    <span>Tercatat Langsung ke Kas Digital Masjid</span>
                </div>
            </div>

            {{-- Body: Grid 2 Kolom (QRIS di Kiri, Rekening Transfer di Kanan) --}}
            <div class="grid grid-cols-1 md:grid-cols-12 divide-y md:divide-y-0 md:divide-x divide-outline-variant/50">
                {{-- Kolom Kiri: QRIS Standar Nasional --}}
                <div class="md:col-span-5 p-6 sm:p-7 flex flex-col items-center justify-between text-center bg-surface-container-lowest">
                    <div class="w-full flex flex-col items-center">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-primary-container text-primary-900 border border-primary-200/60">
                            <span class="material-symbols-outlined text-[15px]" aria-hidden="true">qr_code_scanner</span>
                            <span>QRIS Standar Nasional</span>
                        </span>

                        <div class="my-4 p-3.5 bg-white rounded-2xl border border-outline-variant/60 shadow-xs inline-block">
                            <img src="{{ asset('img/qris-al-hikmah.png') }}"
                                 alt="QRIS Donasi Masjid"
                                 class="w-44 sm:w-48 h-auto mx-auto rounded-xl object-contain">
                        </div>

                        <p class="text-xs text-ink-soft leading-relaxed max-w-xs">
                            Pindai kode QRIS di atas memakai aplikasi mobile banking atau dompet digital Anda.
                        </p>
                    </div>

                    <div class="w-full pt-4 mt-2 border-t border-outline-variant/40">
                        <div class="flex flex-wrap justify-center gap-1.5 text-[11px] font-semibold text-ink-soft">
                            <span class="px-2 py-0.5 rounded bg-primary-container border border-outline-variant/40">BSI</span>
                            <span class="px-2 py-0.5 rounded bg-primary-container border border-outline-variant/40">BCA</span>
                            <span class="px-2 py-0.5 rounded bg-primary-container border border-outline-variant/40">Mandiri</span>
                            <span class="px-2 py-0.5 rounded bg-primary-container border border-outline-variant/40">GoPay</span>
                            <span class="px-2 py-0.5 rounded bg-primary-container border border-outline-variant/40">OVO</span>
                            <span class="px-2 py-0.5 rounded bg-primary-container border border-outline-variant/40">DANA</span>
                        </div>
                    </div>
                </div>

                {{-- Kolom Kanan: Rekening Transfer Bank --}}
                <div class="md:col-span-7 p-6 sm:p-7 flex flex-col justify-between space-y-5 bg-surface-container-lowest">
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-xl bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">account_balance</span>
                            </span>
                            <div>
                                <span class="text-xs font-semibold uppercase tracking-wider text-secondary">Transfer Bank Resmi</span>
                                <h3 class="font-serif text-base sm:text-lg font-bold text-primary leading-snug">
                                    {{ !empty($rekeningMasjid['bank']) ? $rekeningMasjid['bank'] : (config('masjid.rekening.bank') ?? 'Bank Syariah Indonesia (BSI)') }}
                                </h3>
                            </div>
                        </div>

                        @php
                            $nomorRekening = !empty($rekeningMasjid['no']) ? $rekeningMasjid['no'] : (config('masjid.rekening.nomor') ?? '7743543577');
                            $atasNama = !empty($rekeningMasjid['an']) ? $rekeningMasjid['an'] : (config('masjid.rekening.atas_nama') ?? 'Masjid Al-Hikmah PCV');
                        @endphp

                        <div class="p-4 sm:p-5 rounded-2xl bg-primary-container border border-outline-variant/50 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <span class="text-xs text-ink-soft block font-medium">Nomor Rekening:</span>
                                    <span class="font-mono text-xl sm:text-2xl font-bold text-primary tracking-wider select-all">{{ $nomorRekening }}</span>
                                </div>
                                <button type="button"
                                        @click="navigator.clipboard.writeText('{{ $nomorRekening }}'); copied = true; setTimeout(() => copied = false, 2500)"
                                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-full bg-primary text-on-primary text-xs font-semibold hover:bg-primary/90 active:scale-95 transition-all min-h-[44px] shadow-xs shrink-0"
                                        title="Salin Nomor Rekening">
                                    <span class="material-symbols-outlined text-[16px]" x-text="copied ? 'check' : 'content_copy'" aria-hidden="true"></span>
                                    <span x-text="copied ? 'Tersalin' : 'Salin Nomor'">Salin Nomor</span>
                                </button>
                            </div>

                            <div class="pt-2.5 border-t border-outline-variant/40 flex items-center justify-between text-xs text-ink-soft">
                                <span>Atas Nama Rekening:</span>
                                <span class="font-bold text-on-surface">{{ $atasNama }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Catatan Keamanan / Anti-Slop --}}
                    <div class="p-3.5 rounded-xl bg-primary-container border border-outline-variant/40 flex items-start gap-2.5 text-xs text-ink-soft leading-relaxed">
                        <span class="material-symbols-outlined text-[18px] text-primary shrink-0 mt-0.5" aria-hidden="true">shield</span>
                        <p>
                            Mohon pastikan nama penerima sesuai sebelum menyelesaikan transfer. Seluruh infak tercatat dan dapat ditinjau melalui transparansi keuangan masjid.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-8 flex flex-wrap justify-center gap-3 reveal">
            <a href="#zakat-kurban" @click.prevent="go('zakat-kurban')"
               class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-primary text-on-primary text-sm font-semibold hover:bg-primary/90 shadow-sm transition-all hover:-translate-y-0.5 focus-ring">
                <span class="material-symbols-outlined text-[18px]">volunteer_activism</span>
                Zakat &amp; Kurban
            </a>
            <a href="#transparansi" @click.prevent="go('transparansi')"
               class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-surface-container-lowest border border-outline-variant/40 text-primary text-sm font-semibold hover:bg-surface transition-colors focus-ring">
                <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                Lihat Laporan Keuangan
            </a>
        </div>
    </div>
</section>

{{-- ============================ LOKASI & KONTAK ============================ --}}
<section id="kontak" class="py-20 px-4 sm:px-6 lg:px-8 bg-surface">
    <div class="max-w-7xl mx-auto">
        <div class="text-center max-w-2xl mx-auto reveal reveal-title">
            <h2 class="font-serif text-2xl sm:text-4xl font-bold text-primary tracking-tight">Lokasi &amp; Kontak</h2>
            <p class="text-sm sm:text-base text-ink-soft leading-relaxed">
                Informasi lokasi dan kontak resmi ditampilkan berdasarkan data yang tersedia pada sistem.
            </p>
        </div>

        <div class="mt-10 grid gap-6 lg:grid-cols-3">
            <div class="reveal group p-7 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm">
                <span class="icon-box w-11 h-11 rounded-xl bg-primary/8 text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[22px]">location_on</span>
                </span>
                <h3 class="font-serif text-base font-bold text-primary mt-4">Alamat Lengkap</h3>
                <p class="text-sm leading-relaxed mt-2 {{ $alamatMasjid ? 'text-ink' : 'text-line italic' }}">
                    {{ $alamatMasjid ?: 'Alamat resmi masjid belum dipublikasikan melalui sistem.' }}
                </p>
            </div>

            <div class="reveal [--reveal-delay:90ms] group p-7 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm">
                <span class="icon-box w-11 h-11 rounded-xl bg-primary/8 text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[22px]">contact_mail</span>
                </span>
                <h3 class="font-serif text-base font-bold text-primary mt-4">Kontak Resmi</h3>
                @if($kontakMasjid)
                    @php $kontakBersih = preg_replace('/[^0-9+]/', '', $kontakMasjid); @endphp
                    <p class="text-sm leading-relaxed mt-2">
                        <a href="tel:{{ $kontakBersih }}" class="font-semibold text-primary hover:underline">{{ $kontakMasjid }}</a>
                    </p>
                @else
                    <p class="text-sm leading-relaxed mt-2 text-line italic">
                        Kontak resmi masjid belum dipublikasikan melalui sistem.
                    </p>
                @endif
                <p class="text-xs text-ink-soft leading-relaxed mt-3">
                    Pertanyaan kegiatan, pendaftaran kajian, dan konfirmasi infak dapat disampaikan kepada
                    pengurus DKM di masjid.
                </p>
            </div>

            <div class="reveal [--reveal-delay:180ms] group p-7 rounded-2xl bg-surface-container-lowest border border-outline-variant/40 shadow-sm">
                <span class="icon-box w-11 h-11 rounded-xl bg-primary/8 text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[22px]">access_time</span>
                </span>
                <h3 class="font-serif text-base font-bold text-primary mt-4">Waktu Operasional</h3>
                @if(count($jamOperasional) > 0)
                    <ul class="mt-2 flex flex-col gap-1.5 text-sm text-ink-soft">
                        @foreach($jamOperasional as $jam)
                            <li class="flex items-start gap-2">
                                <span class="material-symbols-outlined text-[16px] text-primary mt-0.5">check_circle</span>
                                <span>{{ $jam }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm leading-relaxed mt-2 text-line italic">
                        Jam operasional sekretariat belum dipublikasikan melalui sistem.
                    </p>
                @endif
                <p class="text-xs text-ink-soft leading-relaxed mt-3">
                    Masjid terbuka untuk jemaah pada waktu shalat berjamaah.
                </p>
            </div>
        </div>

        @if(!$alamatMasjid || !$kontakMasjid || count($jamOperasional) === 0)
            <div class="mt-6 flex items-start gap-3 rounded-2xl border border-surface-high bg-white px-5 py-4 text-xs text-ink-soft reveal">
                <span class="material-symbols-outlined text-[18px] text-primary">info</span>
                <p class="leading-relaxed">
                    Sebagian data lokasi dan kontak akan tampil otomatis di bagian ini setelah pengurus DKM
                    melengkapinya pada pengaturan sistem. Sementara itu silakan menghubungi pengurus langsung
                    di masjid.
                </p>
            </div>
        @endif

        <div class="mt-8 flex flex-wrap justify-center gap-3 reveal">
            <a href="#zakat-kurban" @click.prevent="go('zakat-kurban')"
               class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-surface-container-lowest border border-outline-variant/40 text-primary text-sm font-semibold hover:bg-surface transition-colors focus-ring">
                <span class="material-symbols-outlined text-[18px]">volunteer_activism</span>
                Zakat &amp; Kurban
            </a>
            <a href="#kegiatan" @click.prevent="go('kegiatan')"
               class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-surface-container-lowest border border-outline-variant/40 text-primary text-sm font-semibold hover:bg-surface transition-colors focus-ring">
                <span class="material-symbols-outlined text-[18px]">campaign</span>
                Agenda Kegiatan
            </a>
            <a href="#transparansi" @click.prevent="go('transparansi')"
               class="inline-flex items-center gap-2 px-5 py-3 rounded-full bg-surface-container-lowest border border-outline-variant/40 text-primary text-sm font-semibold hover:bg-surface transition-colors focus-ring">
                <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                Laporan Keuangan
            </a>
        </div>
    </div>
</section>

@push('scripts')
    <script>
        // Data agenda untuk drawer detail, dibaca oleh komponen Alpine `homeShell`.
        window.__dkmEvents = @json($eventsForDrawer);
    </script>
@endpush
@endsection
