<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data Jamaah Mukim (2026-09-21).
 *
 * Tabel `jemaah` sudah diisi 102 baris hasil migrasi SAHABAT (nama/kontak/alamat).
 * Kolom tambahan di bawah dipakai halaman khusus "Jamaah Mukim" di Manajemen Pengguna.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('jemaah')) {
            return;
        }

        Schema::table('jemaah', function (Blueprint $table) {
            if (! Schema::hasColumn('jemaah', 'status_mukim')) {
                $table->string('status_mukim', 20)->default('mukim')->index()->after('nama');
            }
            if (! Schema::hasColumn('jemaah', 'jenis_kelamin')) {
                $table->enum('jenis_kelamin', ['L', 'P'])->nullable()->after('status_mukim');
            }
            if (! Schema::hasColumn('jemaah', 'tanggungan')) {
                $table->unsignedTinyInteger('tanggungan')->nullable()->after('jenis_kelamin');
            }
            if (! Schema::hasColumn('jemaah', 'catatan')) {
                $table->text('catatan')->nullable()->after('alamat');
            }
            if (! Schema::hasColumn('jemaah', 'sumber')) {
                $table->string('sumber', 30)->nullable()->after('catatan');
            }
            if (! Schema::hasColumn('jemaah', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('sumber');
            }
        });

        // Baris hasil migrasi dianggap jemaah mukim (warga sekitar masjid) — admin bisa mengubah.
        DB::table('jemaah')->whereNull('sumber')->update(['sumber' => 'migrasi_sahabat']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('jemaah')) {
            return;
        }

        Schema::table('jemaah', function (Blueprint $table) {
            foreach (['user_id', 'sumber', 'catatan', 'tanggungan', 'jenis_kelamin', 'status_mukim'] as $kolom) {
                if (Schema::hasColumn('jemaah', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
