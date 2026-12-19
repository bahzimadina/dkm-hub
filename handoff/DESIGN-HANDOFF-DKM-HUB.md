# DESIGN HANDOFF — DKM-HUB Beranda Publik (`/beranda`)

> ⚠️ **ARSIP — SEBAGIAN BESAR SUDAH USANG (dicatat 2026-10-18).** Dokumen ini
> mendeskripsikan sebuah iterasi beranda publik (branch
> `feature/fadli-beranda-download-aplikasi`, Sep 2026) yang sejak itu ditulis
> ulang: halaman `/` sekarang `@extends('layouts.portal')` (bukan layout
> `public-home.blade.php` terpisah yang dijelaskan di §1/§9), memakai build
> Vite (`@vite(...)`) bukan Tailwind CDN, dan memakai palet kanonik hijau/emas
> dari `DESIGN.md` (`#003626`/`#775A19`/`#FED488`/`#FCF9F2`) — **bukan** palet
> navy/cobalt (`#0B2545` dkk) di §3 dokumen ini. Rute root `/` juga sekarang
> LANGSUNG ke `public.home` (`/beranda` adalah redirect 301 ke `/`), kebalikan
> dari yang tertulis di tabel header di bawah. Simpan dokumen ini sebagai
> riwayat keputusan (mis. alasan dedup menu, aturan satu-link-kanonik-per-fitur
> di §3 Aturan navigasi masih relevan sebagai *pola pikir*), tapi **jangan
> jadikan acuan teknis untuk kode/warna/struktur file yang berjalan sekarang.**
> Keputusan apakah dokumen ini diarsipkan/dihapus diserahkan ke manusia.

Dokumen serah-terima desain & implementasi untuk teman satu tim.

| | |
|---|---|
| **Tanggal** | 21 September 2026 (revisi: 22 September 2026) |
| **Branch kerja** | `feature/fadli-beranda-download-aplikasi` |
| **Repo / working dir** | `C:\System-Masjid\DKM-HUB` |
| **Halaman** | `GET /beranda` → `public.home` → `PublicHomeController@index` |
| **Route root** | `/` → 302 redirect ke `/beranda` |
| **Status git** | **Belum di-commit / belum di-push.** Semua perubahan masih uncommitted untuk direview. |
| **Screenshot** | folder `handoff/` (20 file PNG, lihat §2) |

> **Revisi 22 Sep 2026 (b):** animasi reveal diubah menjadi **dua arah** — elemen menghilang halus
> saat keluar viewport dan animasinya diputar ulang saat masuk lagi, dengan arah mengikuti arah
> scroll (`.from-bottom` / `.from-top`). Kelas `.revealed` **diganti** `.is-visible`. Rincian di §6.2.
>
> **Revisi 22 Sep 2026:** dropdown **Layanan** dipangkas dari 4 → **3 item**. Item "Transparansi Kas"
> dihapus dari dropdown Layanan karena section laporan keuangan sudah punya satu pintu masuk menu
> kanonik: dropdown **Tentang → "Laporan Keuangan"** (`#transparansi`). Section laporan keuangannya
> sendiri tetap utuh. Screenshot & dokumen ini sudah disesuaikan.

> **Batasan yang dipatuhi selama pengerjaan:** tidak ada commit/push/pull/reset, tidak menyentuh
> database, migration, halaman admin, autentikasi/login, maupun fitur Jadwal Shalat milik anggota lain.

---

## 1. Cara melihat hasilnya

Tidak perlu build apa pun. Halaman publik memakai **Tailwind CDN + Alpine.js + Material Symbols**
(bukan build Vite).

```bash
php artisan optimize:clear
php artisan serve        # lalu buka http://127.0.0.1:8000/beranda
```

Semua CSS/JS halaman beranda ada di **satu file**: `resources/views/layouts/public-home.blade.php`
(blok `<style>` + `<script>` inline). Tidak ada aset terkompilasi, tidak ada `npm run build`.

---

## 2. Daftar screenshot (`handoff/`)

### Desktop — viewport 1440 × 900

| File | Isi | Dimensi |
|---|---|---|
| `01-desktop-hero.png` | Hero + 4 chip layanan + navbar | 1440 × 900 |
| `02-desktop-navbar-dropdown-layanan.png` | **Navbar + dropdown "Layanan" terbuka (3 item)** | 1440 × 420 |
| `16-desktop-navbar-dropdown-tentang.png` | **Navbar + dropdown "Tentang" terbuka — memuat "Laporan Keuangan"** | 1440 × 460 |
| `03-desktop-section-layanan.png` | Section Layanan — 4 service card (kartu ke-3 = Laporan Keuangan) | 1440 × 588 |
| `04-desktop-section-jadwal-shalat.png` | Section Jadwal Shalat (placeholder) | 1440 × 903 |
| `05-desktop-section-laporan-keuangan.png` | **Section Laporan Keuangan & Transparansi Kas (`#transparansi`)** | 1440 × 1751 |
| `06-desktop-section-zakat-kurban.png` | Section **Zakat & Kurban** (anchor `#zakat-kurban`) | 1440 × 717 |
| `07-desktop-section-donasi.png` | Section **Donasi** (anchor `#donasi`) | 1440 × 626 |
| `08-desktop-fullpage.png` | Seluruh halaman, atas→bawah | 1440 × 8780 |
| `19-desktop-reveal-tengah-animasi.png` | **Reveal dua arah — ditangkap di tengah animasi** (judul masih `blur`, kartu ber-stagger) | 1440 × 900 |
| `20-desktop-reveal-selesai.png` | Kondisi setelah animasi reveal selesai | 1440 × 900 |

### Mobile — viewport 390 × 844 (render 2× → file 780 px lebar)

| File | Isi | Dimensi |
|---|---|---|
| `09-mobile-hero.png` | Hero + navbar mobile | 780 × 1688 |
| `10-mobile-drawer-layanan.png` | **Drawer mobile + accordion "Layanan" terbuka (3 item)** | 780 × 1688 |
| `17-mobile-drawer-tentang.png` | **Drawer mobile + accordion "Tentang" terbuka — memuat "Laporan Keuangan"** | 780 × 1688 |
| `11-mobile-section-layanan.png` | Section Layanan | 780 × 2766 |
| `12-mobile-section-jadwal-shalat.png` | Section Jadwal Shalat | 780 × 2080 |
| `18-mobile-section-laporan-keuangan.png` | **Section Laporan Keuangan & Transparansi Kas** | 780 × 6994 |
| `13-mobile-section-zakat-kurban.png` | Section Zakat & Kurban | 780 × 2384 |
| `15-mobile-section-donasi.png` | Section Donasi | 780 × 2234 |
| `14-mobile-fullpage.png` | Seluruh halaman mobile | 780 × 32348 |

> Semua screenshot diambil setelah halaman di-scroll sampai bawah (agar animasi reveal selesai),
> sehingga tidak ada elemen yang tertangkap dalam keadaan transparan.

---

## 3. Palet warna

Didefinisikan inline di `tailwind.config` (`layouts/public-home.blade.php`, baris 18–68).
**Hijau bukan warna utama beranda** — paletnya navy/royal/cobalt + putih + aksen emas.

### Brand (navy → royal blue)

| Token | Hex | Dipakai untuk |
|---|---|---|
| `brand` | `#0B2545` | Navbar aktif, judul serif, tombol utama, latar section hero |
| `brand-mid` | `#143C7C` | Hover tombol utama |
| `brand-deep` | `#081B33` | Footer, backdrop modal |
| `brand-soft` | `#BFD3F0` | Teks sekunder di atas navy |
| `brand-softer` | `#93B4F5` | Teks kecil di atas navy |

### Cobalt (biru modern / aksen interaktif)

| Token | Hex | Dipakai untuk |
|---|---|---|
| `cobalt` | `#1D4ED8` | Ikon di dropdown & kartu, garis aksen judul, border hover kartu, focus ring |
| `cobalt-mid` | `#2563EB` | Varian hover |
| `cobalt-soft` | `#93B4F5` | Teks bantuan |

### Emas (aksen, dipakai secukupnya)

| Token | Hex | Dipakai untuk |
|---|---|---|
| `gold` | `#8A6A1F` | Label "Buka", teks tombol emas, aksen judul hero |
| `gold-container` | `#FBE3A8` | Latar tombol/chip emas |
| `gold-soft` | `#FDF0CE` | Hover tombol emas |
| `gold-softdim` | `#E9C176` | Teks emas di atas navy (hero, footer) |

### Permukaan (putih–biru) & teks

| Token | Hex | Dipakai untuk |
|---|---|---|
| `surface-lowest` | `#FFFFFF` | Kartu, dropdown, panel |
| `surface` | `#F7F9FC` | Latar section ganjil |
| `surface-low` | `#F1F5FA` | Latar section genap + hover dropdown item |
| `surface-mid` | `#E8EEF7` | Hover/pill aktif navbar |
| `surface-high` | `#DCE5F1` | Border kartu, border navbar |
| `surface-higher` | `#CFDAEA` | Border navbar saat scroll |
| `ink` | `#101828` | Teks utama |
| `ink-soft` | `#475467` | Teks deskripsi |
| `line` | `#667085` | Ikon sekunder |
| `line-soft` | `#D0D5DD` | Garis pemisah |

**Tipografi:** heading `Noto Serif` (`font-serif`), body `Plus Jakarta Sans` (`font-sans`).
Breakpoint tambahan: `xs: 380px`.

**Pola latar (tanpa file gambar):** `pattern-lattice` (kisi titik geometris) dipakai di section
Layanan & Donasi; motif lengkung `pattern-arch` di kartu jadwal shalat; ornamen SVG masjid dengan
`data-parallax` di section Layanan. Semua dibuat dari CSS/SVG murni — **tidak ada foto jamaah atau
aset dari website referensi mana pun.**

---

## 4. Navbar

Latar selang-seling: setiap section memakai `bg-surface` / `bg-surface-low` bergantian agar batas
antar-section terbaca tanpa garis.

- **Posisi:** `position: fixed`, tinggi **4.25 rem (68 px)**, `z-index: 50`.
  Konten `<main>` diberi `pt-[4.25rem]` agar tidak tertutup.
- **Latar:** `rgba(255,255,255,.86)` + `backdrop-filter: blur(16px)`, border bawah
  `1px rgba(220,229,241,.85)`.
- **Saat scroll (`scrollY > 12`):** kelas `.scrolled` → latar `rgba(255,255,255,.96)` +
  `box-shadow: 0 4px 20px -4px rgba(11,37,69,.12)` (transisi `.3s ease`).
- **Isi kiri:** logo DKM-HUB + label "Portal Masjid & Layanan Umat".
- **Menu utama (desktop, `lg:flex`):** `Beranda · Tentang▾ · Layanan▾ · Donasi · Lokasi/Kontak`.
- **Area kanan:** **hanya tombol menu mobile** (`lg:hidden`).
  ⚠️ Tombol "Jadwal Shalat" dan "Donasi" di pojok kanan **sudah dihapus** — keduanya duplikat.
  Jangan dikembalikan.
- **Item nav (`.nav-link`):** pill `border-radius: 9999px`, padding `.375rem .875rem`,
  font-size `.875rem`, weight `500`, warna `#475467`.
  - hover → warna `#0B2545` + latar `#E8EEF7`
  - `.active` (mengikuti scroll-spy) → weight `600` + latar `#E8EEF7`
  - `:active` → `transform: scale(.97)`
- **Drawer mobile:** panel `absolute inset-x-0 top-full`, `max-height: calc(100vh - 4.25rem)`,
  `overflow-y: auto`, berisi accordion **Tentang** & **Layanan** + `Donasi` + `Lokasi & Kontak`.

### Aturan navigasi (kanonik — satu fitur = satu link MENU)

| Fitur | Anchor | Link menu kanonik | Tautan sekunder (bukan menu) |
|---|---|---|---|
| Jadwal Shalat | `#jadwal-shalat` | dropdown **Layanan** | chip hero |
| Kajian & Kegiatan | `#kegiatan` | dropdown **Layanan** | — |
| Laporan Keuangan | `#transparansi` | dropdown **Tentang** | kartu Layanan, chip hero, tombol section Tentang, CTA section Donasi, quick link section Kontak, footer "Informasi" |
| Zakat & Kurban | `#zakat-kurban` | dropdown **Layanan** | footer, kartu layanan, CTA section Donasi |
| Donasi | `#donasi` | menu utama **Donasi** | hero, footer, kartu transparansi |
| Lokasi/Kontak | `#kontak` | menu utama **Lokasi/Kontak** | footer |
| Tentang Masjid | `#tentang` | dropdown **Tentang** | — |
| Visi & Misi | `#visi-misi` | dropdown **Tentang** | — |

**Section laporan keuangan (`#transparansi`) hanya punya SATU pintu masuk menu**: dropdown
**Tentang → "Laporan Keuangan"**. Item "Transparansi Kas" **sudah dihapus** dari dropdown Layanan
(desktop + drawer mobile + state active) supaya tidak ada dua menu yang menampilkan section yang sama.
Section-nya sendiri tetap utuh dan masih ditaut dari kartu/chip/tombol/footer di atas — semuanya ke
`#transparansi`.

Tidak ada lagi: tombol "Jadwal Shalat"/"Donasi" di kanan navbar, item "Kegiatan" berdiri sendiri di
menu utama, atau item "Transparansi Kas" di dropdown Layanan.

---

## 5. Dropdown "Layanan"

**Isi (3 item, semua anchor ke section di beranda yang sama):**

| Ikon | Judul | Deskripsi | Target |
|---|---|---|---|
| `schedule` | Jadwal Shalat | Waktu ibadah berjamaah di masjid | `#jadwal-shalat` |
| `campaign` | Kajian & Kegiatan | Informasi kajian, agenda, dan kegiatan jamaah | `#kegiatan` |
| `volunteer_activism` | Zakat & Kurban | Zakat, infak, sedekah, dan kurban | `#zakat-kurban` |

Ada satu garis pemisah (`border-t`) sebelum item **Zakat & Kurban** karena item itu yang diberi
penanda emas (dot + ikon `is-gold`).

> **Riwayat:** item ke-4 `account_balance_wallet` "Transparansi Kas" (`#transparansi`) **dihapus**.
> Section laporan keuangan sekarang hanya bisa dibuka dari dropdown **Tentang → "Laporan Keuangan"**
> agar tidak ada dua menu dengan tujuan yang sama. `account_balance_wallet` juga tidak dipakai lagi
> untuk fitur ini — ikon kanoniknya `receipt_long`.

Item "Aplikasi"/"Download Aplikasi" **tidak ada** di dropdown (itu bagian anggota lain).

**State active dropdown Layanan:** `layanan || jadwal-shalat || kegiatan || zakat-kurban`
(`transparansi` sudah dikeluarkan — sekarang milik tombol **Tentang**).

**Perilaku buka/tutup**

- Desktop (perangkat ber-kursor): **hover membuka**, `mouseleave` menutup.
  Deteksi lewat `window.matchMedia('(hover: hover)')` → state `hoverCapable`.
- Mobile/sentuh: **klik/tap** membuka (`toggleDropdown`). Pada perangkat hover, klik hanya
  *mengonfirmasi* buka (tidak menutup) supaya tidak bertabrakan dengan hover.
- Tutup lewat: **klik di luar**, **tombol Escape**, atau **memilih item**.
- `aria-expanded` + `aria-haspopup="true"` + `role="menu"`/`role="menuitem"` sudah diisi.

**Spesifikasi visual (`.nav-dropdown-menu`)**

| Properti | Nilai |
|---|---|
| Posisi | `absolute`, `top: calc(100% + 8px)`, `left: 0` |
| Lebar minimum | `17.5rem` |
| Latar / border / radius | `#FFFFFF` / `1px solid #DCE5F1` / `1rem` |
| Shadow | `0 14px 34px -4px rgba(11,37,69,.16), 0 4px 14px -2px rgba(11,37,69,.08)` |
| Padding | `.5rem` |
| Kondisi tertutup | `opacity: 0`, `visibility: hidden`, `pointer-events: none`, `translateY(6px)` |
| Kondisi terbuka | `opacity: 1`, `visibility: visible`, `translateY(0)` |
| Transisi | `opacity .2s`, `transform .2s`, `visibility .2s` — `cubic-bezier(.16,1,.3,1)` |
| Chevron | `rotate(180deg)` saat terbuka (`.2s`) |
| Item (`.dropdown-item`) | radius `.75rem`, padding `.625rem .75rem`, hover latar `#F1F5FA` |

**Anti keluar layar di mobile:** dropdown desktop tidak dirender di mobile (`lg:flex`), dan di drawer
mobile item Layanan disajikan sebagai accordion indentasi di dalam panel yang `overflow-y: auto`.
Terukur @390 px: menu `left 16px` → `right 374px`, `scrollWidth == 390` (tidak ada overflow).

---

## 6. Animasi

### 6.1 Smooth scroll satu halaman — `go(id)`

Semua item nav memanggil `go('<anchor>')` (`@click.prevent`), jadi **tidak ada reload** dan tidak
pindah route.

| Aspek | Nilai |
|---|---|
| Offset navbar | `84px` (`navOffset`) |
| Durasi | `700ms` normal · `220ms` saat `prefers-reduced-motion` |
| Easing | `easeInOutCubic` |
| Driver | `requestAnimationFrame` (bukan `scrollIntoView`) |
| `scroll-behavior` CSS | dimatikan sementara (`'auto'`) selama animasi, dipulihkan setelah selesai |
| Hash URL | `history.replaceState` **setelah** animasi selesai → `/beranda#donasi` |
| Fallback tanpa JS | setiap `<a>` tetap punya `href="#anchor"` yang valid |

Section juga punya `main section[id] { scroll-margin-top: 5.5rem; }` untuk lompatan anchor native.

### 6.2 Reveal **DUA ARAH** saat scroll (fade-up + stagger)

Reveal berjalan dua arah: elemen muncul saat masuk viewport, **menghilang halus saat keluar**, dan
**animasinya diputar ulang** saat masuk lagi. Arahnya mengikuti arah scroll.

**Kelas:**

| Kelas | Arti |
|---|---|
| `.reveal` | dasar — `opacity 0 → 1`, `translateY(20px) → 0` |
| `.reveal-title` | varian judul section — shift `24px` + `blur(4px) → blur(0)` |
| `.reveal-scale` | varian kartu fitur — tambahan `scale(.97) → 1` |
| `.reveal-decor` | varian dekorasi — slide lebih pendek (`12px`) |
| `.from-bottom` | masuk dari bawah (`translate: 0 +20px`) — dipakai saat scroll turun |
| `.from-top` | masuk dari atas (`translate: 0 -20px`) — dipakai saat scroll naik |
| `.is-visible` | keadaan tampil; **dilepas lagi** saat elemen keluar viewport |
| `.reveal-no-anim` | dipakai JS satu tick saat menetapkan arah (transisi dimatikan) |

**Timing:** `650ms cubic-bezier(.16, 1, .3, 1)` untuk `opacity`, `translate`, `scale`, `filter`.
Stagger lewat `--reveal-delay` — kartu Layanan `0 / 90 / 180 / 270 ms` (langkah 90 ms).

**Dua `IntersectionObserver`:**

| Observer | `rootMargin` | `threshold` | Tugas |
|---|---|---|---|
| masuk | `0px 0px -8% 0px` | `[0, 0.12]` | tambah `.is-visible` + tetapkan arah |
| keluar | `0px` | `0` | lepas `.is-visible` |

`rootMargin` bawah `-8%` membuat animasi baru berjalan saat elemen benar-benar mendekat. Pemicunya
`isIntersecting`, **bukan** `intersectionRatio >= 0.12` — blok yang lebih tinggi dari viewport
(laporan keuangan 1751 px) tidak akan pernah mencapai rasio itu, jadi kontennya tidak akan muncul.

**Deteksi arah scroll** memakai satu listener `scroll` `passive` yang hanya menyimpan arah di sebuah
variabel; `pageYOffset` dibaca maksimal **sekali per frame** di dalam `requestAnimationFrame`. Tidak
ada pembacaan layout di listener → tidak ada forced reflow, tidak ada lag. Geometri
(`rect.top < root.top` / `rect.bottom > root.bottom`) dipakai lebih dulu karena paling akurat saat
elemen masih mencuat di tepi viewport; kalau elemen sudah utuh di dalam viewport (mis. scroll
melompat), arah scroll yang tersimpan jadi penentu.

**Dua catatan implementasi penting:**

1. Reveal memakai properti **`translate` + `scale` + `filter`, bukan `transform`**. Kalau memakai
   `transform`, aturan `.js .reveal.is-visible` (spesifisitas 3 kelas) menimpa utility hover Tailwind
   `hover:-translate-y-*` / `hover:scale-*` (2 kelas + pseudo) sehingga **hover lift kartu tidak
   pernah terlihat**. Daftar `transition` juga harus memuat `transform`, `box-shadow`, `border-color`
   dengan delay `0ms`, kalau tidak hover lift "loncat" tanpa animasi.
2. Saat menetapkan arah pada elemen yang baru masuk, JS memasang `.reveal-no-anim` (transisi
   dimatikan), memaksa reflow (`void el.offsetWidth`), baru melepasnya. Tanpa langkah ini elemen yang
   masuk ulang dari sisi berbeda berangkat dari nilai arah **lama** — kelas masih `from-bottom`
   (+20px) padahal seharusnya dari atas, sehingga transisinya tetap bergerak dari bawah dan arah baru
   tidak pernah terpakai.

**Fallback & keamanan:** kelas `.js` hanya ditambahkan bila `IntersectionObserver` tersedia, jadi
tanpa JS/CDN semua konten tetap tampil. Bila observer tidak pernah menyala, hanya elemen yang **sudah
di viewport** yang dipaksa tampil. Navbar, hero, dan dropdown **tidak** memakai `.reveal`, jadi tidak
ikut berkedip. Tidak ada elemen yang hilang permanen.

### 6.3 Animasi lain

| Animasi | Detail |
|---|---|
| Hero masuk | `dkmHeroFadeUp` `.75s`, delay bertingkat `--hero-delay` (180/260/340/420 ms) |
| Hover kartu | lift `hover:-translate-y-1`/`-1.5` + `shadow-sm → shadow-lg` + border → `cobalt/30`, `300ms` |
| Hover ikon | kartu Zakat & Kurban: ikon `rotate(-6deg)`, watermark `scale(1.1)` (`500ms`) |
| Parallax | `[data-parallax]` → `--parallax-y` dihitung dari posisi `<section>` induk, kekuatan `22` (section Layanan). Hanya `translate3d`, **tidak mengubah layout**; dinonaktifkan saat reduced-motion |
| Dekorasi mengambang | `dkmFloat 9s ease-in-out infinite` (`.decor-float`) |
| Navbar | `.3s ease` untuk background/shadow/border saat `scrolled` |
| Modal/drawer dalam halaman | panel `z-[70]`, slide dari kanan (`translate-x-full → 0`), backdrop `bg-brand-deep/60` + `blur`, tutup via ✕ / klik luar / Escape, fokus dikembalikan ke elemen pemicu |

### 6.4 `prefers-reduced-motion`

Blok `@media (prefers-reduced-motion: reduce)` mematikan: `scroll-behavior` (jadi instan),
`hero-anim`, `decor-float`, `parallax-layer`, `next-glow`, serta mereset reveal dua arah:

```css
.js .reveal,
.js .reveal.is-visible,
.js .reveal.from-top,
.js .reveal.from-bottom {
    opacity: 1 !important; translate: none !important; scale: none !important;
    filter: none !important; transform: none !important; transition: none !important;
}
```

JS juga berhenti lebih awal saat `matchMedia('(prefers-reduced-motion: reduce)')` cocok — semua
elemen langsung diberi `.is-visible`, tidak ada observer yang dipasang. Durasi `go()` turun ke `220ms`.

---

## 7. Mapping anchor final

`#beranda` `#jadwal-shalat` `#tentang` `#visi-misi` `#layanan` `#kegiatan` `#transparansi`
`#zakat-kurban` `#donasi` `#kontak`

Urutan section di `<main>` (latar selang-seling agar batas terbaca):

| # | Section | Latar | Catatan |
|---|---|---|---|
| 1 | `#beranda` | `bg-brand` (navy) | hero, min-height 88vh |
| 2 | `#jadwal-shalat` | `bg-surface` | **placeholder** — lihat §8 |
| 3 | `#tentang` | `bg-surface-low` | |
| 4 | `#visi-misi` | `bg-surface` | |
| 5 | `#layanan` | `bg-surface-low` | pola geometris + parallax, 4 service card: Jadwal Shalat · Kajian & Kegiatan · **Laporan Keuangan** · Zakat & Kurban |
| 6 | `#kegiatan` | `bg-surface` | |
| 7 | `#transparansi` | `bg-surface-low` | **Laporan Keuangan & Transparansi Kas** — laporan penuh dari modul Kas, lihat §7.1 |
| 8 | `#zakat-kurban` | `bg-surface` | **section tersendiri** |
| 9 | `#donasi` | `bg-surface-low` | **section tersendiri**, pola geometris |
| 10 | `#kontak` | `bg-surface` | |

### 7.1 Isi section `#transparansi` — Laporan Keuangan & Transparansi Kas

Section ini **read-only** membaca modul Kas (`kas_dompet`, `kas_transaksi`) lewat
`PublicMasjidService::financeReport()`. Tidak ada nominal, rekening, QRIS, atau tanggal yang dikarang —
kalau modul Kas belum ada, `available = false` dan section menampilkan placeholder (bukan error).

Urutan blok (10 bagian, 1751 px di desktop / 3497 px di mobile):

1. Judul "Laporan Keuangan & Transparansi Kas" + kicker "Akuntabilitas"
2. Badge **periode laporan** (mis. "12 Agustus 2026 – 08 September 2026")
3. **4 kartu ringkasan**: Saldo Kas Terkini (kartu unggulan, latar navy) · Total Pemasukan ·
   Total Pengeluaran · Arus Kas Bersih
4. **Rincian Saldo per Rekening & Kas** — satu baris per dompet (nama, tipe, jumlah transaksi,
   masuk/keluar, saldo). Nomor rekening ditampilkan **ter-mask** (`•••• 7890`).
5. **Status Pembaruan Data** — transaksi terakhir, jumlah transaksi, jumlah dompet, ditandai anomali
6. **Ringkasan Kategori Pemasukan** — bar + nominal + jumlah transaksi + persentase
7. **Ringkasan Kategori Pengeluaran** — sama
8. **Catatan transparansi & sumber data** — menyatakan angka diambil langsung dari buku kas
9. CTA **"Dukung Kami / Donasi"** → `#donasi` + tombol "Cara Pencatatan Kas" (drawer dalam halaman)

Detail implementasi yang mudah salah:

- **Pengelompokan kategori memakai kolom `kanal`**, bukan `kategori`. Kolom `kas_transaksi.kategori`
  ternyata ENUM yang menduplikasi `tipe` (tidak berguna untuk grouping) dan `akun_id` semuanya `NULL`.
  `financeReport()` mengembalikan `categories.grouped_by = 'kanal'`.
- **`share` dibulatkan 2 desimal, bukan 1.** Dengan 1 desimal, kategori bernilai 0,02% jadi `0.0` dan
  view menampilkannya sebagai "0,0%" (menyesatkan). Dengan 2 desimal view bisa menulis **"<0,1%"**.
- Bar share memakai `max(2, share)%` supaya kategori kecil tetap terlihat.
- Format angka: `$rupiah()` (Rp + pemisah ribuan titik) dan `$persen()` (koma desimal, `<0,1` untuk
  nilai di bawah 0,1%).

### ⚠️ `#donasi` dan `#zakat-kurban` WAJIB tetap dua `<section>` berbeda

Ini bug yang diperbaiki: sebelumnya `#zakat-kurban` hanya `<div>` **di dalam** `<section id="donasi">`,
sehingga klik "Donasi" dan klik "Zakat & Kurban" mendarat di tempat yang sama. Sekarang:

- `#zakat-kurban` → section berisi kartu **Zakat, Infak & Sedekah** + **Kurban**.
- `#donasi` → section berisi 3 kartu info donasi + CTA "Zakat & Kurban" / "Lihat Laporan Keuangan".

**Jangan pernah menyarangkan keduanya lagi.** `#zakat-kurban` selalu = Zakat & Kurban;
`#donasi` selalu = Donasi. Jangan tertukar.

Catatan: tombol di dalam kartu boleh membuka **drawer dalam halaman** (`openDrawer('zakat'|'kurban'|'kas'|'agenda')`)
— jemaah tetap di beranda — tetapi atribut `href`-nya harus anchor yang benar-benar ada
(`#zakat-kurban`, `#transparansi`) sebagai fallback tanpa JS, **bukan** `#zakat`/`#kurban`/`#kas`.

### Larangan navigasi publik beranda

Tidak ada satu pun link menuju `/ui/agenda`, `/ui/kurban`, `/ui/zakat`, `/ui/jadwal`, `/ui/mustahik`,
`/admin/*`, atau route internal lain. Sudah diverifikasi otomatis: **0 temuan**.
Route internal tetap ada dan berfungsi (mis. `/ui/agenda` → 200) — hanya tidak dipakai navigasi publik.

---

## 8. ⚠️ Fitur Jadwal Shalat — BELUM DISENTUH

> **Fitur Jadwal Shalat adalah milik anggota tim lain. Beranda hanya MENAMPILKAN, tidak memiliki
> data, tabel, controller, route, migration, atau setting untuk waktu shalat.**

**Status di branch ini:** fitur tersebut **belum ada** — tidak ada tabel, model, controller, route,
migration, maupun key `settings` untuk waktu shalat. Karena itu section `#jadwal-shalat` saat ini
menampilkan keterangan apa adanya ("Jadwal shalat belum diatur") — **tidak ada waktu yang dikarang**.

**Titik sambung yang sudah disiapkan (tidak perlu mengubah tampilan):**

```php
// app/Services/PublicMasjidService.php  — baris 207
protected function rawPrayerTimes(): array
{
    return [];   // <-- isi di sini setelah branch Jadwal Shalat di-merge
}
```

Format array yang diharapkan:

```php
[
    'subuh'   => 'HH:MM',
    'dzuhur'  => 'HH:MM',
    'ashar'   => 'HH:MM',
    'maghrib' => 'HH:MM',
    'isya'    => 'HH:MM',

    // opsional
    'iqamah_subuh' => 'HH:MM',   // pola: iqamah_<key>
    'imsak'        => 'HH:MM',
    'terbit'       => 'HH:MM',
]
```

Semua nilai dinormalisasi oleh `normalizeTime()`. Bila array kosong → beranda otomatis menampilkan
placeholder. **Cukup isi method itu; beranda tidak perlu diubah.**

**Yang harus dilakukan saat integrasi:**
1. Merge branch Jadwal Shalat dari teman.
2. Isi `rawPrayerTimes()` dengan data dari sumber mereka (bisa query tabel/setting mereka).
3. Cek hasil render section `#jadwal-shalat` di `/beranda` (desktop & mobile).
4. **Jangan** mengubah controller/route/admin page Jadwal Shalat dari sisi beranda.

---

## 9. Daftar file frontend yang berubah

### Halaman beranda (inti handoff ini)

| File | Status | Baris | Keterangan |
|---|---|---|---|
| `resources/views/layouts/public-home.blade.php` | **baru** | 1421 | Layout beranda: Tailwind config + palet, seluruh CSS, Alpine state, navbar, dropdown, drawer mobile, footer, modal dalam halaman, **script reveal dua arah** |
| `resources/views/public/home.blade.php` | **baru** | 1125 | Isi 10 section beranda (hero → kontak), termasuk section Laporan Keuangan |

### Frontend aplikasi jemaah (`/app`) — bagian dari paket yang sama

| File | Status | Baris |
|---|---|---|
| `resources/views/layouts/public-app.blade.php` | **baru** | 545 |
| `resources/views/public/app.blade.php` | **baru** | 436 |

### Aset publik

| File | Status |
|---|---|
| `public/manifest.json` | **baru** (manifest PWA) |
| `public/sw.js` | **baru** (service worker) |
| `public/icons/dkm-hub-logo.svg` | **baru** |
| `public/icons/icon-192.png` | **baru** |
| `public/icons/icon-512.png` | **baru** |
| `public/icons/icon-maskable-512.png` | **baru** |
| `public/icons/apple-touch-icon.png` | **baru** |

### Pendukung (bukan tampilan, tapi dibutuhkan agar halaman jalan)

| File | Status | Baris | Keterangan |
|---|---|---|---|
| `app/Http/Controllers/PublicHomeController.php` | baru | 29 | Menyiapkan data untuk `/beranda` (+ `finance` untuk section Laporan Keuangan) |
| `app/Http/Controllers/PublicAppController.php` | baru | 27 | Menyiapkan data untuk `/app` |
| `app/Services/PublicMasjidService.php` | baru | 642 | Sumber data publik + **titik sambung `rawPrayerTimes()`** (baris 207) + **`financeReport()`** untuk laporan keuangan |
| `routes/web.php` | **berubah** | +20/−2 | Menambah `GET /beranda` (`public.home`) & `GET /app` (`public.app`); `/` diubah dari `redirect('/ui/jumatan')` → `redirect('/beranda')` |

> ⚠️ `routes/web.php` juga memuat blok **`LOCAL DEV LOGIN (Testing Only)`** yang **bukan** bagian
> dari pekerjaan beranda. Blok itu tidak saya sentuh — koordinasikan dengan pemiliknya.

### Sengaja TIDAK diubah

- `resources/views/layouts/public.blade.php` (layout + palet teal lama) dan halaman publik lain:
  zakat, kurban, agenda, jadwal jumatan — dibiarkan apa adanya.
- `.env`, `vendor`, `node_modules`, `composer.lock`, `package-lock.json`, `db-dkm.sql`.
- Semua controller/model/migration/route admin, autentikasi, zakat, mustahik, kas, kurban.
- Fitur & data Jadwal Shalat (lihat §8).

---

## 10. Hasil validasi

Dijalankan di `C:\System-Masjid\DKM-HUB`:

| Perintah | Hasil |
|---|---|
| `php artisan optimize:clear` | ✅ compiled / events / routes / views — semua DONE |
| `php artisan route:list --path=beranda` | ✅ 1 route: `GET\|HEAD beranda → public.home › PublicHomeController@index` |
| `php artisan view:cache` | ✅ Blade templates cached successfully |
| `git diff --check` | ✅ bersih (exit 0, tidak ada whitespace error) |
| `git status --short` | ✅ tidak ada file tak terduga; perubahan beranda semuanya `??` (untracked) |

**Uji otomatis (Chromium asli, Playwright)** — **50/50** (reveal dua arah) · **42/42** (dedup menu &
Laporan Keuangan) · **33/33** (Laporan Keuangan) · **32/32** (animasi & scroll-spy) · **31/31**
(navigasi), **0 error konsol**, **0 overflow horizontal** @1440 px & @390 px:

- **Reveal dua arah terbukti:** scroll turun → `.from-bottom` + `translate` mulai `+20px`;
  scroll naik → `.from-top` + `translate` mulai bernilai **negatif**; elemen yang keluar viewport
  kehilangan `.is-visible` dan `opacity` kembali `0`; saat masuk lagi animasinya **berputar ulang**
  (sampel `opacity` antara terbukti ada).
- **Arah tidak ter-flip** setelah animasi selesai (callback `threshold` kedua tidak menghitung ulang).
- Judul section: `blur(4px) → blur(0)`, shift `24px → 0`, durasi `0.65s`; kartu fitur `scale(.97) → 1`;
  dekorasi shift `12px` tanpa rotasi; kartu laporan murni fade-up (tanpa scale).
- Stagger kartu `0 / 90 / 180 / 270 ms` (langkah 90 ms, sesuai rentang 80–100 ms).
- Section setinggi 1751 px: **12/12 elemen pernah muncul** saat ditelusuri, maksimum **8 tampil
  serentak** — tidak ada blok yang tertinggal tersembunyi.
- **Navbar, hero, dan dropdown tidak memakai `.reveal`** → tidak ikut menghilang/berkedip.
- Tanpa layout shift: tinggi dokumen `8780 → 8780`, posisi section tidak bergeser, overflow `0px`.
- Overhead animasi wajar: median frame `23.4 ms` (reveal aktif) vs `21.1 ms` (dimatikan) ≈ `1.1×`.
- Fallback JS dimatikan: `55` elemen, `0` tersembunyi. `prefers-reduced-motion`: `55/55` langsung
  tampil, `duration = 0s`, tetap terlihat setelah scroll bolak-balik.
- **Dropdown Layanan = tepat 3 item** (`#jadwal-shalat`, `#kegiatan`, `#zakat-kurban`) — desktop
  **dan** drawer mobile. Tidak ada label "Transparansi Kas" dan tidak ada tautan `#transparansi`
  di dalamnya.
- **Dropdown Tentang** memuat "Laporan Keuangan" → `#transparansi`. Klik dari desktop & drawer
  mobile mendarat di `sectionTop = 84px`, hash `#transparansi`, **tanpa reload**, tetap `/beranda`.
- **Scroll-spy di `#transparansi` menyorot tombol "Tentang", bukan "Layanan"** (menyala tepat 1 item).
- Menu Donasi → hanya `#donasi`; dropdown Layanan → Zakat & Kurban hanya ke `#zakat-kurban`.
- Section Laporan Keuangan utuh: judul benar, 4 kartu ringkasan, rincian saldo, status pembaruan,
  ringkasan kategori pemasukan & pengeluaran, catatan transparansi, CTA Donasi — **20 angka rupiah
  nyata** (bukan placeholder), tinggi 1751 px.
- Section `#layanan` tetap **4 kartu**; kartu ke-3 bernama **"Laporan Keuangan"**
  (subjudul "Pencatatan kas masjid secara terbuka") → `#transparansi`.
- Area kanan navbar: `0 anchor`, `1 button` (hanya tombol menu mobile).
- Setiap klik mendarat di `sectionTop = 84px` (tidak tertutup navbar), hash benar, tanpa reload:
  hero Donasi → `#donasi` · hero Jadwal Shalat → `#jadwal-shalat` · menu Donasi → `#donasi` ·
  item dropdown Layanan → anchor masing-masing · kartu layanan Zakat & Kurban → `#zakat-kurban`.
- `#donasi` dan `#zakat-kurban` terbukti elemen berbeda & tidak bersarang.
- Scroll-spy: `beranda`→Beranda · `jadwal-shalat`/`kegiatan`/`zakat-kurban`→Layanan ·
  **`transparansi`→Tentang** · `donasi`→Donasi · `kontak`→Lokasi/Kontak · `tentang`/`visi-misi`→Tentang.
- Dropdown: fade `0 → 0.997 → 1`, slide `translateY(6px) → 0`, tertutup via Escape / klik luar /
  pilih item, `left 16px → right 374px` @390 px, `scrollHeight` tidak berubah saat dibuka.
- Hover kartu terukur: `transform none → matrix(1,0,0,1,0,-6)`; ikon `rotate(-6deg)`; watermark `scale(1.1)`.
- Jaring pengaman tidak bocor: setelah 1,8 s tanpa scroll, **semua** elemen di bawah lipatan masih
  `opacity 0` (tidak dipaksa tampil), sementara hero sudah `opacity 1`.
- 0 ID duplikat · 0 anchor mati · 0 link `/ui/*` atau `/admin/*` · 0 "Download Aplikasi" ·
  8 tautan ke `#transparansi`, semuanya ke section yang sama.
- Regresi route lain tidak berubah: `/` 302 · `/beranda` 200 · `/app` 200 · `/admin/dashboard` 200 ·
  `/admin/pengaturan/sistem` 200 · `/ui/kas` 200 · `/ui/agenda` 200 · `/jadwal-jumatan` 200.

---

## 11. Yang perlu keputusan tim

1. **Item "Kegiatan" di menu utama dihapus** (duplikat "Kajian & Kegiatan" di dropdown Layanan),
   sesuai aturan "satu link kanonik per fitur". Kalau tim ingin tetap ada, kembalikan satu baris di
   menu utama + drawer mobile.
2. **Chip di hero** masih memakai judul yang sama dengan 4 kartu Layanan ("Jadwal Shalat", "Kajian &
   Kegiatan", "Laporan Keuangan", "Zakat & Kurban") sehingga terasa duplikatif. Belum diubah karena
   di luar scope permintaan.
3. **Footer masih punya satu duplikat lain yang belum disentuh:** kolom "Layanan Masjid" memuat
   "Kajian & Kegiatan" (`#kegiatan`) dan kolom "Navigasi" memuat "Kegiatan" (`#kegiatan`) — dua tautan
   ke section yang sama di footer. Bukan bagian dari permintaan dedup laporan keuangan, jadi dibiarkan.
   Bilang saja kalau mau dirapikan dengan aturan yang sama.
4. **Judul drawer `kas` diubah** dari "Transparansi Kas" → "Cara Pencatatan Kas" agar cocok dengan
   tombol pemicunya (`Cara Pencatatan Kas`) dan tidak menyisakan label "Transparansi Kas" di luar
   judul section. Drawer-nya sendiri tidak dihapus dan isinya tetap sama.
5. `#jadwal-shalat` masih placeholder — menunggu branch Jadwal Shalat (§8).
