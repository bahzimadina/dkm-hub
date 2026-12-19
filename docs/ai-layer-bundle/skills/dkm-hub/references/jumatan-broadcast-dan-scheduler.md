# Scheduler/queue fix + broadcast target fix + prosedur Jumatan mingguan (2026-10-15)

## BUG KEEMPAT: Laravel scheduler + queue worker tidak pernah jalan di container Sail

Owner lapor reminder H-1 Jumatan ter-skip pas server sempat mati. Audit live
ketahuan akar masalahnya JAUH lebih dasar dari sekadar "catch-up pas restart":
image Sail bawaan container `laravel.test` HANYA menjalankan `php artisan
serve` (lihat `/etc/supervisor/conf.d/supervisord.conf` bawaan image) -- TIDAK
ADA proses apa pun yang memanggil scheduler (`Schedule::command(...)
->everyMinute()` di `routes/console.php`, termasuk `reminder:dispatch` dan
`whatsapp:proses-broadcast`) maupun queue worker (`KirimBroadcastWhatsapp`
dispatch ke queue bernama `whatsapp`, `QUEUE_CONNECTION=database` tapi nggak
ada yang listen). Artinya pengingat terjadwal TIDAK PERNAH terkirim otomatis
SAMA SEKALI dari awal, bukan cuma waktu server restart.

**Sudah diperbaiki** (`docker/supervisord.conf` baru + `compose.yaml` mount
override ke `/etc/supervisor/conf.d/supervisord.conf`, branch git terpisah
`fix/reminder-scheduler-queue`): dua proses tambahan jalan terus via
supervisor (`autorestart=true`) --
- `program:scheduler` -> `php artisan schedule:work` (evaluasi jadwal tiap
  menit; `reminder:dispatch` sendiri sudah query `waktu_kirim <= now()`
  jadi otomatis catch-up begitu proses ini mulai lagi setelah downtime,
  tanpa logika tambahan).
- `program:queue-worker` -> `php artisan queue:work --queue=whatsapp,default`
  (WAJIB sebut queue `whatsapp` eksplisit -- default `queue:work` tanpa
  parameter cuma dengar queue `default`, job broadcast/reminder dispatch ke
  queue `whatsapp` jadi tidak pernah diproses kalau lupa ini).

Setelah `docker compose up -d --force-recreate laravel.test` (perlu tiap kali
`docker/supervisord.conf` diubah, container TIDAK auto-reload config
supervisor), verifikasi: `docker compose exec -T laravel.test ps aux | grep
-E "schedule|queue:work"` harus nampak 2 proses itu HIDUP terus menerus.

## BUG KELIMA: `dkm_broadcast` parameter `target` tidak pernah dibaca backend

Tool `dkm_broadcast` (aksi preview/kirim) mendeskripsikan parameter `target`
(`grup`/`jemaah`/`semua`) tapi backend asli (`McpKurbanApiController::
broadcastPreview()`/`broadcastKirim()`) TIDAK PERNAH membaca `target` sama
sekali -- yang dibaca cuma `grup_jid` + `sertakan_grup`/`sertakan_anggota`.
Akibatnya setiap panggilan `dkm_broadcast` dengan `target='semua'` (tanpa
`grup_jid` eksplisit, yang memang tidak ada di `$butuh` tool-nya) SELALU jatuh
ke cabang "pilih grup dulu" (grup_jid kosong) -- aksi `kirim` tidak pernah
benar-benar bisa dieksekusi lewat tool ini sejak awal dibuat (kemungkinan
besar belum pernah ketahuan karena job H-1 Reminder yang pakai jalur ini
baru jalan kalau ada agenda publik besok, yang historisnya sering kosong).

**Sudah diperbaiki** (`app/Mcp/Tools/DkmBroadcast.php`, branch
`fix/broadcast-target-grup-jid`): method privat `bodyBroadcast()`
menerjemahkan `target`+`grup_jid` opsional jadi payload
`grup_jid`+`sertakan_grup`+`sertakan_anggota` yang benar sebelum diteruskan.
Kalau `grup_jid` tidak diisi eksplisit, otomatis dipakai grup reminder
PERTAMA yang terdaftar (`IntegrationConfigService::KEY_WA_GRUP_REMINDER`).
Diverifikasi live: `preview` dengan `target='semua'` sekarang benar
mengembalikan `grup_jid`+`konfirmasi_token` (grup "Jemaah eudeka", 11
anggota + grup), dan `kirim` berhasil mengantrekan 12/12 pesan.

**Kalau mau broadcast ke grup SELAIN grup reminder default**, isi parameter
`grup_jid` eksplisit di panggilan `dkm_broadcast` (sekarang sudah ada di
`$butuh`) -- jangan andalkan auto-resolve kalau owner sebut grup lain.

## Prosedur baku: kirim info Jumatan mingguan (teks + flyer PNG, ke grup DAN broadcast semua anggota)

Owner eksplisit minta: setiap kirim pengumuman Jumatan, SELAIN teks
pengumuman WAJIB juga kirim flyer sebagai GAMBAR PNG (bukan link/PDF), ke
DUA sasaran -- grup WA DAN broadcast perorangan ke tiap anggota grup itu
(bukan cuma grup). Langkah baku (dipakai juga oleh cronjob mingguan
"Info Jumatan mingguan ke grup", Jumat jam 7 pagi):

1. `dkm_flyer_jumat(unduh=true, kontak=..., platform='whatsapp')` -> ambil
   `berkas_lokal` (path PDF di dalam container, mis.
   `/var/www/html/storage/app/mcp-unduhan/flyer.pdf` -- path host-nya SAMA
   tapi prefix `/var/www/html` diganti root repo `DKM-HUB/`, karena
   `compose.yaml` bind-mount `.:/var/www/html`) + data petugas.
2. **Konversi PDF->PNG pakai `pymupdf`** (SUDAH terpasang di environment
   Python host, TIDAK perlu `pdftoppm`/ImageMagick/`apt install` yang
   memang tidak ada di host ini):
   ```python
   import fitz
   doc = fitz.open('<path_host_pdf>')
   pix = doc[0].get_pixmap(dpi=200)  # dpi=200 cukup tajam buat WA
   pix.save('<path_output.png>')
   ```
3. Susun teks pengumuman (salam + doa pembuka + daftar petugas dari langkah
   1 + penutup ramah) -- gaya sama seperti pola pesan WA lain di skill ini.
4. **Broadcast teks ke grup+semua anggota**: `dkm_broadcast(aksi='preview',
   pesan=<teks>, target='semua', kontak=..., platform='whatsapp')` ->
   TUNJUKKAN hasil preview (nama grup, jumlah anggota) ke pengirim dan
   tunggu konfirmasi eksplisit (kecuali ini cronjob otomatis yang sudah
   di-pre-approve ownernya sendiri -- lihat catatan cronjob di bawah) ->
   `dkm_broadcast(aksi='kirim', pesan=<TEKS PERSIS SAMA>, target='semua',
   token=<dari preview>, kontak=..., platform='whatsapp')`.
5. **Kirim PNG flyer (broadcast TIDAK support media, backend cuma kirim
   teks)** -- kirim manual via bridge langsung, BUKAN lewat tool `dkm_*`:
   - Ambil daftar anggota grup: `curl -s
     "http://127.0.0.1:3000/chat/<grup_jid>"` -> field `participants`
     (array JID `@lid`).
   - Kirim ke grup dulu: `curl -s -X POST http://127.0.0.1:3000/send-media
     -H "Content-Type: application/json" -d
     '{"chatId":"<grup_jid>","filePath":"<path_png>","mediaType":"image",
     "caption":"Flyer Shalat Jumat, <tanggal>"}'`.
   - Lalu loop ke SETIAP JID di `participants`, `sleep 9` di antara tiap
     kirim (jeda anti-ban SAMA seperti yang dipakai `dkm_broadcast`,
     lihat `jeda_detik` di responsnya) -- jangan kirim rapid-fire tanpa jeda
     ke banyak nomor sekaligus, risiko kena anti-spam WhatsApp/Baileys.
6. Verifikasi tiap `curl` balik `{"success":true,...}` sebelum lanjut ke
     JID berikutnya; kalau ada yang gagal, laporkan JID mana yang gagal
     (JANGAN diam-diam skip).

**Kenapa tidak lewat tabel `broadcast_log` buat media**: skema tabel itu
cuma punya kolom `pesan` (teks), tidak ada kolom path media -- menambah
dukungan media ke `broadcast_log`/`KirimBroadcastWhatsapp` butuh migrasi +
perubahan `WhatsAppBridgeService` (kerja backend beneran, belum dibangun).
Untuk SKALA KECIL (satu grup WA, puluhan anggota) kirim manual terjadwal
lewat cronjob seperti di atas sudah cukup aman & terverifikasi jalan; kalau
nanti owner minta ini untuk SEMUA jemaah terdaftar di database (bukan cuma
anggota satu grup WA, potensi ratusan nomor), JANGAN pakai pola loop manual
ini -- eskalasi ke pembangunan fitur broadcast-media beneran di backend
(kolom media + endpoint upload + rate-limit terpusat), risiko kena banned
WhatsApp jauh lebih tinggi di skala itu tanpa safeguard backend yang layak.
