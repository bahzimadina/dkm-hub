<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $table = 'settings';

    protected $fillable = [
        'key',
        'value',
        'category',
        'description',
        'updated_by',
    ];

    /**
     * Get setting value by key.
     *
     * Guard tabel (2026-10-16): dipanggil dari LAYOUT (panel/portal/auth/
     * app-mobile) lewat DynamicThemeService::aktif() di setiap request --
     * kalau tabel `settings` belum ada (migrasi belum jalan, mis. test tanpa
     * RefreshDatabase) query akan melempar exception dan merusak SELURUH
     * halaman, bukan cuma fitur tema. Fail-safe: anggap belum ada nilai.
     *
     * Perf fix (audit produksi): Schema::hasTable() TIDAK di-cache oleh
     * Laravel sendiri -- tiap panggilan Setting::get() (bisa belasan kali per
     * request, satu per komponen Blade yg baca setting) memukul
     * information_schema berulang. Memoisasi lewat container ikat-instance
     * (BUKAN static property mentah): static property PHP bertahan untuk
     * SELURUH proses PHPUnit (bukan per-test), sempat terbukti bikin
     * ExampleTest gagal acak karena nilai basi nyasar dari test lain --
     * binding container otomatis ke-reset tiap test lewat refreshApplication()
     * Laravel, jadi aman dipakai lintas test SEKALIGUS tetap menghemat query
     * dalam satu request produksi (proses PHP-FPM baru tiap request).
     */
    public static function get(string $key, $default = null)
    {
        if (! app()->bound('dkmhub.settings_table_ada')) {
            app()->instance('dkmhub.settings_table_ada', Schema::hasTable('settings'));
        }

        if (! app('dkmhub.settings_table_ada')) {
            return $default;
        }

        $cacheKey = "setting_{$key}";

        // Yang di-cache = NILAI setting saja (null bila belum ada), bukan defaultnya.
        // Sebelumnya default ikut ter-cache sehingga pemanggil berikutnya dengan
        // default berbeda (mis. nilai dompet vs config) mendapat nilai basi.
        $nilai = Cache::remember($cacheKey, 3600, function () use ($key) {
            return self::where('key', $key)->value('value');
        });

        return $nilai ?? $default;
    }

    /**
     * Set setting value by key
     */
    public static function set(string $key, $value, string $category = 'general', ?int $updatedBy = null): void
    {
        if ($value === null || $value === '') {
            self::where('key', $key)->delete();
            Cache::forget("setting_{$key}");
            return;
        }

        self::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'category' => $category,
                'updated_by' => $updatedBy,
            ]
        );

        // Clear cache
        Cache::forget("setting_{$key}");
    }

    /**
     * Get all settings by category
     */
    public static function getByCategory(string $category): array
    {
        return self::where('category', $category)->pluck('value', 'key')->toArray();
    }

    /**
     * Boot method to clear cache on update
     */
    protected static function boot()
    {
        parent::boot();

        static::saved(function ($setting) {
            Cache::forget("setting_{$setting->key}");
        });

        static::deleted(function ($setting) {
            Cache::forget("setting_{$setting->key}");
        });
    }
}
