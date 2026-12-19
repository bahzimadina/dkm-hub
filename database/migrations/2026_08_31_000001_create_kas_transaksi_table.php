<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema tabel kas_transaksi (diangkat dari database live agar dapat
 * direplikasi pada environment test / instalasi baru).
 *
 * Dijaga dengan hasTable() supaya aman di database live yang sudah memiliki
 * tabel ini (migrate tidak akan gagal / tidak menduplikasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kas_transaksi')) {
            return;
        }

        Schema::create('kas_transaksi', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->enum('kategori', ['pemasukan', 'pengeluaran']);
            $table->decimal('nominal', 15, 2);
            $table->text('keterangan');
            $table->enum('tipe', ['pemasukan', 'pengeluaran'])->default('pemasukan');
            $table->string('lampiran_nota_url', 255)->nullable();
            $table->string('sumber', 50)->nullable();
            $table->enum('status_audit', ['normal', 'anomali'])->default('normal');
            $table->unsignedBigInteger('created_by');
            $table->index(['tanggal']);
            $table->index(['tipe']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kas_transaksi');
    }
};
