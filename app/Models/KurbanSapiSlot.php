<?php

namespace App\Models;

use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Model;

/**
 * Penempatan slot Shohibul pada satu ekor SAPI (FR-KRB-12).
 *
 * Satu ekor sapi punya kapasitas `kuota()` slot (dari Settings
 * `kurban.alokasi.sapi`, default 7). Satu shohibul boleh menempati lebih dari
 * satu slot (mis. patungan di 2 ekor / 2 slot pada ekor yang sama) tanpa
 * menggandakan data pendaftarannya di tabel `kurban`.
 *
 * @property int $id
 * @property string $kelompok
 * @property int|null $kurban_id
 * @property string $nama_shohibul
 * @property int|null $nomor_slot
 * @property int $jumlah_slot
 * @property string $opsi_daging
 * @property string $status
 * @property int|null $event_id
 * @property string|null $catatan
 */
class KurbanSapiSlot extends Model
{
    protected $table = 'kurban_sapi_slots';

    public const STATUS_TERISI = 'terisi';
    public const STATUS_SUBSIDI = 'subsidi';
    public const STATUS_DIKONVERSI = 'dikonversi';
    public const STATUS_DIPINDAHKAN = 'dipindahkan';

    /** Status yang dihitung sebagai slot TERPAKAI pada kapasitas sapi. */
    public const STATUS_TERPAKAI = [self::STATUS_TERISI, self::STATUS_SUBSIDI];

    protected $fillable = [
        'kelompok',
        'kurban_id',
        'nama_shohibul',
        'nomor_slot',
        'jumlah_slot',
        'opsi_daging',
        'status',
        'event_id',
        'catatan',
    ];

    protected $casts = [
        'jumlah_slot' => 'integer',
        'nomor_slot' => 'integer',
    ];

    public function kurban()
    {
        return $this->belongsTo(Kurban::class, 'kurban_id');
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    /**
     * Kapasitas slot per ekor sapi — WAJIB dari Settings (FR-KRB-08),
     * bukan angka hardcode.
     */
    public static function kuota(): int
    {
        $kuota = (int) app(SettingsService::class)->get('kurban.alokasi.sapi', 7);

        return max(1, $kuota);
    }

    /** Jumlah slot terpakai pada satu ekor sapi. */
    public static function terisi(string $kelompok): int
    {
        return (int) self::where('kelompok', $kelompok)
            ->whereIn('status', self::STATUS_TERPAKAI)
            ->sum('jumlah_slot');
    }

    /** Sisa slot kosong pada satu ekor sapi. */
    public static function sisa(string $kelompok): int
    {
        return max(0, self::kuota() - self::terisi($kelompok));
    }

    /** Apakah satu ekor sapi sudah penuh? */
    public static function penuh(string $kelompok): bool
    {
        return self::terisi($kelompok) >= self::kuota();
    }
}
