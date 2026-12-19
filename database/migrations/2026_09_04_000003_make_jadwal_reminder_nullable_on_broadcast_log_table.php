<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel lama broadcast_log (manual di DB live): jadwal_reminder_id NOT
 * NULL tanpa default → broadcast manual tanpa reminder gagal disimpan.
 * Jadikan nullable. (Portabel: test sqlite & MySQL.)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('broadcast_log')) {
            return;
        }

        // DB live lama memakai FK manual — lepas agar kolom bisa diubah.
        if (DB::getDriverName() === 'mysql') {
            try {
                DB::statement('ALTER TABLE broadcast_log DROP FOREIGN KEY IF EXISTS fk_broadcast_reminder');
            } catch (\Throwable $e) {
                // FK memang tidak ada — lanjut.
            }
        }

        Schema::table('broadcast_log', function (Blueprint $table) {
            $table->unsignedBigInteger('jadwal_reminder_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Tidak dibalik otomatis (perubahan struktural kompatibel mundur).
    }
};
