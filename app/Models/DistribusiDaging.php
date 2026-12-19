<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistribusiDaging extends Model
{
    protected $table = 'distribusi_daging';

    public $timestamps = false;

    protected $fillable = [
        'kurban_id',
        'mustahik_id',
        'jemaah_id',
        'berat_daging_gram',
        'waktu_distribusi',
        'keterangan',
    ];

    protected $casts = [
        'berat_daging_gram' => 'decimal:2',
        'waktu_distribusi'  => 'datetime',
    ];

    public function kurban()
    {
        return $this->belongsTo(Kurban::class, 'kurban_id');
    }

    public function mustahik()
    {
        return $this->belongsTo(Mustahik::class, 'mustahik_id');
    }

    /** Penerima dari kalangan jemaah mukim (tabel `jemaah`). */
    public function jemaah()
    {
        return $this->belongsTo(Jemaah::class, 'jemaah_id');
    }

    /** Nama penerima (mustahik atau jemaah mukim). */
    public function namaPenerima(): string
    {
        return $this->jemaah->nama ?? $this->mustahik->nama ?? '-';
    }

    /** Jenis penerima: 'mustahik' | 'jemaah' | null. */
    public function tipePenerima(): ?string
    {
        if ($this->jemaah_id) {
            return 'jemaah';
        }

        return $this->mustahik_id ? 'mustahik' : null;
    }
}
