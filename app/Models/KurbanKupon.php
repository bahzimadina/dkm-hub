<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Model kupon kurban (kurban_kupon).
 *
 * @property int $id
 * @property int|null $kurban_id
 * @property int|null $mustahik_id
 * @property string $code
 * @property \Illuminate\Support\Carbon|null $expired_at
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $sent_at
 */
class KurbanKupon extends Model
{
    use HasFactory;

    protected $table = 'kurban_kupon';

    protected $fillable = [
        'kurban_id',
        'mustahik_id',
        'jemaah_id',
        'berat_daging_gram',
        'code',
        'expired_at',
        'status',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'berat_daging_gram' => 'decimal:2',
            'expired_at'        => 'datetime',
            'sent_at'           => 'datetime',
        ];
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function kurban(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Kurban::class, 'kurban_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function mustahik(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Mustahik::class, 'mustahik_id');
    }

    /**
     * Penerima dari kalangan jemaah mukim (tabel `jemaah`).
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function jemaah(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Jemaah::class, 'jemaah_id');
    }

    /**
     * Penerima kupon dalam bentuk array seragam, apa pun jenisnya
     * (mustahik atau jemaah mukim). Pengguna API tidak perlu tahu asalnya.
     *
     * @return array<string, mixed>|null
     */
    public function penerima(): ?array
    {
        if ($this->jemaah) {
            return [
                'tipe'       => 'jemaah',
                'id'         => $this->jemaah->id,
                'nama'       => $this->jemaah->nama,
                'kontak'     => $this->jemaah->kontak,
                'alamat'     => $this->jemaah->alamat,
                'tanggungan' => (int) ($this->jemaah->tanggungan ?: 1),
                'label'      => 'Jemaah Mukim',
            ];
        }

        if ($this->mustahik) {
            return [
                'tipe'       => 'mustahik',
                'id'         => $this->mustahik->id,
                'nama'       => $this->mustahik->nama,
                'kontak'     => $this->mustahik->kontak,
                'alamat'     => $this->mustahik->alamat,
                'tanggungan' => (int) ($this->mustahik->tanggungan ?: 1),
                'label'      => 'Mustahik',
            ];
        }

        return null;
    }

    /** Nama penerima kupon (fallback '-' bila data penerima sudah hilang). */
    public function namaPenerima(): string
    {
        return $this->penerima()['nama'] ?? '-';
    }

    /**
     * Cek apakah kupon sudah melewati waktu kedaluwarsa.
     */
    public function isExpired(): bool
    {
        if (!$this->expired_at) {
            return false;
        }
        return Carbon::now()->greaterThan($this->expired_at);
    }

    /**
     * Evaluasi status terkini kupon dan auto-update ke 'hangus' jika telah expired.
     */
    public function checkAndUpdateStatus(): string
    {
        if ($this->status === 'aktif' && $this->isExpired()) {
            $this->update(['status' => 'hangus']);
            return 'hangus';
        }

        return $this->status;
    }

    /**
     * Scope untuk kupon yang masih berstatus aktif dan belum expired.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'aktif')
                     ->where('expired_at', '>', Carbon::now());
    }

    /**
     * Scope untuk kupon hangus atau yang sudah expired.
     */
    public function scopeHangus(Builder $query): Builder
    {
        return $query->where('status', 'hangus')
                     ->orWhere(function ($q) {
                         $q->where('status', 'aktif')
                           ->where('expired_at', '<=', Carbon::now());
                     });
    }
}
