<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $table = 'events';

    protected $fillable = [
        'nama',
        'jenis',
        'kategori',
        'label',
        'tanggal_mulai',
        'tanggal_selesai',
        'tanggal_penyembelihan',
        'lokasi',
        'highlight',
        'ringkasan',
        'deskripsi',
        'status',
        'tampil_di_publik',
        'gambar_url',
        'galeri',
    ];

    protected $casts = [
        'galeri' => 'array',
        'tanggal_mulai' => 'datetime',
        'tanggal_selesai' => 'datetime',
        'deskripsi' => 'string',
        'tampil_di_publik' => 'boolean',
    ];

    protected $attributes = [
        'status' => 'aktif',
        'tampil_di_publik' => false,
    ];

    /**
     * Scope query untuk event yang berstatus aktif, diizinkan tampil di publik,
     * dan belum kedaluwarsa/selesai.
     */
    public function scopeTampilPublik(Builder $query): Builder
    {
        $hariIni = now()->startOfDay();

        return $query->where('status', 'aktif')
            ->where('tampil_di_publik', true)
            ->where(function (Builder $q) use ($hariIni) {
                $q->where(function (Builder $q1) use ($hariIni) {
                    $q1->whereNotNull('tanggal_selesai')
                        ->where('tanggal_selesai', '>=', $hariIni);
                })->orWhere(function (Builder $q2) use ($hariIni) {
                    $q2->whereNull('tanggal_selesai')
                        ->whereNotNull('tanggal_mulai')
                        ->where('tanggal_mulai', '>=', $hariIni);
                });
            });
    }
}
