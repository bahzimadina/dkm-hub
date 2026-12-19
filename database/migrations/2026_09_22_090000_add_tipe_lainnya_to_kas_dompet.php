<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tambah tipe dompet `lainnya` (2026-09-22).
 *
 * Dibutuhkan untuk wadah "Tanpa Rekening (Migrasi Sahabat)": beberapa transaksi
 * dari CMS memang tidak punya rujukan rekening sama sekali, sehingga tidak tepat
 * digolongkan tunai/rekening/kencleng/digital.
 */
return new class extends Migration
{
    private const TIPE = ['tunai', 'rekening', 'kencleng', 'digital', 'lainnya'];

    public function up(): void
    {
        if (! Schema::hasTable('kas_dompet') || DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        $daftar = "'" . implode("','", self::TIPE) . "'";
        DB::statement("ALTER TABLE kas_dompet MODIFY tipe_akun ENUM({$daftar}) NOT NULL DEFAULT 'tunai'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('kas_dompet') || DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        // Kembalikan hanya bila tidak ada dompet bertipe `lainnya`.
        if (DB::table('kas_dompet')->where('tipe_akun', 'lainnya')->exists()) {
            return;
        }

        $daftar = "'tunai','rekening','kencleng','digital'";
        DB::statement("ALTER TABLE kas_dompet MODIFY tipe_akun ENUM({$daftar}) NOT NULL DEFAULT 'tunai'");
    }
};
