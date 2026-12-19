<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShohibulQurban extends Model
{
    protected $table = 'shohibul_qurban';
    public $timestamps = false;
    protected $guarded = ['id'];

    public function jenisHewan()
    {
        return $this->belongsTo(JenisHewanKurban::class, 'jenis_hewan_id');
    }

    public function permintaanBagianDaging()
    {
        return $this->hasOne(PermintaanBagianDaging::class, 'shohibul_qurban_id');
    }

    public function transaksiTransfer()
    {
        return $this->belongsTo(TransaksiTransfer::class, 'transaksi_transfer_id');
    }
}