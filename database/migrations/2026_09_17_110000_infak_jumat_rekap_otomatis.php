<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Poin 2 audit bot (2026-09-17, pilihan owner: "otomatis dari kas tunai").
 *
 *  - `kas_transaksi.penanda`      → label eksplisit, mis. 'infak_jumat' (dipakai
 *                                    marbot/chat supaya rekap tidak menebak dari teks).
 *  - `infak_jumat.kas_tunai_otomatis` → tambahan infak tunai dari kas yang belum
 *                                    masuk rekap manual (dihitung ulang, bukan ditambah).
 *  - `infak_jumat.dihitung_pada`  → kapan hitung ulang terakhir dijalankan.
 *
 * Sekaligus MEMBUAT tabel `infak_jumat` bila belum ada: tabel ini dulu hanya ada
 * di DB live (tanpa migration) sehingga clone baru tidak bisa menjalankan fitur ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('infak_jumat')) {
            Schema::create('infak_jumat', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal');
                $table->decimal('jumlah_tunai', 15, 2)->default(0);
                $table->decimal('jumlah_transfer', 15, 2)->default(0);
                $table->decimal('kas_tunai_otomatis', 15, 2)->default(0);
                $table->string('sumber', 20)->default('manual');
                $table->timestamp('dihitung_pada')->nullable();
                $table->unsignedBigInteger('kas_transaksi_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
            });
        } else {
            Schema::table('infak_jumat', function (Blueprint $table) {
                if (! Schema::hasColumn('infak_jumat', 'kas_tunai_otomatis')) {
                    $table->decimal('kas_tunai_otomatis', 15, 2)->default(0)->after('jumlah_transfer');
                }

                if (! Schema::hasColumn('infak_jumat', 'sumber')) {
                    // 'manual' = diisi admin lewat halaman Jumatan (kas-nya TIDAK
                    // ikut dihitung otomatis); 'otomatis' = dibuat service rekap.
                    $table->string('sumber', 20)->default('manual')->after('kas_tunai_otomatis');
                }

                if (! Schema::hasColumn('infak_jumat', 'dihitung_pada')) {
                    $table->timestamp('dihitung_pada')->nullable()->after('sumber');
                }
            });
        }

        if (Schema::hasTable('kas_transaksi') && ! Schema::hasColumn('kas_transaksi', 'penanda')) {
            Schema::table('kas_transaksi', function (Blueprint $table) {
                $table->string('penanda', 50)->nullable()->after('sumber')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kas_transaksi') && Schema::hasColumn('kas_transaksi', 'penanda')) {
            Schema::table('kas_transaksi', function (Blueprint $table) {
                $table->dropColumn('penanda');
            });
        }

        if (Schema::hasTable('infak_jumat')) {
            Schema::table('infak_jumat', function (Blueprint $table) {
                if (Schema::hasColumn('infak_jumat', 'kas_tunai_otomatis')) {
                    $table->dropColumn('kas_tunai_otomatis');
                }

                if (Schema::hasColumn('infak_jumat', 'sumber')) {
                    $table->dropColumn('sumber');
                }

                if (Schema::hasColumn('infak_jumat', 'dihitung_pada')) {
                    $table->dropColumn('dihitung_pada');
                }
            });
        }
    }
};
