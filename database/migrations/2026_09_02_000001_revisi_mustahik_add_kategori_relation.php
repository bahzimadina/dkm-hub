<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * FR-KRB-06: Revisi Mustahik dengan relasi dinamis ke kategori_mustahik
     * SAFE & IDEMPOTENT: Dapat dijalankan ulang pada database partial migration
     */
    public function up(): void
    {
        // Pastikan tabel kategori_mustahik sudah ada
        if (!Schema::hasTable('kategori_mustahik')) {
            throw new \Exception('Tabel kategori_mustahik harus ada sebelum migration ini dijalankan.');
        }

        if (!Schema::hasTable('mustahik')) {
            throw new \Exception('Tabel mustahik harus ada sebelum migration ini dijalankan.');
        }

        // STEP 1: Pastikan kategori default tersedia (Fakir, Miskin, Organisasi)
        $this->ensureDefaultKategori();

        // STEP 2: Tambah kolom baru hanya jika belum ada (idempotent)
        Schema::table('mustahik', function (Blueprint $table) {
            if (!Schema::hasColumn('mustahik', 'kode_kupon')) {
                $table->string('kode_kupon', 20)->nullable()->after('id');
            }

            if (!Schema::hasColumn('mustahik', 'kategori_mustahik_id')) {
                $table->unsignedBigInteger('kategori_mustahik_id')->nullable()->after('kategori');
            }

            if (!Schema::hasColumn('mustahik', 'status_penerimaan_kupon')) {
                $table->enum('status_penerimaan_kupon', ['belum_terima', 'sudah_terima', 'menunggu_verifikasi'])
                    ->default('belum_terima')
                    ->after('status');
            }
        });

        // STEP 3: Backfill kode_kupon untuk data yang masih NULL
        $this->backfillKodeKupon();

        // STEP 4: Migrasi data lama - mapping kategori string ke kategori_mustahik_id
        $this->backfillKategoriMustahikId();

        // STEP 5: Validasi tidak ada NULL sebelum ALTER TABLE
        $nullCount = DB::table('mustahik')->whereNull('kategori_mustahik_id')->count();
        if ($nullCount > 0) {
            throw new \Exception("Masih ada {$nullCount} record dengan kategori_mustahik_id NULL. Backfill gagal. Periksa data kategori_mustahik.");
        }

        // STEP 6: Tambah unique constraint pada kode_kupon jika belum ada
        if (DB::getDriverName() === 'mysql') {
            $this->addUniqueConstraintKodeKupon();
        } else {
            // sqlite: langsung coba via Schema; abaikan bila index sudah ada.
            try {
                Schema::table('mustahik', function (Blueprint $table) {
                    $table->unique('kode_kupon');
                });
            } catch (\Throwable $e) {
                // index sudah ada — aman
            }
        }

        // STEP 7: Ubah kategori_mustahik_id menjadi NOT NULL (MySQL live only)
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE mustahik MODIFY kategori_mustahik_id BIGINT UNSIGNED NOT NULL');
        }

        // STEP 8: Tambah foreign key hanya jika belum ada
        if (DB::getDriverName() === 'mysql') {
            $this->addForeignKeyIfNotExists();
        } else {
            try {
                Schema::table('mustahik', function (Blueprint $table) {
                    $table->foreign('kategori_mustahik_id')
                        ->references('id')
                        ->on('kategori_mustahik')
                        ->onDelete('restrict');
                });
            } catch (\Throwable $e) {
                // FK sudah ada / tidak didukung — aman
            }
        }
    }

    /**
     * Pastikan kategori default tersedia
     */
    private function ensureDefaultKategori(): void
    {
        $defaults = ['Fakir', 'Miskin', 'Organisasi'];

        foreach ($defaults as $nama) {
            $exists = DB::table('kategori_mustahik')->where('nama', $nama)->exists();

            if (!$exists) {
                DB::table('kategori_mustahik')->insert([
                    'nama' => $nama,
                    'status' => 'aktif',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                echo "Kategori '{$nama}' berhasil ditambahkan.\n";
            }
        }
    }

    /**
     * Backfill kode_kupon untuk data yang masih NULL atau kosong
     */
    private function backfillKodeKupon(): void
    {
        $mustahiks = DB::table('mustahik')
            ->where(function($q) {
                $q->whereNull('kode_kupon')
                  ->orWhere('kode_kupon', '');
            })
            ->get();

        foreach ($mustahiks as $mustahik) {
            $kodeKupon = 'MST-' . str_pad($mustahik->id, 6, '0', STR_PAD_LEFT);

            // Cek apakah kode sudah digunakan (edge case)
            $exists = DB::table('mustahik')
                ->where('kode_kupon', $kodeKupon)
                ->where('id', '!=', $mustahik->id)
                ->exists();

            if ($exists) {
                // Jika sudah ada, gunakan timestamp
                $kodeKupon = 'MST-' . time() . '-' . $mustahik->id;
            }

            DB::table('mustahik')
                ->where('id', $mustahik->id)
                ->update(['kode_kupon' => $kodeKupon]);
        }
    }

    /**
     * Backfill kategori_mustahik_id dari kategori lama
     */
    private function backfillKategoriMustahikId(): void
    {
        // Mapping kategori lama ke kategori baru (case-insensitive, trimmed)
        $kategoriMapping = [
            'fakir' => 'Fakir',
            'miskin' => 'Miskin',
            'dhuafa' => 'Miskin',
            'other' => 'Organisasi',
        ];

        $mustahiks = DB::table('mustahik')->whereNull('kategori_mustahik_id')->get();

        foreach ($mustahiks as $mustahik) {
            $kategoriLama = strtolower(trim($mustahik->kategori));
            $kategoriNama = $kategoriMapping[$kategoriLama] ?? 'Organisasi';

            // Cari kategori aktif
            $kategori = DB::table('kategori_mustahik')
                ->where('nama', $kategoriNama)
                ->where('status', 'aktif')
                ->first();

            // Fallback: ambil kategori aktif apapun jika target tidak ditemukan
            if (!$kategori) {
                $kategori = DB::table('kategori_mustahik')
                    ->where('status', 'aktif')
                    ->orderBy('id')
                    ->first();
            }

            if ($kategori) {
                DB::table('mustahik')
                    ->where('id', $mustahik->id)
                    ->update(['kategori_mustahik_id' => $kategori->id]);
            } else {
                throw new \Exception("Tidak ada kategori_mustahik aktif yang tersedia untuk backfill. Mustahik ID: {$mustahik->id}");
            }
        }
    }

    /**
     * Tambah unique constraint pada kode_kupon jika belum ada
     */
    private function addUniqueConstraintKodeKupon(): void
    {
        $indexes = DB::select("SHOW INDEX FROM mustahik WHERE Column_name = 'kode_kupon'");

        $hasUnique = false;
        foreach ($indexes as $index) {
            if ($index->Non_unique == 0) {
                $hasUnique = true;
                break;
            }
        }

        if (!$hasUnique) {
            Schema::table('mustahik', function (Blueprint $table) {
                $table->unique('kode_kupon');
            });
        }
    }

    /**
     * Tambah foreign key jika belum ada
     */
    private function addForeignKeyIfNotExists(): void
    {
        $fks = DB::select("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'mustahik'
            AND COLUMN_NAME = 'kategori_mustahik_id'
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ");

        if (empty($fks)) {
            Schema::table('mustahik', function (Blueprint $table) {
                $table->foreign('kategori_mustahik_id')
                    ->references('id')
                    ->on('kategori_mustahik')
                    ->onDelete('restrict'); // Prevent deleting kategori yang masih digunakan
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop foreign key jika ada (MySQL: introspect dulu)
        if (DB::getDriverName() === 'mysql') {
            $fks = DB::select("
                SELECT CONSTRAINT_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                AND TABLE_NAME = 'mustahik'
                AND COLUMN_NAME = 'kategori_mustahik_id'
                AND REFERENCED_TABLE_NAME IS NOT NULL
            ");

            if (!empty($fks)) {
                Schema::table('mustahik', function (Blueprint $table) use ($fks) {
                    $table->dropForeign([$fks[0]->CONSTRAINT_NAME]);
                });
            }
        }

        // Drop columns jika ada
        Schema::table('mustahik', function (Blueprint $table) {
            if (Schema::hasColumn('mustahik', 'kode_kupon')) {
                $table->dropUnique(['kode_kupon']);
                $table->dropColumn('kode_kupon');
            }
            if (Schema::hasColumn('mustahik', 'kategori_mustahik_id')) {
                $table->dropColumn('kategori_mustahik_id');
            }
            if (Schema::hasColumn('mustahik', 'status_penerimaan_kupon')) {
                $table->dropColumn('status_penerimaan_kupon');
            }
        });
    }
};
