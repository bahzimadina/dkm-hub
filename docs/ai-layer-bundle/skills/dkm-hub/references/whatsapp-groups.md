# Grup WhatsApp: daftar grup, auto-aktif, dan cara dapat JID

## Keterbatasan nyata: daftar grup WhatsApp (jangan janjikan ke user)

Sudah ADA endpoint `GET /groups` di bridge (`scripts/whatsapp-bridge/bridge.js`,
ditambahkan khusus untuk ini) yang memanggil `sock.groupFetchAllParticipating()`
dari Baileys dan balikin semua grup yang bot ini jadi anggotanya. Cara pakai
(lewat `terminal`, bridge jalan di loopback port 3000, tanpa auth token):
```
curl -s http://127.0.0.1:3000/groups
```
Response: `{"groups": [{"id": "<jid>@g.us", "name": "...", "participantCount": N}], "count": N}`.
Kalau user tanya "kamu join grup mana aja", jalankan curl ini dulu (lewat
terminal tool), baru balas hasilnya — JANGAN ngarang, dan JANGAN bilang
"nggak bisa cek" lagi karena sekarang BISA. Kalau curl gagal (connection
refused dll), berarti bridge belum nyala/gateway lagi restart — bilang jujur
itu, bukan hasil fiktif.

## Grup WhatsApp: auto-aktif begitu di-invite (group_policy)

Config `platforms.whatsapp.extra.group_policy` menentukan apakah grup baru
otomatis bisa dipakai bot begitu di-invite/join, TANPA perlu daftar manual
satu-satu tiap grup:

- `open` — **rekomendasi default** kalau owner mau "begitu di-invite ke
  grup, otomatis bisa dipakai kirim/balas di situ". Semua grup yang bot jadi
  anggotanya langsung bisa diproses (tetap tunduk ke `require_mention: true`
  biar diam kalau nggak di-mention, supaya nggak spam ke obrolan biasa).
- `allowlist` + `group_allow_from: ["<jid>@g.us"]` — lebih ketat, cuma grup
  yang JID-nya eksplisit didaftarkan yang aktif. Dipakai kalau owner mau
  kontrol grup mana saja satu per satu (perlu JID grup dulu, lihat di bawah).
- `pairing` / `disabled` (default lama) — SEMUA grup selalu ditolak di level
  bridge sebelum pesan sampai ke mana pun, termasuk mention sekalipun. Ini
  akar masalah "bot nggak bales pas di-mention di grup" yang pernah terjadi
  — kalau user lapor itu lagi, cek dulu `hermes config get
  platforms.whatsapp.extra.group_policy` sebelum menyalahkan hal lain.

Ubah lewat CLI (JANGAN edit config.yaml manual):
```
hermes config set platforms.whatsapp.extra.group_policy open
hermes config set platforms.whatsapp.extra.require_mention true
```
Setelah set config apa pun di platform whatsapp, WAJIB `/restart` gateway
(dari chat, command `/restart`) sebelum perubahan berlaku — tidak otomatis
hot-reload seperti MCP server.

### Cara dapat JID grup (kalau mau mode allowlist)

Forward pesan dari grup TIDAK membawa metadata grup asal (sudah terbukti,
hanya teks polos yang nyampe). Cara yang beneran kerja:
1. Minta owner mention bot sekali di grup itu SAAT `group_policy: open`
   aktif (supaya event-nya beneran sampai ke sistem).
2. Atau owner cek manual dari WhatsApp (Group Info → Invite Link berisi kode,
   atau devtools pada WhatsApp Web) dan kirim JID-nya langsung ke chat
   (format `<angka>@g.us`).
3. JANGAN PERNAH menebak JID dari nama grup atau link invite — keduanya
   tidak bisa dikonversi matematis ke JID asli.
