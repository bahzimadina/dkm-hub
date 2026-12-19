<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2 migrasi SAHABAT (2026-09-21): tabel STAGING mentah.
 *
 * Semua dokumen Firestore hasil ekspor (~/qa/sahabat-data/*.json) ditampung dulu di sini
 * apa adanya (payload JSON) bersama status per baris. Tabel produksi (kas_transaksi,
 * zakat, jemaah, events) TIDAK disentuh sampai Fase 3 dijalankan dengan `--dry-run`
 * ditinjau dan `dkm:import-sahabat` benar-benar dijalankan.
 *
 * Alur status per baris: baru → imported (id_tujuan terisi) | dilewati | gagal (catatan).
 * Karena `doc_id` unik, mengulang impor staging aman (idempoten).
 */
return new class extends Migration
{
    /** Collection sumber → nama tabel staging. */
    private const STAGING = [
        'accounts'     => 'migrasi_sahabat_akun',
        'bankAccounts' => 'migrasi_sahabat_dompet',
        'incomes'      => 'migrasi_sahabat_kas_masuk',
        'expenditures' => 'migrasi_sahabat_kas_keluar',
        'zakat'        => 'migrasi_sahabat_zakat',
        'jemaah'       => 'migrasi_sahabat_jemaah',
        'activities'   => 'migrasi_sahabat_kegiatan',
        'settings'     => 'migrasi_sahabat_setting',
    ];

    public function up(): void
    {
        foreach (self::STAGING as $collection => $tabel) {
            if (Schema::hasTable($tabel)) {
                continue;
            }

            Schema::create($tabel, function (Blueprint $table) {
                $table->id();
                $table->string('doc_id', 120)->unique();      // id dokumen Firestore
                $table->json('payload');                      // dokumen apa adanya (hasil flatten)
                $table->enum('status', ['baru', 'dilewati', 'imported', 'gagal'])->default('baru');
                $table->string('id_tujuan', 60)->nullable();  // id baris hasil impor (jejak balik)
                $table->text('catatan')->nullable();          // alasan dilewati/gagal
                $table->timestamps();

                $table->index(['status']);
            });
        }

        // Catatan ekspor (jumlah per collection + angka kontrol) supaya bisa diaudit ulang.
        if (! Schema::hasTable('migrasi_sahabat_manifest')) {
            Schema::create('migrasi_sahabat_manifest', function (Blueprint $table) {
                $table->id();
                $table->string('collection', 60)->index();
                $table->unsignedInteger('baris')->nullable();
                $table->unsignedInteger('aggregation')->nullable();
                $table->unsignedInteger('kontrol_2026_09_21')->nullable();
                $table->string('status', 40)->nullable();      // OK | BEDA
                $table->string('sha256_16', 20)->nullable();
                $table->string('berkas', 255)->nullable();
                $table->timestamp('diekspor_pada')->nullable();
                $table->text('catatan')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::STAGING) as $tabel) {
            Schema::dropIfExists($tabel);
        }

        Schema::dropIfExists('migrasi_sahabat_manifest');
    }
};
