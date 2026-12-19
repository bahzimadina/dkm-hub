<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FR-ADM-02 / TECH §5.7 + Bagian 6 — IntegrationConfigService.
 *
 * Menyimpan konfigurasi integrasi pihak ketiga:
 *   - nilai NON-RAHASIA (whatsapp.aktif, mode grup, ...) → plaintext
 *   - nilai RAHASIA (API key gateway & verifikasi) → terenkripsi
 *     AES-256-CBC via Laravel Crypt (APP_KEY), lihat IntegrationConfigService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_configs', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->boolean('is_encrypted')->default(false);
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_configs');
    }
};
