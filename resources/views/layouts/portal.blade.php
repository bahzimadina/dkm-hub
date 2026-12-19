@php
    // Shell ini dipakai oleh BERANDA dan HALAMAN FITUR. Halaman fitur tidak mengirim
    // data beranda, jadi nilai default disiapkan agar tidak ada "Undefined variable".
    $zakatInfo = array_merge([
        'nisab_gram' => 0,
        'persentase' => 0,
        'harga_emas' => 0,
    ], $zakatInfo ?? []);
    $isKurbanActive = $kurbanActive ?? app(\App\Services\KurbanService::class)->isRegistrationAvailable();
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- FIX 2026-10-15: sama seperti layouts.panel -- tanpa ini, fetch() JS
         di halaman publik (mis. scanner posko versi non-admin) yang baca
         meta[name="csrf-token"] selalu 419. --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', trim($__env->yieldContent('header_title')) ?: 'DKM-HUB: Beranda Masjid')</title>
    <meta name="description"
        content="@yield('meta_description', 'Portal publik DKM-HUB: jadwal shalat berjamaah, jadwal petugas Jumat, agenda kegiatan masjid, layanan zakat & infak, kurban, serta transparansi kas masjid.')">

    <!-- Fonts & ikon: berkas LOKAL (tanpa CDN), tetap tampil walau CDN diblokir/lambat -->
    <link rel="stylesheet" href="{{ asset('fonts/noto-serif.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/plus-jakarta-sans.css') }}">
    <link rel="stylesheet" href="{{ asset('fonts/material-symbols.css') }}">

    <!-- Tailwind CSS (CDN, konsisten dengan layout publik lain di proyek ini) -->

    <!-- Alpine.js -->
    <script defer src="{{ asset('vendor/alpinejs-3.13.3.min.js') }}"></script>

    @include('partials.pwa-meta')
    @include('partials.pwa-register')
    <script>
        window.__dkmReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // Animasi reveal saat scroll, berjalan tanpa Alpine agar konten tetap tampil walau CDN gagal.
        if ('IntersectionObserver' in window) {
            document.documentElement.classList.add('js');
        }

        document.addEventListener('DOMContentLoaded', function () {
            var revealables = Array.prototype.slice.call(document.querySelectorAll('.reveal'));

            var showAll = function () {
                revealables.forEach(function (el) { el.classList.add('is-visible'); });
            };

            // Fallback: tanpa IntersectionObserver (atau saat reduced-motion) konten
            // langsung tampil. Tidak ada elemen yang boleh hilang permanen.
            if (!revealables.length || !('IntersectionObserver' in window)) {
                showAll();
                return;
            }

            if (window.__dkmReducedMotion) {
                showAll();
                return;
            }

            var observerFired = false;

            // ---------- Arah masuk ----------
            // Pelacak arah scroll SANGAT ringan: satu listener `passive` yang hanya
            // menyimpan arah di sebuah variabel, dan membaca `pageYOffset` maksimal
            // SEKALI per frame di dalam rAF. Tidak ada pembacaan layout
            // (offsetTop/getBoundingClientRect) di listener, jadi tidak ada
            // forced reflow dan tidak ada lag.
            //
            // Kenapa perlu sama sekali? `boundingClientRect` vs `rootBounds` hanya
            // bisa menentukan arah bila elemen masih mencuat di tepi viewport. Kalau
            // scroll melompat sehingga elemen langsung masuk UTUH ke viewport,
            // geometrinya ambigu, dan arah scroll yang tersimpan jadi penentu.
            var lastScrollY = window.pageYOffset || document.documentElement.scrollTop || 0;
            var scrollGoingUp = false;
            var scrollQueued = false;

            window.addEventListener('scroll', function () {
                if (scrollQueued) { return; }
                scrollQueued = true;

                window.requestAnimationFrame(function () {
                    var y = window.pageYOffset || document.documentElement.scrollTop || 0;

                    if (y !== lastScrollY) {
                        scrollGoingUp = y < lastScrollY;
                        lastScrollY = y;
                    }

                    scrollQueued = false;
                });
            }, { passive: true });

            // Tentukan arah: geometri dulu (paling akurat saat elemen masih di tepi),
            // lalu jatuh ke arah scroll bila geometrinya ambigu.
            //   rect.top    <  root.top    → mencuat dari tepi ATAS  → dari atas
            //   rect.bottom >  root.bottom → mencuat dari tepi BAWAH → dari bawah
            //   selain itu (sudah utuh di dalam viewport) → ikuti arah scroll
            var setDirection = function (entry) {
                var rect = entry.boundingClientRect;
                var root = entry.rootBounds;
                var fromTop = scrollGoingUp;

                if (rect && root) {
                    if (rect.top < root.top) {
                        fromTop = true;
                    } else if (rect.bottom > root.bottom) {
                        fromTop = false;
                    }
                }

                entry.target.classList.toggle('from-top', fromTop);
                entry.target.classList.toggle('from-bottom', !fromTop);
            };

            // Pasang arah TANPA transisi, lalu paksa style ter-flush, baru tampilkan.
            //
            // Tanpa langkah ini ada bug halus yang sangat terlihat: saat elemen masuk
            // ULANG dari sisi yang berbeda, kelas arah masih menyimpan nilai lama
            // (mis. `from-bottom` = +20px). Begitu `is-visible` dipasang, target
            // `translate` langsung menjadi 0, jadi transisinya berangkat dari +20px
            // menuju 0, dan elemen tetap muncul DARI BAWAH walau arahnya seharusnya
            // dari atas. Arah baru tidak pernah dipakai.
            //
            // Dengan transisi dimatikan sesaat, `translate` langsung melompat ke
            // posisi awal yang benar (-20px). Elemen sedang opacity 0 pada saat itu,
            // jadi lompatan ini tidak terlihat sama sekali.
            var setDirectionNow = function (entry) {
                var el = entry.target;

                el.classList.add('reveal-no-anim');
                setDirection(entry);
                void el.offsetWidth;               // flush style agar posisi baru terpakai
                el.classList.remove('reveal-no-anim');
            };

            // Observer MASUK, rootMargin bawah -8% membuat animasi baru berjalan
            // saat elemen sudah benar-benar mendekat/masuk viewport, bukan saat
            // masih jauh di bawah.
            //
            // DUA hal penting:
            // 1. Jangan mensyaratkan `intersectionRatio >= 0.12` sebelum menampilkan.
            //    Elemen yang lebih tinggi dari viewport (mis. blok laporan keuangan
            //    1751 px) tidak akan pernah mencapai rasio itu, sehingga kontennya
            //    tidak akan pernah muncul. Pemicunya `isIntersecting`, dan
            //    "kedekatan" diatur oleh rootMargin -8% di atas.
            // 2. Arah HANYA dihitung sekali, yaitu saat elemen berubah dari
            //    tersembunyi → tampil. Kalau tidak dijaga, callback threshold 0.12
            //    yang menyusul (saat elemen sudah masuk lebih dalam) akan menghitung
            //    ulang arah dari posisi terkini dan membalik `from-top` menjadi
            //    `from-bottom`, animasi jadi salah arah dan target `translate`
            //    berubah di tengah animasi (terlihat berkedip).
            var enterObserver = new IntersectionObserver(function (entries) {
                observerFired = true;

                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) { return; }

                    // Sudah tampil → jangan hitung ulang arah, cukup diabaikan.
                    if (entry.target.classList.contains('is-visible')) { return; }

                    setDirectionNow(entry);
                    entry.target.classList.add('is-visible');
                });
            }, { rootMargin: '0px 0px -8% 0px', threshold: [0, 0.12] });

            // Observer KELUAR, rootMargin `0px` (viewport apa adanya), jadi elemen
            // baru ditandai keluar ketika benar-benar sudah tidak terlihat sama
            // sekali. Ini yang membuat animasi bisa berputar ulang saat elemen
            // masuk viewport lagi, tanpa pernah menyembunyikan konten yang masih
            // tampil sebagian di layar.
            var exitObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) { return; }

                    entry.target.classList.remove('is-visible');
                });
            }, { rootMargin: '0px', threshold: 0 });

            revealables.forEach(function (el) {
                enterObserver.observe(el);
                exitObserver.observe(el);
            });

            // Jaring pengaman TERBATAS.
            // Hanya elemen yang memang sudah berada di viewport saat halaman dibuka yang
            // dipaksa tampil (agar tidak ada konten kosong bila observer gagal).
            // Elemen di bawah lipatan TIDAK dipaksa, supaya animasi saat scroll tetap terlihat.
            window.setTimeout(function () {
                if (!observerFired) {
                    showAll();
                    return;
                }

                revealables.forEach(function (el) {
                    if (el.classList.contains('is-visible')) { return; }

                    var rect = el.getBoundingClientRect();

                    if (rect.top < window.innerHeight * 0.95 && rect.bottom > 0) {
                        el.classList.add('is-visible');
                    }
                });
            }, 1200);

            // ---------- Parallax sangat ringan ----------
            // Hanya menggeser dekorasi lewat transform (tidak mengubah layout, tidak memicu
            // layout shift). Diukur dari <section> induk agar transform tidak umpan-balik.
            var parallaxLayers = document.querySelectorAll('[data-parallax]');

            if (parallaxLayers.length && !window.__dkmReducedMotion) {
                var parallaxTicking = false;

                var updateParallax = function () {
                    var viewportH = window.innerHeight;

                    parallaxLayers.forEach(function (el) {
                        var host = el.closest('section') || el;
                        var rect = host.getBoundingClientRect();

                        // -1 (section di bawah layar) .. 1 (section di atas layar)
                        var progress = (rect.top + rect.height / 2 - viewportH / 2) / viewportH;
                        var strength = parseFloat(el.getAttribute('data-parallax')) || 16;

                        el.style.setProperty('--parallax-y', (-progress * strength).toFixed(2) + 'px');
                    });

                    parallaxTicking = false;
                };

                window.addEventListener('scroll', function () {
                    if (!parallaxTicking) {
                        parallaxTicking = true;
                        window.requestAnimationFrame(updateParallax);
                    }
                }, { passive: true });

                updateParallax();
            }
        });

        document.addEventListener('alpine:init', function () {
            Alpine.data('homeShell', function () {
                return {
                    mobileOpen: false,
                    tentangOpen: false,
                    layananOpen: false,
                    drawerTentang: false,
                    drawerLayanan: false,
                    scrolled: false,
                    active: 'beranda',

                    // Modal / drawer dalam halaman yang sama (tanpa pindah halaman)
                    drawer: null,
                    drawerTitle: '',
                    showAllEvents: false,
                    showScheduleNotes: false,
                    eventDetail: null,
                    lastFocus: null,

                    // Jadwal Shalat Dinamis (Sinkron dengan PWA & Kemenag RI)
                    prayerSchedule: @json($prayer['times'] ?? []),
                    currentPrayer: @json($prayer['next'] ?? null),
                    prayerZone: '{{ $prayer['zone'] ?? 'WIB' }}',
                    remaining: {{ (int) ($prayer['next']['countdown'] ?? 0) }},
                    adzanReached: false,
                    liveHijriDate: '{{ $hijriDate ?? '' }}',

                    // Perangkat ber-hover (desktop) membuka dropdown saat kursor masuk.
                    // Di perangkat sentuh, dropdown dibuka lewat klik/tap.
                    hoverCapable: window.matchMedia('(hover: hover)').matches,

                    drawerContent: {
                        zakat: {
                            icon: 'payments',
                            title: 'Zakat, Infak & Sedekah',
                            subtitle: 'Kanal resmi DKM-HUB'
                        },
                        kurban: {
                            icon: 'sapi',
                            title: 'Kurban',
                            subtitle: 'Pendaftaran shohibul qurban'
                        },
                        agenda: {
                            icon: 'event',
                            title: 'Agenda Kegiatan',
                            subtitle: 'Kegiatan yang dipublikasikan DKM'
                        },
                        kas: {
                            icon: 'receipt_long',
                            title: 'Cara Pencatatan Kas',
                            subtitle: 'Tata kelola & keterbukaan kas masjid'
                        }
                    },

                    init: function () {
                        var self = this;

                        var onScroll = function () { self.scrolled = window.scrollY > 12; };
                        onScroll();
                        window.addEventListener('scroll', onScroll, { passive: true });

                        var sections = Array.prototype.slice.call(document.querySelectorAll('main section[id]'));

                        if (sections.length && 'IntersectionObserver' in window) {
                            var spy = new IntersectionObserver(function (entries) {
                                entries.forEach(function (entry) {
                                    if (entry.isIntersecting) { self.active = entry.target.id; }
                                });
                            }, { rootMargin: '-45% 0px -50% 0px', threshold: 0 });

                            sections.forEach(function (section) { spy.observe(section); });
                        }

                        window.addEventListener('resize', function () {
                            if (window.innerWidth >= 1024) { self.mobileOpen = false; }
                        });

                        // 1. Sinkronisasi jadwal klien dengan PWA / Aladhan API bila koneksi aktif
                        self.syncPrayerTimesWithPWA();

                        // 2. Mesin hitung mundur dinamis presisi 1 detik & rollover shalat berikutnya
                        self.updatePrayerState();
                        window.setInterval(function () {
                            self.updatePrayerState();
                        }, 1000);
                    },

                    syncPrayerTimesWithPWA: function () {
                        var self = this;
                        var lat = parseFloat(localStorage.getItem('dkm_lat')) || -6.9175;
                        var lng = parseFloat(localStorage.getItem('dkm_lng')) || 107.6191;
                        var ts = Math.floor(Date.now() / 1000);

                        fetch('https://api.aladhan.com/v1/timings/' + ts + '?latitude=' + lat + '&longitude=' + lng + '&method=11')
                            .then(function (res) { return res.json(); })
                            .then(function (data) {
                                if (data && data.code === 200 && data.data && data.data.timings) {
                                    var timings = data.data.timings;
                                    var clean = function (t) { return (t || '').replace(/[^\d:]/g, '').substring(0, 5); };

                                    var mapping = {
                                        subuh: clean(timings.Fajr),
                                        dzuhur: clean(timings.Dhuhr),
                                        ashar: clean(timings.Asr),
                                        maghrib: clean(timings.Maghrib),
                                        isya: clean(timings.Isha)
                                    };

                                    self.prayerSchedule.forEach(function (p) {
                                        if (mapping[p.key]) {
                                            p.adzan = mapping[p.key];
                                        }
                                    });

                                    if (data.data.date && data.data.date.hijri) {
                                        var h = data.data.date.hijri;
                                        var indoMonths = ['', 'Muharram', 'Safar', 'Rabiul Awwal', 'Rabiul Akhir', 'Jumadil Ula', 'Jumadil Akhir', 'Rajab', 'Sya\'ban', 'Ramadhan', 'Syawwal', 'Dzulqa\'dah', 'Dzulhijjah'];
                                        var mName = indoMonths[parseInt(h.month.number, 10)] || (h.month.en || '');
                                        self.liveHijriDate = h.day + ' ' + mName + ' ' + h.year + ' H';
                                    }

                                    self.updatePrayerState();
                                }
                            })
                            .catch(function () {});
                    },

                    updatePrayerState: function () {
                        var self = this;
                        if (!self.prayerSchedule || self.prayerSchedule.length === 0) return;

                        var now = new Date();
                        var curSeconds = now.getHours() * 3600 + now.getMinutes() * 60 + now.getSeconds();

                        var prayers = self.prayerSchedule;
                        var next = null;
                        var nextIndex = -1;
                        var minDiff = Infinity;
                        var rollover = false;

                        for (var i = 0; i < prayers.length; i++) {
                            var p = prayers[i];
                            if (!p.adzan) continue;
                            var parts = p.adzan.split(':');
                            var pSecs = parseInt(parts[0], 10) * 3600 + parseInt(parts[1], 10) * 60;

                            if (pSecs > curSeconds) {
                                var diff = pSecs - curSeconds;
                                if (diff < minDiff) {
                                    minDiff = diff;
                                    next = p;
                                    nextIndex = i;
                                }
                            }
                        }

                        if (!next) {
                            var first = prayers[0];
                            if (first && first.adzan) {
                                var fParts = first.adzan.split(':');
                                var fSecs = parseInt(fParts[0], 10) * 3600 + parseInt(fParts[1], 10) * 60 + 86400;
                                minDiff = fSecs - curSeconds;
                                next = first;
                                nextIndex = 0;
                                rollover = true;
                            }
                        }

                        if (next) {
                            self.remaining = minDiff;

                            var justEntered = false;
                            for (var j = 0; j < prayers.length; j++) {
                                var pj = prayers[j];
                                if (!pj.adzan) continue;
                                var pjParts = pj.adzan.split(':');
                                var pjSecs = parseInt(pjParts[0], 10) * 3600 + parseInt(pjParts[1], 10) * 60;
                                if (curSeconds >= pjSecs && curSeconds < pjSecs + 600) {
                                    justEntered = true;
                                    break;
                                }
                            }

                            self.adzanReached = (minDiff <= 0 || justEntered);

                            var pPartsNext = next.adzan.split(':');
                            var nextTotalMins = parseInt(pPartsNext[0], 10) * 60 + parseInt(pPartsNext[1], 10) + 10;
                            var iqH = Math.floor(nextTotalMins / 60) % 24;
                            var iqM = nextTotalMins % 60;
                            var iqamahStr = (iqH < 10 ? '0' : '') + iqH + ':' + (iqM < 10 ? '0' : '') + iqM;

                            self.currentPrayer = {
                                key: next.key,
                                name: next.name,
                                label: next.label,
                                icon: next.icon,
                                adzan: next.adzan,
                                iqamah: next.iqamah || iqamahStr,
                                rollover: rollover
                            };

                            for (var k = 0; k < prayers.length; k++) {
                                prayers[k].is_next = (k === nextIndex);
                            }
                        }
                    },

                    getPrayerTime: function (key, fallback) {
                        for (var i = 0; i < this.prayerSchedule.length; i++) {
                            if (this.prayerSchedule[i].key === key) {
                                return this.prayerSchedule[i].adzan || fallback;
                            }
                        }
                        return fallback;
                    },

                    isNextPrayer: function (key) {
                        return this.currentPrayer && this.currentPrayer.key === key;
                    },

                    formatDuration: function (totalSeconds) {
                        var seconds = Math.max(0, parseInt(totalSeconds, 10) || 0);
                        var h = Math.floor(seconds / 3600);
                        var m = Math.floor((seconds % 3600) / 60);
                        var s = seconds % 60;
                        var pad = function (v) { return (v < 10 ? '0' : '') + v; };

                        return pad(h) + ':' + pad(m) + ':' + pad(s);
                    },

                    formatIqamahTime: function (adzanTime) {
                        if (!adzanTime) return '--:--';
                        var p = adzanTime.split(':');
                        var m = parseInt(p[0], 10) * 60 + parseInt(p[1], 10) + 10;
                        var h = Math.floor(m / 60) % 24;
                        var min = m % 60;
                        return (h < 10 ? '0' : '') + h + ':' + (min < 10 ? '0' : '') + min;
                    },

                    // ---------- Modal / drawer ----------
                    openDrawer: function (id, eventIndex) {
                        this.mobileOpen = false;
                        this.tentangOpen = false;
                        this.layananOpen = false;
                        this.drawerTentang = false;
                        this.drawerLayanan = false;

                        this.eventDetail = (typeof eventIndex === 'number' && this.events[eventIndex]) ? this.events[eventIndex] : null;
                        this.drawer = id;
                        this.lastFocus = document.activeElement;

                        // Kunci scroll latar agar tidak "patah" saat drawer terbuka.
                        document.body.style.overflow = 'hidden';

                        var self = this;
                        window.setTimeout(function () {
                            var closeBtn = document.querySelector('[data-drawer-close]');
                            if (closeBtn) { closeBtn.focus(); }
                        }, 60);
                    },

                    closeDrawer: function () {
                        this.drawer = null;
                        this.eventDetail = null;
                        document.body.style.overflow = '';

                        if (this.lastFocus && typeof this.lastFocus.focus === 'function') {
                            this.lastFocus.focus();
                        }
                        this.lastFocus = null;
                    },

                    events: (window.__dkmEvents || []),

                    openEvent: function (index) {
                        this.openDrawer('agenda', index);
                    },

                    // ---------- Dropdown navbar ----------
                    // Dropdown dibuka dan ditutup lewat klik agar tidak muncul saat kursor melintas.
                    toggleDropdown: function (name) {
                        this[name] = !this[name];
                    },

                    closeDropdown: function (name) {
                        this[name] = false;
                    },

                    // Navigasi satu halaman: scroll BERANIMASI ke section di halaman yang sama.
                    // Tidak pindah route, tidak reload, dan tidak meloncat langsung -
                    // hash URL baru disinkronkan setelah animasi scroll selesai.
                    go: function (id) {
                        this.mobileOpen = false;
                        this.tentangOpen = false;
                        this.layananOpen = false;
                        this.drawerTentang = false;
                        this.drawerLayanan = false;

                        var el = document.getElementById(id);

                        // Halaman fitur (selain beranda) tidak punya section ini →
                        // arahkan ke section yang sama di beranda, jangan diam saja.
                        if (!el) {
                            if (window.location.pathname !== '/') {
                                window.location.href = '/#' + id;
                            }
                            return;
                        }

                        var navOffset = 84;
                        var targetY = Math.max(0, el.getBoundingClientRect().top + window.pageYOffset - navOffset);
                        var duration = window.__dkmReducedMotion ? 220 : 700;
                        var root = document.documentElement;
                        var previousBehavior = root.style.scrollBehavior;

                        // Matikan scroll-behavior CSS selama animasi manual agar tidak bertabrakan.
                        root.style.scrollBehavior = 'auto';

                        var startY = window.pageYOffset;
                        var distance = targetY - startY;
                        var startTime = null;
                        var done = false;

                        function finish() {
                            if (done) { return; }
                            done = true;
                            root.style.scrollBehavior = previousBehavior;

                            if (history.replaceState) { history.replaceState(null, '', '#' + id); }
                        }

                        if (Math.abs(distance) < 2) { finish(); return; }

                        function step(timestamp) {
                            if (startTime === null) { startTime = timestamp; }

                            var progress = Math.min(1, (timestamp - startTime) / duration);

                            // easeInOutCubic
                            var eased = progress < 0.5
                                ? 4 * progress * progress * progress
                                : 1 - Math.pow(-2 * progress + 2, 3) / 2;

                            window.scrollTo(0, startY + distance * eased);

                            if (progress < 1) {
                                window.requestAnimationFrame(step);
                            } else {
                                finish();
                            }
                        }

                        window.requestAnimationFrame(step);
                    },

                    toggleMobile: function () {
                        this.mobileOpen = !this.mobileOpen;
                        if (!this.mobileOpen) {
                            this.drawerTentang = false;
                            this.drawerLayanan = false;
                        }
                    }
                };
            });
        });
    </script>

    @include('partials.gaya-publik')

    <script>
        // Jaring pengaman: bila Alpine gagal dimuat, pastikan menu tidak terkunci.
        window.addEventListener('load', function () {
            window.setTimeout(function () {
                if (!window.Alpine) {
                    document.querySelectorAll('[x-cloak]').forEach(function (el) {
                        el.removeAttribute('x-cloak');
                    });
                }
            }, 2500);
        });
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/m3.js'])

    {{-- FR-TEMA-01: Dynamic Color -- pola sama dengan layouts.panel/auth.
         Portal publik & PWA jemaah sekarang ikut Fase perluasan scope (owner,
         2026-10-15). Kill switch sama: mati = baris ini tidak merender apa pun. --}}
    @if (app(\App\Services\DynamicThemeService::class)->aktif())
        <link rel="stylesheet" href="{{ asset(\App\Services\DynamicThemeService::CSS_PUBLIK) }}?v={{ \App\Models\Setting::get('tema.dinamis.diperbarui_pada', '0') }}">
    @endif
</head>

<body class="antialiased min-h-screen flex flex-col" x-data="homeShell">

    {{-- ============================== APP BAR ============================== --}}
    <header class="app-bar" :class="scrolled ? 'scrolled' : ''">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-full flex items-center justify-between gap-3 sm:gap-4">

            {{-- Logo --}}
            <a href="#beranda" @click.prevent="go('beranda')" class="flex items-center gap-3 group shrink-0"
                aria-label="{{ $namaMasjid ?: 'DKM-HUB' }}: Beranda">
                <span
                    class="w-10 h-10 rounded-full bg-white flex items-center justify-center shadow-sm border border-surface-high transition-transform duration-300 group-hover:scale-105 overflow-hidden shrink-0">
                    @if (!empty($logoMasjidUrl))
                        <img src="{{ $logoMasjidUrl }}" alt="Logo {{ $namaMasjid }}" class="w-full h-full object-cover" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='block';">
                        <svg viewBox="0 0 512 512" class="h-7 w-7" style="display: none;" aria-hidden="true">
                            <ellipse cx="256" cy="286" rx="100" ry="100" fill="var(--color-primary, #003626)" />
                            <rect x="168" y="286" width="176" height="130" rx="10" fill="var(--color-primary, #003626)" />
                            <ellipse cx="256" cy="120" rx="46" ry="46" fill="#E9C176" />
                            <ellipse cx="274" cy="112" rx="40" ry="40" fill="#FFFFFF" />
                            <rect x="234" y="364" width="44" height="52" fill="#FCF9F2" />
                            <rect x="192" y="342" width="26" height="30" fill="#FCF9F2" opacity=".6" />
                            <rect x="294" y="342" width="26" height="30" fill="#FCF9F2" opacity=".6" />
                        </svg>
                    @else
                        <svg viewBox="0 0 512 512" class="h-7 w-7" aria-hidden="true">
                            <ellipse cx="256" cy="286" rx="100" ry="100" fill="var(--color-primary, #003626)" />
                            <rect x="168" y="286" width="176" height="130" rx="10" fill="var(--color-primary, #003626)" />
                            <ellipse cx="256" cy="120" rx="46" ry="46" fill="#E9C176" />
                            <ellipse cx="274" cy="112" rx="40" ry="40" fill="#FFFFFF" />
                            <rect x="234" y="364" width="44" height="52" fill="#FCF9F2" />
                            <rect x="192" y="342" width="26" height="30" fill="#FCF9F2" opacity=".6" />
                            <rect x="294" y="342" width="26" height="30" fill="#FCF9F2" opacity=".6" />
                        </svg>
                    @endif
                </span>
                <span class="flex flex-col">
                    <span class="font-serif font-bold text-primary text-base sm:text-lg tracking-tight leading-snug truncate max-w-[200px] sm:max-w-xs">{{ $namaMasjid ?: 'DKM-HUB' }}</span>
                    <span class="text-xs text-ink-soft -mt-0.5 font-medium hidden sm:inline">Portal Masjid &amp; Layanan Umat</span>
                </span>
            </a>

            {{-- Navigasi desktop, seluruh item memakai anchor ke section di halaman ini --}}
            <nav aria-label="Navigasi Utama" class="hidden lg:flex items-center gap-1">
                <ul class="flex items-center gap-1">
                    <li>
                        <a href="#beranda" @click.prevent="go('beranda')" class="nav-link"
                            :class="active === 'beranda' ? 'active' : ''">Beranda</a>
                    </li>

                    {{-- Tentang (dropdown), semua item scroll ke section di halaman yang sama --}}
                    <li class="relative nav-dropdown" :class="tentangOpen ? 'open' : ''"
                        @click.outside="closeDropdown('tentangOpen')"
                        @keydown.escape.window="closeDropdown('tentangOpen')">
                        <button type="button" @click="toggleDropdown('tentangOpen')" class="nav-link"
                            :class="(active === 'tentang' || active === 'visi-misi' || active === 'transparansi') ? 'active' : ''"
                            :aria-expanded="tentangOpen ? 'true' : 'false'" aria-haspopup="true">
                            <span>Tentang</span>
                            <span
                                class="material-symbols-outlined text-[18px] dropdown-chevron transition-transform duration-200">expand_more</span>
                        </button>

                        <div class="nav-dropdown-menu" role="menu" aria-label="Submenu Tentang">
                            <a href="#tentang" @click.prevent="go('tentang')" class="dropdown-item" role="menuitem">
                                <span class="dropdown-icon-box">
                                    <span class="material-symbols-outlined text-[18px]">mosque</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-semibold text-xs text-ink leading-tight">Tentang Masjid</span>
                                    <span class="text-[11px] text-ink-soft font-normal">Sekilas pelayanan DKM-HUB</span>
                                </span>
                            </a>

                            <a href="#visi-misi" @click.prevent="go('visi-misi')" class="dropdown-item" role="menuitem">
                                <span class="dropdown-icon-box">
                                    <span class="material-symbols-outlined text-[18px]">flag</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-semibold text-xs text-ink leading-tight">Visi &amp; Misi</span>
                                    <span class="text-[11px] text-ink-soft font-normal">Arah dan komitmen
                                        pelayanan</span>
                                </span>
                            </a>

                            {{-- Satu-satunya pintu masuk MENU untuk section laporan keuangan.
                            Item "Transparansi Kas" sudah dihapus dari dropdown Layanan
                            supaya tidak ada dua menu yang menampilkan section yang sama.
                            Anchor kanonik: #transparansi, tetap di beranda, tanpa reload. --}}
                            <a href="#transparansi" @click.prevent="go('transparansi')" class="dropdown-item"
                                role="menuitem">
                                <span class="dropdown-icon-box is-gold">
                                    <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="flex items-center gap-1.5">
                                        <span class="font-semibold text-xs text-ink leading-tight">Laporan
                                            Keuangan</span>
                                        <span class="w-1.5 h-1.5 rounded-full bg-gold"></span>
                                    </span>
                                    <span class="text-[11px] text-ink-soft font-normal">Saldo, pemasukan, dan
                                        pengeluaran kas</span>
                                </span>
                            </a>
                        </div>
                    </li>

                    {{-- Layanan (dropdown), semua item scroll ke section di halaman yang sama --}}
                    <li class="relative nav-dropdown" :class="layananOpen ? 'open' : ''"
                        @click.outside="closeDropdown('layananOpen')"
                        @keydown.escape.window="closeDropdown('layananOpen')">
                        <button type="button" @click="toggleDropdown('layananOpen')" class="nav-link"
                            :class="(active === 'layanan' || active === 'jadwal-shalat' || active === 'kegiatan' || active === 'zakat-kurban') ? 'active' : ''"
                            :aria-expanded="layananOpen ? 'true' : 'false'" aria-haspopup="true">
                            <span>Layanan</span>
                            <span
                                class="material-symbols-outlined text-[18px] dropdown-chevron transition-transform duration-200">expand_more</span>
                        </button>

                        <div class="nav-dropdown-menu" role="menu" aria-label="Submenu Layanan">
                            <a href="#jadwal-shalat" @click.prevent="go('jadwal-shalat')" class="dropdown-item"
                                role="menuitem">
                                <span class="dropdown-icon-box">
                                    <span class="material-symbols-outlined text-[18px]">schedule</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-semibold text-xs text-ink leading-tight">Jadwal Shalat</span>
                                    <span class="text-[11px] text-ink-soft font-normal">Waktu ibadah berjamaah di
                                        masjid</span>
                                </span>
                            </a>

                            <a href="#kegiatan" @click.prevent="go('kegiatan')" class="dropdown-item" role="menuitem">
                                <span class="dropdown-icon-box">
                                    <span class="material-symbols-outlined text-[18px]">campaign</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-semibold text-xs text-ink leading-tight">Kajian &amp;
                                        Kegiatan</span>
                                    <span class="text-[11px] text-ink-soft font-normal">Informasi kajian, agenda, dan
                                        kegiatan jamaah</span>
                                </span>
                            </a>

                            {{-- "Transparansi Kas" TIDAK lagi di sini. Section laporan keuangan
                            hanya punya satu pintu masuk kanonik: dropdown Tentang →
                            "Laporan Keuangan" (#transparansi). Satu fitur, satu link. --}}

                            <div class="my-1 border-t border-surface-high/70"></div>

                            <a href="#zakat-kurban" @click.prevent="go('zakat-kurban')" class="dropdown-item"
                                role="menuitem">
                                <span class="dropdown-icon-box is-gold">
                                    <span class="material-symbols-outlined text-[18px]">volunteer_activism</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="flex items-center gap-1.5">
                                        <span class="font-semibold text-xs text-ink leading-tight">Zakat &amp;
                                            Kurban</span>
                                        <span class="w-1.5 h-1.5 rounded-full bg-gold"></span>
                                    </span>
                                    <span class="text-[11px] text-ink-soft font-normal">Zakat, infak, sedekah, dan
                                        kurban</span>
                                </span>
                            </a>

                            <div class="my-1 border-t border-surface-high/70"></div>
                            <p class="px-3 pt-1 pb-0.5 text-[10px] font-bold uppercase tracking-wider text-ink-soft/70">
                                Halaman Layanan</p>

                            <a href="{{ route('zakat.create') }}" class="dropdown-item" role="menuitem">
                                <span class="dropdown-icon-box is-gold">
                                    <span class="material-symbols-outlined text-[18px]">volunteer_activism</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-semibold text-xs text-ink leading-tight">Zakat &amp; Infak
                                        Online</span>
                                    <span class="text-[11px] text-ink-soft font-normal">Ajukan zakat, infak, dan
                                        sedekah</span>
                                </span>
                            </a>

                            @if($isKurbanActive)
                            <a href="{{ route('kurban.public.create') }}" class="dropdown-item" role="menuitem">
                                <span class="dropdown-icon-box">
                                    <x-icon-sapi class="w-[18px] h-[18px]" />
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-semibold text-xs text-ink leading-tight">Pendaftaran
                                        Kurban</span>
                                    <span class="text-[11px] text-ink-soft font-normal">Daftar &amp; pilih hewan
                                        kurban</span>
                                </span>
                            </a>
                            @endif

                            <a href="{{ route('kurban.tracking') }}" class="dropdown-item" role="menuitem">
                                <span class="dropdown-icon-box">
                                    <span class="material-symbols-outlined text-[18px]">qr_code_scanner</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-semibold text-xs text-ink leading-tight">Cek Status
                                        Kurban</span>
                                    <span class="text-[11px] text-ink-soft font-normal">Pantau pendaftaran &amp;
                                        kupon</span>
                                </span>
                            </a>

                            <a href="{{ route('public.kas.index') }}" class="dropdown-item" role="menuitem">
                                <span class="dropdown-icon-box">
                                    <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-semibold text-xs text-ink leading-tight">Transparansi
                                        Kas</span>
                                    <span class="text-[11px] text-ink-soft font-normal">Rincian transaksi &amp;
                                        unduh laporan</span>
                                </span>
                            </a>

                            <a href="{{ route('public.events.index') }}" class="dropdown-item" role="menuitem">
                                <span class="dropdown-icon-box">
                                    <span class="material-symbols-outlined text-[18px]">event</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-semibold text-xs text-ink leading-tight">Agenda &amp;
                                        Kegiatan</span>
                                    <span class="text-[11px] text-ink-soft font-normal">Jadwal kajian &amp;
                                        kegiatan masjid</span>
                                </span>
                            </a>

                            <a href="{{ route('public.jumatan.index') }}" class="dropdown-item" role="menuitem">
                                <span class="dropdown-icon-box">
                                    <span class="material-symbols-outlined text-[18px]">mic</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-semibold text-xs text-ink leading-tight">Jadwal Petugas
                                        Jumat</span>
                                    <span class="text-[11px] text-ink-soft font-normal">Imam, khatib, muazin, dan
                                        bilal</span>
                                </span>
                            </a>

                            <a href="/app" class="dropdown-item" role="menuitem">
                                <span class="dropdown-icon-box">
                                    <span class="material-symbols-outlined text-[18px]">apps</span>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-semibold text-xs text-ink leading-tight">Aplikasi
                                        Jemaah</span>
                                    <span class="text-[11px] text-ink-soft font-normal">Jadwal shalat, Quran,
                                        kiblat, tasbih</span>
                                </span>
                            </a>
                        </div>
                    </li>
                    {{-- "Kegiatan" tidak lagi berdiri sendiri di menu utama: item kanoniknya
                    adalah "Kajian & Kegiatan" di dropdown Layanan (#kegiatan), agar tidak
                    ada dua link navigasi untuk fitur yang sama. --}}
                    <li>
                        <a href="#donasi" @click.prevent="go('donasi')" class="nav-link"
                            :class="active === 'donasi' ? 'active' : ''">Donasi</a>
                    </li>
                    <li>
                        <a href="#kontak" @click.prevent="go('kontak')" class="nav-link whitespace-nowrap"
                            :class="active === 'kontak' ? 'active' : ''">Lokasi &amp; Kontak</a>
                    </li>
                </ul>
                <a href="/app"
                    class="ml-2 px-4 py-2 rounded-full text-xs sm:text-sm font-bold bg-primary hover:bg-primary-container text-on-primary hover:text-on-primary-container transition-all duration-200 shadow-sm flex items-center gap-1.5 shrink-0 whitespace-nowrap active:scale-95">
                    <span class="material-symbols-outlined text-[18px]">smartphone</span>
                    <span>Buka Aplikasi</span>
                </a>
            </nav>

            {{-- Aksi kanan: SENGAJA HANYA tombol menu mobile.
            Tombol "Jadwal Shalat" dan "Donasi" di area ini sudah DIHAPUS karena
            keduanya duplikat: Jadwal Shalat sudah jadi item kanonik di dropdown
            "Layanan", dan Donasi sudah jadi item kanonik di menu utama.
            Setiap fitur hanya boleh punya satu link navigasi kanonik. --}}
            <div class="flex items-center gap-2 shrink-0">
                <a href="/app" class="lg:hidden bg-primary text-on-primary px-3.5 py-1.5 rounded-full text-xs font-bold shadow-sm hover:bg-primary-container transition-colors flex items-center gap-1.5 min-h-[44px]">
                    <span class="material-symbols-outlined text-[16px]">smartphone</span>
                    <span>Buka App</span>
                </a>
                <button type="button" @click="toggleMobile()"
                    class="lg:hidden w-11 h-11 min-h-[44px] min-w-[44px] rounded-full flex items-center justify-center text-on-surface hover:bg-surface-container transition-colors"
                    :aria-expanded="mobileOpen ? 'true' : 'false'" aria-controls="mobileDrawer"
                    aria-label="Buka menu navigasi">
                    <span class="material-symbols-outlined text-[24px]"
                        x-text="mobileOpen ? 'close' : 'menu'">menu</span>
                </button>
            </div>
        </div>

        {{-- Drawer mobile --}}
        <div id="mobileDrawer" x-show="mobileOpen" x-transition x-cloak
            class="lg:hidden absolute inset-x-0 top-full max-h-[calc(100vh-4.25rem)] overflow-y-auto border-t border-surface-high bg-surface shadow-xl">
            <ul class="flex flex-col gap-1 px-4 py-3">
                <li>
                    <a href="#beranda" @click.prevent="go('beranda')"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-ink hover:bg-surface-container transition-colors">
                        <span class="material-symbols-outlined text-primary text-[20px]">home</span>
                        <span>Beranda</span>
                    </a>
                </li>

                {{-- Accordion Tentang --}}
                <li>
                    <button type="button" @click="drawerTentang = !drawerTentang"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium text-ink hover:bg-surface-container transition-colors"
                        :aria-expanded="drawerTentang ? 'true' : 'false'">
                        <span class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-primary text-[20px]">info</span>
                            <span>Tentang</span>
                        </span>
                        <span
                            class="material-symbols-outlined text-[20px] text-ink-soft transition-transform duration-200"
                            :class="drawerTentang ? 'rotate-180' : ''">expand_more</span>
                    </button>
                    <div x-show="drawerTentang" x-transition x-cloak>
                        <ul class="flex flex-col gap-1 py-1.5 pl-6 pr-1 border-l-2 border-primary/20 ml-5 my-1">
                            <li>
                                <a href="#tentang" @click.prevent="go('tentang')"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs text-ink-soft hover:text-primary hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-primary text-[18px]">mosque</span>
                                    <span>Tentang Masjid</span>
                                </a>
                            </li>
                            <li>
                                <a href="#visi-misi" @click.prevent="go('visi-misi')"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs text-ink-soft hover:text-primary hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-primary text-[18px]">flag</span>
                                    <span>Visi &amp; Misi</span>
                                </a>
                            </li>
                            {{-- Sama seperti versi desktop: Laporan Keuangan memakai anchor
                            kanonik #transparansi dan tetap di halaman beranda. --}}
                            <li>
                                <a href="#transparansi" @click.prevent="go('transparansi')"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs text-ink-soft hover:text-primary hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-gold text-[18px]">receipt_long</span>
                                    <span>Laporan Keuangan</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                {{-- Accordion Layanan --}}
                <li>
                    <button type="button" @click="drawerLayanan = !drawerLayanan"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-medium text-ink hover:bg-surface-container transition-colors"
                        :aria-expanded="drawerLayanan ? 'true' : 'false'">
                        <span class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-primary text-[20px]">grid_view</span>
                            <span>Layanan</span>
                        </span>
                        <span
                            class="material-symbols-outlined text-[20px] text-ink-soft transition-transform duration-200"
                            :class="drawerLayanan ? 'rotate-180' : ''">expand_more</span>
                    </button>
                    <div x-show="drawerLayanan" x-transition x-cloak>
                        <ul class="flex flex-col gap-1 py-1.5 pl-6 pr-1 border-l-2 border-primary/20 ml-5 my-1">
                            <li>
                                <a href="#jadwal-shalat" @click.prevent="go('jadwal-shalat')"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs text-ink-soft hover:text-primary hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-primary text-[18px]">schedule</span>
                                    <span>Jadwal Shalat</span>
                                </a>
                            </li>
                            <li>
                                <a href="#kegiatan" @click.prevent="go('kegiatan')"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs text-ink-soft hover:text-primary hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-primary text-[18px]">campaign</span>
                                    <span>Kajian &amp; Kegiatan</span>
                                </a>
                            </li>
                            {{-- "Transparansi Kas" tidak diulang di sini, pintu masuknya
                            accordion Tentang → "Laporan Keuangan" (#transparansi). --}}
                            <li>
                                <a href="#zakat-kurban" @click.prevent="go('zakat-kurban')"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs text-ink-soft hover:text-primary hover:bg-surface-container transition-colors">
                                    <span
                                        class="material-symbols-outlined text-primary text-[18px]">volunteer_activism</span>
                                    <span>Zakat &amp; Kurban</span>
                                </a>
                            </li>

                            {{-- Halaman layanan (link nyata, bukan anchor), supaya semua fitur
                            publik tetap terjangkau dari menu walau beranda berbentuk landing. --}}
                            <li class="pt-1 mt-1 border-t border-surface-mid">
                                <a href="{{ route('zakat.create') }}"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-ink hover:text-primary hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-primary text-[18px]">volunteer_activism</span>
                                    <span>Zakat &amp; Infak Online</span>
                                </a>
                            </li>
                            @if($isKurbanActive)
                            <li>
                                <a href="{{ route('kurban.public.create') }}"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-ink hover:text-primary hover:bg-surface-container transition-colors">
                                    <x-icon-sapi class="w-[18px] h-[18px] text-primary" />
                                    <span>Pendaftaran Kurban</span>
                                </a>
                            </li>
                            @endif
                            <li>
                                <a href="{{ route('kurban.tracking') }}"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-ink hover:text-primary hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-primary text-[18px]">qr_code_scanner</span>
                                    <span>Cek Status Kurban</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('public.kas.index') }}"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-ink hover:text-primary hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-primary text-[18px]">receipt_long</span>
                                    <span>Transparansi Kas</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('public.events.index') }}"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-ink hover:text-primary hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-primary text-[18px]">event</span>
                                    <span>Agenda &amp; Kegiatan</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('public.jumatan.index') }}"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-ink hover:text-primary hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-primary text-[18px]">mic</span>
                                    <span>Jadwal Petugas Jumat</span>
                                </a>
                            </li>
                            <li>
                                <a href="/app"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs font-semibold text-ink hover:text-primary hover:bg-surface-container transition-colors">
                                    <span class="material-symbols-outlined text-primary text-[18px]">apps</span>
                                    <span>Aplikasi Jemaah</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>

                {{-- "Kegiatan" tidak diulang di sini: item kanoniknya ada di accordion
                Layanan di atas (#kegiatan). --}}
                <li>
                    <a href="#donasi" @click.prevent="go('donasi')"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-ink hover:bg-surface-container transition-colors">
                        <span class="material-symbols-outlined text-primary text-[20px]">volunteer_activism</span>
                        <span>Donasi</span>
                    </a>
                </li>
                <li>
                    <a href="#kontak" @click.prevent="go('kontak')"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-ink hover:bg-surface-container transition-colors">
                        <span class="material-symbols-outlined text-primary text-[20px]">pin_drop</span>
                        <span>Lokasi &amp; Kontak</span>
                    </a>
                </li>
            </ul>
        </div>
    </header>

    {{-- ============================== KONTEN ============================== --}}
    <main class="flex-grow w-full pt-[4.25rem]">
        {{-- Kepala halaman fitur (judul + breadcrumb), diisi halaman lewat @section('page_header'). --}}
        @hasSection('page_header')
            <div class="pg-head">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
                    @yield('page_header')
                </div>
            </div>
        @endif

        @yield('content')

        <div class="pg-quickbar-space"></div>
    </main>

    {{-- ============================== FOOTER ============================== --}}
    <footer class="relative overflow-hidden bg-brand-deep text-surface-low">
        <div class="absolute inset-0 grad-hero opacity-35 pointer-events-none" aria-hidden="true"></div>
        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="grid gap-10 md:grid-cols-12">
                <div class="md:col-span-5">
                    <div class="flex items-center gap-3">
                        <span
                            class="w-11 h-11 rounded-full bg-white/10 flex items-center justify-center border border-white/15 overflow-hidden shrink-0">
                            @if (!empty($logoMasjidUrl))
                                <img src="{{ $logoMasjidUrl }}" alt="Logo {{ $namaMasjid }}" class="w-full h-full object-cover" onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.style.display='inline-flex';">
                                <span class="material-symbols-outlined text-[22px] text-gold-softdim" style="display: none;">mosque</span>
                            @else
                                <span class="material-symbols-outlined text-[22px] text-gold-softdim">mosque</span>
                            @endif
                        </span>
                        <div class="flex flex-col">
                            <span class="font-serif font-bold text-white text-lg tracking-tight truncate max-w-[260px]">{{ $namaMasjid ?: 'DKM-HUB' }}</span>
                            <span class="text-xs text-surface-high/70">Portal Masjid &amp; Layanan Umat</span>
                        </div>
                    </div>
                    <p class="mt-5 max-w-md text-sm leading-relaxed text-surface-high/75">
                        Portal publik masjid untuk pelayanan umat: jadwal shalat berjamaah, jadwal petugas
                        Jumat, agenda kegiatan, layanan zakat &amp; infak, kurban, serta transparansi kas masjid.
                    </p>
                </div>

                <div class="md:col-span-3">
                    <h3 class="text-xs font-bold uppercase tracking-[0.16em] text-gold-softdim">Layanan Masjid</h3>
                    {{-- Satu link kanonik per fitur. Zakat &amp; Kurban selalu ke #zakat-kurban
                    dan Donasi selalu ke #donasi, tidak ada tautan yang saling tertukar.
                    Laporan Keuangan tidak diulang di sini; pintu kanoniknya ada di
                    kolom "Informasi" (sejajar dengan dropdown Tentang). --}}
                    <div class="mt-4 flex flex-col gap-2 text-sm">
                        <a href="#jadwal-shalat" @click.prevent="go('jadwal-shalat')"
                            class="text-surface-high/80 hover:text-white transition-colors">Jadwal Shalat</a>
                        <a href="#kegiatan" @click.prevent="go('kegiatan')"
                            class="text-surface-high/80 hover:text-white transition-colors">Kajian &amp; Kegiatan</a>
                        <a href="#zakat-kurban" @click.prevent="go('zakat-kurban')"
                            class="text-surface-high/80 hover:text-white transition-colors">Zakat &amp; Kurban</a>
                        <a href="#donasi" @click.prevent="go('donasi')"
                            class="text-surface-high/80 hover:text-white transition-colors">Donasi</a>
                        {{-- Halaman layanan (link nyata), footer jadi peta situs fitur publik. --}}
                        <a href="{{ route('zakat.create') }}"
                            class="text-surface-high/80 hover:text-white transition-colors">Zakat &amp; Infak Online</a>
                        @if($isKurbanActive)
                        <a href="{{ route('kurban.public.create') }}"
                            class="text-surface-high/80 hover:text-white transition-colors">Pendaftaran Kurban</a>
                        @endif
                        <a href="{{ route('kurban.tracking') }}"
                            class="text-surface-high/80 hover:text-white transition-colors">Cek Status Kurban</a>
                        <a href="{{ route('public.kas.index') }}"
                            class="text-surface-high/80 hover:text-white transition-colors">Transparansi Kas</a>
                        <a href="{{ route('public.events.index') }}"
                            class="text-surface-high/80 hover:text-white transition-colors">Agenda Kegiatan</a>
                        <a href="{{ route('public.jumatan.index') }}"
                            class="text-surface-high/80 hover:text-white transition-colors">Jadwal Petugas Jumat</a>
                        <a href="/app" class="text-surface-high/80 hover:text-white transition-colors">Aplikasi
                            Jemaah</a>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <h3 class="text-xs font-bold uppercase tracking-[0.16em] text-gold-softdim">Informasi</h3>
                    <div class="mt-4 flex flex-col gap-2 text-sm">
                        <a href="#tentang" @click.prevent="go('tentang')"
                            class="text-surface-high/80 hover:text-white transition-colors">Tentang</a>
                        <a href="#visi-misi" @click.prevent="go('visi-misi')"
                            class="text-surface-high/80 hover:text-white transition-colors">Visi &amp; Misi</a>
                        <a href="#transparansi" @click.prevent="go('transparansi')"
                            class="text-surface-high/80 hover:text-white transition-colors">Laporan Keuangan</a>
                        <a href="#kontak" @click.prevent="go('kontak')"
                            class="text-surface-high/80 hover:text-white transition-colors">Lokasi &amp; Kontak</a>
                    </div>
                </div>

                <div class="md:col-span-2">
                    <h3 class="text-xs font-bold uppercase tracking-[0.16em] text-gold-softdim">Navigasi</h3>
                    <div class="mt-4 flex flex-col gap-2 text-sm">
                        <a href="#beranda" @click.prevent="go('beranda')"
                            class="text-surface-high/80 hover:text-white transition-colors">Beranda</a>
                        <a href="#layanan" @click.prevent="go('layanan')"
                            class="text-surface-high/80 hover:text-white transition-colors">Layanan</a>
                        <a href="#kegiatan" @click.prevent="go('kegiatan')"
                            class="text-surface-high/80 hover:text-white transition-colors">Kegiatan</a>
                        <a href="#donasi" @click.prevent="go('donasi')"
                            class="text-surface-high/80 hover:text-white transition-colors">Donasi</a>
                    </div>
                </div>
            </div>

            <div
                class="mt-12 flex flex-col gap-3 border-t border-white/10 pt-6 text-sm text-surface-high/70 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ date('Y') }} {{ $namaMasjid ?: 'DKM-HUB' }}. Transparansi dan Kemudahan untuk Masjid.</p>
                <p class="text-xs text-surface-high/50">Dikelola oleh pengurus DKM melalui panel admin.</p>
            </div>
        </div>
    </footer>

    {{-- ============== MODAL / DRAWER DALAM HALAMAN YANG SAMA ==============
    Dipakai oleh card & tombol layanan agar pengguna tetap berada di beranda.
    Punya animasi masuk/keluar, tombol close, tutup via klik luar, dan Escape. --}}
    <div x-show="drawer !== null" x-cloak class="fixed inset-0 z-[70]" role="dialog" aria-modal="true"
        @keydown.escape.window="closeDrawer()">

        {{-- Lapisan gelap di belakang (klik untuk menutup) --}}
        <div x-show="drawer !== null" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0" @click="closeDrawer()"
            class="absolute inset-0 bg-brand-deep/60 backdrop-blur-sm"></div>

        {{-- Panel --}}
        <div x-show="drawer !== null" x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-x-full" x-transition:enter-end="opacity-100 translate-x-0"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 translate-x-full"
            class="absolute inset-y-0 right-0 flex w-full max-w-lg flex-col bg-surface shadow-2xl">

            {{-- Kepala drawer --}}
            <div class="flex items-start gap-3 border-b border-surface-high bg-white px-5 py-4 sm:px-6">
                <span class="w-11 h-11 shrink-0 rounded-xl bg-surface-container text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[22px]"
                        x-show="!(!eventDetail && drawerContent[drawer] && drawerContent[drawer].icon === 'sapi')"
                        x-text="eventDetail ? 'event' : (drawerContent[drawer] ? drawerContent[drawer].icon : 'info')">info</span>
                    <x-m3.ikon-sapi class="text-[22px]" x-show="!eventDetail && drawerContent[drawer] && drawerContent[drawer].icon === 'sapi'" x-cloak />
                </span>
                <div class="min-w-0 flex-grow">
                    <h2 class="font-serif text-lg font-bold text-primary leading-tight"
                        x-text="eventDetail ? eventDetail.title : (drawerContent[drawer] ? drawerContent[drawer].title : '')">
                    </h2>
                    <p class="text-xs text-ink-soft mt-0.5"
                        x-text="eventDetail ? (eventDetail.jenis || 'Kegiatan') : (drawerContent[drawer] ? drawerContent[drawer].subtitle : '')">
                    </p>
                </div>
                <button type="button" data-drawer-close @click="closeDrawer()"
                    class="w-9 h-9 shrink-0 rounded-full flex items-center justify-center text-ink-soft hover:bg-surface-container hover:text-primary transition-colors focus-ring"
                    aria-label="Tutup panel">
                    <span class="material-symbols-outlined text-[22px]">close</span>
                </button>
            </div>

            {{-- Isi drawer --}}
            <div class="flex-grow overflow-y-auto px-5 py-5 sm:px-6">

                {{-- ---------- Detail satu kegiatan ---------- --}}
                <div x-show="drawer === 'agenda' && eventDetail" x-cloak class="flex flex-col gap-4">
                    <div
                        class="flex items-center gap-2 rounded-xl border border-surface-high bg-white px-4 py-3 text-sm text-ink-soft">
                        <span class="material-symbols-outlined text-[18px] text-primary">calendar_month</span>
                        <span x-text="eventDetail ? eventDetail.tanggal : ''"></span>
                    </div>
                    <p class="text-sm leading-relaxed text-ink-soft"
                        x-text="eventDetail ? (eventDetail.deskripsi || 'Belum ada deskripsi untuk kegiatan ini.') : ''">
                    </p>
                    <button type="button" @click="eventDetail = null"
                        class="inline-flex w-fit items-center gap-1.5 rounded-full border border-surface-high bg-white px-4 py-2.5 text-xs font-semibold text-primary hover:bg-surface transition-colors focus-ring">
                        <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                        Kembali ke daftar agenda
                    </button>
                </div>

                {{-- ---------- Daftar agenda ---------- --}}
                <div x-show="drawer === 'agenda' && !eventDetail" x-cloak class="flex flex-col gap-3">
                    <template x-if="events.length === 0">
                        <div class="rounded-2xl border border-dashed border-surface-high bg-white p-8 text-center">
                            <span class="material-symbols-outlined text-4xl text-line-soft">event_busy</span>
                            <p class="mt-3 text-sm font-bold text-primary">Belum ada agenda yang dipublikasikan</p>
                            <p class="mt-1 text-xs leading-relaxed text-ink-soft">Pengurus DKM belum menampilkan
                                kegiatan. Silakan periksa kembali nanti.</p>
                        </div>
                    </template>

                    <template x-for="(item, index) in events" :key="index">
                        <button type="button" @click="eventDetail = item"
                            class="flex w-full items-start gap-3 rounded-2xl border border-surface-high bg-white p-4 text-left transition-all hover:-translate-y-0.5 hover:shadow-md focus-ring">
                            <span
                                class="w-10 h-10 shrink-0 rounded-xl bg-primary text-on-primary flex items-center justify-center">
                                <span class="material-symbols-outlined text-[20px]">event</span>
                            </span>
                            <span class="min-w-0 flex-grow">
                                <span class="block text-sm font-bold text-primary" x-text="item.title"></span>
                                <span class="mt-0.5 block text-[11px] text-ink-soft" x-text="item.tanggal"></span>
                                <span class="mt-1.5 block text-xs leading-relaxed text-ink-soft"
                                    x-text="item.ringkasan"></span>
                            </span>
                            <span class="material-symbols-outlined text-[18px] text-line">chevron_right</span>
                        </button>
                    </template>
                </div>

                {{-- ---------- Zakat, Infak & Sedekah ---------- --}}
                <div x-show="drawer === 'zakat'" x-cloak class="flex flex-col gap-4">
                    <p class="text-sm leading-relaxed text-ink-soft">
                        Zakat maal, zakat fitrah, infak, dan sedekah disalurkan melalui kanal resmi DKM.
                        Setiap pengajuan dicatat pada sistem, diverifikasi amil, lalu diterbitkan kuitansi digital.
                    </p>

                    <div class="rounded-2xl border border-surface-high bg-white p-5">
                        <h3 class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-[0.14em] text-primary">
                            <span class="material-symbols-outlined text-[16px]">calculate</span>
                            Acuan perhitungan pada sistem
                        </h3>
                        <dl class="mt-3 flex flex-col gap-2 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-ink-soft">Nisab zakat maal</dt>
                                <dd class="font-semibold text-ink">
                                    {{ rtrim(rtrim(number_format($zakatInfo['nisab_gram'], 2, ',', '.'), '0'), ',') }}
                                    gram emas</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-ink-soft">Kadar zakat maal</dt>
                                <dd class="font-semibold text-ink">
                                    {{ rtrim(rtrim(number_format($zakatInfo['persentase'], 2, ',', '.'), '0'), ',') }}%
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-ink-soft">Harga emas acuan</dt>
                                <dd class="font-semibold text-ink">Rp
                                    {{ number_format($zakatInfo['harga_emas'], 0, ',', '.') }}/gram</dd>
                            </div>
                        </dl>
                        <p class="mt-3 text-[11px] leading-relaxed text-ink-soft">
                            Nilai mengikuti pengaturan sistem dan dapat berubah sesuai ketetapan pengurus DKM.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-surface-high bg-white p-5">
                        <h3 class="text-xs font-bold uppercase tracking-[0.14em] text-primary">Alur pengajuan</h3>
                        <ol class="mt-3 flex flex-col gap-3">
                            @foreach([
                                    'Pengajuan disampaikan kepada pengurus atau amil DKM melalui kanal resmi masjid.',
                                    'Bukti pembayaran dicatat dan diunggah ke sistem oleh pengurus.',
                                    'Amil memverifikasi, lalu kuitansi digital diterbitkan sebagai bukti sah.',
                                ] as $index => $step)
                                <li class="flex items-start gap-3">
                                    <span
                                        class="w-6 h-6 shrink-0 rounded-full bg-gold-container text-gold text-[11px] font-bold flex items-center justify-center">{{ $index + 1 }}</span>
                                    <span class="text-sm leading-relaxed text-ink-soft pt-0.5">{{ $step }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    <p
                        class="rounded-xl border border-surface-high bg-surface-low px-4 py-3 text-[11px] leading-relaxed text-ink-soft">
                        Informasi rekening, QRIS, atau kanal pembayaran resmi hanya diberikan oleh pengurus DKM
                        secara langsung. Hindari bertransaksi melalui tautan yang tidak resmi.
                    </p>
                </div>

                {{-- ---------- Kurban ---------- --}}
                <div x-show="drawer === 'kurban'" x-cloak class="flex flex-col gap-4">
                    <p class="text-sm leading-relaxed text-ink-soft">
                        Pendaftaran shohibul qurban dicatat pada sistem, mulai dari data peserta, jenis hewan,
                        hingga penerbitan kupon digital untuk pengambilan daging kurban.
                    </p>

                    <div class="rounded-2xl border border-surface-high bg-white p-5">
                        <h3 class="text-xs font-bold uppercase tracking-[0.14em] text-primary">Alur kurban</h3>
                        <ol class="mt-3 flex flex-col gap-3">
                            @foreach([
                                    'Pendaftaran shohibul qurban beserta data hewan kurban.',
                                    'Verifikasi dan pencatatan oleh panitia kurban masjid.',
                                    'Penerbitan kupon digital bagi penerima daging kurban.',
                                    'Distribusi daging dicatat dan dipantau melalui sistem.',
                                ] as $index => $step)
                                <li class="flex items-start gap-3">
                                    <span
                                        class="w-6 h-6 shrink-0 rounded-full bg-gold-container text-gold text-[11px] font-bold flex items-center justify-center">{{ $index + 1 }}</span>
                                    <span class="text-sm leading-relaxed text-ink-soft pt-0.5">{{ $step }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    <p
                        class="rounded-xl border border-surface-high bg-surface-low px-4 py-3 text-[11px] leading-relaxed text-ink-soft">
                        Jadwal pendaftaran, harga hewan, dan ketentuan kurban ditetapkan panitia kurban DKM
                        serta diumumkan menjelang Idul Adha.
                    </p>
                </div>

                {{-- ---------- Transparansi kas ---------- --}}
                <div x-show="drawer === 'kas'" x-cloak class="flex flex-col gap-4">
                    <p class="text-sm leading-relaxed text-ink-soft">
                        Seluruh pemasukan dan pengeluaran kas masjid dicatat pada sistem beserta kategori,
                        tanggal, dan keterangannya. Perubahan data juga tercatat sehingga dapat ditelusuri pengurus.
                    </p>

                    <div class="flex flex-col gap-3">
                        @foreach([
                                ['icon' => 'receipt_long', 'title' => 'Pencatatan tertib', 'desc' => 'Kas masuk dan keluar dicatat beserta kategori serta keterangan transaksi.'],
                                ['icon' => 'history', 'title' => 'Riwayat dapat ditinjau', 'desc' => 'Jejak perubahan data tersimpan sehingga akuntabilitas terjaga.'],
                                ['icon' => 'account_balance', 'title' => 'Saldo per dompet', 'desc' => 'Saldo dihitung dari seluruh transaksi yang tercatat pada tiap dompet kas.'],
                            ] as $item)
                            <div class="flex items-start gap-4 rounded-xl border border-surface-high bg-white p-4">
                                <span
                                    class="w-10 h-10 shrink-0 rounded-lg bg-surface-container text-primary flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[20px]">{{ $item['icon'] }}</span>
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-primary">{{ $item['title'] }}</h3>
                                    <p class="mt-0.5 text-xs leading-relaxed text-ink-soft">{{ $item['desc'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <p
                        class="rounded-xl border border-surface-high bg-surface-low px-4 py-3 text-[11px] leading-relaxed text-ink-soft">
                        Laporan kas lengkap dikelola dan ditinjau oleh pengurus DKM. Jemaah dapat menanyakan
                        ringkasan laporan kas kepada pengurus secara langsung.
                    </p>
                </div>
            </div>
        </div>
    </div>

    @stack('scripts')
    {{-- ===================== AKSI CEPAT MOBILE (semua halaman publik) =====================
         Fitur tetap terjangkau walau tampilan beranda penuh section: 5 pintu utama. --}}
    <nav class="pg-quickbar lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-surface-mid"
        aria-label="Aksi cepat">
        <div class="grid grid-cols-5">
            <a href="{{ route('zakat.create') }}"
                class="flex flex-col items-center gap-0.5 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] text-[10px] font-bold text-ink-soft {{ request()->routeIs('zakat.*') ? 'is-active' : '' }}">
                <span class="material-symbols-outlined text-[20px]">volunteer_activism</span>
                <span>Zakat</span>
            </a>
            <a href="{{ $isKurbanActive ? route('kurban.public.create') : route('kurban.tracking') }}"
                class="flex flex-col items-center gap-0.5 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] text-[10px] font-bold text-ink-soft {{ request()->routeIs('kurban.*') ? 'is-active' : '' }}">
                <x-icon-sapi class="w-5 h-5" />
                <span>Kurban</span>
            </a>
            <a href="{{ route('public.kas.index') }}"
                class="flex flex-col items-center gap-0.5 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] text-[10px] font-bold text-ink-soft {{ request()->routeIs('public.kas.*') ? 'is-active' : '' }}">
                <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                <span>Kas</span>
            </a>
            <a href="{{ route('public.events.index') }}"
                class="flex flex-col items-center gap-0.5 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] text-[10px] font-bold text-ink-soft {{ request()->routeIs('public.events.*') ? 'is-active' : '' }}">
                <span class="material-symbols-outlined text-[20px]">event</span>
                <span>Agenda</span>
            </a>
            <a href="/app"
                class="flex flex-col items-center gap-0.5 pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] text-[10px] font-bold text-ink-soft {{ request()->is('app*') ? 'is-active' : '' }}">
                <span class="material-symbols-outlined text-[20px]">apps</span>
                <span>App</span>
            </a>
        </div>
    </nav>

    <x-m3.pwa-install-prompt />
</body>

</html>