<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * jenis_pembayaran (zakat/infak/kurban) terlalu kasar untuk alur pengajuan
 * dari chat -- jenis_detail simpan kategori aslinya (zakat_fitrah, zakat_maal,
 * infak, kurban, donasi_event) supaya notifikasi admin & pelaporan tetap jelas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_transfer', function (Blueprint $table) {
            $table->string('jenis_detail', 30)->nullable()->after('jenis_pembayaran');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi_transfer', function (Blueprint $table) {
            $table->dropColumn('jenis_detail');
        });
    }
};
