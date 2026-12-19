<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Log antrean pesan broadcast WhatsApp (FR-WA-03 / TECH §4.2).
 * status: queued → sent | failed (diproses App\Jobs\KirimBroadcastWhatsapp).
 */
class BroadcastLog extends Model
{
    protected $table = 'broadcast_log';

    protected $fillable = [
        'jadwal_reminder_id',
        'nomor_tujuan',
        'pesan',
        'status',
        'attempts',
        'dikirim_pada',
        'sumber',
        'tipe_target',
        'grup_jid',
        'pesan_id',
        'error_msg',
    ];

    protected $casts = [
        'attempts'      => 'integer',
        'dikirim_pada'  => 'datetime',
        'jadwal_reminder_id' => 'integer',
    ];
}
