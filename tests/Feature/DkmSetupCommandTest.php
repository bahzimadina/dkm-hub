<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * FR-SETUP-01 (2026-09-20): command `dkm:setup`.
 *
 * Diuji lewat opsi `--env-file` (file sementara) sehingga `.env` asli proyek
 * tidak tersentuh, dan `--skip-db` supaya tidak butuh MySQL.
 */
class DkmSetupCommandTest extends TestCase
{
    protected string $envPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->envPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dkm-setup-' . uniqid() . '.env';
    }

    protected function tearDown(): void
    {
        foreach (array_merge([$this->envPath], glob($this->envPath . '.bak.*') ?: []) as $berkas) {
            if (is_file($berkas)) {
                @unlink($berkas);
            }
        }

        parent::tearDown();
    }

    protected function jalankan(array $opsiTambahan = []): void
    {
        $this->artisan('dkm:setup', array_merge([
            '--env-file' => $this->envPath,
            '--skip-db' => true,
            '--skip-storage' => true,
        ], $opsiTambahan))->assertExitCode(0);
    }

    public function test_mengisi_app_key_dan_kunci_admin_yang_kosong(): void
    {
        file_put_contents($this->envPath, "APP_NAME=\"DKM Hub\"\nAPP_KEY=\nKAS_ADMIN_KEY=\nDB_DATABASE=db-dkm\n");

        $this->jalankan();

        $isi = (string) file_get_contents($this->envPath);

        $this->assertMatchesRegularExpression('/^APP_KEY=base64:[A-Za-z0-9+\/=]{40,}$/m', $isi);
        $this->assertMatchesRegularExpression('/^KAS_ADMIN_KEY=[0-9a-f]{48}$/m', $isi);
        $this->assertStringContainsString('DB_DATABASE=db-dkm', $isi);
    }

    public function test_menambah_setelan_dasar_yang_belum_ada_dan_idempoten(): void
    {
        file_put_contents($this->envPath, "APP_NAME=\"DKM Hub\"\n");

        $this->jalankan();
        $pertama = (string) file_get_contents($this->envPath);

        $this->assertStringContainsString('APP_TIMEZONE=Asia/Jakarta', $pertama);
        $this->assertStringContainsString('TRANSFER_TIMEZONE=Asia/Jakarta', $pertama);
        $this->assertStringContainsString('DB_DATABASE=db-dkm', $pertama);

        // Dijalankan lagi: tidak ada yang berubah (nilai & format tetap sama).
        $this->jalankan();

        $this->assertSame($pertama, (string) file_get_contents($this->envPath));
    }

    public function test_tidak_menimpa_nilai_yang_sudah_ada(): void
    {
        file_put_contents($this->envPath, "APP_KEY=base64:SUDAHAADAADA=\nKAS_ADMIN_KEY=abcdef123456\nDB_DATABASE=db-lama\nDB_PASSWORD=rahasialama\n");

        $this->jalankan();

        $isi = (string) file_get_contents($this->envPath);

        $this->assertStringContainsString('APP_KEY=base64:SUDAHAADAADA=', $isi);
        $this->assertStringContainsString('KAS_ADMIN_KEY=abcdef123456', $isi);
        $this->assertStringContainsString('DB_DATABASE=db-lama', $isi);
        $this->assertStringContainsString('DB_PASSWORD=rahasialama', $isi);
    }

    public function test_force_membuat_ulang_kunci(): void
    {
        file_put_contents($this->envPath, "APP_KEY=base64:lama=\nKAS_ADMIN_KEY=abcdef123456\n");

        $this->jalankan(['--force' => true]);

        $isi = (string) file_get_contents($this->envPath);

        $this->assertStringNotContainsString('KAS_ADMIN_KEY=abcdef123456', $isi);
        $this->assertStringNotContainsString('APP_KEY=base64:lama=', $isi);
        $this->assertMatchesRegularExpression('/^KAS_ADMIN_KEY=[0-9a-f]{48}$/m', $isi);
        $this->assertMatchesRegularExpression('/^APP_KEY=base64:/m', $isi);
    }

    public function test_opsi_database_menimpa_nilai_lama(): void
    {
        file_put_contents($this->envPath, "DB_DATABASE=db-lama\nDB_USERNAME=root\n");

        $this->jalankan([
            '--db-database' => 'db-baru',
            '--db-username' => 'dkm',
            '--db-password' => 'rahasia baru',
        ]);

        $isi = (string) file_get_contents($this->envPath);

        $this->assertStringContainsString('DB_DATABASE=db-baru', $isi);
        $this->assertStringContainsString('DB_USERNAME=dkm', $isi);
        $this->assertStringContainsString('DB_PASSWORD="rahasia baru"', $isi);
    }

    public function test_membuat_env_dari_contoh_bila_belum_ada(): void
    {
        // --env-file menunjuk berkas yang belum ada → command menyalin .env.example
        $this->assertFileDoesNotExist($this->envPath);

        $this->jalankan();

        $isi = (string) file_get_contents($this->envPath);

        $this->assertStringContainsString('KAS_ADMIN_KEY=', $isi);
        $this->assertMatchesRegularExpression('/^KAS_ADMIN_KEY=[0-9a-f]{48}$/m', $isi);
    }
}
