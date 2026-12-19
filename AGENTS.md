# AGENTS.md — Aturan untuk Pekerja AI di Repo DKM-HUB

> Berkas ini dibaca lebih dulu oleh setiap asisten AI (Antigravity, Claude, Codex, dsb.)
> yang menyentuh repo ini. Baca juga `DESIGN.md` sebelum mengubah tampilan apa pun.

## 1. Filter anti-slop WAJIB

Repo ini memakai **anti-slop mode `during`**: aturan dijalankan **sambil** membangun, lalu ditutup dengan *Delivery Gate*.

- Keahlian anti-slop di sistem Hermes: `antislop` (inti), `antislop-ui`, `antislop-copywriting`, `antislop-human`, `antislop-layoutmobile`, `antislop-code`.
- Salinan sumber lengkap: `~/kerja/anti-slop` (`antislop.md`, `GUIDE.md`, `skills/`).
- Setelan mode tersimpan: `~/.config/antislop/settings.json` → `{"mode":"during"}`.
- Pemeriksa: `~/.hermes/skills/anti-slop/scripts/check-repo.mjs` dan `contrast-check.py`.

**Aturan yang paling sering dilanggar (ingat ini):**
- `R-02` jangan pakai tanda pisah panjang (—) pada teks antarmuka.
- `R-03` tampilan ponsel harus sempurna: tanpa luber horizontal, target sentuh ≥ 44px.
- `R-17` dilarang menampilkan angka tanpa sumber nyata; lebih baik "Belum ada data".
- `R-18` dilarang membuat testimoni/nama/foto orang yang tidak ada.
- `R-23` dilarang mengarang aset (logo, foto, avatar, statistik) tanpa persetujuan.
- `R-25` kontras teks ≥ 4.5:1 (teks normal) / 3:1 (teks besar).
- `R-26` setiap elemen yang bisa ditekan harus menuju halaman/aksi nyata.
- `R-27` setiap halaman data punya keadaan: memuat, kosong, galat, terisi.
- `R-37` arah desain sudah ditetapkan di `DESIGN.md` — jangan mengarang gaya lain.
- `R-38` isi harus nyata; bagian tanpa data diberi penanda jujur.

## 2. Arah desain

Semua warna, huruf, bentuk, dan nada bahasa mengikuti **`DESIGN.md`** (palet hijau tua `#003626` · emas `#775A19` · emas muda `#FED488` · krem `#FCF9F2`; huruf Noto Serif, Plus Jakarta Sans, Amiri, Material Symbols).
Nilai warna **hanya** didefinisikan di `resources/css/app.css` blok `@theme`. Jangan menulis warna langsung di halaman.

## 3. Cara kerja yang diwajibkan

1. **Satu pekerja per berkas.** Jangan menyentuh berkas yang sedang dikerjakan pekerja lain.
2. **Batch kecil** — maksimal 6 berkas per tugas, satu commit per batch.
3. **Jangan mengubah** controller, rute, skema basis data, atau berkas uji kecuali tugas menyebutnya tegas.
4. **Jangan menambah pustaka baru** tanpa persetujuan (aset wajib lokal, tanpa CDN).
5. **Setelah selesai, laporkan bukti:** daftar berkas berubah + hasil uji (sintaks, uji terkait, kontras, luber).

## 4. Bahasa

- Teks untuk jemaah/marbot: bahasa sehari-hari, tanpa istilah sistem.
  Pakai: **surat pengambilan** (bukan kupon), **kas/rekening** (bukan dompet), **sedang diproses**, **sudah terverifikasi**.
- Balasan bot: salam ramah, doa pembuka untuk pengumuman resmi, kalimat pendek.

## 5. Privasi & data

- **Dilarang** menampilkan atau mengirim ke layanan AI luar: nama/nomor HP/alamat jemaah, data mustahik, catatan zakat/kurban, kode masuk (OTP), atau kunci sistem.
- Data pribadi hanya boleh tampil di chat pribadi pengurus yang berhak, tidak pernah di grup.
- Perubahan basis data (tambah kolom, ubah nilai) wajib lewat persetujuan pemilik produk dan disertai cara mundur yang teruji.

## 6. Pintu pemeriksaan (Delivery Gate)

Sebelum hasil dianggap selesai, semua harus lulus:
- [ ] sintaks bersih: **PHP** (`php -l` untuk berkas PHP) **dan Blade** — kompilasi tiap view lalu uji PHP hasilnya (`php storage/app/cek-blade.php <berkas>...`), karena Blade yang rusak baru ketahuan saat halaman dibuka
- [ ] direktif Blade seimbang (`@if/@endif`, `@foreach/@endforeach`) — pemeriksa: `~/kerja/skrip/cek-blade-seimbang.py`
- [ ] tidak ada garis miring ganda / kutip ter-escape berlebih pada ekspresi Blade (`{{ route(\'x\') }}` SALAH, `{{ route('x') }}` benar) — pemeriksa: `~/kerja/skrip/perbaiki-escape.py --cek`
- [ ] suite tes hijau (target ≥ 536 lulus, 0 gagal)
- [ ] tidak ada kelas gaya mati (detektor `~/qa/deteksi_kelas_mati.py` → 0 temuan)
- [ ] kontras AA lulus (`contrast-check.py`)
- [ ] halaman publik utama benar-benar terbuka (200), bukan hanya "compiled"
- [ ] tampilan dicek di 360 / 768 / 1280 px, tanpa luber
- [ ] tidak ada warna/font di luar `DESIGN.md`; tidak ada gradasi dekoratif; tidak ada tanda pisah panjang (—)
- [ ] tidak ada istilah teknis pada teks untuk jemaah & marbot
- [ ] keadaan memuat/kosong/galat tersedia pada halaman data

## 7. Pelajaran dari pekerjaan 30 Sep 2026

- Pekerja otomatis pernah meninggalkan **kutip ter-escape** (`route(\'kas.export.excel\')`) dan **direktif tak seimbang**, yang membuat halaman 500 walau `artisan view:cache` lolos. **Selalu jalankan pemeriksa sintaks Blade sebelum menyatakan selesai.**
- Pekerja otomatis pernah meninggalkan **berkas skrip coret-coretan di akar repo** (`patch_*.py`, `rewrite_*.py`). Hapus sebelum commit.
- Pastikan setiap nama token warna yang dipakai benar-benar terdaftar di `resources/css/app.css` (blok `@theme`); kalau tidak, kelas tidak menghasilkan CSS.
