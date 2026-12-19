<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * Arah kiblat dari lokasi masjid Al-Hikmah (mirror info dari fitur Kiblat di
 * PWA, resources/views/app/kiblat.blade.php) -- TAPI versi WhatsApp ini HANYA
 * bisa kasih sudut/arah mata angin, BUKAN jarum kompas hidup seperti di PWA.
 * Fitur kompas asli butuh sensor orientasi + GPS live di HP jemaah sendiri
 * (device-only), jadi tidak bisa benar-benar dipindah ke chat teks -- bot
 * cuma kasih angka derajat dari lokasi TETAP masjid, bukan dari lokasi
 * jemaah saat itu. Sudah diberi tahu di wa_reply supaya tidak menyesatkan.
 */
#[Name('dkm_arah_kiblat')]
#[Description('Arah kiblat (ke Kabah) dari lokasi masjid, dalam derajat kompas + arah mata angin. CATATAN: ini perhitungan dari lokasi TETAP masjid, bukan kompas hidup berdasarkan lokasi/orientasi HP jemaah saat ini (itu cuma bisa di PWA/HP langsung). Boleh untuk siapa saja.')]
class DkmArahKiblat extends BaseTool
{
    protected array $butuh = [
        'kontak' => 'string',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim (format 62…) kalau ada, untuk cek killswitch layanan. Boleh kosong.',
    ];

    private const LAT_MASJID = -6.9175;

    private const LNG_MASJID = 107.6191;

    private const LAT_KABAH = 21.4225;

    private const LNG_KABAH = 39.8262;

    protected function jalan(Request $request, ?string $kontak): Response
    {
        $bearing = self::hitungBearing(self::LAT_MASJID, self::LNG_MASJID, self::LAT_KABAH, self::LNG_KABAH);
        $jarakKm = self::hitungJarakKm(self::LAT_MASJID, self::LNG_MASJID, self::LAT_KABAH, self::LNG_KABAH);

        return Response::text(json_encode([
            'status' => 'success',
            'derajat_dari_utara' => round($bearing, 1),
            'arah_mata_angin' => self::arahMataAngin($bearing),
            'jarak_ke_kabah_km' => round($jarakKm),
            'catatan' => 'Dihitung dari lokasi tetap masjid Al-Hikmah, bukan dari lokasi HP jemaah saat ini. Untuk kompas hidup yang mengikuti arah HP langsung, buka fitur Kiblat di aplikasi web (PWA).',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /** Bearing awal (initial great-circle bearing) dari titik 1 ke titik 2, 0-360 derajat dari utara. */
    private static function hitungBearing(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $deltaLambda = deg2rad($lng2 - $lng1);

        $y = sin($deltaLambda) * cos($phi2);
        $x = cos($phi1) * sin($phi2) - sin($phi1) * cos($phi2) * cos($deltaLambda);

        $theta = rad2deg(atan2($y, $x));

        return fmod($theta + 360, 360);
    }

    /** Jarak great-circle (haversine) dalam km. */
    private static function hitungJarakKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0; // radius bumi rata-rata, km
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $deltaPhi = deg2rad($lat2 - $lat1);
        $deltaLambda = deg2rad($lng2 - $lng1);

        $a = sin($deltaPhi / 2) ** 2 + cos($phi1) * cos($phi2) * sin($deltaLambda / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $r * $c;
    }

    private static function arahMataAngin(float $derajat): string
    {
        $arah = ['Utara', 'Timur Laut', 'Timur', 'Tenggara', 'Selatan', 'Barat Daya', 'Barat', 'Barat Laut'];
        $indeks = (int) round($derajat / 45) % 8;

        return $arah[$indeks];
    }
}
