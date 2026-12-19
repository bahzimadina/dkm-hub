<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## DKM Hub — Sistem Manajemen Masjid

Aplikasi Laravel untuk kas masjid, zakat/infak, kurban, jadwal petugas, dan agenda.
Halaman publik di `/ui/*`, panel pengurus di `/admin/*`.

### Instalasi di komputer baru

Prasyarat: PHP 8.2+, Composer, MySQL/MariaDB (Node.js opsional untuk aset).

```bash
composer install
php artisan dkm:setup
php artisan serve
```

`php artisan dkm:setup` mengerjakan seluruh penyiapan awal:

- menyalin `.env.example` → `.env` (bila `.env` belum ada),
- mengisi `APP_KEY` (kunci Laravel) — **`KAS_ADMIN_KEY` tidak lagi diisi di
  sini sebagai sumber utama** (revisi 2026-10-19, lihat catatan di bawah),
- melengkapi setelan dasar (locale `id`, timezone `Asia/Jakarta`, driver DB),
- menjalankan `migrate` + seeder role & akun awal,
- membuat symlink `public/storage`.

Opsi yang tersedia:

| Opsi | Guna |
| --- | --- |
| `--db-host=`, `--db-port=`, `--db-database=`, `--db-username=`, `--db-password=` | mengisi kredensial database tanpa ditanya |
| `--skip-db` | hanya menyiapkan `.env` (tanpa migrasi/seeder) |
| `--skip-storage` | lewati pembuatan symlink `public/storage` |
| `--show-key` | tampilkan `KAS_ADMIN_KEY` fallback `.env` (dev lokal saja) |
| `--force` | buat ulang `APP_KEY` & `KAS_ADMIN_KEY` fallback (rotasi kunci) |

Aman dijalankan berulang: nilai `.env` yang sudah ada tidak ditimpa, dan file
lama dicadangkan ke `.env.bak.<tanggal-jam>` sebelum diubah.

### Alternatif: Laravel Sail / Docker

Kalau tidak ada PHP/MySQL terpasang lokal, repo ini sudah menyertakan
`compose.yaml` (Laravel Sail, image PHP 8.5). Jalankan perintah di atas lewat
Sail, misalnya:

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan dkm:setup
./vendor/bin/sail artisan test
```

atau langsung lewat `docker compose exec` ke service `laravel.test`, mis.
`docker compose exec -T laravel.test php artisan dkm:setup`.

### Dokumen penting lain

- **[`docs/HANDOVER.md`](docs/HANDOVER.md)** — panduan serah terima & kesiapan
  produksi lengkap, termasuk checklist go-live dan penjelasan **dua lapisan
  sistem** (website Laravel di repo ini + lapisan AI/bot WhatsApp yang
  terpisah). Wajib dibaca sebelum deploy produksi atau memindahtangankan
  proyek ini.
- **[`docs/ai-layer-bundle/`](docs/ai-layer-bundle/)** — paket siap pindah
  untuk lapisan AI (skill `dkm-hub`, script intercept bridge WhatsApp, dan
  `BRIDGE-PATCH.md`), dipakai bersama `docs/HANDOVER.md` bagian 3.

### Catatan penting

- File `.env` bersifat **rahasia dan tidak di-commit** — jangan pernah diunggah.
- **`KAS_ADMIN_KEY` & `WA_BRIDGE_SECRET` dikelola dari halaman admin**
  (revisi 2026-10-19): login sebagai super_admin → **Pengaturan Sistem →
  Keamanan & Token Akses** → tombol "Generate". Nilai plaintext token baru
  cuma ditampilkan SEKALI di layar (hilang setelah modal ditutup, cuma hash
  SHA-256-nya yang tersimpan di tabel `security_tokens`) — sama seperti token
  GitHub/Stripe. `KAS_ADMIN_KEY` menjaga operasi tulis lewat API: input/ubah/
  hapus kas, verifikasi pembayaran, dan permintaan tautan login/OTP; belum
  pernah di-generate dari UI = semua operasi tulis ditolak (401). Nilai
  `.env` lama hanya dipakai sebagai fallback sementara migrasi — lihat
  `App\Services\SecurityTokenService`.
- Akun awal dari seeder: `6281111111111` (super_admin) dan `6282222222222`
  (marbot), kata sandi default `password` — segera ganti setelah instalasi.
- Menjalankan pengujian: `php artisan test`.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
