# DKM Hub — Panduan Serah Terima & Kesiapan Produksi

Dokumen ini dibuat 2026-10-17 untuk persiapan pindah tangan sistem ke
perusahaan/tim baru. Baca ini DULU sebelum deploy produksi — sistem ini
punya DUA lapisan terpisah yang keduanya harus disiapkan, bukan cuma satu.

## 1. Dua lapisan sistem (penting, sering disalahpahami)

```
┌─────────────────────────────┐      ┌──────────────────────────────────┐
│  LAPISAN 1: Website Laravel │      │  LAPISAN 2: Asisten WhatsApp (AI) │
│  (repo ini, DKM-HUB)        │      │  (TIDAK ada di repo ini)          │
│                              │◄────►│                                    │
│  - Dashboard admin/marbot   │ HTTP │  - Proses Hermes (agen AI)         │
│  - Portal publik jemaah     │      │  - Bridge WhatsApp (Node/Baileys)  │
│  - PWA /app/*                │      │  - Skill "dkm-hub" (instruksi AI) │
│  - Database, kas, zakat,    │      │  - Script intercept (login,       │
│    kurban, dll              │      │    killswitch, kode-unik-guard)   │
└─────────────────────────────┘      └──────────────────────────────────┘
      Portable, deploy standar              Butuh instalasi Hermes TERPISAH
      Laravel (nginx/php-fpm/docker)         + konfigurasi khusus di bawah
```

**Kalau cuma deploy repo Laravel ini, WhatsApp jemaah TIDAK akan punya
"otak" AI** — endpoint API-nya tetap ada, tapi tidak ada yang memanggilnya
dengan pemahaman bahasa natural. Lapisan 2 wajib disiapkan terpisah kalau
mau bot WhatsApp pintar tetap jalan di tangan baru.

## 2. Lapisan 1 — Deploy Website Laravel

### 2a. Checklist wajib sebelum go-live

- [ ] `APP_ENV=production`
- [ ] `APP_DEBUG=false` — **KRITIS**. Selama `true`, error 500 apa pun
      menampilkan stack trace lengkap + isi `.env` (password DB, semua
      kunci rahasia) ke browser siapa pun yang mengaksesnya.
- [ ] `APP_URL=https://domain-asli` (bukan `localhost`/ngrok)
- [ ] `TRUSTED_PROXIES` diisi IP reverse proxy asli (bukan `*`) kalau ada
      nginx/Cloudflare/load balancer di depan aplikasi — lihat komentar di
      `bootstrap/app.php`. Nilai `*` mempercayai header `X-Forwarded-For`
      dari SIAPA PUN, termasuk penyerang (bisa spoof IP, bypass rate-limit).
- [ ] Generate `APP_KEY` baru: `php artisan key:generate` (JANGAN pakai
      nilai dev/staging).
- [ ] **KAS_ADMIN_KEY & WA_BRIDGE_SECRET TIDAK LAGI di-generate lewat `.env`**
      (revisi 2026-10-19) — keduanya sekarang dikelola dari halaman admin
      **Pengaturan Sistem → Keamanan & Token Akses** (tombol "Generate" per
      token, nilai plaintext cuma tampil SEKALI di modal, lalu disimpan ter-
      hash di tabel `security_tokens`; lihat `App\Services\SecurityTokenService`).
      Login sebagai super_admin di server produksi dan generate kedua token
      dari situ SEBELUM go-live. `.env` (`KAS_ADMIN_KEY`/`WA_BRIDGE_SECRET`)
      hanya dipakai sebagai FALLBACK kalau belum pernah di-generate dari UI —
      begitu sudah pernah generate sekali, nilai `.env` tidak terpakai lagi
      dan boleh dikosongkan.
- [ ] `WA_BRIDGE_SECRET` yang digenerate dari admin page WAJIB disalin PERSIS
      SAMA ke environment proses bridge WhatsApp sebagai `DKM_WA_BRIDGE_SECRET`
      (lihat bagian 3) — **catatan 2026-10-19: proses bridge ini belum pernah
      benar-benar dibangun/dideploy per hari ini (`scripts/whatsapp-bridge/`
      belum ada), jadi langkah ini baru relevan begitu bridge itu dibangun**.
- [ ] Image/container PRODUKSI, bukan Laravel Sail (`compose.yaml` di repo
      ini adalah untuk DEV — ada Xdebug, `MYSQL_ALLOW_EMPTY_PASSWORD=1`,
      bukan untuk internet publik). Pakai Dockerfile produksi standar
      (php-fpm + nginx) atau deploy tradisional (Forge/Ploi/dsb).
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `npm run build` (bukan `npm run dev` / `public/hot`)
- [ ] `php artisan config:cache && php artisan route:cache && php artisan view:cache`
- [ ] `php artisan migrate --force` (hati-hati, baca bagian bootstrap
      super_admin pertama di bawah kalau database fresh)
- [ ] `php artisan storage:link` (symlink foto petugas/bukti transfer)
- [ ] **Supervisor proses** (systemd/supervisord) untuk 2 proses long-lived
      yang WAJIB selalu jalan (lihat bagian 2b) — tanpa ini, reminder/
      broadcast WhatsApp otomatis TIDAK PERNAH terkirim walau kodenya benar.
- [ ] Backup database terjadwal (cron `mysqldump` ke storage terpisah, atau
      pakai managed DB dengan backup otomatis) — belum ada mekanisme ini
      sama sekali per hari ini.
- [ ] SSL/HTTPS asli (Let's Encrypt dkk) di domain produksi.
- [ ] Error tracking (Sentry/Flare/dll) — supaya tim tahu ada error tanpa
      nunggu laporan jemaah.

### 2b. Proses yang WAJIB jalan terus (bukan cuma `php artisan serve`)

| Proses | Command | Kenapa |
|---|---|---|
| Web server | nginx + php-fpm (atau `php artisan octane` kalau mau) | Serve HTTP |
| Scheduler | `php artisan schedule:work` | Jalanin `Schedule::command(...)` di `routes/console.php` (reminder hari besar, hitung ulang rekap infak Jumat, dll). **Tanpa ini, SEMUA jadwal otomatis diam-diam tidak pernah jalan, tanpa error apa pun yang kelihatan.** |
| Queue worker | `php artisan queue:work --queue=whatsapp,default --sleep=3 --tries=3` | Proses job terkirim (broadcast WhatsApp, dll). Cek `grep -rn "onQueue(" app/Jobs/` kalau nanti ada queue baru, `--queue` harus menyebut semua nama yang dipakai. |

Referensi konfigurasi supervisor yang sudah teruji di dev ada di
`docker/supervisord.conf` (pola `[program:scheduler]`/`[program:queue-worker]`)
— replikasikan pola yang sama di infra produksi (systemd unit terpisah per
proses juga boleh, prinsipnya sama: auto-restart kalau crash).

### 2c. Bootstrap super_admin pertama di database baru

Semua tool tulis fail-closed terhadap kontak yang belum terdaftar pengurus
(termasuk `dkm_pengguna aksi=tambah` — catch-22, butuh sudah jadi pengurus
untuk menambah pengurus). Di database fresh, seeder menaruh 1 baris
`role=super_admin` dengan nomor placeholder — ubah langsung lewat tinker:

```bash
php artisan tinker --execute="\$u = \App\Models\User::find(1); \$u->nama='<Nama>'; \$u->kontak='<628...>'; \$u->save();"
```

## 3. Lapisan 2 — Bot WhatsApp / lapisan AI

Ini bagian yang SERING TERLEWAT kalau project pindah tangan, karena tidak
ada di repo Laravel sama sekali.

### 3a. Yang dibutuhkan

1. **Instalasi Hermes** (agen AI, lihat https://hermes-agent.nousresearch.com/docs)
   berjalan sebagai proses persisten, terhubung ke WhatsApp lewat bridge
   Baileys.
2. **Skill `dkm-hub`** (`~/.hermes/skills/dkm-hub/SKILL.md` + folder
   `references/`) — berisi SELURUH instruksi perilaku bot: cara cek peran
   pengirim, bahasa yang dipakai ke jemaah, aturan privasi data, dll. Tanpa
   skill ini di-load, AI tidak tahu cara kerja sistem DKM Hub sama sekali.
3. **Server MCP `dkm-hub`** — didaftarkan di `app/Mcp/Servers/DkmHubServer.php`
   (bagian dari repo Laravel ini), dipanggil via
   `docker compose exec -T laravel.test php artisan mcp:start dkm-hub`
   (atau command setara non-Sail di produksi). Ini yang menjembatani AI ↔
   data Laravel secara in-process (lihat `app/Mcp/Support/DkmHub.php`).
4. **Script intercept bridge** (di luar repo Laravel, di instalasi Hermes):
   - `dkm_login_intercept.js` — tangani permintaan link login sebelum LLM
     lihat pesannya (anti-salah-kirim OTP).
   - `dkm_killswitch_intercept.js` — paksa bot diam total kalau toggle
     "Layanan Bot WhatsApp Aktif" dimatikan dari dashboard.
   - `dkm_kode_unik_guard.js` — cegah kode unik pembayaran bocor ke chat.
   Ketiganya WAJIB ikut dipindah/direplikasi ke instalasi Hermes tim baru,
   TIDAK otomatis ikut kalau cuma `git clone` repo Laravel.

**Paket lengkap siap pindah ada di `docs/ai-layer-bundle/`** — berisi
salinan skill `dkm-hub` lengkap, ketiga script intercept, dan
`BRIDGE-PATCH.md` (patch manual yang wajib diterapkan ke `bridge.js`
instalasi Hermes baru, karena file itu sendiri bagian inti Hermes dan
tidak aman dibundel apa adanya). `docs/ai-layer-bundle/README.md` berisi
langkah instalasi lengkap dari nol.

### 3b. Environment variable khusus bridge (bukan di `.env` Laravel)

| Variable | Nilai | Catatan |
|---|---|---|
| `DKM_HUB_BASE_URL` | URL dasar Laravel app (mis. `https://domain-asli`) | Dipakai semua script intercept untuk memanggil API |
| `DKM_WA_BRIDGE_SECRET` | SAMA PERSIS dengan `WA_BRIDGE_SECRET` di `.env` Laravel | Lihat bagian 2a — kalau beda, bridge akan ditolak 401 oleh endpoint bridge-only |

### 3c. Prinsip keamanan yang WAJIB dijaga tim baru

- `WA_BRIDGE_SECRET`/`DKM_WA_BRIDGE_SECRET` **tidak pernah** boleh diberikan
  ke proses AI/MCP/LLM — hanya dipegang proses bridge Node. Kalau bocor ke
  AI, proteksi anti-salah-kirim OTP (`request-login`) runtuh total.
- Jangan pernah menaruh skill/instruksi yang memberi AI akses baca
  `.env`/source code/kredensial lewat WhatsApp — ini sudah jadi aturan keras
  di skill `dkm-hub`, pertahankan kalau skill ini diadaptasi/ditulis ulang.
- Setiap perubahan ke script intercept WAJIB restart proses bridge Node
  (hot-reload tidak berlaku untuk file ini).

## 4. Status keamanan per 2026-10-17 (ringkasan audit)

- ✅ Jalur pencarian `?nama=` di `/v1/masjid/user-role` sudah dihapus
  (dulu bocor PII siapa pun tanpa autentikasi).
- ✅ `/v1/masjid/user-role?kontak=` sekarang wajib `X-Admin-Key` atau
  `X-Bridge-Secret` (dulu publik tanpa syarat — risiko rekon untuk
  phishing bertarget ke admin).
- ✅ Killswitch layanan WhatsApp ditegakkan di 3 lapis (route, tool,
  bridge) — tidak bisa diakali dengan pesan yang tidak memicu tool call.
- ✅ Guard anti-saldo-negatif di semua jalur tulis kas.
- ⚠️ `TRUSTED_PROXIES` masih default `*` di `.env` dev — **WAJIB diisi
  IP spesifik sebelum produksi** kalau ada reverse proxy di depan app.
- ⚠️ Belum ada mekanisme backup database otomatis.
- ⚠️ Belum ada error tracking/monitoring terpasang.
- ⚠️ `APP_DEBUG` masih `true` di `.env` dev — pastikan `false` di produksi.

## 5. Kontak teknis & referensi lanjutan

Detail arsitektur per-modul, gotcha migrasi data lama (CMS SAHABAT), dan
seluruh riwayat bug yang pernah ditemukan+diperbaiki ada di skill `dkm-hub`
(`~/.hermes/skills/dkm-hub/SKILL.md` dan folder `references/`) — dokumen itu
jauh lebih detail dari ringkasan ini dan sebaiknya ikut diserahkan/dipelajari
tim baru kalau mereka juga mengambil alih lapisan AI (bagian 3).
