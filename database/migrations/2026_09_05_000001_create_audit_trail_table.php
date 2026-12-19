<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Create audit_trail table for logging manual overrides and important actions.
     * Safe for legacy database: checks if table exists first.
     */
    public function up(): void
    {
        if (!Schema::hasTable('audit_trail')) {
            Schema::create('audit_trail', function (Blueprint $table) {
                $table->id();
                $table->string('entitas', 100);              // 'transaksi_transfer'
                $table->unsignedBigInteger('entitas_id');   // Transfer ID
                $table->string('aksi', 100);                // 'OVERRIDE_VALIDASI'
                $table->unsignedBigInteger('pelaku_id');    // Admin user ID
                $table->json('detail_perubahan')->nullable(); // {status_lama, status_baru, catatan}
                $table->timestamp('created_at')->useCurrent();

                // Indexes
                $table->index(['entitas', 'entitas_id']);
                $table->index('pelaku_id');
                $table->index('created_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_trail');
    }
};
