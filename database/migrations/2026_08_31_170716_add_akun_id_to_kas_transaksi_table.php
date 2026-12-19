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
        if (Schema::hasTable('kas_transaksi')) {
            Schema::table('kas_transaksi', function (Blueprint $table) {
                $table->foreignId('akun_id')->nullable()->constrained('kas_akuns')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('kas_transaksi')) {
            Schema::table('kas_transaksi', function (Blueprint $table) {
                $table->dropForeign(['akun_id']);
                $table->dropColumn('akun_id');
            });
        }
    }
};
