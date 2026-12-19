<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Add fields untuk Agenda Publik:
     * - kategori, label, lokasi untuk informasi tambahan
     * - highlight, ringkasan untuk preview card
     * - tampil_di_publik untuk visibility control
     */
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('kategori', 100)->nullable()->after('jenis');
            $table->string('label', 100)->nullable()->after('kategori');
            $table->string('lokasi', 255)->nullable()->after('tanggal_selesai');
            $table->string('highlight', 255)->nullable()->after('lokasi');
            $table->text('ringkasan')->nullable()->after('highlight');
            $table->boolean('tampil_di_publik')->default(false)->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['kategori', 'label', 'lokasi', 'highlight', 'ringkasan', 'tampil_di_publik']);
        });
    }
};
