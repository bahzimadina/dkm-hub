<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3 migrasi SAHABAT (2026-09-21) — tambahan skema yang dibutuhkan importer.
 *
 * 1. `kas_transaksi.sumber_ref` (unik, nullable): kunci idempotensi impor. Diisi
 *    "IN:<refNumber sumber>" / "OUT:<refNumber sumber>" (atau doc id bila ref kosong),
 *    supaya menjalankan ulang `dkm:import-sahabat` tidak pernah menggandakan baris.
 * 2. `zakat.jumlah_jiwa` + `zakat.bukti_transfer_url`: sumber SAHABAT menyimpan
 *    `details.fitrah.count` (jumlah jiwa) dan `proofUrl`; DKM Hub belum punya kolomnya.
 * 3. Tabel `jemaah` (keputusan owner 2026-09-21): menampung collection `jemaah` (104 baris)
 *    → nama, kontak (unik), alamat.
 *
 * Semua penambahan bersifat ADDITIVE (kolom nullable / tabel baru) — aman untuk data lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kas_transaksi') && ! Schema::hasColumn('kas_transaksi', 'sumber_ref')) {
            Schema::table('kas_transaksi', function (Blueprint $table) {
                $table->string('sumber_ref', 100)->nullable()->after('sumber');
                $table->unique('sumber_ref', 'kas_transaksi_sumber_ref_unique');
            });
        }

        if (Schema::hasTable('zakat')) {
            Schema::table('zakat', function (Blueprint $table) {
                if (! Schema::hasColumn('zakat', 'jumlah_jiwa')) {
                    $table->unsignedSmallInteger('jumlah_jiwa')->nullable()->after('berat_beras_kg');
                }
                if (! Schema::hasColumn('zakat', 'bukti_transfer_url')) {
                    $table->string('bukti_transfer_url', 255)->nullable()->after('transaksi_transfer_id');
                }
            });
        }

        if (! Schema::hasTable('jemaah')) {
            Schema::create('jemaah', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 150);
                $table->string('kontak', 30)->nullable()->unique();
                $table->text('alamat')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kas_transaksi') && Schema::hasColumn('kas_transaksi', 'sumber_ref')) {
            Schema::table('kas_transaksi', function (Blueprint $table) {
                $table->dropUnique('kas_transaksi_sumber_ref_unique');
                $table->dropColumn('sumber_ref');
            });
        }

        if (Schema::hasTable('zakat')) {
            Schema::table('zakat', function (Blueprint $table) {
                $kolom = array_filter(['jumlah_jiwa', 'bukti_transfer_url'], fn ($k) => Schema::hasColumn('zakat', $k));
                if ($kolom) {
                    $table->dropColumn(array_values($kolom));
                }
            });
        }

        Schema::dropIfExists('jemaah');
    }
};
