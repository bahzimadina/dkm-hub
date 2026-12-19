<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Override pembagian daging & jatah per jiwa PER EKOR KURBAN (2026-09-23).
 *
 * Sebelumnya parameter pembagian daging hanya GLOBAL (Pengaturan Sistem:
 * `kurban.hak.sepertiga_persen`, `kurban.hak.paha_cap_kg`) dan `berat_bersih`
 * tidak punya input di UI mana pun, sehingga 16/17 kurban berat bersihnya kosong
 * dan jatah per penerima tak bisa dihitung.
 *
 * Kolom baru (semua nullable = pakai setelan global bila kosong):
 *  - `hak_persen`          : % hak pekurban untuk opsi "sepertiga" (override global)
 *  - `hak_paha_cap_kg`     : batas kg hak pekurban untuk opsi "paha" (override global)
 *  - `jatah_per_jiwa_gram` : jatah per JIWA manual; bila diisi, jatah kupon penerima
 *                            = nilai ini × jumlah tanggungan (min 1), menggantikan
 *                            pembagian rata (berat bersih ÷ jumlah penerima).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kurban')) {
            return;
        }

        Schema::table('kurban', function (Blueprint $table) {
            if (! Schema::hasColumn('kurban', 'hak_persen')) {
                $table->decimal('hak_persen', 5, 2)->nullable()->after('organ_detail');
            }
            if (! Schema::hasColumn('kurban', 'hak_paha_cap_kg')) {
                $table->decimal('hak_paha_cap_kg', 6, 2)->nullable()->after('hak_persen');
            }
            if (! Schema::hasColumn('kurban', 'jatah_per_jiwa_gram')) {
                $table->unsignedInteger('jatah_per_jiwa_gram')->nullable()->after('hak_paha_cap_kg');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('kurban')) {
            return;
        }

        Schema::table('kurban', function (Blueprint $table) {
            foreach (['jatah_per_jiwa_gram', 'hak_paha_cap_kg', 'hak_persen'] as $kolom) {
                if (Schema::hasColumn('kurban', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
