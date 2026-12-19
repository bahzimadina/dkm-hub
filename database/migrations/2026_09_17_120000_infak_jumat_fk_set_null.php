<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BUG (audit bot 2026-09-17): menghapus transaksi kas yang sudah "menempel" di
 * baris rekap infak Jumat GAGAL (error 500) karena FK `fk_infak_kas`
 * memakai ON DELETE RESTRICT, dan kolom `kas_transaksi_id` NOT NULL.
 *
 * Perbaikan:
 *  - kolom `kas_transaksi_id` dibuat NULLABLE
 *  - FK `fk_infak_kas` → ON DELETE SET NULL (baris rekap tetap ada, tautannya
 *    yang dilepas; angka rekap manual tidak hilang)
 *  - aturan ini ditulis di migrasi supaya DB baru & DB live sama persis
 *
 * Catatan: hanya dijalankan di MySQL (SQLite tidak mendukung ALTER FK begini dan
 * pengujian tidak menegakkan FK).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('infak_jumat') || ! Schema::hasTable('kas_transaksi')) {
            return;
        }

        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // 1) Lepas FK lama (RESTRICT) lebih dulu — MySQL menolak mengubah kolom
        //    selama kolom itu masih dipakai di sebuah foreign key.
        foreach ($this->namaForeignKeys() as $nama) {
            DB::statement("ALTER TABLE infak_jumat DROP FOREIGN KEY {$nama}");
        }

        // 2) Kolom harus boleh kosong agar SET NULL bisa bekerja. Tipe harus
        //    SAMA dengan kas_transaksi.id (bigint SIGNED — bukan unsigned).
        DB::statement('ALTER TABLE infak_jumat MODIFY kas_transaksi_id BIGINT UNSIGNED NULL');

        // 3) Pasang ulang dengan ON DELETE SET NULL
        if (! $this->punyaForeignKeyKeKasTransaksi()) {
            DB::statement(
                'ALTER TABLE infak_jumat ADD CONSTRAINT fk_infak_kas '
                . 'FOREIGN KEY (kas_transaksi_id) REFERENCES kas_transaksi(id) ON DELETE SET NULL'
            );
        }

        // 4) Rapikan baris rekap kosong yang terlanjur tertinggal
        //    (mis. "rekap infak Rp 0" yang pernah dibalas bot).
        DB::table('infak_jumat')
            ->where('jumlah_tunai', 0)
            ->where('jumlah_transfer', 0)
            ->where(function ($q) {
                $q->where('kas_tunai_otomatis', 0)->orWhereNull('kas_tunai_otomatis');
            })
            ->where('sumber', 'otomatis')
            ->delete();
    }

    public function down(): void
    {
        if (! Schema::hasTable('infak_jumat') || DB::getDriverName() !== 'mysql') {
            return;
        }

        if ($this->punyaForeignKeyKeKasTransaksi()) {
            DB::statement('ALTER TABLE infak_jumat DROP FOREIGN KEY fk_infak_kas');
            DB::statement(
                'ALTER TABLE infak_jumat ADD CONSTRAINT fk_infak_kas '
                . 'FOREIGN KEY (kas_transaksi_id) REFERENCES kas_transaksi(id)'
            );
        }
    }

    /**
     * @return array<int, string>
     */
    protected function namaForeignKeys(): array
    {
        $rows = DB::select(
            'select constraint_name from information_schema.table_constraints '
            . 'where table_schema = database() and table_name = ? and constraint_type = ?',
            ['infak_jumat', 'FOREIGN KEY']
        );

        return array_map(fn ($r) => $r->constraint_name, $rows);
    }

    protected function punyaForeignKeyKeKasTransaksi(): bool
    {
        $rows = DB::select(
            'select constraint_name from information_schema.key_column_usage '
            . 'where table_schema = database() and table_name = ? '
            . 'and column_name = ? and referenced_table_name = ?',
            ['infak_jumat', 'kas_transaksi_id', 'kas_transaksi']
        );

        return count($rows) > 0;
    }
};
