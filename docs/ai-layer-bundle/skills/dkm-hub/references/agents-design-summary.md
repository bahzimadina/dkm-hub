# Ringkasan AGENTS.md + DESIGN.md (DKM-HUB)

> Ini ringkasan untuk orientasi cepat. Dokumen asli (`AGENTS.md`, `DESIGN.md`
> di root repo) adalah sumber kebenaran — baca ulang kalau ragu atau sudah lama.

## Identitas produk

DKM Hub — sistem masjid Al-Hikmah. Dua pintu masuk: web (pengurus/marbot/jemaah)
dan bot WhatsApp. Kepribadian desain: **Tenang · Jelas · Amanah**. Alat kerja &
pelayanan, bukan halaman promosi — harus bisa dipakai orang tua yang belum
terbiasa ponsel.

## Palet warna kanonik (jangan dikarang, hanya dari `resources/css/app.css` `@theme`)

| Token | Nilai | Dipakai untuk |
|---|---|---|
| primary | #003626 | app bar, judul, tombol utama |
| primary-container | #164E3B | panel gelap |
| secondary | #775A19 | aksen kedua, tautan penting |
| secondary-container | #FED488 | sorotan "sedang berjalan" |
| surface | #FCF9F2 | latar halaman |
| surface-container-lowest | #FFFFFF | kartu utama |
| on-surface | #1C1C18 | teks utama |
| error | #BA1A1A | gagal |
| success | #1B6D4F | berhasil/lunas/terverifikasi |

Satu warna aksen dominan per layar. Status selalu dengan teks, bukan cuma warna.

## Tipografi

Judul: Noto Serif. Subjudul/isi/label: Plus Jakarta Sans. Teks Arab: Amiri.
Ikon: Material Symbols Outlined (selalu berpasangan teks). Semua di-hosting
sendiri, tanpa CDN.

## Status nyata implementasi @material/web (hasil audit, jangan re-audit dari nol)

`@material/web` v2.5.0 TERPASANG resmi (`package.json`), tapi cakupannya
kecil — kalau owner/user tanya "sudah MD3 beneran belum", jawabannya:
**sebagian**, bukan ya/tidak mentah:
- `resources/js/m3.js` cuma impor 8 komponen: filled/outlined/text-button,
  outlined-text-field, dialog, icon, list, list-item. TIDAK ADA switch,
  checkbox, radio, select, chip, tabs, menu, slider, progress, fab, dll.
  `md-list`/`md-list-item` bahkan 0 dipakai di manapun (`<x-m3.daftar-item>`
  tidak ada yang invoke) — import mati.
- Dari 12 komponen Blade di `resources/views/components/m3/`, cuma 3
  (`dialog`, `isian`, `daftar-item`) render elemen `<md-*>` Web Component
  sungguhan. Sisanya (`tombol`, `sakelar`, `kartu`, `lencana`, keadaan-*,
  app-bar) cuma `<div>`/`<button>` Tailwind yang distyling mirip M3 —
  BUKAN Web Component, jangan asumsikan bisa diperlakukan sama
  (lihat SKILL.md poin 7c soal x-model di komponen Web Component asli).
- **Dynamic Color (ciri khas M3: generate tonal palette dari warna seed)
  TIDAK diimplementasikan sama sekali** — 0 pemakaian
  `material-color-utilities`/`Hct`/`themeFromSourceColor`. Semua warna hex
  statis, disalin manual dari DESIGN.md ke `resources/css/m3-mapping.css`
  (token `--md-sys-color-*`, dipakai HANYA oleh 3 komponen Web Component di
  atas) DAN `resources/css/app.css` (token `--color-*`, dipakai semua
  halaman Tailwind) — DUA sistem token paralel, harus disinkronkan manual
  tiap ganti warna (rawan drift, sudah pernah kejadian salah satu ketinggalan).
- **Type Scale M3 (`--md-sys-typescale-*`) TIDAK dipakai** (0 match) —
  tipografi murni variabel font Tailwind biasa (`--font-sans`/`--font-serif`).
- Komponen `<md-dialog>`/`<md-outlined-text-field>` asli justru jadi sumber
  bug utama (lihat SKILL.md poin 7c + `references/ui-audit-workflow.md`
  poin 8b) — gagal total tiap `npm run dev` aktif lewat tunnel HTTPS. Tren
  perbaikan di repo ini: KONVERSI ke Tailwind+Alpine.js (lihat halaman
  Mustahik sebagai contoh), bukan menambah lagi cakupan Web Component asli.

## Nada bahasa (berlaku juga untuk balasan WhatsApp)

- Kalimat pendek, satu ide per baris.
- Istilah sehari-hari: **surat pengambilan** (bukan kupon), **kas/rekening**
  (bukan dompet), **ambil jatah**, **sedang diproses**, **sudah terverifikasi**.
- Dilarang: istilah sistem (token, endpoint, payload, sinkronisasi, validasi,
  cache), kata pemanis pemasaran, **tanda pisah panjang (—)**.
- Angka selalu berpasangan keterangan: "Rp2.150.000 · saldo kas per 30 Sep 2026".
- Data kosong: "Belum ada data" apa adanya — jangan pernah isi dengan angka
  contoh/karangan.

## Keadaan wajib tiap halaman data

1. Memuat (tanpa lompatan layout)
2. Kosong (penjelasan + tindakan lanjutan)
3. Galat (bahasa manusia + tombol coba lagi, tanpa kode sistem)
4. Terisi (angka & tanggal jelas asalnya)

## AGENTS.md — aturan kerja developer

**Anti-slop mode `during`** — aturan dijalankan sambil membangun, bukan
belakangan. Aturan paling sering dilanggar:
- R-02 tanpa tanda pisah panjang (—) di teks antarmuka
- R-03 tampilan mobile sempurna, target sentuh ≥44px, tanpa luber horizontal
- R-17/R-18/R-23/R-38 dilarang angka/testimoni/aset/isi karangan — jujur kalau
  belum ada data
- R-25 kontras teks ≥4.5:1 (teks besar ≥3:1)
- R-26 setiap elemen tekan harus menuju aksi/halaman nyata
- R-27 4 keadaan wajib (lihat di atas)
- R-37 ikuti DESIGN.md, jangan karang gaya lain

**Cara kerja:**
1. Satu pekerja per berkas, jangan sentuh berkas yang sedang dikerjakan orang lain.
2. Batch kecil: maks 6 berkas/tugas, 1 commit/batch.
3. Jangan ubah controller/rute/skema DB/berkas uji kecuali diminta tegas.
4. Jangan tambah dependency baru tanpa persetujuan (aset lokal, tanpa CDN).
5. Laporkan bukti selesai: daftar berkas berubah + hasil uji.

**Privasi & data (AGENTS.md §5 — berlaku juga untuk kamu sebagai operator):**
- Dilarang kirim ke layanan AI luar: nama/HP/alamat jemaah, data mustahik,
  catatan zakat/kurban, OTP, kunci sistem.
- Data pribadi hanya tampil di chat pribadi pengurus berhak, tidak pernah di grup.
- Perubahan skema DB wajib persetujuan owner + cara mundur teruji.

## Delivery Gate (checklist sebelum bilang selesai, kerja developer)

- [ ] `php -l` bersih untuk tiap file PHP yang diubah
- [ ] Blade dikompilasi & diuji: `php storage/app/cek-blade.php <berkas>...`
- [ ] Direktif Blade seimbang (`@if/@endif`, `@foreach/@endforeach`)
- [ ] Tidak ada garis miring ganda / kutip ter-escape berlebih di ekspresi Blade
- [ ] Suite test hijau (target ≥536 lulus, 0 gagal) — `php artisan test`
- [ ] Kalau perubahan menyentuh `routes/*.php`: `php artisan route:cache` berhasil
      TANPA error, lalu `php artisan route:clear` lagi. Nama rute yang bentrok
      (dua `Route::` beda file pakai nama default yang sama, mis.
      `Route::resource('x', ...)` di dua tempat) LOLOS DIAM-DIAM di
      `php artisan test` dan di pemakaian normal (Laravel non-cache cuma pakai
      definisi yang didaftarkan terakhir untuk `route()`) — baru ketahuan kalau
      `route:cache` (langkah wajib produksi) benar-benar dicoba, dan itu GAGAL
      HARD di server produksi kalau tidak dicek sebelumnya. Lihat
      `references/production-deployment.md` untuk pola perbaikannya.
- [ ] Tidak ada kelas gaya mati
- [ ] Kontras AA lulus
- [ ] Halaman publik utama benar-benar terbuka (200), bukan cuma "compiled"
- [ ] Tampilan dicek di 360/768/1280px, tanpa luber
- [ ] Tidak ada warna/font di luar DESIGN.md, tanpa gradasi dekoratif, tanpa —
- [ ] Tidak ada istilah teknis di teks jemaah/marbot
- [ ] Keadaan memuat/kosong/galat ada di tiap halaman data

**Pelajaran insiden lalu:** worker otomatis pernah ninggalin kutip ter-escape
dan direktif Blade tak seimbang yang bikin halaman 500 walau `view:cache`
lolos — selalu jalankan pemeriksa sintaks Blade sebelum bilang selesai. Juga
pernah ninggalin skrip coret-coretan (`patch_*.py`, `rewrite_*.py`) di akar
repo — hapus sebelum commit.
