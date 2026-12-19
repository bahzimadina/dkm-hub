# Pitfall @material/web & tanggal Carbon (ditemukan saat crosscheck produksi 2026-10-16)

## 1. md-elevated-card/md-filled-card menimpa warna custom Tailwind
`<md-elevated-card>` (labs/card) shadow DOM punya elemen internal
`<div class="background">` yang dicat pakai token warna DEFAULT milik
komponen itu sendiri. Kalau sebuah `<x-m3.kartu>` dikasih class custom kayak
`bg-tertiary-container text-on-tertiary-container` di HOST element, warna itu
TIDAK KELIHATAN sama sekali -- ketiban/ketutup oleh div background internal
card. Hasilnya: teks (on-tertiary-container, warnanya benar lewat inheritance
CSS lintas shadow boundary) jadi pudar/kontras rusak karena nempel di
background DEFAULT komponen, bukan background yang dimaksud.

**Fix yang dipakai** (`resources/views/components/m3/kartu.blade.php`):
deteksi kalau `class` yang dioper caller mengandung
`bg-(primary|secondary|tertiary|success|error|warning)(-container)?` lewat
regex, kalau iya PAKSA pakai `<div>` custom biasa (bukan `<md-elevated-card>`),
karena cuma `<div>` polos yang benar-benar menampilkan Tailwind bg class apa
adanya. Pola sama berlaku utk komponen Web Component LAIN yang punya internal
background layer sendiri (card, button filled/tonal pakai CSS custom property
bukan class host, jadi relatif aman -- tapi CARD dan sejenisnya yang cuma
slot wrapper + div background internal RAWAN kena pola ini).

## 2. Tombol dgn ikon langsung di slot (bukan via prop `ikon`) jadi dempet
`<x-m3.tombol>` yang dikasih ikon lewat prop `ikon="..."` otomatis dapat gap
karena pakai `slot="icon"` (md-button punya CSS bawaan utk itu). TAPI kalau
call site taruh ikon manual di slot default (`<span class="material-symbols-outlined">...</span> Teks`),
custom element TIDAK ngasih gap otomatis -- hasilnya ikon+teks nempel. Fix:
bungkus slot default dgn `<span class="inline-flex items-center gap-2 ...">`.

## 3. @material/web yang terpasang (v2.5.0) -- apa yang ADA vs TIDAK ADA
- ADA (stabil): button (filled/filled-tonal/outlined/text/elevated), switch,
  checkbox, chips, dialog, fab, icon, list, menu, progress, radio, select,
  slider, tabs, textfield.
- ADA tapi di folder `labs/` (eksperimental, TAPI SUDAH di node_modules, 0
  dependency baru kalau mau pakai): card (elevated/filled/outlined), badge,
  navigationbar/drawer/tab, segmented-button.
- TIDAK ADA SAMA SEKALI (bahkan di labs): top-app-bar (cuma token SCSS, tanpa
  file .js komponen beneran).
- `md-badge` (labs) BUKAN pengganti "status pill/lencana" -- itu cuma utk
  dot/angka kecil overlay di atas ikon (notification count), API-nya cuma
  prop `value` (string pendek). Jangan dipaksakan jadi pengganti komponen
  status-label berisi teks panjang -- cek dulu internal.ts/d.ts sebelum
  asumsi API sebuah Web Component dari namanya doang.

## 4. md-dialog rapuh -- sudah ada preseden di repo
Lihat komentar di `resources/views/admin/kurban/mustahik.blade.php` (sekitar
baris 378): `<md-dialog>` cuma render sbg overlay proper kalau JS Material Web
berhasil load (production build). Kalau dev-server/JS gagal register, isinya
tampil INLINE di layout utama walau belum diklik. Utk modal/dialog BARU,
pakai Alpine.js murni (`fixed inset-0 + x-show + backdrop`) -- JANGAN
`<x-m3.dialog>`/`<md-dialog>` kecuali kasusnya memang oke kalau gagal-tampil
diam-diam.

## 5. Carbon::next(DAY) selalu skip hari ini walau hari ini = target
`Carbon::now()->next(Carbon::FRIDAY)` kalau hari ini KEBETULAN Jumat, akan
return Jumat MINGGU DEPAN, bukan hari ini -- gotcha klasik Carbon. Ditemukan
di 3 tempat (`AdminDashboardController`, sudah benar lebih dulu di
`MasjidApiController` & `FaqService`). Pola fix WAJIB:
```php
$now = Carbon::now();
$targetFriday = ($now->isFriday() ? $now->copy() : $now->next(Carbon::FRIDAY));
```
Selalu grep pola `->next(Carbon::` di seluruh repo kalau nemu 1 kasus kayak
ini -- biasanya di-copy-paste ke beberapa controller lain juga.

## 6. Lesson umum: migrasi komponen UI besar butuh audit regresi ulang
Setelah migrasi tombol/kartu/sakelar ke Web Component asli (commit c876ce5),
owner crosscheck manual nemu 7 bug baru yang lolos dari verifikasi awal
(screenshot + computed-style check tidak cukup, karena bug kartu di atas
cuma kelihatan kalau benar2 pasang `class="bg-X"` custom di kartu, bukan di
kartu generic yang dites). Setelah migrasi besar komponen UI: (a) grep SEMUA
pemakaian komponen itu dgn custom override class, bukan cuma sample beberapa
halaman; (b) untuk tiap pola custom-class yang ketemu, cek SATU-SATU apakah
Web Component itu attribute/CSS-driven (aman) atau shadow-DOM-internal-layer-driven
(rawan ketutup).