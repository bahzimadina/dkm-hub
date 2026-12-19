<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom baru modul kurban/distribusi kupon (branch qurban rekan) yang
 * TIDAK disertai migration oleh branch tsb — hanya ada di DB lokal mereka.
 *
 * Kolom yang ditambahkan (nullable/idempotent, aman utk data lama):
 * - kurban        : nomor_whatsapp, nomor_kelompok, status_pembayaran,
 *                   berat_bersih (kg — dasar jatah daging per mustahik)
 * - kurban_kupon  : berat_daging_gram (jatah daging tiap kupon)
 * - distribusi_daging lihat migrasi 2026_09_07_000001.
 * CATATAN: satu kolom per Schema::table (SQLite hanya menerima satu
 * ADD COLUMN per perintah ALTER).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->tambahKolomKurban('nomor_whatsapp', fn (Blueprint $t) => $t->string('nomor_whatsapp', 30)->nullable());
        $this->tambahKolomKurban('nomor_kelompok', fn (Blueprint $t) => $t->string('nomor_kelompok', 50)->nullable());
        $this->tambahKolomKurban('status_pembayaran', fn (Blueprint $t) => $t->string('status_pembayaran', 30)->default('belum_bayar'));
        $this->tambahKolomKurban('berat_bersih', fn (Blueprint $t) => $t->decimal('berat_bersih', 10, 2)->nullable());

        if (Schema::hasTable('kurban_kupon') && ! Schema::hasColumn('kurban_kupon', 'berat_daging_gram')) {
            Schema::table('kurban_kupon', function (Blueprint $table) {
                $table->decimal('berat_daging_gram', 10, 2)->nullable();
            });
        }
    }

    protected function tambahKolomKurban(string $kolom, callable $definisi): void
    {
        if (! Schema::hasTable('kurban') || Schema::hasColumn('kurban', $kolom)) {
            return;
        }

        Schema::table('kurban', function (Blueprint $table) use ($definisi) {
            $definisi($table);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('kurban')) {
            foreach (['nomor_whatsapp', 'nomor_kelompok', 'status_pembayaran', 'berat_bersih'] as $kolom) {
                if (Schema::hasColumn('kurban', $kolom)) {
                    Schema::table('kurban', function (Blueprint $table) use ($kolom) {
                        $table->dropColumn($kolom);
                    });
                }
            }
        }

        if (Schema::hasTable('kurban_kupon') && Schema::hasColumn('kurban_kupon', 'berat_daging_gram')) {
            Schema::table('kurban_kupon', function (Blueprint $table) {
                $table->dropColumn('berat_daging_gram');
            });
        }
    }
};
