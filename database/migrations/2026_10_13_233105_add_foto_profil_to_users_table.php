<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // F-UI-3 (audit): form tambah/ubah pengguna belum punya upload
            // foto profil, padahal tampilan (header, daftar pengguna) sudah
            // menyiapkan slot avatar (sementara masih fallback ke inisial).
            $table->string('foto_profil')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('foto_profil');
        });
    }
};
