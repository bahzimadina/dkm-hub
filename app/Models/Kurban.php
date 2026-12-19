<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\KurbanKupon;

/**
 * Model data kurban (pendaftaran shohibul qurban).
 *
 * @property int $id
 * @property string $tracking_code
 * @property string $jenis_hewan
 * @property string $tipe_paket
 * @property int $nominal
 * @property string $atas_nama
 * @property string $opsi_daging
 * @property string $status
 * @property string|null $waktu_pendaftaran
 * @property string|null $waktu_tiba
 * @property string|null $waktu_sembelih
 * @property int $created_by
 */
class Kurban extends Model
{
    protected $table = 'kurban';

    public $timestamps = false;

   protected $fillable = [
    'tracking_code',
    'jenis_hewan',
    'tipe_paket',
    'nominal',
    'status_pembayaran',
    'atas_nama',
    'nomor_whatsapp',
    'nomor_kelompok',
    'opsi_daging',
    'status',
    'waktu_pendaftaran',
    'waktu_tiba',
    'waktu_sembelih',
    'berat_bersih',
    'created_by',
    // Penyelarasan view owner 2026-09-15 (alur bukti transfer kurban)
    'payment_method',
    'account_number',
    'account_name',
    'organ_detail',
    'proof_image',
    // Override pembagian daging & jatah per jiwa PER EKOR (2026-09-23)
    'hak_persen',
    'hak_paha_cap_kg',
    'jatah_per_jiwa_gram',
];

    protected $casts = [
        'berat_bersih'        => 'float',
        'hak_persen'          => 'float',
        'hak_paha_cap_kg'     => 'float',
        'jatah_per_jiwa_gram' => 'integer',
    ];

    /**
     * Alias atribut untuk view owner (transfer-info.blade.php).
     *
     * View memakai `$kurban->whatsapp` dan `$kurban->meat_share_option`, tapi
     * skema kita memakai `nomor_whatsapp` dan `opsi_daging`. Dipetakan di sini
     * (bukan kolom kembar) supaya tetap satu sumber kebenaran.
     */
    public function getWhatsappAttribute(): ?string
    {
        return $this->attributes['nomor_whatsapp'] ?? null;
    }

    public function setWhatsappAttribute($value): void
    {
        $this->attributes['nomor_whatsapp'] = $value;
    }

    public function getMeatShareOptionAttribute(): ?string
    {
        return $this->attributes['opsi_daging'] ?? null;
    }

    public function setMeatShareOptionAttribute($value): void
    {
        $this->attributes['opsi_daging'] = $value;
    }

    /** URL publik bukti transfer (null kalau belum diunggah). */
    public function getProofUrlAttribute(): ?string
    {
        return empty($this->attributes['proof_image'])
            ? null
            : asset('storage/' . $this->attributes['proof_image']);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function kupons()
    {
        return $this->hasMany(KurbanKupon::class, 'kurban_id');
    }
    public function distribusiDaging()
    {
        return $this->hasMany(DistribusiDaging::class, 'kurban_id');
    }
}