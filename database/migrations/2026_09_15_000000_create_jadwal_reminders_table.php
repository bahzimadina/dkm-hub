<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jadwal_reminders', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('jenis');
            $table->dateTime('waktu_kirim');
            $table->boolean('status_aktif')->default(true);
            $table->text('isi_pesan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_reminders');
    }
};
