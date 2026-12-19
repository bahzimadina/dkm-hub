<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Teknis FR-WA-03 / TECH §4.2 — broadcast_log (antrean pesan broadcast).
 *
 * Tabel ini sempat dibuat manual di DB live (4 kolom) TANPA file migration,
 * sehingga fresh install gagal. Migration ini melengkapinya: buat penuh bila
 * belum ada; bila sudah ada (DB live), cukup tambahkan kolom yang kurang.
 * Kolom status memakai string ('queued'|'sent'|'failed') agar kompatibel
 * dengan kolom varchar lama di live.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('broadcast_log')) {
            Schema::create('broadcast_log', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('jadwal_reminder_id')->nullable()->index();
                $table->string('nomor_tujuan', 30)->nullable()->index();
                $table->text('pesan')->nullable();
                $table->string('status', 20)->default('queued')->index();
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamp('dikirim_pada')->nullable();
                $table->timestamps();
            });

            return;
        }

        // DB live sudah punya tabel (id, jadwal_reminder_id, status, dikirim_pada) —
        // tambahkan kolom yang kurang saja.
        Schema::table('broadcast_log', function (Blueprint $table) {
            if (! Schema::hasColumn('broadcast_log', 'nomor_tujuan')) {
                $table->string('nomor_tujuan', 30)->nullable()->after('jadwal_reminder_id');
            }
            if (! Schema::hasColumn('broadcast_log', 'pesan')) {
                $table->text('pesan')->nullable()->after('nomor_tujuan');
            }
            if (! Schema::hasColumn('broadcast_log', 'attempts')) {
                $table->unsignedTinyInteger('attempts')->default(0)->after('status');
            }
        });
    }

    public function down(): void
    {
        // Sengaja tidak menghapus tabel/kolom — data operasional.
    }
};
