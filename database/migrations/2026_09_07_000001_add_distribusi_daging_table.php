<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Parity + perbaikan tabel distribusi_daging (branch qurban).
 *
 * Latar belakang:
 * - Tabel ini TIDAK punya migration (hanya ada di dump db-dkm.sql) → suite
 *   sqlite gagal "no such table: distribusi_daging" begitu kode baru
 *   (KurbanDistribusiService) memakainya.
 * - Tabel LIVE (MySQL) TIDAK punya kolom `kurban_id`, padahal model
 *   DistribusiDaging & KurbanDistribusiService meng-insert kurban_id →
 *   error "unknown column" di produksi.
 *
 * Solusi portabel:
 * - Fresh (sqlite/tanpa tabel): Schema::create lengkap (kurban_id nullable,
 *   supaya data distribusi lama tanpa kurban tetap valid).
 * - MySQL live tabel sudah ada tapi tanpa kurban_id: ALTER ADD kolom.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('distribusi_daging')) {
            Schema::create('distribusi_daging', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('kurban_id')->nullable()->index();
                $table->unsignedBigInteger('mustahik_id');
                $table->decimal('berat_daging_gram', 10, 2);
                $table->timestamp('waktu_distribusi')->nullable();
            });

            return;
        }

        // Tabel sudah ada (live MySQL) — tambahkan kurban_id bila belum ada.
        if (DB::getDriverName() === 'mysql' && ! Schema::hasColumn('distribusi_daging', 'kurban_id')) {
            DB::statement('ALTER TABLE distribusi_daging ADD COLUMN kurban_id BIGINT UNSIGNED NULL AFTER id');
            DB::statement('ALTER TABLE distribusi_daging ADD INDEX distribusi_daging_kurban_id_index (kurban_id)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql' && Schema::hasTable('distribusi_daging') && Schema::hasColumn('distribusi_daging', 'kurban_id')) {
            DB::statement('ALTER TABLE distribusi_daging DROP INDEX distribusi_daging_kurban_id_index');
            DB::statement('ALTER TABLE distribusi_daging DROP COLUMN kurban_id');

            return;
        }

        Schema::dropIfExists('distribusi_daging');
    }
};
