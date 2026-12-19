<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penerima kurban dari JAMA'AH MUKIM (2026-09-22).
 *
 * Sebelumnya pembagian daging kurban hanya membaca tabel `mustahik`
 * (`KurbanDistribusiService`), sehingga warga mukim (tabel `jemaah`, hasil
 * migrasi CMS SAHABAT) tidak pernah ikut menerima jatah / kupon.
 *
 * Migrasi ini:
 *  1. `kurban_kupon.jemaah_id`  — penerima kupon boleh jemaah mukim.
 *  2. `distribusi_daging.jemaah_id` — catatan pembagian daging untuk jemaah.
 *  3. `mustahik_id` di kedua tabel jadi NULLABLE (kupon/penerimaan jemaah murni).
 *  4. `distribusi_daging.berat_daging_gram` NULLABLE + default 0
 *     (dulu NOT NULL tanpa default → penukaran kupon berujung
 *     `SQLSTATE[23000] Column 'berat_daging_gram' cannot be null`).
 *  5. `jemaah.status_penerimaan_kupon` — paritas status dengan mustahik.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kurban_kupon')) {
            if (! Schema::hasColumn('kurban_kupon', 'jemaah_id')) {
                Schema::table('kurban_kupon', function (Blueprint $table) {
                    $table->unsignedBigInteger('jemaah_id')->nullable()->after('mustahik_id')->index();
                });
            }
            Schema::table('kurban_kupon', function (Blueprint $table) {
                $table->unsignedBigInteger('mustahik_id')->nullable()->change();
            });
        }

        if (Schema::hasTable('distribusi_daging')) {
            if (! Schema::hasColumn('distribusi_daging', 'jemaah_id')) {
                Schema::table('distribusi_daging', function (Blueprint $table) {
                    $table->unsignedBigInteger('jemaah_id')->nullable()->after('mustahik_id')->index();
                });
            }
            if (! Schema::hasColumn('distribusi_daging', 'keterangan')) {
                Schema::table('distribusi_daging', function (Blueprint $table) {
                    $table->string('keterangan', 120)->nullable()->after('waktu_distribusi');
                });
            }
            Schema::table('distribusi_daging', function (Blueprint $table) {
                $table->unsignedBigInteger('mustahik_id')->nullable()->change();
                $table->decimal('berat_daging_gram', 10, 2)->nullable()->default(0)->change();
            });
        }

        if (Schema::hasTable('jemaah') && ! Schema::hasColumn('jemaah', 'status_penerimaan_kupon')) {
            Schema::table('jemaah', function (Blueprint $table) {
                $table->enum('status_penerimaan_kupon', ['belum_terima', 'sudah_terima', 'menunggu_verifikasi'])
                    ->default('belum_terima')
                    ->after('status_mukim');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('jemaah') && Schema::hasColumn('jemaah', 'status_penerimaan_kupon')) {
            Schema::table('jemaah', function (Blueprint $table) {
                $table->dropColumn('status_penerimaan_kupon');
            });
        }

        if (Schema::hasTable('distribusi_daging')) {
            Schema::table('distribusi_daging', function (Blueprint $table) {
                $table->decimal('berat_daging_gram', 10, 2)->nullable(false)->change();
                $table->unsignedBigInteger('mustahik_id')->nullable(false)->change();
                if (Schema::hasColumn('distribusi_daging', 'keterangan')) {
                    $table->dropColumn('keterangan');
                }
                if (Schema::hasColumn('distribusi_daging', 'jemaah_id')) {
                    $table->dropColumn('jemaah_id');
                }
            });
        }

        if (Schema::hasTable('kurban_kupon')) {
            Schema::table('kurban_kupon', function (Blueprint $table) {
                $table->unsignedBigInteger('mustahik_id')->nullable(false)->change();
                if (Schema::hasColumn('kurban_kupon', 'jemaah_id')) {
                    $table->dropColumn('jemaah_id');
                }
            });
        }
    }
};
