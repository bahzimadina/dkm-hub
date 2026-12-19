<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Extend FR-KAS-05 KasDompet to support rekening bank data
     * for FR-ZKT-03 #82 (rekening DKM resmi)
     */
    public function up(): void
    {
        Schema::table('kas_dompet', function (Blueprint $table) {
            $table->string('nomor_rekening', 50)->nullable()->after('tipe_akun');
            $table->string('atas_nama', 150)->nullable()->after('nomor_rekening');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kas_dompet', function (Blueprint $table) {
            $table->dropColumn(['nomor_rekening', 'atas_nama']);
        });
    }
};
