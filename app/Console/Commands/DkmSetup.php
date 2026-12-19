<?php

namespace App\Console\Commands;

use App\Services\EnvSetupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * FR-SETUP-01 (2026-09-20): penyiapan `.env` + database sekali jalan.
 *
 * Dipakai ketika repo ini di-clone ke komputer lain (laptop pembimbing,
 * rekan kerja, server baru). `.env` tidak ikut ter-commit — command ini
 * membuatnya dari `.env.example`, lalu mengisi sendiri:
 *
 *   APP_KEY         → kunci Laravel acak (base64, sama seperti key:generate)
 *   KAS_ADMIN_KEY   → kunci admin acak 48 karakter hex untuk operasi tulis
 *                     API/bot (kas, verify-payment, magic login) — jadi
 *                     TIDAK perlu minta kunci ke developer lain
 *   + setelan dasar lain (locale, timezone, DB, driver session/queue/cache)
 *
 * Idempoten: nilai yang sudah ada tidak ditimpa. Pakai --force hanya untuk
 * rotasi APP_KEY & KAS_ADMIN_KEY (mis. setelah kunci bocor).
 */
class DkmSetup extends Command
{
    protected $signature = 'dkm:setup
        {--force : Buat ulang APP_KEY & KAS_ADMIN_KEY (rotasi; sesi & rahasia terenkripsi lama tidak terbaca lagi)}
        {--skip-db : Lewati migrasi & seeder}
        {--skip-storage : Lewati pembuatan symlink public/storage}
        {--show-key : Tampilkan KAS_ADMIN_KEY yang dibuat}
        {--db-host= : Host MySQL (mis. 127.0.0.1)}
        {--db-port= : Port MySQL (mis. 3306)}
        {--db-database= : Nama database}
        {--db-username= : User database}
        {--db-password= : Password database}
        {--env-file= : Path .env alternatif — khusus pengujian}';

    protected $description = 'Siapkan .env (APP_KEY, KAS_ADMIN_KEY, setelan dasar), migrasi, dan seeder untuk instalasi baru';

    public function handle(): int
    {
        $modeUji = trim((string) $this->option('env-file')) !== '';
        $envPath = $modeUji ? (string) $this->option('env-file') : base_path('.env');
        $contoh = base_path('.env.example');

        $this->info('DKM Hub — penyiapan instalasi');
        $this->newLine();

        if (! is_file($envPath)) {
            if (! is_file($contoh)) {
                $this->error('File .env.example tidak ditemukan — .env tidak bisa dibuat otomatis.');
                $this->line('Buat file .env manual (salin dari .env.example) lalu jalankan ulang perintah ini.');

                return self::FAILURE;
            }

            copy($contoh, $envPath);
            $this->line('  .env dibuat dari .env.example');
        }

        $env = new EnvSetupService($envPath);
        $force = (bool) $this->option('force');
        $ringkas = [];
        $kunciDibuat = null;

        // 1) APP_KEY — wajib ada; kosong = aplikasi error (encrypt/session).
        if ($force || trim((string) $env->nilai('APP_KEY')) === '') {
            $env->set('APP_KEY', 'base64:' . base64_encode(random_bytes(32)), true);
            $ringkas['APP_KEY'] = 'dibuat';
        } else {
            $ringkas['APP_KEY'] = 'sudah ada (dibiarkan)';
        }

        // 2) KAS_ADMIN_KEY — kunci admin API/bot. Kalau kosong, semua operasi
        //    tulis lewat API ditolak (middleware EnsureKasWriteAccess, 401).
        if ($force || trim((string) $env->nilai('KAS_ADMIN_KEY')) === '') {
            $kunciDibuat = bin2hex(random_bytes(24)); // 48 karakter hex
            $env->set('KAS_ADMIN_KEY', $kunciDibuat, true);
            $ringkas['KAS_ADMIN_KEY'] = 'dibuat (48 karakter)';
        } else {
            $ringkas['KAS_ADMIN_KEY'] = 'sudah ada (dibiarkan)';
        }

        // 3) Setelan dasar — hanya menambah baris yang memang belum ada.
        $ditambah = [];

        foreach (EnvSetupService::SETELAN_DASAR as $key => $nilai) {
            if ($env->set($key, (string) $nilai) === 'ditambah') {
                $ditambah[] = $key;
            }
        }

        if ($ditambah !== []) {
            $ringkas['setelan dasar'] = 'ditambahkan: ' . implode(', ', $ditambah);
        }

        // 4) Setelan database — dari opsi, atau tanya bila dijalankan interaktif.
        $skipDb = (bool) $this->option('skip-db');
        $peta = [
            'db-host' => 'DB_HOST',
            'db-port' => 'DB_PORT',
            'db-database' => 'DB_DATABASE',
            'db-username' => 'DB_USERNAME',
            'db-password' => 'DB_PASSWORD',
        ];

        $bolehTanya = ! $modeUji
            && ! $skipDb
            && $this->input->isInteractive()
            && ! app()->runningUnitTests();

        foreach ($peta as $opsi => $key) {
            $dariOpsi = $this->option($opsi);

            if (is_string($dariOpsi) && trim($dariOpsi) !== '') {
                $status = $env->set($key, trim($dariOpsi), true);
                $ringkas[$key] = $status === 'tetap' ? 'sudah ada (dibiarkan)' : $status;

                continue;
            }

            if (! $bolehTanya) {
                continue;
            }

            $jawab = trim((string) $this->ask($key, (string) ($env->nilai($key) ?? '')));
            $lama = (string) ($env->nilai($key) ?? '');

            if ($jawab !== $lama) {
                $env->set($key, $jawab, true);
                $ringkas[$key] = 'diubah';
            }
        }

        // 5) Tulis perubahan (+ cadangan).
        if ($env->kotor()) {
            $cadangan = $env->cadangkan();

            if ($cadangan !== null) {
                $this->line('  cadangan: ' . $cadangan);
            }

            $env->simpan();
        }

        if (! $modeUji) {
            // .env baru tidak terbaca sampai cache config dibersihkan.
            Artisan::call('config:clear');
        }

        // 6) Database: migrasi + akun awal (seeder role).
        if (! $skipDb && ! $modeUji) {
            $this->newLine();
            $this->line('  menyiapkan database ...');

            try {
                Artisan::call('migrate', ['--force' => true]);
                $this->output->write(Artisan::output());

                Artisan::call('db:seed', ['--class' => 'RoleAndUserSeeder', '--force' => true]);
                $this->output->write(Artisan::output());

                $ringkas['database'] = 'migrasi + akun awal siap';
            } catch (\Throwable $e) {
                $this->newLine();
                $this->error('Gagal menyiapkan database: ' . $e->getMessage());
                $this->line('Pastikan MySQL sudah jalan dan databasenya sudah dibuat, contoh:');
                $this->line('  CREATE DATABASE `' . ($env->nilai('DB_DATABASE') ?: 'db-dkm') . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
                $this->line('Setelah itu jalankan ulang: php artisan dkm:setup');

                return self::FAILURE;
            }
        }

        // 7) Symlink public/storage (foto petugas, bukti transfer, nota).
        if (! $this->option('skip-storage') && ! $modeUji && ! file_exists(public_path('storage'))) {
            try {
                Artisan::call('storage:link');
                $ringkas['public/storage'] = 'symlink dibuat';
            } catch (\Throwable $e) {
                $ringkas['public/storage'] = 'GAGAL dibuat — jalankan manual: php artisan storage:link';
            }
        }

        $this->newLine();
        $this->info('Selesai. Ringkasan:');

        foreach ($ringkas as $key => $status) {
            $this->line(sprintf('  %-18s %s', $key, $status));
        }

        $this->newLine();
        $this->line('  File .env: ' . $envPath);

        if ($kunciDibuat !== null) {
            $this->line('  KAS_ADMIN_KEY: ' . ($this->option('show-key')
                ? $kunciDibuat
                : substr($kunciDibuat, 0, 4) . str_repeat('•', 24) . substr($kunciDibuat, -4) . '  (lihat .env, atau jalankan ulang dengan --show-key)'));
        }

        $this->newLine();
        $this->line('Catatan:');
        $this->line('  • File .env bersifat rahasia — jangan di-commit atau dibagikan.');
        $this->line('  • KAS_ADMIN_KEY hanya perlu dicocokkan dengan kunci yang dipakai bot/klien API.');
        $this->line('  • Akun awal dari seeder (6281111111111 super_admin, 6282222222222 marbot)');
        $this->line('    memakai kata sandi default — segera ganti lewat menu pengguna.');
        $this->line('  • Jalankan aplikasi: php artisan serve');

        return self::SUCCESS;
    }
}
