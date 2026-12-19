<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PARITAS DB LIVE — tabel `zakat` & `transaksi_transfer` sebelumnya hanya
 * ada di db-dkm.sql (tanpa migration) sehingga fresh install & env test
 * sqlite gagal. Dibuat portabel (string pengganti enum, sqlite aman).
 * Mengikuti skema akhir live + fitur v1.1 (two-step payment, kolom nullable).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('transaksi_transfer')) {
            Schema::create('transaksi_transfer', function (Blueprint $table) {
                $table->id();
                $table->string('jenis_pembayaran', 20);            // zakat | infak | kurban
                $table->decimal('nominal', 15, 2);
                $table->string('kode_unik', 3);
                $table->string('rekening_tujuan', 150);
                $table->dateTime('waktu_transaksi')->nullable();   // dua-langkah: diisi saat upload bukti
                $table->string('nomor_referensi', 100)->nullable()->unique();
                $table->string('bukti_transfer_url', 255)->nullable();
                $table->string('status_verifikasi', 20)->default('pending'); // pending|terverifikasi|ditolak
                $table->text('catatan_verifikasi')->nullable();
                $table->unsignedBigInteger('overridden_by')->nullable();
                $table->timestamp('overridden_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('zakat')) {
            Schema::create('zakat', function (Blueprint $table) {
                $table->id();
                $table->string('jenis', 10);                       // fitrah | maal
                $table->string('nama_jiwa_keluarga', 150);
                $table->decimal('nominal', 15, 2)->nullable();
                $table->decimal('berat_beras_kg', 10, 2)->nullable();
                $table->date('tanggal');
                $table->text('alamat')->nullable();                // FR-ZKT-09
                $table->unsignedBigInteger('transaksi_transfer_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('zakat');
        Schema::dropIfExists('transaksi_transfer');
    }
};
