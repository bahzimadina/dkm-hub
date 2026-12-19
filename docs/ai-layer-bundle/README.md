# Paket Lapisan AI (Bot WhatsApp DKM Hub) — Panduan Instalasi Ulang

Folder ini berisi SEMUA yang perlu dipindah/dipasang ulang supaya bot
WhatsApp pintar DKM Hub tetap jalan di instalasi Hermes BARU (milik tim/
perusahaan penerima). Baca `docs/HANDOVER.md` di root repo dulu untuk
gambaran besar kenapa lapisan ini terpisah dari website Laravel.

## Isi folder ini

```
skills/dkm-hub/SKILL.md + references/*.md   -- instruksi perilaku AI
whatsapp-bridge/dkm_login_intercept.js      -- intercept "minta link login"
whatsapp-bridge/dkm_killswitch_intercept.js -- paksa diam saat layanan off
whatsapp-bridge/dkm_kode_unik_guard.js      -- cegah kode unik bocor ke chat
BRIDGE-PATCH.md                              -- patch WAJIB ke bridge.js (lihat file itu)
```

## Langkah instalasi (urutan penting)

1. **Install Hermes** di server/mesin tim baru — ikuti
   https://hermes-agent.nousresearch.com/docs (perlu akun/API key provider
   LLM sendiri, ini BUKAN bagian dari lisensi/biaya project DKM Hub, ada
   biaya operasional terpisah yang jadi tanggungan tim baru).

2. **Salin skill**: copy `skills/dkm-hub/` folder ini ke
   `~/.hermes/skills/dkm-hub/` di instalasi Hermes baru (path persis sama,
   termasuk subfolder `references/`).

3. **Daftarkan server MCP** supaya Hermes bisa manggil data Laravel
   in-process. Project Laravel HARUS sudah jalan (lihat `docs/HANDOVER.md`
   bagian 2) sebelum langkah ini. Command pendaftaran (sesuaikan path &
   nama service container sesuai deployment baru, pola dasarnya):
   ```
   hermes mcp add dkm-hub --command bash --args -c \
     "cd <path-ke-repo-DKM-HUB> && exec docker compose exec -T <nama-service-php> php artisan mcp:start dkm-hub" \
     --connect-timeout 60
   ```
   Verifikasi: `hermes mcp test dkm-hub` harus sukses sebelum lanjut.

4. **Siapkan nomor WhatsApp khusus bot** (nomor terpisah dari nomor
   pribadi siapa pun, idealnya WhatsApp Business) dan pairing lewat Hermes
   (`hermes whatsapp pair` atau alur setara di versi Hermes yang dipakai —
   scan QR code sekali, sesi tersimpan lokal).

5. **Salin 3 script intercept** (`dkm_login_intercept.js`,
   `dkm_killswitch_intercept.js`, `dkm_kode_unik_guard.js`) dari folder
   `whatsapp-bridge/` ini ke folder
   `~/.hermes/hermes-agent/scripts/whatsapp-bridge/` di instalasi baru
   (sejajar dengan `bridge.js` bawaan Hermes).

6. **Terapkan `BRIDGE-PATCH.md`** — tambahkan 3 blok kode manual ke
   `bridge.js` instalasi baru (file itu TIDAK ikut dibundel di sini, baca
   alasannya di `BRIDGE-PATCH.md`).

7. **Set environment variable proses bridge** (bukan `.env` Laravel):
   | Variable | Isi |
   |---|---|
   | `DKM_HUB_BASE_URL` | URL produksi Laravel app (`https://domain-asli`) |
   | `DKM_WA_BRIDGE_SECRET` | Nilai dari tombol "Generate" di **Pengaturan Sistem → Keamanan & Token Akses** (super_admin Laravel) — bukan lagi dari `.env`/`.env.example`, lihat revisi 2026-10-19 di `docs/HANDOVER.md` bagian 2a |

8. **Restart proses bridge** supaya patch & env var baru terbaca.

9. **Uji end-to-end dari HP asli** (bukan simulasi API) — kirim "halo" dan
   "minta link login" ke nomor bot, pastikan dibalas benar sesuai peran
   pengirim (lihat `skills/dkm-hub/SKILL.md` bagian "Protokol WhatsApp"
   untuk perilaku yang diharapkan per peran).

## Hal yang WAJIB diganti, bukan disalin apa adanya

- `DKM_WA_BRIDGE_SECRET` / `WA_BRIDGE_SECRET` — generate baru untuk
  instalasi baru lewat **Pengaturan Sistem → Keamanan & Token Akses** di
  Laravel (super_admin), JANGAN pakai nilai lama (lihat alasan di
  `app/Http/Middleware/VerifyBridgeSecret.php` di repo Laravel).
- Nomor WhatsApp bot — kemungkinan besar ganti nomor kalau pindah
  penyedia/tim, perlu pairing ulang dari nol.

## Pemeliharaan jangka panjang

- Skill `dkm-hub` akan terus berkembang kalau ada bug/fitur baru ditemukan
  tim baru — itu NORMAL, skill ini memang didesain untuk terus
  diperbarui (lihat pola "BUG NYATA DITEMUKAN & DIPERBAIKI" di SKILL.md,
  semuanya ditulis dari insiden nyata).
- Setiap `hermes update`, cek ulang patch `bridge.js` masih utuh (lihat
  penjelasan di `BRIDGE-PATCH.md`).
