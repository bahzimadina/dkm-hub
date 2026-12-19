<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Konfigurasi integrasi pihak ketiga (FR-ADM-02).
 * Lihat App\Services\IntegrationConfigService — kolom value berisi
 * ciphertext AES (is_encrypted=true) atau plaintext setting non-rahasia.
 */
class IntegrationConfig extends Model
{
    protected $table = 'integration_configs';

    protected $fillable = [
        'key',
        'value',
        'is_encrypted',
        'description',
    ];

    protected $casts = [
        'is_encrypted' => 'boolean',
    ];
}
