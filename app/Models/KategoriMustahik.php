<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriMustahik extends Model
{
    protected $table = 'kategori_mustahik';

    protected $fillable = [
        'nama',
        'deskripsi',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    /**
     * Relasi ke Mustahik
     */
    public function mustahiks()
    {
        return $this->hasMany(Mustahik::class, 'kategori_mustahik_id');
    }

    /**
     * Scope untuk kategori aktif
     */
    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }
}
