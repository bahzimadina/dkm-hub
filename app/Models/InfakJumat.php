<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InfakJumat extends Model
{
    protected $table = 'infak_jumat';
    public $timestamps = false;
    protected $guarded = ['id'];

    public function kasTransaksi()
    {
        return $this->belongsTo(KasTransaksi::class, 'kas_transaksi_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Total tunai = setoran manual + catatan kas tunai otomatis.
     */
    public function getTotalTunaiAttribute(): float
    {
        return (float) ($this->jumlah_tunai ?? 0) + (float) ($this->kas_tunai_otomatis ?? 0);
    }

    /**
     * Total infak = total tunai + total transfer.
     */
    public function getTotalAttribute(): float
    {
        return $this->total_tunai + (float) ($this->jumlah_transfer ?? 0);
    }

    /**
     * Alias total_infak.
     */
    public function getTotalInfakAttribute(): float
    {
        return $this->total;
    }
}
