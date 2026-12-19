<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Valuasi BERAS zakat fitrah per transaksi (2026-09-23).
 *
 * Masalah nyata yang dilaporkan owner: DKM menetapkan harga beras acuan
 * (mis. Rp 15.000/kg), tetapi ada muzakki yang berasnya bernilai lebih
 * (mis. Rp 20.000/kg) dan tidak punya cara menyatakannya — sistem hanya
 * mencatat berat (kg) dan memakai harga acuan global.
 *
 * Kolom baru (nullable, tidak mengubah data lama):
 *  - `harga_beras_per_kg` : nilai beras per kg YANG DIAKUI untuk transaksi ini
 *                           (hasil kesepakatan muzakki & amil / input muzakki)
 *  - `nilai_beras`        : harga_beras_per_kg × berat_beras_kg (rupiah),
 *                           disimpan agar mudah ditampilkan & dilaporkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('zakat')) {
            return;
        }

        Schema::table('zakat', function (Blueprint $table) {
            if (! Schema::hasColumn('zakat', 'harga_beras_per_kg')) {
                $table->decimal('harga_beras_per_kg', 12, 2)->nullable()->after('berat_beras_kg');
            }
            if (! Schema::hasColumn('zakat', 'nilai_beras')) {
                $table->decimal('nilai_beras', 15, 2)->nullable()->after('harga_beras_per_kg');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('zakat')) {
            return;
        }

        Schema::table('zakat', function (Blueprint $table) {
            foreach (['nilai_beras', 'harga_beras_per_kg'] as $kolom) {
                if (Schema::hasColumn('zakat', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
