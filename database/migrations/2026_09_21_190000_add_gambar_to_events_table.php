<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gambar agenda (2026-09-21) — permintaan owner saat migrasi SAHABAT.
 *
 * Sumber SAHABAT menyimpan foto kegiatan di `activities.photoUrls` (30 referensi,
 * 5 kegiatan). Tabel `events` belum punya kolom gambar, jadi ditambahkan:
 *   - `gambar_url` (sampul, dipakai kartu & halaman detail agenda publik)
 *   - `galeri` (JSON, foto sisanya supaya tidak ada berkas yang hilang)
 *
 * Isi kolom = PATH RELATIF (mengikuti pola `asset('storage/' . $path)` yang sudah dipakai
 * untuk lampiran kas & zakat), bukan URL penuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('events')) {
            return;
        }

        Schema::table('events', function (Blueprint $table) {
            if (! Schema::hasColumn('events', 'gambar_url')) {
                $table->string('gambar_url', 255)->nullable()->after('ringkasan');
            }
            if (! Schema::hasColumn('events', 'galeri')) {
                $table->json('galeri')->nullable()->after('gambar_url');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('events')) {
            return;
        }

        Schema::table('events', function (Blueprint $table) {
            $kolom = array_filter(['gambar_url', 'galeri'], fn ($k) => Schema::hasColumn('events', $k));
            if ($kolom) {
                $table->dropColumn(array_values($kolom));
            }
        });
    }
};
