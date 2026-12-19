<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KasAuditLog extends Model
{
    protected $table = 'kas_audit_log';

    // Hanya ada created_at (tidak ada updated_at)
    const UPDATED_AT = null;

    protected $fillable = [
        'kas_transaksi_id',
        'aksi',
        'keterangan_log',
        'dilakukan_oleh',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /** Relasi ke transaksi kas */
    public function transaksi()
    {
        return $this->belongsTo(KasTransaksi::class, 'kas_transaksi_id');
    }

    /** Relasi ke user yang melakukan aksi */
    public function pelaku()
    {
        return $this->belongsTo(User::class, 'dilakukan_oleh');
    }
}
