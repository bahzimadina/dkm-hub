# DESIGN.md — Arah Desain DKM Hub

> **Sumber arah:** ditetapkan oleh pemilik produk (owner DKM Hub) pada 30 September 2026.
> Agen/pekerja hanya **menyalin dan menjalankan** arah ini; dilarang mengarang gaya, warna, atau font lain.
> Aturan yang mengikat: anti-slop mode **during** (lihat `AGENTS.md`).

---

## 1. Identitas

**Produk:** DKM Hub — sistem masjid Al-Hikmah. Dua pintu masuk: web (pengurus, marbot, jemaah) dan bot WhatsApp.
**Peran desain:** alat kerja & pelayanan, bukan halaman promosi. Tampilan harus membuat orang tua yang belum terbiasa ponsel tetap bisa menyelesaikan urusannya sendiri.
**Kesan yang dituju:** tenang, rapi, resmi, ramah. Seperti papan pengumuman masjid yang tertata, bukan aplikasi korporat yang ramai.

## 2. Kepribadian (3 kata)

**Tenang · Jelas · Amanah.**
- **Tenang** → tanpa warna menyala, tanpa gerakan berlebihan, tanpa hiasan yang tidak menjelaskan apa pun.
- **Jelas** → satu tindakan utama per layar, label teks bukan ikon saja, angka selalu punya keterangan.
- **Amanah** → angka yang tampil berasal dari data nyata, tidak ada yang dibesar-besarkan; halaman keuangan harus terasa dapat dipercaya.

## 3. Palet (kanonik — jangan diubah)

Palet ini berasal dari website lama Al-Hikmah dan sudah berbentuk token Material Design 3.

### Peran inti
| Token | Nilai | Dipakai untuk |
|---|---|---|
| `primary` | `#003626` | app bar, judul utama, tombol utama, kepala halaman |
| `on-primary` | `#FFFFFF` | teks/ikon di atas primary |
| `primary-container` | `#164E3B` | panel gelap, kepala kartu penting |
| `on-primary-container` | `#87BEA6` | teks kedua di atas primary-container |
| `primary-fixed` | `#B6EFD4` | lencana/penanda lembut |
| `secondary` | `#775A19` | aksen kedua, tautan penting, label |
| `on-secondary` | `#FFFFFF` | teks di atas secondary |
| `secondary-container` | `#FED488` | sorotan, penanda "sedang berjalan", lencana |
| `on-secondary-container` | `#785A1A` | teks di atas secondary-container |
| `secondary-fixed` | `#FFDEA5` | latar sorotan lembut |
| `tertiary` | `#1C3328` | variasi gelap untuk bagian khusus |
| `tertiary-container` | `#324A3E` | latar gelap alternatif |

### Permukaan & teks
| Token | Nilai | Dipakai untuk |
|---|---|---|
| `surface` | `#FCF9F2` | latar halaman |
| `surface-container-lowest` | `#FFFFFF` | kartu utama |
| `surface-container-low` | `#F6F3EC` | kartu kedua, blok isi |
| `surface-container` | `#F1EEE7` | blok informasi |
| `surface-container-highest` | `#E5E2DB` | pemisah, blok tidak aktif |
| `on-surface` | `#1C1C18` | teks utama |
| `on-surface-variant` | `#404944` | teks kedua/keterangan |
| `outline` | `#707974` | garis tegas, ikon pasif |
| `outline-variant` | `#C0C9C2` | garis tipis pemisah |

### Semantik
| Token | Nilai | Arti |
|---|---|---|
| `error` | `#BA1A1A` | gagal, data tidak sah |
| `error-container` | `#FFDAD6` | latar peringatan |
| `success` | `#1B6D4F` | berhasil, lunas, terverifikasi |
| `success-container` | `#D2F4E3` | latar keberhasilan |

**Aturan pakai warna:**
- Satu warna aksen dominan per layar. Kalau emas (`secondary-container`) dipakai untuk sorotan, jangan tambah warna aksen lain di layar yang sama.
- Status jangan hanya dibedakan warna: selalu tambah teks ("Menunggu verifikasi", "Lunas") atau ikon berlabel.
- Warna di luar daftar di atas = salah. Tidak ada warna karangan.

## 3a. Tema Warna Dinamis (opsional, FR-TEMA-01, 2026-10-15)

Palet kanonik di atas **tetap berlaku sebagai default/fallback** — section 3
TIDAK diubah oleh fitur ini. Yang baru: super_admin BOLEH mengaktifkan
override opsional di Pengaturan Sistem → "Tema Warna Dinamis", yang
menghasilkan palet M3 (Material You / Dynamic Color) dari gambar logo masjid
lewat algoritma resmi Google (`@material/material-color-utilities`).

**Cakupan saat ini (fase 1, bisa diperluas nanti):**
- Panel admin (`layouts.panel`) saja — portal publik/PWA jemaah TIDAK terpengaruh.
- 3 dari 4 dokumen PDF ikut: kupon mustahik, laporan kas, kuitansi zakat
  (token `primary`/`on-primary` saja yang diganti, lihat
  `DynamicThemeService::warnaUntukPdf()`). Flyer Jumat SENGAJA tidak ikut
  (desainnya navy+emas, bukan turunan primary hijau, beda skema total).

**Mekanisme (ringkas, detail penuh di `app/Services/DynamicThemeService.php`):**
1. Admin klik "Buat dari Logo" → skrip Node (`scripts/dynamic-color/generate-theme.mjs`)
   hitung warna dominan dari gambar + generate skema M3 lengkap (light+dark,
   25 token), dicek kontras AA otomatis → tersimpan sebagai DRAFT.
2. Admin lihat preview (6 swatch warna) → "Terapkan" (draft jadi palet aktif,
   CSS ditulis ke `public/css/tema-dinamis.css`) atau "Buang".
3. Saklar aktif/nonaktif TERPISAH dari "terapkan" — mati = `layouts.panel`
   tidak link CSS itu sama sekali, otomatis balik ke token statis section 3
   di atas, tanpa redeploy. ← **ini kill switch-nya.**

**Kalau palet kanonik di section 3 berubah di masa depan:** update HANYA
nilai fallback di `DynamicThemeService::warnaUntukPdf()` dan
`layouts/panel.blade.php`/`resources/css/app.css` (token statis asli) —
jangan sentuh `generate-theme.mjs` (itu murni algoritma generik, tidak tahu
apa-apa soal palet DKM Hub spesifik).

## 4. Tipografi (Google Fonts, di-hosting sendiri)

| Peran | Huruf | Ukuran dasar |
|---|---|---|
| Judul halaman | **Noto Serif** | 24–32px, tebal 600 |
| Subjudul & label | **Plus Jakarta Sans** | 16–18px, tebal 600 |
| Teks isi | **Plus Jakarta Sans** | 16px, tinggi baris 1.6 (jangan lebih kecil dari 15px) |
| Teks kedua | **Plus Jakarta Sans** | 14px, warna `on-surface-variant` |
| Teks Arab | **Amiri** | mengikuti konteks ayat/doa |
| Ikon | **Material Symbols Outlined** | ukuran 20/24/32px, ikon wajib berpasangan teks |

Seluruh huruf & ikon **disajikan dari server sendiri** (tanpa CDN) supaya tetap terbaca saat jaringan lemah.

## 5. Bentuk, Elevasi & Jarak

- **Sudut:** 6px (lencana kecil) · 8px (elemen kecil) · 12px (isian/input) · 16px (kartu utama) · 24px (panel besar) · penuh (tombol & lencana bulat — mengikuti tombol Material 3).
- **Tinggi app bar:** 4.25rem (68px).
- **Jarak:** kelipatan 4px; jarak dalam kartu 16px; jarak antar bagian 24px; tepi halaman 16px di ponsel, 24px di layar besar.
- **Elevasi:** tanpa bayangan keras. Pemisahan memakai warna permukaan (`surface-container-*`) dan garis `outline-variant`. Bayangan hanya untuk elemen yang benar-benar mengambang (menu, dialog).
- **Sasaran sentuh:** minimal 44×44px, tanpa pengecualian di halaman jemaah dan posko.

## 6. Gerak (Material 3 Motion)

Gerak dipakai hanya untuk **menjelaskan perubahan keadaan**, bukan hiasan. Seluruh gerakan mengikuti panduan Material 3:

| Keperluan | Pola | Durasi | Easing |
|---|---|---|---|
| Umpan balik kecil (ripple, tombol ditekan, lencana berubah) | langsung | 100–150ms | standard |
| Muncul/hilang (pesan singkat, dialog, panel samping) | container transform | 250–300ms | emphasized |
| Perpindahan antar bagian (tab, langkah) | shared axis / fade-through | 300–350ms | emphasized |
| Perubahan daftar besar (muat data, tabel isi) | fade + geser kecil | 200–250ms | standard |

- **Easing:** `standard` = `cubic-bezier(0.2, 0, 0, 1)` · `emphasized` = `cubic-bezier(0.05, 0.7, 0.1, 1)`.
- **Komponen resmi Material Web memakai animasi bawaannya** — jangan membuat animasi sendiri untuk tombol, isian, dialog, atau daftar. Kita hanya mengatur waktu & easing lewat token.
- **Hormati preferensi pengguna:** bila perangkat meminta gerak dikurangi (`prefers-reduced-motion: reduce`), semua durasi mendekati 0ms (sudah diatur di berkas gaya kanonik).
- **Dilarang:** animasi hiasan, gerakan yang berjalan terus-menerus, pantulan berlebihan (bounce), putaran tanpa alasan, teks yang bergerak sendiri.
- Gerak tidak boleh menggeser tata letak (tidak ada lompatan saat data muncul).

## 7. Nada Bahasa

- Kalimat pendek. Satu ide per baris untuk daftar.
- Sebut urusan dengan kata sehari-hari: **"surat pengambilan"** (bukan kupon), **"kas"**/**"rekening"** (bukan dompet), **"ambil jatah"**, **"sedang diproses"**, **"sudah terverifikasi"**.
- Dilarang: istilah sistem (token, endpoint, payload, sinkronisasi, validasi, cache), singkatan asing, dan kata pemanis pemasaran ("solusi terbaik", "revolusioner", "seamless").
- Angka selalu berpasangan keterangan: "Rp2.150.000 · saldo kas per 30 Sep 2026".
- Data kosong ditulis apa adanya: "Belum ada data". Angka contoh tidak boleh menggantikan data nyata.
- Tidak memakai tanda pisah panjang (—) pada teks antarmuka.

## 8. Boleh / Tidak boleh

**Boleh**
- Kartu putih (`#FFFFFF`) di atas latar krem, dengan garis tipis `outline-variant`.
- Tombol utama hijau tua dengan teks putih; tombol kedua bergaris (outline).
- Lencana emas kecil untuk status penting ("Lunas", "Hari ini").
- Ikon garis (Material Symbols) di samping label teks.
- Tabel yang berubah menjadi daftar kartu di ponsel.

**Tidak boleh**
- Gradasi latar penuh, bayangan menyala (glow), atau efek kaca/blur hiasan.
- Sudut berbeda-beda untuk elemen sejenis (kartu harus sama).
- Lebih dari satu tombol utama pada satu layar.
- Teks mengecil di bawah 15px agar "muat".
- Menampilkan angka, foto, atau testimoni yang tidak berasal dari data nyata.
- Menu/tombol yang mengarah ke halaman yang tidak ada.
- Tampilan yang luber (harus digeser ke samping) di layar ponsel.

## 9. Keadaan yang wajib ada (setiap halaman data)

Setiap halaman yang menampilkan data harus punya empat keadaan:
1. **Memuat** — penanda sederhana, tanpa lompatan tata letak.
2. **Kosong** — penjelasan + tindakan berikutnya ("Belum ada data kas bulan ini. Tambah pemasukan?").
3. **Galat** — bahasa manusia + tombol coba lagi; tanpa kode/istilah sistem.
4. **Terisi** — tampilan normal, angka & tanggal jelas asalnya.

## 10. Cara arah ini dijaga

- Semua nilai warna/huruf/bentuk diambil dari berkas gaya kanonik (`resources/css/app.css`) — bukan ditulis ulang di halaman.
- Setiap pekerjaan tampilan ditutup dengan pemeriksaan: kontras AA, tidak luber di 360/768/1280px, tidak ada warna di luar palet, tidak ada kelas gaya mati.
- Penyimpangan dari dokumen ini harus disetujui pemilik produk lebih dulu, lalu dokumen ini diperbarui.
