<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Make bukti_transfer_url, waktu_transaksi, and nomor_referensi nullable
     * for two-step flow (Step 1: payment request, Step 2: upload bukti + OCR)
     */
    public function up(): void
    {
        if (! Schema::hasTable('transaksi_transfer')) {
            return; // tabel legacy belum ada (mis. env test) — skip aman
        }

        Schema::table('transaksi_transfer', function (Blueprint $table) {
            if (! Schema::hasColumn('transaksi_transfer', 'bukti_transfer_url')) {
                $table->string('bukti_transfer_url', 255)->nullable();
            } else {
                $table->string('bukti_transfer_url', 255)->nullable()->change();
            }
            if (Schema::hasColumn('transaksi_transfer', 'waktu_transaksi')) {
                $table->dateTime('waktu_transaksi')->nullable()->change();
            }
            if (Schema::hasColumn('transaksi_transfer', 'nomor_referensi')) {
                $table->string('nomor_referensi', 100)->nullable()->change();
            }
        });

        // Existing UNIQUE constraint on nomor_referensi is preserved
        // MySQL allows multiple NULL values in UNIQUE columns
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tidak dibalik (nullable berisi data NULL).
    }
};
