<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Zakat extends Model
{
    // Nama tabel di database db-dkm
    protected $table = 'zakat';

    // Matikan timestamps otomatis
    public $timestamps = false;

    // Kolom yang diizinkan untuk diisi
    protected $fillable = [
        'jenis',
        'nama_jiwa_keluarga',
        'alamat',
        'nominal',
        'berat_beras_kg',
        'harga_beras_per_kg',
        'nilai_beras',
        'jumlah_jiwa',
        'tanggal',
        'transaksi_transfer_id',
        'bukti_transfer_url',
        'created_by',
        'status_verifikasi',
    ];

    protected $casts = [
        'berat_beras_kg'     => 'float',
        'harga_beras_per_kg' => 'float',
        'nilai_beras'        => 'float',
        'nominal'            => 'float',
    ];

    /**
     * Hitung & set nilai beras (harga × berat) dari atribut yang ada.
     * Dipakai controller agar konsisten di semua jalur input (publik, admin, bot).
     */
    public function sinkronNilaiBeras(): void
    {
        $harga = (float) $this->harga_beras_per_kg;
        $berat = (float) $this->berat_beras_kg;

        $this->nilai_beras = ($harga > 0 && $berat > 0)
            ? round($harga * $berat, 2)
            : null;
    }

    public function transaksiTransfer()
    {
        return $this->belongsTo(TransaksiTransfer::class, 'transaksi_transfer_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}