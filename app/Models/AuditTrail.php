<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditTrail extends Model
{
    protected $table = 'audit_trail';

    protected $fillable = [
        'entitas',
        'entitas_id',
        'aksi',
        'pelaku_id',
        'detail_perubahan',
    ];

    protected $casts = [
        'detail_perubahan' => 'array',
        'created_at' => 'datetime',
    ];

    public $timestamps = false;

    /**
     * Relationship: Audit trail belongs to User (pelaku)
     */
    public function pelaku()
    {
        return $this->belongsTo(User::class, 'pelaku_id');
    }
}
