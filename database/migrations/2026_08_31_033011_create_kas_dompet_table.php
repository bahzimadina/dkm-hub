<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kas_dompet', function (Blueprint $table) {
            $table->id();
            $table->string('nama_dompet');
            $table->enum('tipe_akun', ['tunai', 'rekening', 'kencleng', 'digital'])->default('tunai');
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seed Dompet Utama untuk transaksi existing
        $defaultDompetId = DB::table('kas_dompet')->insertGetId([
            'nama_dompet' => 'Kas Utama (Tunai)',
            'tipe_akun' => 'tunai',
            'keterangan' => 'Dompet utama/tunai default untuk transaksi kas lama.',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('kas_transaksi', function (Blueprint $table) use ($defaultDompetId) {
            // Add dompet_id field and default to $defaultDompetId temporarily
            $table->foreignId('dompet_id')->default($defaultDompetId)->constrained('kas_dompet')->onDelete('cascade');
        });
        
        // Remove default on database level after migration.
        // Hanya MySQL yang mendukung sintaks ALTER ... DROP DEFAULT;
        // SQLite (env test) akan gagal — guard by driver.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE kas_transaksi ALTER COLUMN dompet_id DROP DEFAULT');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kas_transaksi', function (Blueprint $table) {
            $table->dropForeign(['dompet_id']);
            $table->dropColumn('dompet_id');
        });

        Schema::dropIfExists('kas_dompet');
    }
};
