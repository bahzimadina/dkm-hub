# Migrasi ke Web Component Material asli (@material/web): pitfall checklist

Migrasi komponen Blade dari Tailwind-mimik ke Web Component ASLI (`md-filled-button`, `md-elevated-card`, `md-switch`, dll) itu valid dan didukung -- `@material/web` v2.5.0 sudah terpasang di repo, termasuk `labs/card` dan `labs/badge` yang belum pernah diimpor (cek `node_modules/@material/web/labs/` sebelum menyimpulkan "Google tidak sediakan komponen X", banyak yang sudah ada tapi belum diimpor di `resources/js/m3.js`). Tapi ada 3 jebakan nyata yang SELALU muncul lagi kalau tidak dicek eksplisit sebelum migrasi:

## 1. `<md-icon>` tidak otomatis aktifkan ligature font

`<md-icon>` TIDAK otomatis set `font-feature-settings: 'liga'`, beda dengan `<span class="material-symbols-outlined">` manual yang sudah punya `-webkit-font-feature-settings:'liga'` dari awal. Tanpa ini, sebagian browser/device GAGAL mengubah teks ligature (`query_stats`, `delete`, dst) jadi glyph ikon dan malah merender teks/glyph mentah yang terlihat seperti "ikon dempet/rusak". Bug ini TIDAK SELALU reproduksi di environment dev sendiri (gagal di device/browser tertentu milik user, lolos di Chromium lokal/headless) -- jangan anggap "saya sudah cek langsung, terlihat fine" sebagai bukti final kalau user bersikukuh masih salah; verifikasi computed style (`getComputedStyle(el).fontFeatureSettings`) tidak cukup kalau font-nya sendiri butuh waktu render berbeda per device.

Fix permanen: paksa `font-feature-settings: 'liga'` + `font-variant-ligatures: common-ligatures` secara GLOBAL lewat CSS selector `md-icon { ... }` (bukan per-instance inline style), taruh di file CSS tempat token M3 lain dipetakan (mis. `resources/css/m3-mapping.css`) supaya ikut ter-bundle otomatis.

## 2. Kartu/elemen dengan `bg-*` custom patah total di balik Web Component Card

Elemen dengan Tailwind `bg-*` custom (bg-primary, bg-tertiary-container, dll) PATAH kalau dipaksa pakai `<md-elevated-card>`/Web Component card lain -- shadow DOM Card Google punya `<div class="background">` internal sendiri yang dicat pakai token warna DEFAULT komponen, MENIMPA/mengabaikan class `bg-*` custom yang ditaruh di host element. Efeknya: teks (mis. `text-on-tertiary-container`) tetap ter-render dengan warna yang benar (CSS inherited property tembus normal ke light-DOM children/slot), tapi background-nya ketiban warna default card -- hasilnya pasangan warna salah & nyaris tak terbaca, padahal dari kode terlihat "benar" (classnya sudah pas).

Deteksi WAJIB sebelum migrasi kartu ke Web Component: grep semua pemakaian komponen kartu dengan class warna custom (pola: `<x-m3.kartu class="...bg-(primary|secondary|tertiary|success|error|warning)..."`) di SELURUH repo -- bisa puluhan titik tersebar di banyak file, bukan cuma halaman yang sedang disentuh. SEMUA titik itu HARUS tetap pakai `<div>` biasa (bukan Web Component); hanya varian default/netral TANPA override warna custom yang aman dipetakan ke Card asli. Implementasikan deteksi ini sebagai logic di komponen Blade-nya sendiri (cek apakah `$attributes->get('class')` mengandung pola `bg-*` brand sebelum memilih tag Web Component vs div), bukan audit manual sekali jalan yang gampang kelewat titik baru.

## 3. Nama fungsi JS global di layout bersama bisa tabrakan diam-diam

Fungsi JS global yang ditaruh di layout bersama (mis. `panel.blade.php`, dimuat di SEMUA halaman admin) BISA TABRAKAN dengan fungsi lokal per-halaman yang sudah ada duluan dengan nama sama tapi signature beda (contoh nyata: `konfirmasiHapus(url, nama)` di satu halaman vs `konfirmasiHapus(submitter, pesan)` yang baru ditambah di layout). Script yang di-load BELAKANGAN (layout biasanya taruh script dekat `</body>`, setelah konten halaman) MENIMPA definisi fungsi yang sama nama di halaman manapun yang memakainya -- lalu pemanggilan lama gagal dengan TypeError di dalam, dan dari sisi user cuma terlihat "klik tombol, tidak terjadi apa-apa" (silent failure, tidak ada error visible tanpa buka console).

SEBELUM menambah fungsi global baru ke layout bersama: `grep -rln "function <namaFungsi>" resources/views` DULU ke SELURUH repo, bukan cuma file yang sedang disentuh atau yang baru dibuat. Kalau ketemu collision dengan signature berbeda, ganti nama fungsi baru jadi lebih spesifik (mis. tambah suffix `Form`/`Global`) daripada memaksa reuse nama generik yang sudah dipakai di tempat lain.

# Audit pola/alert di seluruh repo: satu bentuk atribut saja tidak cukup

Saat mencari semua pemakaian suatu pola di repo untuk diganti/diperbaiki (mis. `confirm()` native yang mau diganti dialog custom, atau `text-white` hardcoded di atas warna dinamis) -- grep HARUS mencakup semua bentuk penulisan yang mungkin, bukan berhenti di bentuk pertama yang ditemukan. Contoh nyata: grep `onclick="return confirm(` menangkap sebagian titik, tapi `onsubmit="return confirm(` (fungsinya identik, cuma ditaruh di `<form>` bukan `<button>`) luput sama sekali dan baru ketahuan belasan titik kemudian lewat laporan satu-satu dari user.

Pola audit yang benar: grep SUBSTRING INTI tanpa embel-embel atribut dulu (`grep -rln "confirm(" resources/views`) untuk dapat daftar FILE kandidat secara lengkap, baru di dalam tiap file cek semua variasi penulisan atribut/konteksnya (onclick, onsubmit, dalam JS murni, dll) -- jangan jadikan atribut spesifik sebagai filter PERTAMA karena itu yang bikin kelewat.

# Verifikasi bug UI/produksi: localhost tidak cukup

Kalau ada tunnel publik aktif (ngrok/cloudflared -- cek `ps aux | grep cloudflared` dan `.env` key `MASJID_BASE_URL`/sejenis) yang dipakai user untuk akses sistem dari HP/browser asli, klaim "sudah fixed" HARUS diverifikasi lewat URL publik itu juga, bukan cuma `localhost` di environment sendiri. Device/browser user bisa punya kondisi rendering (font loading, cache, kondisi jaringan) yang beda dari browser otomasi lokal; server yang sudah benar tapi diverifikasi di tempat yang salah hanya menghasilkan argumen berulang ("saya sudah cek, benar" vs user "kok masih sama") tanpa titik temu.

Langkah verifikasi cepat tanpa perlu login manual: `curl -s <url-publik>/<halaman> | grep -o '<pola-nama-file-hash-build>'` dibandingkan dengan isi `public/build/manifest.json` lokal -- kalau hash aset yang disajikan via tunnel publik cocok dengan manifest lokal, server sudah sinkron dan masalah ada di sisi cache/browser user (baru masuk akal menyarankan hard refresh/incognito), BUKAN di kode yang belum ter-deploy.

# Route dev-login sementara untuk audit live: checklist bersih di SETIAP siklus

Route debug (pola `/dev-verif-login-temp/{id}` atau sejenis) yang disisipkan ke `routes/web.php` untuk bypass login saat screenshot/test live browser HARUS dibersihkan SETIAP kali selesai satu putaran verifikasi -- bukan ditunda sampai akhir sesi. Lupa membersihkannya sebelum menjalankan `php artisan test` akan selalu menggagalkan test dead-route (mis. `TidakAdaRuteMatiTest`) dan membuang waktu triase ulang untuk sesuatu yang sudah pernah terjadi.

Checklist wajib tiap siklus pakai route ini:
1. Tambah route sementara, `php artisan route:clear`.
2. Screenshot/verifikasi via browser.
3. HAPUS route itu dari `routes/web.php`, `route:clear` lagi.
4. Sebelum lanjut langkah berikutnya ATAU commit apa pun: `grep -c "dev-verif-login-temp" routes/web.php` harus 0, dan `git status --short routes/web.php` harus bersih (tidak ada diff tersisa).
