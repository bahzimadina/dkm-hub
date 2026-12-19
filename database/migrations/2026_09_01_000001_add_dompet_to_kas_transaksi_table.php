<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fix BUG A2 (2026-09-01):
 * - Kolom kas_transaksi.dompet_id sempat dibuat manual di DB live (NOT NULL
 *   tanpa default) TANPA migration -> semua insert programatik (API/bot)
 *   gagal 500 SQLSTATE 1364. Migration ini melengkapi yang hilang + backfill.
 * - Guard hasColumn agar aman di semua environment.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Pastikan kolom dompet_id ada (fresh install).
        if (! Schema::hasColumn('kas_transaksi', 'dompet_id')) {
            Schema::table('kas_transaksi', function (Blueprint $table) {
                $table->foreignId('dompet_id')->nullable()->constrained('kas_dompet')->nullOnDelete();
            });
        }

        // 2. Seed dompet default bila kosong (agar jalur API punya target).
        if (DB::table('kas_dompet')->count() === 0) {
            DB::table('kas_dompet')->insert([
                'nama_dompet' => 'Kas Tunai',
                'tipe_akun'   => 'tunai',
                'keterangan'  => 'Dompet default (seed otomatis fix BUG A2)',
                'is_active'   => 1,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        // 3. Backfill transaksi lama yang dompet_id-nya 0/NULL ke dompet pertama.
        $defaultId = DB::table('kas_dompet')->orderBy('id')->value('id');
        if ($defaultId) {
            DB::table('kas_transaksi')
                ->whereNull('dompet_id')
                ->orWhere('dompet_id', 0)
                ->update(['dompet_id' => $defaultId]);
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom/backfill — aman & reversible manual.
    }
};
