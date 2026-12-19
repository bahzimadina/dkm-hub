<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KasAkun extends Model
{
    protected $table = 'kas_akuns';

    protected $fillable = [
        'kode',
        'nama',
        'kategori',
    ];

    public function transaksi()
    {
        return $this->hasMany(KasTransaksi::class, 'akun_id');
    }
}
