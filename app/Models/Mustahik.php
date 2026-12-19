<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Model data mustahik (penerima kurban).
 *
 * @property int $id
 * @property string $nama
 * @property string $kategori
 * @property string $kontak
 * @property int $tanggungan
 * @property string $alamat
 * @property string $status
 * @property int $created_by
 */
class Mustahik extends Model
{
    protected $table = 'mustahik';

    public $timestamps = false;

    protected $fillable = [
        'kode_kupon',
        'nama',
        'kategori', // legacy field, tetap ada untuk backward compatibility
        'kategori_mustahik_id', // FR-KRB-06: relasi dinamis ke kategori
        'kontak',
        'tanggungan',
        'alamat',
        'status',
        'status_penerimaan_kupon', // FR-KRB-06: status penerimaan kupon
        'created_by',
    ];

    /**
     * FR-KRB-06: Relasi ke KategoriMustahik dinamis
     */
    public function kategoriMustahik()
    {
        return $this->belongsTo(KategoriMustahik::class, 'kategori_mustahik_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function kupons()
    {
        return $this->hasMany(KurbanKupon::class, 'mustahik_id');
    }

    /**
     * Dapatkan kupon kurban aktif atau buat baru (KPN-KRB-...) untuk penukaran daging
     */
    public function getOrCreateKupon(): KurbanKupon
    {
        $kupon = $this->kupons()->where('status', '!=', 'hangus')->first();
        if (!$kupon) {
            $code = 'KPN-KRB-' . date('Y') . '-' . str_pad($this->id ?: rand(1, 999), 4, '0', STR_PAD_LEFT) . '-' . strtoupper(Str::random(6));
            $kupon = $this->kupons()->create([
                'code'       => $code,
                'status'     => 'aktif',
                'expired_at' => self::tanggalKadaluarsaKupon(),
                'sent_at'    => \Carbon\Carbon::now(),
            ]);
        }

        return $kupon;
    }

    /**
     * Tanggal kadaluarsa kupon kurban (2026-10-15 fix): berbasis tanggal
     * penyembelihan event kategori "Kurban" (events.tanggal_penyembelihan)
     * + 3 hari buffer untuk proses distribusi, BUKAN 7 hari sejak kupon
     * dibuat -- sebelumnya kupon bisa hangus duluan sebelum hari-H kalau
     * diterbitkan jauh sebelum penyembelihan. Fallback 7 hari dari sekarang
     * kalau belum ada event kurban dengan tanggal penyembelihan terisi.
     */
    protected static function tanggalKadaluarsaKupon(): \Carbon\Carbon
    {
        $event = \App\Models\Event::where('kategori', 'Kurban')
            ->whereNotNull('tanggal_penyembelihan')
            ->orderByDesc('tanggal_penyembelihan')
            ->first();

        if ($event && $event->tanggal_penyembelihan) {
            return \Carbon\Carbon::parse($event->tanggal_penyembelihan)->addDays(3)->endOfDay();
        }

        return \Carbon\Carbon::now()->addDays(7);
    }

    /**
     * Generate kode kupon unik otomatis
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($mustahik) {
            if (empty($mustahik->kode_kupon)) {
                $mustahik->kode_kupon = self::generateKodeKupon();
            }
            if (empty($mustahik->kategori_mustahik_id)) {
                if (!empty($mustahik->kategori)) {
                    $kat = \App\Models\KategoriMustahik::whereRaw('LOWER(nama) = ?', [strtolower(trim($mustahik->kategori))])->first();
                    if ($kat) {
                        $mustahik->kategori_mustahik_id = $kat->id;
                    }
                }
                if (empty($mustahik->kategori_mustahik_id)) {
                    $defaultKat = \App\Models\KategoriMustahik::where('status', 'aktif')->orderBy('id')->first();
                    if (!$defaultKat) {
                        $defaultKat = \App\Models\KategoriMustahik::create([
                            'nama' => 'Fakir',
                            'status' => 'aktif',
                        ]);
                    }
                    $mustahik->kategori_mustahik_id = $defaultKat->id;
                }
            }
        });
    }

    /**
     * Generate kode kupon unik
     */
    public static function generateKodeKupon(): string
    {
        do {
            $kode = 'MST-' . strtoupper(Str::random(6));
        } while (self::where('kode_kupon', $kode)->exists());

        return $kode;
    }
}