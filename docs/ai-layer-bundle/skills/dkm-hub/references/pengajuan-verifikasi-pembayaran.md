# Pengajuan & verifikasi pembayaran langsung dari chat (zakat/infak/kurban/donasi event, 2026-10-15)

Sebelumnya jemaah WAJIB isi form di website dulu untuk dapat kode unik transfer.
Sekarang ada 2 tool yang menutup seluruh alur dari percakapan WhatsApp saja:

- `dkm_ajukan_pembayaran` — jemaah sebut jenis+nominal+metode, tool ini
  menerbitkan kode unik + instruksi pembayaran (rekening atau QRIS). PUBLIK,
  siapa saja boleh (tidak perlu jadi user terdaftar).
- `dkm_verifikasi_transfer` (sudah ada, diperluas) — proses foto struk yang
  dikirim jemaah, kini dengan parameter `bukti_hash` untuk cegah foto dipakai
  ulang, dan responnya menyertakan `admin_kontak` + identitas pengaju supaya
  kamu sendiri (bukan backend) yang kirim notifikasi ke super admin.

**Scope: hanya untuk donasi/pembayaran SEDERHANA** (zakat_fitrah, zakat_maal,
infak, kurban sebagai donasi/urunan biasa, donasi_event). **BUKAN pengganti**
pendaftaran kurban penuh (pilih paket/kelompok/sapi) — itu tetap lewat
`dkm_kurban_admin`/website karena butuh data jauh lebih kompleks dari sekadar
nominal+jenis.

## Alur lengkap, langkah demi langkah

1. **Jemaah bilang mau bayar/transfer** ("saya mau zakat maal", "mau infak",
   "mau donasi buat acara X") → **WAJIB panggil `dkm_ajukan_pembayaran(aksi='status', kontak=...)`
   LEBIH DULU, SEBELUM menanyakan jenis ke jemaah** (bug nyata ditemukan
   2026-10-15: bot menyodorkan zakat fitrah & kurban sebagai pilihan padahal
   periodenya sudah tutup di website — backend sekarang menolak pengajuan di
   luar periode, tapi kamu tetap WAJIB cek duluan supaya tidak menyodorkan
   opsi yang sudah pasti ditolak). Hasil `data.jenis_tersedia` = daftar jenis
   yang BOLEH ditawarkan sekarang; `data.zakat_fitrah.pesan`/`data.kurban.pesan`
   kasih alasan kalau sedang tidak dibuka — pakai itu untuk menjawab jujur
   kalau jemaah tanya zakat fitrah/kurban padahal sedang tutup, JANGAN
   sodorkan sebagai pilihan dalam menu. Baru setelah itu tanya jenis
   (`zakat_fitrah`/`zakat_maal`/`infak`/`kurban`/`donasi_event`, dibatasi ke
   yang tersedia), nominal, dan metode (`transfer`/`qris`). Kalau `donasi_event`,
   cari dulu `event_id` yang relevan (`dkm_agenda` aksi `daftar`, cocokkan
   judul acara yang disebut jemaah) — JANGAN asal isi `event_id` tanpa
   konfirmasi acara mana yang dimaksud.
2. Panggil `dkm_ajukan_pembayaran(aksi='ajukan', jenis=..., nominal=...,
   metode=..., nama=..., event_id=..., kontak=...)`. Hasilnya:
   `_kode_unik_INTERNAL_jangan_ditampilkan_ke_jemaah` (ingat ini untuk langkah
   verifikasi nanti), dan kalau `metode=transfer` ada `rekening_tujuan`; kalau
   `metode=qris` ada `qris_url`.
   - **KODE UNIK ITU 100% URUSAN BACKEND** (nama field sengaja dibuat verbose
     untuk menegaskan ini). Simpan angkanya di ingatan percakapanmu sendiri
     (bukan di pesan ke jemaah) untuk dipakai lagi sebagai parameter
     `kode_unik` saat memanggil `dkm_verifikasi_transfer` nanti. **Jaminan
     teknis ganda sejak 2026-10-15:** kalaupun kamu (AI) lupa dan tetap
     menulis kode itu di balasan, bridge WhatsApp (`dkm_kode_unik_guard.js`)
     otomatis menyaring & menyamarkannya (`****`) SEBELUM pesan benar-benar
     terkirim — lihat penjelasan lengkap di bagian "Kode unik: pencocokan
     vs tampilan" di bawah. Tetap JANGAN sengaja menulisnya; ini jaring
     pengaman, bukan izin untuk abai.
   - **QRIS WAJIB dikirim sebagai GAMBAR, bukan link** (aturan sama seperti
     QR kupon di atas) — panggil ULANG dengan `unduh=true` untuk dapat file
     lokal, lampirkan via `MEDIA:<path>`.
   - Sebutkan ke jemaah: nominal PERSIS yang harus ditransfer, rekening/QRIS,
     dan minta dia kirim foto struk/bukti setelah transfer. JANGAN sebut kode
     unik itu istilah teknis "kode unik" ke jemaah kalau tidak perlu — cukup
     bilang "sudah saya catat pengajuannya" (kode unik itu urusan internal
     buat mencocokkan struk nanti, bukan sesuatu yang jemaah perlu ingat/ketik).
3. **Jemaah kirim foto struk** → ini foto sudah ada di cache lokal sesi kamu
   (path gambar WhatsApp masuk, sama seperti foto lain yang kamu proses).
   Sebelum apa pun: hitung SHA-256 filenya (`sha256sum <path>` lewat terminal,
   atau `hashlib.sha256(open(path,'rb').read()).hexdigest()` lewat execute_code)
   — ini WAJIB dikirim sebagai `bukti_hash`, jangan dilewati, itu satu-satunya
   pertahanan dari foto yang dipakai ulang.
4. **Lihat foto itu sendiri pakai vision** (`vision_analyze` pada path lokal
   foto) — baca nominal, nama rekening/bank tujuan, tanggal+jam transaksi,
   nomor referensi/ID transaksi dari bank. Nilai juga apakah foto itu
   KELIHATAN editan (font tidak konsisten, elemen UI bank aneh/terpotong,
   watermark hilang, dll) → tentukan `status`: `valid` (meyakinkan asli),
   `warning` (ragu, serahkan ke admin buat cek manual), `edited` (jelas
   terindikasi diedit). **Kalau ragu, pilih `warning`, JANGAN paksakan
   `valid`** — ini uang sungguhan, bukan sekadar data biasa.
5. Panggil `dkm_verifikasi_transfer(jenis=<kasar: zakat/infak/kurban>,
   nominal=..., kode_unik=..., tanggal=..., nomor_referensi=..., rekening=...,
   status=..., bukti_hash=...)`. `jenis` di sini BUKAN jenis detail dari
   langkah 1 — map dulu: zakat_fitrah/zakat_maal → `zakat`, kurban → `kurban`,
   infak/donasi_event → `infak`.
6. Baca hasilnya:
   - `verifikasi=terverifikasi` → kas SUDAH tercatat otomatis. Sampaikan ke
     jemaah pembayarannya sudah diterima & tercatat, ucapan terima kasih
     singkat. **Lalu kirim notifikasi ke super admin SENDIRI** (lihat bagian
     notifikasi di bawah) — jangan lupakan langkah ini, backend sengaja TIDAK
     mengirim notifikasi itu sendiri.
   - `verifikasi=ditolak` → sampaikan ke jemaah ada yang tidak cocok (nominal/
     rekening/waktu tidak sesuai pengajuan), minta dia cek ulang & kirim ulang
     struk yang benar — JANGAN kirim notifikasi admin untuk kasus ini.
   - `verifikasi=perlu_review_manual` → sampaikan ke jemaah sedang diproses
     lebih lanjut oleh pengurus, DAN tetap kirim notifikasi ke admin (supaya
     ada yang menindaklanjuti manual) tapi jelaskan statusnya belum final.
   - Error 422 (kode unik tidak ketemu / referensi-foto duplikat) → terjemahkan
     ke bahasa awam ke jemaah ("kode pengajuan belum ketemu, pastikan sudah
     ajukan dulu lewat chat ini" / "struk ini sepertinya sudah pernah dipakai,
     tolong kirim struk transfer yang baru").

## Notifikasi ke super admin (bot kirim sendiri, BUKAN dari backend Laravel)

Backend sengaja TIDAK push WA dari sisi Laravel (supaya tidak perlu berbagi
filesystem lintas container dengan bridge Node.js) — kamu (AI) yang kirim,
persis seperti kirim balasan biasa tapi targetnya chat LAIN (admin), bukan
chat yang sedang kamu layani:

1. Ambil `admin_kontak` (array nomor) dari respons `dkm_verifikasi_transfer`
   yang terverifikasi/perlu_review_manual.
2. Untuk tiap nomor di situ, bentuk `chatId = "<nomor>@s.whatsapp.net"`.
3. Kirim FOTO struk yang jemaah kirim (path lokal foto yang sama dari langkah
   3 di atas) via bridge langsung, BUKAN lewat tool `dkm_*` apa pun — panggil
   lewat terminal:
   ```
   curl -s -X POST http://127.0.0.1:3000/send-media -H "Content-Type: application/json" \
     -d '{"chatId":"<nomor>@s.whatsapp.net","filePath":"<path_foto_lokal>",
          "mediaType":"image","caption":"<ringkasan>"}'
   ```
   Caption ringkas isinya: nama+nomor pengaju (`nama_pengaju`/`kontak_pengaju`
   dari respons), jenis (`jenis_detail`), nominal, status verifikasi. Tanpa
   emoji, nada bicara sama seperti balasan WhatsApp biasa (lihat SOUL.md).
4. Ini mengirim LANGSUNG ke chat pribadi admin (bukan broadcast/grup), jadi
   TIDAK butuh alur preview+token `dkm_broadcast` — itu cuma buat pesan massal.

## QRIS statis yang dipakai

Satu-satunya kode QRIS resmi masjid: `public/img/qris-al-hikmah.png` (sudah
ada sejak lama, dipakai juga di halaman donasi PWA `/app/donasi`) — "QRIS
Standar Nasional", bukan QRIS dinamis per-transaksi. Jangan buat QRIS baru.

## BUG DITEMUKAN & DIPERBAIKI: bot menyodorkan jenis pembayaran di luar periode (2026-10-15)

Zakat fitrah dan kurban punya PERIODE AKTIF di website (`ZakatFitrahPeriodService`,
`KurbanService::isRegistrationAvailable()`) — saat dibangun pertama kali,
`ajukanPembayaranChat()` TIDAK mengecek ini sama sekali, jadi bot tetap
menyodorkan zakat fitrah/kurban sebagai pilihan walau periodenya sudah tutup
atau belum mulai di sistem (laporan nyata dari owner, dengan screenshot).
Sudah diperbaiki: endpoint `ajukanPembayaranChat()` sekarang MENOLAK (422)
pengajuan zakat_fitrah/kurban di luar periode, DAN ada endpoint baru
`GET /v1/masjid/ajukan-pembayaran/status` (tool: `dkm_ajukan_pembayaran`
aksi='status') yang mengembalikan `jenis_tersedia` (daftar jenis yang BOLEH
ditawarkan sekarang) — **WAJIB dipanggil SEBELUM menanyakan jenis ke
jemaah**, supaya bot tidak menyodorkan opsi yang sudah pasti ditolak. Infak,
zakat maal, dan donasi event TIDAK terikat periode (selalu tersedia).
Sumber kebenarannya PERSIS SAMA dengan yang dipakai halaman publik website
(`KurbanController::create()` juga panggil `isRegistrationAvailable()` yang
sama) — tidak mungkin ada selisih data antara bot dan website.

## BUG DITEMUKAN & DIPERBAIKI: kode unik bisa ketahuan jemaah di chat (2026-10-15)

Owner lapor (screenshot) bot menulis "(kode unik 142)" di balasan WhatsApp —
padahal kode unik itu MURNI alat pencocokan backend buat `dkm_verifikasi_transfer`,
bukan sesuatu yang jemaah perlu tahu/ketik. **Keputusan desain penting:**
logika pencocokan TIDAK diubah ke "by nomor WA" (sempat dipertimbangkan, tapi
ditolak sengaja) — mencocokkan otomatis by nomor+jenis berisiko salah catat
uang kalau jemaah punya 2+ pengajuan jenis sama yang masih pending bersamaan
dan transfer tidak berurutan. Kode unik tetap jadi kunci pencocokan karena
deterministik, nol ambiguitas — ini keputusan SENGAJA, jangan diubah lagi
tanpa ngobrol dulu ke owner, soal uang tidak boleh dikompromikan demi
kerapian tampilan.

Sebagai gantinya, masalah "ketahuan jemaah" diperbaiki di DUA lapis:
1. Field respons `dkm_ajukan_pembayaran` di-rename jadi
   `_kode_unik_INTERNAL_jangan_ditampilkan_ke_jemaah` (bukan `kode_unik`
   polos) — penguat instruksi ke AI, tapi ini TIDAK CUKUP sendirian (sama
   seperti killswitch, instruksi prompt saja gampang bobol).
2. **Jaminan teknis sungguhan** (bridge-level, di luar jangkauan AI):
   `~/.hermes/hermes-agent/scripts/whatsapp-bridge/dkm_kode_unik_guard.js`
   — fungsi `redactKodeUnik(chatId, text)` dipanggil di `bridge.js` route
   `/send` DAN `/edit` (dua jalur yang benar-benar dipakai gateway buat
   kirim balasan AI), SEBELUM pesan sampai ke WhatsApp. Cara kerja: tanya
   `GET /v1/masjid/kode-unik-aktif?kontak=...` (endpoint baru, publik,
   di-cache 8 detik per nomor) buat dapat daftar kode unik yang SEDANG
   pending milik nomor tujuan itu, lalu ganti SETIAP kecocokan PERSIS
   (word-boundary, tidak makan sebagian angka lain) jadi `****` di teks
   sebelum dikirim — apa pun yang AI tulis, walau AI lupa/ngeyel menyebut
   kode itu, tetap tersamarkan otomatis. Gagal jaringan = fail OPEN (kirim
   apa adanya, bukan gerbang keamanan, cuma lapis kerapian) — JANGAN diubah
   jadi fail-closed, itu bisa memblokir pesan sah gara-gara endpoint lagi
   lambat/down.

Sudah diverifikasi live: ajukan infak dapat kode unik, panggil
`kode-unik-aktif` balikin kode yang sama, panggil `redactKodeUnik` langsung
dengan teks berisi kode itu → tersamarkan jadi `****`; teks yang sama
dikirim ke NOMOR LAIN (tidak punya kode aktif) tetap utuh (tidak over-redact).

## Kode unik: pencocokan vs tampilan — dua masalah beda, jangan dicampur (2026-10-15)

Owner sempat tanya apakah pencocokan transaksi struk sebaiknya diganti dari
"kode unik" ke "otomatis by nomor WhatsApp pengirim". **Keputusan final:
TIDAK** — kode unik tetap dipakai untuk pencocokan karena deterministik
(kalau jemaah punya 2+ transaksi jenis sama yang masih pending bersamaan,
pencocokan by nomor+"paling baru" bisa salah atribusi uang; kode unik tidak
pernah ambigu). Masalah TAMPILAN (kode unik jangan kelihatan jemaah) dan
masalah PENCOCOKAN (transaksi mana yang benar) sengaja dipisah jadi dua
solusi beda:

- **Pencocokan**: tetap `kode_unik`, tidak diubah.
- **Tampilan**: lapis baru `dkm_kode_unik_guard.js` di bridge WhatsApp —
  endpoint publik `GET /v1/masjid/kode-unik-aktif?kontak=...` (backend)
  mengembalikan daftar kode unik yang SEDANG pending milik satu nomor;
  bridge memanggilnya sebelum SETIAP pengiriman pesan keluar (`/send` dan
  `/edit` di `bridge.js`), lalu menghapus/menyamarkan (`****`) kemunculan
  PERSIS kode itu di teks balasan (regex word-boundary, jadi kode "142"
  tidak ikut memakan sebagian angka lain seperti "14.200"). Fail-open kalau
  network/endpoint gagal (tidak pernah memblokir pengiriman pesan sungguhan
  gara-gara ini, cuma lapisan kerapian — BUKAN gerbang keamanan seperti
  killswitch).

Ini artinya kode unik sekarang punya DUA jaring pengaman: instruksi ke AI
supaya tidak menulisnya (soft, bisa gagal), DAN penyaring teknis di bridge
(hard, tidak bergantung AI patuh atau tidak) — kalaupun AI lalai menulis
kode itu, pesan yang benar-benar sampai ke jemaah sudah bersih. **Kalau
nanti field respons `dkm_ajukan_pembayaran` berubah nama/lokasi**: tidak
perlu update guard ini, karena guard tidak pernah baca respons tool — dia
cuma tanya langsung ke backend "kode apa saja yang pending untuk nomor ini"
setiap kali mau kirim pesan.
