<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Data jemaah masjid — dipakai halaman "Jamaah Mukim".
 *
 * `status_mukim`: mukim (bermukim/tinggal di lingkungan masjid) atau non_mukim.
 */
class Jemaah extends Model
{
    use HasFactory;

    protected $table = 'jemaah';

    protected $fillable = [
        'nama',
        'status_mukim',
        'status_penerimaan_kupon',
        'jenis_kelamin',
        'tanggungan',
        'kontak',
        'alamat',
        'catatan',
        'sumber',
        'user_id',
    ];

    protected $casts = [
        'tanggungan' => 'integer',
    ];

    public const STATUS = [
        'mukim'     => 'Mukim',
        'non_mukim' => 'Non Mukim',
    ];

    /** Status penyerahan kupon pembagian daging kurban (paritas dengan Mustahik). */
    public const STATUS_KUPON = [
        'belum_terima'       => 'Belum Terima',
        'sudah_terima'       => 'Sudah Terima',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
    ];

    /** Label kontak yang mudah dibaca (0812… / belum ada). */
    public function getKontakTampilAttribute(): string
    {
        return $this->kontak ?: '—';
    }

    /** Kupon kurban milik jemaah ini (penerima dari kalangan mukim). */
    public function kupons()
    {
        return $this->hasMany(KurbanKupon::class, 'jemaah_id');
    }

    /** Distribusi daging yang sudah diterima jemaah ini. */
    public function distribusiDaging()
    {
        return $this->hasMany(DistribusiDaging::class, 'jemaah_id');
    }

    /**
     * Ambil kupon kurban aktif atau terbitkan baru (prefix KPN-JMH-,
     * penanda bahwa kupon ini milik jemaah mukim, bukan mustahik).
     */
    public function getOrCreateKupon(): KurbanKupon
    {
        $kupon = $this->kupons()->where('status', '!=', 'hangus')->first();

        if (! $kupon) {
            $code = 'KPN-JMH-' . date('Y') . '-' . str_pad($this->id ?: rand(1, 999), 4, '0', STR_PAD_LEFT) . '-' . strtoupper(\Illuminate\Support\Str::random(6));

            $kupon = $this->kupons()->create([
                'code'       => $code,
                'status'     => 'aktif',
                'expired_at' => \Carbon\Carbon::now()->addDays(7),
                'sent_at'    => \Carbon\Carbon::now(),
            ]);
        }

        return $kupon;
    }
}
