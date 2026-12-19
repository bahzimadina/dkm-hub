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
    Schema::table('events', function (Blueprint $table) {
        // Tambahin kolomnya (bikin nullable kalau opsional)
        $table->dateTime('tanggal_penyembelihan')->nullable()->after('tanggal_selesai');
    });
}

public function down(): void
{
    Schema::table('events', function (Blueprint $table) {
        $table->dropColumn('tanggal_penyembelihan');
    });
}
};
