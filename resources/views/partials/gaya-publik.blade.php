{{-- Gaya bersama halaman publik (dipindah dari layouts/public-home 2026-09-29).
     Satu sumber untuk semua shell publik: beranda, halaman fitur, galat. --}}
    <style>
        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background-color: #FCF9F2;
            color: #1C1C18;
            overflow-x: hidden;
            overflow-wrap: break-word;
            -webkit-tap-highlight-color: transparent;
        }

        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        [x-cloak] {
            display: none !important;
        }

        /* Offset agar judul section tidak tertutup app bar */
        main section[id] {
            scroll-margin-top: 5.5rem;
        }

        /* ---------- App bar ---------- */
        .app-bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            height: 4rem;
            z-index: 50;
            background: rgba(252, 249, 242, 0.92);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border-bottom: 1px solid rgba(192, 201, 194, 0.45);
            transition: background-color .25s ease, box-shadow .25s ease, border-color .25s ease;
        }

        .app-bar.scrolled {
            background: rgba(252, 249, 242, 0.98);
            box-shadow: 0 4px 20px -4px rgba(0, 54, 38, 0.08);
            border-bottom-color: rgba(192, 201, 194, 0.7);
        }

        /* ---------- Nav ---------- */
        .nav-link {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.45rem 0.875rem;
            border-radius: 9999px;
            font-size: 0.875rem;
            font-weight: 600;
            color: #404944;
            white-space: nowrap;
            transition: color .2s ease, background-color .2s ease, transform .2s ease;
        }

        .nav-link:hover {
            color: var(--color-primary, #003626);
            background-color: var(--color-surface-container, #F1EEE7);
        }

        .nav-link:active {
            transform: scale(0.97);
        }

        .nav-link.active {
            color: var(--color-primary, #003626);
            font-weight: 600;
            background-color: var(--color-surface-container, #F1EEE7);
        }

        /* ---------- Dropdown Tentang ---------- */
        .nav-dropdown-menu {
            position: absolute;
            top: calc(100% + 8px);
            left: 0;
            min-width: 17.5rem;
            background-color: #FFFFFF;
            border: 1px solid #E5E2DB;
            border-radius: 1rem;
            box-shadow: 0 14px 34px -4px rgba(11, 37, 69, 0.16), 0 4px 14px -2px rgba(11, 37, 69, 0.08);
            padding: 0.5rem;
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transform: translateY(6px);
            transition: opacity .2s cubic-bezier(.16, 1, .3, 1), transform .2s cubic-bezier(.16, 1, .3, 1), visibility .2s;
            z-index: 60;
        }

        .nav-dropdown.open .nav-dropdown-menu {
            opacity: 1;
            visibility: visible;
            pointer-events: auto;
            transform: translateY(0);
        }

        .nav-dropdown.open .dropdown-chevron {
            transform: rotate(180deg);
        }

        .dropdown-item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.625rem 0.75rem;
            border-radius: 0.75rem;
            transition: background-color .2s ease;
        }

        .dropdown-item:hover {
            background-color: #F6F3EC;
        }

        .dropdown-icon-box {
            width: 2.25rem;
            height: 2.25rem;
            border-radius: 0.625rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background-color: color-mix(in srgb, var(--color-primary, #003626) 8%, transparent);
            color: var(--color-primary, #003626);
            transition: background-color .2s ease, color .2s ease, transform .2s ease;
        }

        .dropdown-item:hover .dropdown-icon-box {
            background-color: var(--color-primary, #003626);
            color: var(--color-on-primary, #FFFFFF);
            transform: translateY(-1px);
        }

        .dropdown-icon-box.is-gold {
            background-color: var(--color-secondary-container, rgba(251, 227, 168, 0.7));
            color: var(--color-on-secondary-container, #775A19);
        }

        .dropdown-item:hover .dropdown-icon-box.is-gold {
            background-color: var(--color-secondary, #775A19);
            color: var(--color-on-secondary, #FFFFFF);
        }

        /* ---------- Section helpers ---------- */
        .section-kicker {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.35rem 0.875rem;
            border-radius: 9999px;
            background-color: color-mix(in srgb, var(--color-primary, #003626) 10%, transparent);
            color: var(--color-primary, #003626);
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            border: 1px solid color-mix(in srgb, var(--color-primary, #003626) 18%, transparent);
            margin-bottom: 0.75rem;
        }

        /* Varian untuk latar GELAP (hero beranda). Tanpa ini, teks kicker
           berwarna cobalt di atas navy nyaris tak terbaca (temuan uji kontras
           2026-09-29: rasio 0.088). */
        .section-kicker.on-dark {
            background-color: rgba(255, 255, 255, 0.12);
            color: var(--color-gold-softdim, #FFDEA5);
            border-color: rgba(255, 255, 255, 0.24);
        }

        .section-title-accent {
            display: none !important;
        }

        /* ---------- Gradien ----------
           Ditulis sebagai CSS biasa (bukan utilitas gradient Tailwind CDN) agar
           tidak gagal senyap: bila utilitasnya tidak tergenerate, background
           menjadi transparan dan teks putih kehilangan kontras. */
        .grad-hero {
            background-image: var(--grad-hero, linear-gradient(135deg, 
                color-mix(in srgb, var(--color-primary, #003626) 65%, black) 0%, 
                var(--color-primary, #003626) 48%, 
                color-mix(in srgb, var(--color-primary, #003626) 80%, black) 100%
            ));
        }

        .grad-card-head {
            background-image: var(--grad-card-head, linear-gradient(90deg, 
                var(--color-primary, #003626) 0%, 
                color-mix(in srgb, var(--color-primary, #003626) 75%, black) 62%, 
                var(--color-secondary, #775A19) 100%
            ));
        }

        /* Motif lengkung halus untuk kartu jadwal shalat */
        .pattern-arch {
            display: none !important;
        }

        /* Pola geometris islami untuk section yang masih menggunakannya */
        .pattern-lattice {
            display: none !important;
        }

        /* Parallax sangat ringan, hanya transform, tidak memengaruhi layout */
        .parallax-layer {
            transform: translate3d(0, var(--parallax-y, 0px), 0);
            will-change: transform;
        }

        /* ---------- Animasi ---------- */

        /* Hero: fade-up saat halaman dibuka */
        @keyframes dkmHeroFadeUp {
            from {
                opacity: 0;
                transform: translateY(26px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hero-anim {
            animation: dkmHeroFadeUp .75s cubic-bezier(.16, 1, .3, 1) both;
            animation-delay: var(--hero-delay, 0ms);
        }

        /* ---------- Reveal DUA ARAH saat scroll ------------------------------------
           Kelas yang dipakai:
             .reveal        → dasar (opacity 0 → 1 + translateY(20px) → 0)
             .reveal-title  → varian judul section (+ translateY(24px) + blur(4px))
             .reveal-scale  → varian kartu fitur (+ scale kecil)
             .reveal-decor  → varian dekorasi (slide lebih pendek)
             .from-bottom   → elemen masuk dari bawah (user scroll turun)
             .from-top      → elemen masuk dari atas  (user scroll naik)
             .is-visible    → keadaan terlihat; DILEPAS lagi saat elemen keluar
                              viewport, sehingga animasinya berputar ulang saat
                              elemen masuk viewport lagi.

           Tiga hal penting di sini:
           1. Reveal memakai properti `translate` + `scale` + `filter`, BUKAN
              `transform`. Kalau memakai `transform`, aturan `.js .reveal.is-visible`
              (spesifisitas 3 kelas) akan menimpa utility hover Tailwind
              `hover:-translate-y-*` / `hover:scale-*` (2 kelas + pseudo) sehingga
              hover lift pada kartu tidak pernah terlihat. Dengan properti
              terpisah, keduanya hidup bersama: reveal menggeser lewat `translate`,
              hover mengangkat lewat `transform`.
           2. Daftar `transition` sengaja memuat `transform`, `box-shadow`, dan
              `border-color` (delay 0ms) supaya hover lift + shadow transition tetap
              beranimasi halus walau aturan reveal menang atas utility Tailwind.
           3. `opacity`, `translate`, dan `scale` tidak mempengaruhi layout sama
              sekali → tidak ada layout shift dan tidak ada scroll patah.
              `filter: blur()` hanya dipakai pada judul section (8 elemen), bukan
              pada setiap kartu, supaya tetap murah untuk repaint. */
        .js .reveal {
            --reveal-shift-base: 20px;
            --reveal-ease: cubic-bezier(.22, 1, .36, 1);
            opacity: 0;
            translate: 0 var(--reveal-shift-base);
            transition:
                opacity var(--reveal-dur, 680ms) var(--reveal-ease),
                translate var(--reveal-dur, 680ms) var(--reveal-ease),
                scale var(--reveal-dur, 680ms) var(--reveal-ease),
                filter var(--reveal-dur, 680ms) var(--reveal-ease),
                transform .3s var(--reveal-ease),
                box-shadow .3s var(--reveal-ease),
                border-color .3s ease;
            transition-delay:
                var(--reveal-delay, 0ms), var(--reveal-delay, 0ms), var(--reveal-delay, 0ms),
                var(--reveal-delay, 0ms), 0ms, 0ms, 0ms;
            will-change: opacity, translate;
        }

        /* Varian. Ditulis SETELAH `.js .reveal` supaya `--reveal-shift-base`
           milik varian yang menang (spesifisitas sama, urutan sumber menentukan). */
        .js .reveal-scale {
            --reveal-shift-base: 20px;
            scale: .97;
        }

        .js .reveal-decor {
            --reveal-shift-base: 12px;
        }

        .js .reveal-title {
            --reveal-shift-base: 24px;
            filter: blur(4px);
        }

        .js .reveal-group {
            --reveal-shift-base: 16px;
            --reveal-dur: 760ms;
        }

        @keyframes dkmScrollReveal {
            from {
                opacity: 0;
                translate: 0 30px;
                scale: .97;
            }

            to {
                opacity: 1;
                translate: 0 0;
                scale: 1;
            }
        }

        /* Layanan muncul lebih terasa saat masuk viewport, tetap tanpa mengubah layout. */
        .js #layanan .reveal-title {
            --reveal-shift-base: 28px;
            --reveal-dur: 720ms;
        }

        .js #layanan .reveal-scale {
            --reveal-shift-base: 30px;
            --reveal-dur: 720ms;
            scale: .96;
        }

        /* Arah masuk, ditambahkan/diganti oleh JS sesuai arah scroll. */
        .js .reveal.from-bottom {
            translate: 0 var(--reveal-shift-base);
        }

        .js .reveal.from-top {
            translate: 0 calc(var(--reveal-shift-base) * -1);
        }

        /* Dipakai JS sesaat saat menetapkan arah pada elemen yang baru masuk:
           transisi dimatikan supaya `translate` langsung melompat ke sisi yang benar,
           tidak berangkat dari nilai arah lama. Hanya berlaku satu tick, saat elemen
           masih opacity 0, jadi tidak terlihat. */
        .js .reveal.reveal-no-anim {
            transition: none !important;
        }

        /* Keadaan terlihat: HARUS paling akhir agar menang atas `.from-*`.
           Kelas ini dilepas lagi saat elemen keluar viewport, sehingga animasi
           berputar ulang ketika elemen masuk viewport lagi. */
        .js .reveal.is-visible {
            opacity: 1;
            translate: 0 0;
            scale: 1;
            filter: blur(0);
            animation: dkmScrollReveal var(--reveal-dur, 720ms) var(--reveal-ease) both;
            animation-delay: var(--reveal-delay, 0ms);
        }

        /* ---------- Fokus keyboard yang jelas ---------- */
        a:focus-visible,
        button:focus-visible,
        [tabindex]:focus-visible {
            outline: 2px solid var(--color-primary, #775A19);
            outline-offset: 2px;
            border-radius: 0.75rem;
        }

        /* ---------- Hover ringan pada kotak ikon di dalam card ---------- */
        .icon-box {
            transition: transform .3s cubic-bezier(.16, 1, .3, 1), background-color .3s ease, color .3s ease;
        }

        .group:hover .icon-box {
            transform: translateY(-2px) scale(1.05);
        }

        /* ---------- Dekorasi latar bergerak sangat halus ---------- */
        @keyframes dkmFloat {

            0%,
            100% {
                transform: translate3d(0, 0, 0);
            }

            50% {
                transform: translate3d(0, -14px, 0);
            }
        }

        .decor-float {
            animation: dkmFloat 9s ease-in-out infinite;
        }

        /* ---------- Kartu jadwal shalat ---------- */
        /* Highlight lembut untuk waktu shalat berikutnya */
        @keyframes dkmNextGlow {

            0%,
            100% {
                box-shadow: 0 0 0 0 rgba(233, 193, 118, 0.45), 0 12px 30px -14px rgba(11, 37, 69, 0.45);
            }

            50% {
                box-shadow: 0 0 0 7px rgba(233, 193, 118, 0), 0 12px 30px -14px rgba(11, 37, 69, 0.45);
            }
        }

        .next-glow {
            animation: dkmNextGlow 3.4s ease-in-out infinite;
        }

        /* Angka waktu & countdown: lebar digit tetap agar tidak menggeser layout */
        .time-figure {
            font-variant-numeric: tabular-nums;
            font-feature-settings: 'tnum' 1;
        }

        /* Angka waktu muncul dengan fade + slide ringan saat kartu terlihat */
        @keyframes dkmTimeIn {
            from {
                opacity: 0;
                transform: translateY(8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .js .reveal.is-visible .time-in {
            animation: dkmTimeIn .6s cubic-bezier(.16, 1, .3, 1) both;
            animation-delay: var(--time-delay, 0ms);
        }

        /* Hormati preferensi pengguna yang menonaktifkan animasi */
        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }

            .hero-anim {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
            }

            /* Reveal dua arah dimatikan total: konten langsung tampil, tanpa blur,
               tanpa geser, tanpa skala, apa pun kelas arah yang dipasang JS. */
            .js .reveal,
            .js .reveal.is-visible,
            .js .reveal.from-top,
            .js .reveal.from-bottom {
                opacity: 1 !important;
                translate: none !important;
                scale: none !important;
                filter: none !important;
                transform: none !important;
                transition: none !important;
            }

            .decor-float {
                animation: none !important;
            }

            .parallax-layer {
                transform: none !important;
            }

            .next-glow {
                animation: none !important;
            }

            .js .reveal.is-visible .time-in {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
            }

            /* Drawer/modal tampil-hilang hampir seketika */
            [role="dialog"]>* {
                transition-duration: 0.01ms !important;
                animation-duration: 0.01ms !important;
            }

            .icon-box,
            .group:hover .icon-box {
                transform: none !important;
                transition: none !important;
            }

            * {
                scroll-behavior: auto !important;
            }
        }
        /* =====================================================================
           TOKEN HALAMAN FITUR, dipakai semua halaman publik agar tampilannya
           seragam dengan beranda (warna & bentuk sama, tidak ada tema kedua).
           ===================================================================== */
        .pg-head {
            background: #FFFFFF;
            border-bottom: 1px solid #F1EEE7;
        }

        .pg-wrap {
            max-width: 72rem;
            margin-inline: auto;
            padding: 1.75rem 1rem 3.5rem;
        }

        @media (min-width: 640px) {
            .pg-wrap { padding-inline: 1.5rem; }
        }

        @media (min-width: 1024px) {
            .pg-wrap { padding-inline: 2rem; }
        }

        .pg-crumb {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .35rem;
            font-size: .75rem;
            color: #404944;
        }

        .pg-crumb a { color: var(--color-primary, #775A19); font-weight: 600; text-decoration: none; }
        .pg-crumb a:hover { text-decoration: underline; color: color-mix(in srgb, var(--color-primary, #003626) 80%, black); }
        .pg-crumb .sep { color: var(--color-outline-variant, #87BEA6); }

        .pg-title {
            font-family: 'Noto Serif', Georgia, serif;
            font-weight: 700;
            color: var(--color-primary, #003626);
            font-size: clamp(1.35rem, 3.2vw, 1.75rem);
            line-height: 1.2;
        }

        .pg-sub { color: #404944; font-size: .9rem; margin-top: .35rem; }

        .pg-card {
            background: #FFFFFF;
            border: 1px solid #F1EEE7;
            border-radius: 1.25rem;
            box-shadow: 0 1px 2px rgba(11, 37, 69, .05);
        }

        .pg-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            padding: .7rem 1.15rem;
            border-radius: 9999px;
            font-weight: 700;
            font-size: .85rem;
            line-height: 1;
            text-decoration: none;
            cursor: pointer;
            transition: transform .15s ease, background-color .15s ease, box-shadow .15s ease;
        }

        .pg-btn:hover { transform: translateY(-1px); }
        .pg-btn:disabled { opacity: .6; cursor: not-allowed; transform: none; }

        .pg-btn-cobalt { background: var(--color-primary, #775A19); color: #fff; box-shadow: 0 8px 18px -8px color-mix(in srgb, var(--color-primary, #003626) 55%, transparent); }
        .pg-btn-cobalt:hover { background: color-mix(in srgb, var(--color-primary, #1B6D4F) 85%, black); }

        .pg-btn-gold { background: var(--color-secondary-container, #FED488); color: var(--color-on-secondary-container, #003626); }
        .pg-btn-gold:hover { background: var(--color-secondary-fixed, #FFDEA5); }

        .pg-btn-ghost { background: #FFFFFF; color: var(--color-primary, #003626); border: 1px solid var(--color-line-soft, #E5E2DB); }
        .pg-btn-ghost:hover { background: var(--color-surface-container, #F6F3EC); }

        /* Ruang bawah agar konten tidak tertutup aksi cepat mobile. */
        .pg-quickbar-space { height: 4.5rem; }

        @media (min-width: 1024px) {
            .pg-quickbar-space { height: 0; }
        }

        .pg-quickbar a.is-active { color: var(--color-primary, #775A19); }

        /* =====================================================================
           PENYELARASAN WARNA HALAMAN FITUR
           Halaman lama memakai palet sendiri (hijau/merah). Di dalam .pg-wrap
           warnanya diselaraskan dengan beranda: tombol aksi → cobalt/navy,
           lencana pemasukan/pengeluaran tetap mudah dibedakan (cobalt/emas).
           ===================================================================== */
        .pg-wrap .bg-green-600,
        .pg-wrap .bg-success,
        .pg-wrap .bg-emerald-700,
        .pg-wrap .bg-blue-600 {
            background-color: var(--color-primary, #775A19);
        }

        .pg-wrap .bg-red-600,
        .pg-wrap .bg-rose-600 {
            background-color: var(--color-error, #003626);
        }

        .pg-wrap .hover\:bg-green-700:hover,
        .pg-wrap .hover\:bg-emerald-700:hover {
            background-color: color-mix(in srgb, var(--color-primary, #1B6D4F) 85%, black);
        }

        .pg-wrap .hover\:bg-red-700:hover {
            background-color: color-mix(in srgb, var(--color-error, #164E3B) 85%, black);
        }

        /* Lencana tipe transaksi */
        .pg-wrap .bg-green-100.text-success {
            background-color: color-mix(in srgb, var(--color-primary, #003626) 10%, transparent);
            color: var(--color-primary, #775A19);
        }

        .pg-wrap .bg-error-container.text-error {
            background-color: var(--color-error-container, #FED488);
            color: var(--color-on-error-container, #775A19);
        }

        /* Judul di dalam konten memakai serif beranda.
           PENTING: jangan memaksa warna di sini, heading di atas latar gelap
           (mis. hero gradien) memakai text-white dan akan jadi tak terbaca. */
        .pg-wrap h1,
        .pg-wrap h2 {
            font-family: 'Noto Serif', Georgia, serif;
        }
    </style>
