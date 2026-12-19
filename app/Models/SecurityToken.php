<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Riwayat token keamanan (admin key / bridge secret) yang digenerate dari
 * halaman admin. Hanya hash yang disimpan — lihat SecurityTokenService
 * untuk generate/verifikasi, JANGAN query tabel ini langsung buat
 * mencocokkan token mentah di luar service itu.
 */
class SecurityToken extends Model
{
    protected $fillable = [
        'nama',
        'token_hash',
        'token_preview',
        'token_plain_enkripsi',
        'aktif',
        'dibuat_oleh',
        'dicabut_at',
    ];

    protected $casts = [
        'aktif' => 'boolean',
        'dicabut_at' => 'datetime',
    ];

    public function dibuatOleh()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
