<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kaitan transaksi kas ↔ agenda/event (2026-09-21).
 *
 * Sebelumnya rekap keuangan per event menebak lewat `kategori LIKE '%nama event%'`
 * (rapuh, dan langsung rusak begitu kategori dinormalisasi). Sumber SAHABAT
 * sebenarnya menyimpan rujukan kegiatan di tiap transaksi (`activityId`).
 * Kolom ini menyimpan kaitan itu secara eksplisit.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kas_transaksi') && ! Schema::hasColumn('kas_transaksi', 'event_id')) {
            Schema::table('kas_transaksi', function (Blueprint $table) {
                $table->unsignedBigInteger('event_id')->nullable()->after('akun_id');
                $table->index('event_id', 'kas_transaksi_event_id_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kas_transaksi') && Schema::hasColumn('kas_transaksi', 'event_id')) {
            Schema::table('kas_transaksi', function (Blueprint $table) {
                $table->dropIndex('kas_transaksi_event_id_index');
                $table->dropColumn('event_id');
            });
        }
    }
};
