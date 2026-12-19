<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('zakat') || Schema::hasColumn('zakat', 'alamat')) {
            return;
        }

        Schema::table('zakat', function (Blueprint $table) {
            $table->text('alamat')->nullable();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('zakat') || ! Schema::hasColumn('zakat', 'alamat')) {
            return;
        }

        Schema::table('zakat', function (Blueprint $table) {
            $table->dropColumn('alamat');
        });
    }
};