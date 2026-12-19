<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DB live broadcast_log dibuat manual (tanpa timestamps). Tambahkan
 * created_at/updated_at bila belum ada agar model Eloquent normal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('broadcast_log', function (Blueprint $table) {
            if (! Schema::hasColumn('broadcast_log', 'created_at')) {
                $table->timestamp('created_at')->nullable();
            }
            if (! Schema::hasColumn('broadcast_log', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('broadcast_log', function (Blueprint $table) {
            foreach (['created_at', 'updated_at'] as $kolom) {
                if (Schema::hasColumn('broadcast_log', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
