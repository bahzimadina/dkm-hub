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
        if (!Schema::hasTable('kurban')) {
            Schema::create('kurban', function (Blueprint $table) {
                $table->id();
                $table->string('tracking_code', 50)->unique();
                $table->string('jenis_hewan', 30);
                $table->string('tipe_paket', 30);
                $table->decimal('nominal', 15, 2)->default(0);
                $table->string('atas_nama', 150);
                $table->string('opsi_daging', 50)->default('diserahkan');
                $table->string('status', 50)->default('pendaftaran');
                $table->dateTime('waktu_pendaftaran')->nullable();
                $table->dateTime('waktu_tiba')->nullable();
                $table->dateTime('waktu_sembelih')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
            });
        }

        if (!Schema::hasTable('mustahik')) {
            Schema::create('mustahik', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 150);
                $table->string('kategori', 50)->default('fakir');
                $table->string('kontak', 30)->nullable();
                $table->integer('tanggungan')->default(1);
                $table->text('alamat')->nullable();
                $table->string('status', 50)->default('terverifikasi');
                $table->unsignedBigInteger('created_by')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mustahik');
        Schema::dropIfExists('kurban');
    }
};
