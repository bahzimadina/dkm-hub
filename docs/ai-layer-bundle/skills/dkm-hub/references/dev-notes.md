# Catatan Teknis DKM Hub (environment & MCP)

## Lokasi & stack

- Repo: `~/Projects/System-Masjid/DKM-HUB`
- Laravel 12.69, PHP 8.5.4, MySQL (`db-dkm`), `spatie/laravel-permission`,
  `laravel/mcp` ^1.0
- Branch kerja: `main`. Cek `git status` sebelum mulai — sering ada perubahan
  milik owner yang belum di-commit, jangan commit atas nama sendiri tanpa izin.

## Server MCP

- Didefinisikan: `app/Mcp/Servers/DkmHubServer.php` (daftar 40 tool class di
  `app/Mcp/Tools/`), registrasi: `routes/ai.php` → `Mcp::local('dkm-hub', DkmHubServer::class)`.
- Project ini jalan di **Laravel Sail** (docker compose, service `laravel.test`
  + `mysql`). `.env` pakai `DB_HOST=mysql` (hostname Docker, tidak resolve di
  host WSL) → command stdio MCP HARUS exec ke dalam container, bukan `php
  artisan` host langsung:
  `docker compose exec -T laravel.test php artisan mcp:start dkm-hub`
  (`-T` wajib: tanpa itu docker alokasi TTY dan merusak framing JSON-RPC
  stdio). Debug manual jalankan command yang sama lewat `timeout 10 ... | head`
  untuk lihat handshake `initialize` tanpa nge-hang.
- Terdaftar di Hermes via:
  `hermes mcp add dkm-hub --command bash --args -c "cd ~/Projects/System-Masjid/DKM-HUB && exec docker compose exec -T laravel.test php artisan mcp:start dkm-hub" --connect-timeout 60`
  (tersimpan di `~/.hermes/config.yaml` key `mcp_servers.dkm-hub`). Tool
  `patch`/`write_file` ke `~/.hermes/config.yaml` langsung DITOLAK (file
  security-sensitive) — satu-satunya jalan ubah config server MCP ini adalah
  CLI `hermes mcp add` (re-add dengan command baru, akan nanya "Overwrite?
  [y/N]" — jawab via `yes | hermes mcp add ...` kalau non-interaktif).
- Re-add tidak otomatis reconnect sesi chat yang SEDANG berjalan (proses stdio
  lama masih dipegang sesi itu) — perlu `/reload-mcp` atau sesi baru sebelum
  tool `dkm_*` benar-benar pakai command baru. `hermes mcp test dkm-hub`
  memverifikasi config baru sudah jalan, tapi itu proses terpisah dari sesi
  chat aktif.
- Kalau tool tidak muncul di sesi: restart sesi Hermes atau `/reload-mcp`.
  Cek status: `hermes mcp list`, `hermes mcp test dkm-hub`.
- **Generalisasi penting: proses `mcp:start` adalah SATU proses PHP yang hidup
  lama (bukan per-request)** — ini bukan cuma soal cache peran (lihat bagian
  "Bug cache peran basi" di bawah) atau tool baru, tapi SELURUH kode PHP yang
  sudah dia muat sekali: controller, service, bahkan file `config/*.php`.
  Edit apa pun ke file PHP/config yang dipakai tool `dkm_*` TIDAK akan
  kelihatan efeknya sampai proses itu direstart. Setelah edit kode/config,
  verifikasi dengan `docker compose exec -T laravel.test php artisan tinker
  --execute="..."` dulu (proses tinker SELALU fresh) untuk pastikan fix-nya
  benar di level file, BARU minta user `/reload-mcp` dan verifikasi ULANG
  lewat tool MCP asli — kalau cuma tes lewat tinker lalu bilang "sudah fix"
  tanpa reload+verifikasi ulang MCP, klaimnya belum valid untuk jalur WhatsApp.
- **Cara reliable audit middleware SEMUA rute sekaligus** (`route:list -v`
  sering terpotong/tidak tampilkan middleware lengkap di environment ini):
  ```
  docker compose exec -T laravel.test php artisan tinker --execute="
  foreach (app('router')->getRoutes() as \$r) {
      if (str_starts_with(\$r->uri(), 'api/v1/masjid')) {
          echo \$r->methods()[0] . ' ' . \$r->uri() . ' => ' . implode(',', \$r->gatherMiddleware()) . PHP_EOL;
      }
  }
  "
  ```
  Pakai ini kalau diminta audit keamanan/RBAC endpoint — ganti prefix di
  `str_starts_with` sesuai area yang diperiksa. Satu kali jalan membongkar
  SEMUA gerbang (`kas.write.admin`/`kas.write.tunai`/`throttle`/tanpa gerbang)
  sekaligus, jauh lebih bisa diandalkan daripada membaca output `route:list`.
- **Bridge WhatsApp TIDAK bisa dipakai untuk simulasi pesan masuk sendiri**:
  POST ke `http://127.0.0.1:3000/send` dengan `chatId` milik sendiri (Home
  self-chat) TIDAK memicu alur inbound AI sama sekali — bridge sengaja
  mendeteksi & mengabaikan echo dari pengiriman `/send`-nya sendiri
  (`recentlySentIds`, anti-loop). Kalau perlu uji end-to-end respons bot yang
  BENAR-BENAR lewat alur WhatsApp asli (bukan panggil tool `dkm_*` langsung
  lewat `tool_call`), satu-satunya cara valid adalah user sendiri yang ketik
  dari HP ke chat Home — jangan coba `curl .../send` lalu klaim itu sudah
  "tes end-to-end", itu palsu (pesan tidak pernah benar-benar diproses).
- Semua tool memanggil rute API aplikasi SENDIRI secara in-process lewat
  `App\Mcp\Support\DkmHub::panggil()` (lihat file itu) — tidak lewat jaringan,
  tidak butuh tunnel/ngrok hidup. Gerbang role asli (`kas.write.admin`,
  `kas.write.tunai`) tetap berlaku karena request dijalankan lewat kernel HTTP
  Laravel yang sama dengan panel admin web.

## Kredensial

- `KAS_ADMIN_KEY` di `.env` project — dipakai otomatis oleh `DkmHub::kirim()`
  sebagai header `X-Admin-Key`. Kamu TIDAK perlu pegang nilainya, cukup
  pastikan kontak yang kamu kirim valid & terdaftar sesuai perannya.
- **Kalau SEMUA operasi tulis (termasuk `dkm_link_login`) menolak dengan
  `AKSES_DITOLAK(401): ... memerlukan kunci admin (X-Admin-Key)` walau
  `kontak` sudah benar** → `KAS_ADMIN_KEY` kosong di `.env`, bukan masalah
  nomor kontak. Perbaiki dengan generate key otomatis lewat Sail:
  `./vendor/bin/sail artisan dkm:setup --show-key` (aman dijalankan ulang,
  tidak merusak data — hanya isi `KAS_ADMIN_KEY` kalau masih kosong, migrasi
  `--force` baru rotate `APP_KEY`/`KAS_ADMIN_KEY`).
- `MASJID_BASE_URL` — alamat publik untuk tautan yang dikirim ke jemaah (PDF,
  kupon, kuitansi, flyer, link login).

## Rute REST paralel (kalau MCP mati, fallback manual via HTTP)

`routes/api_mcp/{01_pengaturan,02_kas,03_zakat,04_kurban}.php`, prefix
`/api/v1/masjid/admin/*`, gerbang `kas.write.admin` (header `X-Admin-Key` +
`X-Caller-Kontak`). Biasanya TIDAK perlu dipakai langsung — tool MCP sudah
membungkus ini. Hanya relevan untuk debug/dev.

## Nomor kontak — normalisasi

Format yang dipakai sistem: hanya digit, awalan `0` diganti `62`. Contoh:
`0xxxxxxxxxx` → `62xxxxxxxxxx`. Ini nomor kontak owner yang DIHARAPKAN
terdaftar sebagai super_admin — tapi jangan asumsikan sudah ada di DB.
Selalu cek dulu lewat `dkm_cek_peran` sebelum memanggil tool tulis apa pun;
`seeder` fresh-install mengisi user dummy dengan nomor placeholder
(`6281111111111` dkk), bukan otomatis nomor owner asli.

## Bootstrap super_admin pertama (database baru/fresh seed)

Semua tool tulis `dkm_*` (termasuk `dkm_pengguna aksi=tambah`) fail-closed:
mereka menolak kalau `kontak` pengirim belum terdaftar sebagai pengurus —
jadi tool ini TIDAK BISA dipakai untuk mendaftarkan super_admin pertama kali,
itu catch-22 (butuh sudah jadi pengurus untuk menambah pengurus). Kalau
`dkm_cek_peran` untuk nomor owner balas `terdaftar: false`, jangan coba
`dkm_pengguna aksi=tambah` berulang-ulang — langsung masuk lewat tinker di
container Sail dan ubah/insert baris user secara langsung:

```
docker compose exec -T laravel.test php artisan tinker --execute="print_r(\App\Models\User::select('id','nama','kontak','role','status')->get()->toArray());"
```

Fresh seed biasanya sudah punya 1 baris `role=super_admin` dengan nomor
placeholder (mis. `6281111111111`) — update baris itu jadi nama+kontak owner
asli (bukan insert baru, biar tidak ada 2 super_admin dummy menggantung):

```
docker compose exec -T laravel.test php artisan tinker --execute="\$u = \App\Models\User::find(1); \$u->nama='<Nama Owner>'; \$u->kontak='<628...>'; \$u->save();"
```

Verifikasi dengan `dkm_cek_peran` (harus balik `terdaftar: true`,
`is_super_admin: true`) — setelah itu tool `dkm_pengguna` dkk baru bisa
dipakai normal dari kontak tersebut.

## `unduh=true` gagal diam-diam untuk file yang di-render LIVE (bukan file statis)

`DkmHub::unduhKeLokal()` (dipanggil `BaseTool::pilih()` tiap kali tool punya
opsi `unduh=true`) punya dua jalur: (1) kalau URL-nya file statis yang sudah
disimpan di `public/exports/...` dkk, langsung `copy()` — selalu jalan; (2)
kalau bukan file statis (halaman yang di-render on-the-fly jadi PDF/dsb saat
diakses, mis. `$pdf->download()` tanpa disimpan dulu ke disk), fallback-nya
memanggil `DkmHub::kirim('GET', $jalur)` untuk ambil isinya lewat kernel
in-process. **`kirim()` SELALU menambahkan prefix `/api/` ke depan path** —
benar untuk endpoint JSON (`v1/masjid/...`, dipakai `panggil()`), tapi SALAH
kalau `$jalur` adalah rute web biasa (`/ui/...`, `/posko/...`, dll yang tidak
berawalan `/api/`): request jadi nyasar ke path yang tidak pernah terdaftar,
404 diam-diam (ketangkep try/catch di dalam `unduhKeLokal()`), lalu tool
cuma balas `catatan_unduh: berkas tidak bisa disiapkan di server` — AI yang
tidak tahu ini akhirnya menyerah dan kirim URL mentah sebagai teks ke chat
(persis gejala yang dilarang di SKILL.md bagian "kirim sebagai FILE/GAMBAR,
bukan link").

**Fix:** `kirim()` punya parameter tambahan `bool $apiPrefix = true` (default
tetap true, tidak mengubah pemanggil lama). `unduhKeLokal()` pada jalur
fallback-nya (bukan file statis) WAJIB panggil `kirim('GET', $jalur, [], [],
null, [], false)` — `apiPrefix=false` supaya `$jalur` dipakai apa adanya.

**Kalau nanti nambah tool `unduh=true` baru dan hasilnya selalu gagal unduh**
(`catatan_unduh` muncul terus, padahal endpoint sumbernya kebukti valid lewat
browser/curl langsung): cek dulu apakah backend-nya MENYIMPAN file ke disk
(`public/exports/...`) SEBELUM balas URL — kalau ya, `unduhKeLokal()` otomatis
beres lewat jalur statis. Kalau backend-nya render-on-request tanpa simpan
(pola `$pdf->download(...)` langsung), pastikan URL yang dikembalikan adalah
rute WEB (bukan `/api/...`) dan fallback di atas sudah pakai `apiPrefix=false`
— jangan buat ulang mekanisme unduh dari nol, titik pusatnya sudah ada.
Verifikasi cepat: `App\Mcp\Support\DkmHub::unduhKeLokal($url)` lewat tinker,
harus balik `berkas_lokal` (path lokal) bukan `catatan_unduh`.

## Kartu "Total Terkumpul" vs tabel "Riwayat Rekap Infak" beda angka (halaman Jumatan)

Kalau owner lapor "kartu di atas Rp X tapi baris tabel riwayat di bawahnya
Rp 0 untuk tanggal yang sama" di halaman `admin/jumatan/index.blade.php`:
bukan data hilang, itu dua sumber angka yang beda cakupan.

- Kartu ringkasan (`$totalTunaiTerakhir` dkk, diisi `InfakJumatService::
  rekapTerakhir()`/`rekapTanggal()`) menjumlahkan TIGA kolom: `jumlah_tunai`
  (manual, diisi lewat form "Simpan Rekap") + `jumlah_transfer` (manual) +
  `kas_tunai_otomatis` (dihitung otomatis dari catatan kas tunai petugas yang
  ditandai `penanda='infak_jumat'`, lihat `InfakJumatService::hitungUlang()`).
- Tabel riwayat (view baris ~200-210) HANYA menjumlahkan `jumlah_tunai +
  jumlah_transfer` — baris `kas_tunai_otomatis` tidak pernah dibaca di sana.
  Kalau infak suatu Jumat seluruhnya masuk lewat kas tunai biasa (petugas
  catat manual dengan penanda, bukan lewat form "Simpan Rekap"), kolom manual
  tetap 0 dan tabel kelihatan kosong walau kartu di atas sudah benar.
- Fix yang benar: tambahkan `kas_tunai_otomatis` ke rumus total & kolom
  TUNAI di blade tabel riwayat (`index.blade.php` baris ~204/207), supaya
  konsisten dengan kartu. Jangan diagnosis sebagai data korup/transaksi
  hilang sebelum cek kedua sumber ini.
- Terkait: baris riwayat yang nilainya 0 di SEMUA kolom (manual+otomatis)
  otomatis DIHAPUS oleh `hitungUlang()` (lihat kode, baris "Baris rekap kosong
  ... tidak dibiarkan tertinggal") — jadi "tanggal terbaru di riwayat cuma
  sampai bulan lalu" biasanya berarti belum ada entri kas tunai bertanda
  `infak_jumat` untuk Jumat-Jumat setelahnya, bukan baris yang kehapus.

## Parsing file spillover hasil tool `dkm_*` yang besar

Kalau hasil tool (mis. `dkm_kas_tunai aksi=lihat` dengan rentang tanggal
panjang) kena spillover ke file `.hermes/cache/spillover/...txt` dan mau
diproses lewat `execute_code`, JANGAN langsung `json.loads(open(path).read())`
— file itu kadang punya data tambahan menempel setelah objek JSON utama
(`json.decoder.JSONDecodeError: Extra data`). Pakai
`json.JSONDecoder().raw_decode(text)` dan ambil elemen pertama tuple-nya —
itu akan berhenti tepat di akhir objek JSON valid pertama dan abaikan sisanya,
tanpa perlu tahu di mana letak datanya.

## Bug cache peran basi (WAJIB reload MCP setelah ubah role lewat tinker)

`App\Mcp\Support\DkmHub::peran()` menyimpan hasil cek peran di properti
`static array $peranCache` yang hidup selama proses `php artisan mcp:start`
berjalan (satu proses dipakai untuk SEMUA pemanggilan tool sepanjang sesi
chat, bukan proses baru tiap panggilan). Begitu satu nomor pernah dicek dan
hasilnya `terdaftar: false` (lewat gate `dkm_pengguna`, `dkm_integrasi_wa`,
`dkm_diagnostik`, dkk — semua yang panggil `DkmHub::boleh()`), hasil itu nempel
di cache SAMPAI proses MCP direstart — walau kamu sudah perbaiki data user-nya
langsung lewat tinker setelahnya. Gejalanya membingungkan: `dkm_cek_peran`
(tool info publik) TIDAK kena bug ini karena jalurnya beda (lewat HTTP route
`v1/masjid/user-role`, bukan `DkmHub::peran()`), jadi dia akan balik data
yang BENAR (terdaftar: true) sementara tool gate-protected lain (`dkm_pengguna`,
`dkm_integrasi_wa`, `dkm_diagnostik`, dll) masih menolak dengan pesan "belum
terdaftar" untuk nomor yang sama di sesi yang sama. Jangan diagnosis ini
sebagai masalah DB atau role salah lagi kalau sudah dicek dan ternyata benar
di `tinker` — itu cache, bukan data. **Fix: minta user `/reload-mcp` (atau mulai
sesi baru)** setelah operasi apa pun yang mengubah `kontak`/`role` seseorang
langsung di DB (tinker, migrasi, seeder manual) — JANGAN andalkan
`hermes mcp test dkm-hub` untuk ini, itu proses MCP terpisah dan tidak
membersihkan cache punya sesi chat yang sedang berjalan.
