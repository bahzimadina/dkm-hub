<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel kas_audit_log.
     * Mencatat setiap perubahan/aksi pada transaksi kas: siapa, kapan, apa yang dilakukan.
     */
    public function up(): void
    {
        Schema::create('kas_audit_log', function (Blueprint $table) {
            $table->id();
            // Pakai bigInteger biasa (bukan foreignId) karena kas_transaksi.id
            // adalah bigint(20) non-unsigned (dibuat di luar Laravel migration)
            $table->bigInteger('kas_transaksi_id');
            $table->string('aksi', 50);            // created | edited | flagged | verified
            $table->string('keterangan_log')->nullable();
            $table->bigInteger('dilakukan_oleh')->nullable();
            $table->timestamp('created_at')->useCurrent();

            // Index untuk mempercepat query per transaksi
            $table->index('kas_transaksi_id');
            $table->index('dilakukan_oleh');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kas_audit_log');
    }
};

