<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perluasan broadcast_log untuk fitur "Broadcast ke Grup + Anggota":
 * jejak sumber/manual-reminder, jenis target (grup/pribadi), JID grup
 * asal, ID pesan dari bridge, dan pesan error saat gagal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('broadcast_log', function (Blueprint $table) {
            if (! Schema::hasColumn('broadcast_log', 'sumber')) {
                $table->string('sumber', 20)->default('manual')->index()->after('jadwal_reminder_id');
            }
            if (! Schema::hasColumn('broadcast_log', 'tipe_target')) {
                $table->string('tipe_target', 10)->nullable()->default('pribadi')->after('sumber');
            }
            if (! Schema::hasColumn('broadcast_log', 'grup_jid')) {
                $table->string('grup_jid', 50)->nullable()->index()->after('tipe_target');
            }
            if (! Schema::hasColumn('broadcast_log', 'pesan_id')) {
                $table->string('pesan_id', 60)->nullable()->after('status');
            }
            if (! Schema::hasColumn('broadcast_log', 'error_msg')) {
                $table->text('error_msg')->nullable()->after('pesan_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('broadcast_log', function (Blueprint $table) {
            foreach (['sumber', 'tipe_target', 'grup_jid', 'pesan_id', 'error_msg'] as $kolom) {
                if (Schema::hasColumn('broadcast_log', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
