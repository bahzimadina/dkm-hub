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
        if (!Schema::hasTable('petugas_jumatan')) {
            Schema::create('petugas_jumatan', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 100);
                $table->enum('jabatan', ['imam', 'khatib', 'muazin', 'bilal']);
                $table->string('foto_url', 255)->nullable();
                $table->string('kontak', 30)->nullable();
                $table->date('tanggal_jadwal');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('petugas_jumatan');
    }
};
