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
     * FR-ZKT-08: Tabel pengaturan untuk parameter dinamis kalkulator zakat maal
     */
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            return;
        }

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value');
            $table->string('category', 50)->default('general');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index('category');
        });

        // FR-ZKT-08: Default values untuk kalkulator zakat maal
        // Nilai diambil dari hardcode yang ada di view create.blade.php
        $defaultSettings = [
            [
                'key' => 'zakat_maal_nisab_gram',
                'value' => '85',
                'category' => 'zakat_maal',
                'description' => 'Nisab emas dalam gram untuk menentukan wajib zakat maal',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'zakat_maal_harga_emas_per_gram',
                'value' => '1000000',
                'category' => 'zakat_maal',
                'description' => 'Harga emas per gram dalam rupiah',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'zakat_maal_persentase',
                'value' => '2.5',
                'category' => 'zakat_maal',
                'description' => 'Persentase zakat maal yang harus dibayarkan',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($defaultSettings as $setting) {
            DB::table('settings')->insert($setting);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
