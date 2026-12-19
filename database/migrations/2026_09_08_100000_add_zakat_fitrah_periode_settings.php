<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * FR-ZKT-07 #86: Add Zakat Fitrah period settings
     * This migration only inserts key-value pairs into existing settings table.
     * Required for fresh database setup to enable period validation feature.
     */
    public function up(): void
    {
        $settings = [
            [
                'key' => 'zakat_fitrah_periode_mulai',
                'value' => '',
                'category' => 'zakat_fitrah',
                'description' => 'Tanggal mulai periode penerimaan Zakat Fitrah (format: YYYY-MM-DD)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'zakat_fitrah_periode_selesai',
                'value' => '',
                'category' => 'zakat_fitrah',
                'description' => 'Tanggal selesai periode penerimaan Zakat Fitrah (format: YYYY-MM-DD)',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($settings as $setting) {
            // Only insert if not exists
            $exists = DB::table('settings')->where('key', $setting['key'])->exists();
            if (!$exists) {
                DB::table('settings')->insert($setting);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('settings')->whereIn('key', [
            'zakat_fitrah_periode_mulai',
            'zakat_fitrah_periode_selesai',
        ])->delete();
    }
};
