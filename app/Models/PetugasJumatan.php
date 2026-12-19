<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use App\Observers\PetugasJumatanObserver;

#[ObservedBy([PetugasJumatanObserver::class])]
class PetugasJumatan extends Model
{
    // Nama tabel di database db-dkm
    protected $table = 'petugas_jumatan';

    // Matikan timestamps otomatis karena tabel tidak memiliki kolom created_at/updated_at
    public $timestamps = false;

    // Kolom yang dapat diisi secara massal (Mass Assignment)
    protected $fillable = [
        'nama',
        'jabatan',
        'foto_url',
        'kontak',
        'tanggal_jadwal',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::observe(PetugasJumatanObserver::class);
    }
}