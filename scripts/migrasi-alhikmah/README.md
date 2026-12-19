# Panduan Migrasi Data CMS Al-Hikmah (SAHABAT) ke DKM Hub

Modul ini digunakan untuk mengekspor seluruh data dari CMS Admin Masjid Al-Hikmah (`https://admin.alhikmah-pcv.org/`) dan mengimpornya ke database DKM Hub dengan aman dan idempoten (3-Phase Migration Pipeline).

---

## 1. Arsitektur CMS Al-Hikmah
- **Platform CMS:** Next.js (SAHABAT - Sistem Akuntansi Harapan Bangsa Terpadu)
- **Database Backend:** Google Cloud Firestore (Firebase Project ID: `studio-808328902-6aade`)
- **Autentikasi:** Firebase Authentication (Identity Toolkit REST API)
- **Koleksi Data yang Dikelola CMS:**
  1. `accounts` (43 akun COA / Bagan Akun Standar)
  2. `bankAccounts` (4 rekening / dompet kas)
  3. `incomes` (886 baris pemasukan kas)
  4. `expenditures` (571 baris pengeluaran kas)
  5. `zakat` (107 transaksi zakat & infak)
  6. `jemaah` (104 data jemaah / warga)
  7. `activities` (40 agenda kegiatan)
  8. `settings` (1 konfigurasi profil & parameter masjid)

> *Catatan:* CMS Al-Hikmah yang beralamat di `https://admin.alhikmah-pcv.org/` secara spesifik merupakan modul **SAHABAT** (Keuangan, Zakat, Jemaah, & Agenda Kegiatan). Data artikel/berita tidak disimpan di portal ini.

---

## 2. Struktur Modul Script (`scripts/migrasi-alhikmah/`)

```text
scripts/migrasi-alhikmah/
├── auth.mjs       # Login ke Firebase Auth via REST API & dapatkan ID token
├── firestore.mjs  # Parser tipe data Firestore & penarik koleksi berpaginasi
├── export.mjs     # CLI Runner ekspor data & generator manifest.json
└── README.md      # Dokumentasi teknis & panduan eksekusi
```

---

## 3. Alur Eksekusi Migrasi (3 Tahap)

### Tahap 1: Ekspor Data dari CMS Al-Hikmah
Tarik seluruh data secara online dan simpan ke `storage/app/migrasi-sahabat/*.json`:

```bash
# Jalankan via npm:
npm run migrasi:export-alhikmah

# Atau jalankan langsung:
node scripts/migrasi-alhikmah/export.mjs
```

Opsi CLI tambahan jika ingin menggunakan akun atau direktori lain:
```bash
node scripts/migrasi-alhikmah/export.mjs --email=ridwan@alhikmah-pcv.org --password=ridwan@alhikmah-pcv.org --out-dir=storage/app/migrasi-sahabat
```

**Catatan (2026-10-19):** script ini butuh `ALHIKMAH_FIREBASE_API_KEY` di
environment (dibaca `scripts/migrasi-alhikmah/auth.mjs`) — kunci Firebase
client-side CMS Al-Hikmah, BUKAN secret rahasia (sama kelasnya dengan kunci
publik di bundle JS web apa pun), tapi tetap disimpan di `.env` project
(bukan di-commit) supaya tidak perlu diketik ulang tiap jalan. Kalau belum
ada, ambil dari bundle JS publik CMS:
```bash
curl -s https://admin.alhikmah-pcv.org/login -o /tmp/login.html
grep -oE '"/_next/static/chunks/[a-zA-Z0-9_-]+\.js"' /tmp/login.html | tr -d '"' | while read f; do curl -s "https://admin.alhikmah-pcv.org$f" -o "/tmp/$(basename $f)"; done
grep -roE "AIzaSy[A-Za-z0-9_-]{25,}" /tmp/*.js | head -1
```
lalu simpan ke `.env` sebagai `ALHIKMAH_FIREBASE_API_KEY=<nilai>`.

---

### Tahap 2: Muat Data Mentah ke Tabel Staging (Fase 2)
Data JSON dimuat ke tabel `migrasi_sahabat_*` di database MySQL/MariaDB DKM Hub. Tahap ini **idempoten** dan **sama sekali tidak menyentuh tabel produksi**:

```bash
./vendor/bin/sail artisan dkm:stage-sahabat
```

---

### Tahap 3: Uji Coba (Dry-Run) & Impor ke Tabel Produksi (Fase 3)

#### A. Pratinjau Pemetaan (Dry-Run):
```bash
./vendor/bin/sail artisan dkm:import-sahabat --dry-run
```

Perintah ini akan menampilkan kalkulasi dan rekonsiliasi data:
- Akun COA & Dompet Kas
- Saldo dan pergerakan transaksi per rekening
- Total nominal zakat (Rp 18.256.000 untuk 340 jiwa)
- Daftar jemaah & nomor kontak
- Agenda kegiatan (`events`)

#### B. Eksekusi Impor Sungguhan:
```bash
./vendor/bin/sail artisan dkm:import-sahabat --force
```

Opsi jika hanya ingin mengimpor modul tertentu:
```bash
# Contoh: hanya mengimpor jemaah dan kegiatan
./vendor/bin/sail artisan dkm:import-sahabat --only=jemaah --only=kegiatan --force
```
