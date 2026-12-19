<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('zakat') && !Schema::hasColumn('zakat', 'status_verifikasi')) {
            Schema::table('zakat', function (Blueprint $table) {
                $table->string('status_verifikasi', 20)->default('menunggu')->after('created_by');
            });

            // Standardize legacy data: existing rows are set to terverifikasi
            DB::table('zakat')->whereNull('status_verifikasi')->orWhere('status_verifikasi', '')->update(['status_verifikasi' => 'terverifikasi']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('zakat') && Schema::hasColumn('zakat', 'status_verifikasi')) {
            Schema::table('zakat', function (Blueprint $table) {
                $table->dropColumn('status_verifikasi');
            });
        }
    }
};
