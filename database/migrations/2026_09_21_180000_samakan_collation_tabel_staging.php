<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 4 migrasi SAHABAT (2026-09-21) — samakan collation tabel staging dengan tabel aplikasi.
 *
 * Gejala yang memunculkan ini: `JOIN migrasi_sahabat_kas_masuk.doc_id = ...` gagal dengan
 *   ERROR 1267 (HY000): Illegal mix of collations (utf8mb4_unicode_ci) and (utf8mb4_general_ci)
 * karena tabel staging terbuat dengan collation default Laravel, sedangkan tabel aplikasi
 * (kas_transaksi, zakat, …) memakai utf8mb4_general_ci.
 *
 * Migrasi ini idempoten & aman: hanya mengubah collation kolom teks (tidak menyentuh data),
 * dan tidak menjalankan apa pun di driver selain MySQL.
 */
return new class extends Migration
{
    private const TABEL = [
        'migrasi_sahabat_akun', 'migrasi_sahabat_dompet', 'migrasi_sahabat_kas_masuk',
        'migrasi_sahabat_kas_keluar', 'migrasi_sahabat_zakat', 'migrasi_sahabat_jemaah',
        'migrasi_sahabat_kegiatan', 'migrasi_sahabat_setting', 'migrasi_sahabat_manifest',
    ];

    /** kolom yang dibandingkan/di-JOIN dengan tabel aplikasi (tipe tidak diubah, hanya collation) */
    private const KOLOM = [
        'doc_id'     => 'VARCHAR(120)',
        'id_tujuan'  => 'VARCHAR(60)',
        'collection' => 'VARCHAR(60)',
        'berkas'     => 'VARCHAR(255)',
        'sha256_16'  => 'VARCHAR(20)',
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return; // collation hanya relevan untuk MySQL
        }

        $kolasi = $this->kolasiTabelAplikasi();
        $charset = config('database.connections.mysql.charset') ?: 'utf8mb4';

        if (! $kolasi) {
            return;
        }

        foreach (self::TABEL as $tabel) {
            if (! Schema::hasTable($tabel)) {
                continue;
            }

            foreach (self::KOLOM as $kolom => $tipe) {
                if (! Schema::hasColumn($tabel, $kolom)) {
                    continue;
                }

                DB::statement(sprintf(
                    'ALTER TABLE `%s` MODIFY `%s` %s CHARACTER SET %s COLLATE %s',
                    $tabel, $kolom, $tipe, $charset, $kolasi
                ));
            }
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan: collation seragam adalah kondisi yang diinginkan.
    }

    /**
     * Collation yang dipakai tabel aplikasi (mis. `kas_transaksi`) — diambil dari
     * information_schema, BUKAN dari config, karena config Laravel bisa `utf8mb4_unicode_ci`
     * sedangkan tabel aplikasi memakai `utf8mb4_general_ci`.
     */
    private function kolasiTabelAplikasi(): ?string
    {
        $acuan = Schema::hasTable('kas_transaksi') ? 'kas_transaksi' : 'users';

        $baris = DB::selectOne(
            'SELECT TABLE_COLLATION AS kolasi FROM information_schema.TABLES
              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$acuan]
        );

        return $baris->kolasi ?? null;
    }
};
