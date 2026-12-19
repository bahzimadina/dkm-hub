<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * Jadwal waktu sholat untuk lokasi masjid, sumber data SAMA PERSIS dengan
 * fitur Jadwal Sholat di PWA (resources/views/app/jadwal-sholat.blade.php):
 * API publik Aladhan, method=11 (Kemenag RI), default koordinat masjid
 * Al-Hikmah (-6.9175, 107.6191) — sama seperti default PWA kalau lokasi
 * jemaah belum disimpan di localStorage browser.
 *
 * Catatan kepemilikan: fitur Jadwal Sholat TIDAK punya tabel/migration/
 * setting sendiri di backend DKM Hub (lihat PublicMasjidService::rawPrayerTimes()
 * dan handoff/DESIGN-HANDOFF-DKM-HUB.md baris ~424) — baik PWA maupun tool
 * ini sama-sama memanggil Aladhan langsung, tool ini hanya versi
 * server-side-nya supaya bisa dipakai lewat WhatsApp/chat.
 */
#[Name('dkm_jadwal_sholat')]
#[Description('Jadwal waktu sholat (Subuh/Terbit/Dzuhur/Ashar/Maghrib/Isya) untuk lokasi masjid, sumber sama dengan fitur Jadwal Sholat di PWA. Opsi: tanggal=YYYY-MM-DD (default hari ini) untuk satu hari, ATAU bulan=1-12 + tahun=YYYY untuk jadwal satu bulan penuh. Boleh untuk siapa saja.')]
class DkmJadwalSholat extends BaseTool
{
    protected array $butuh = [
        'tanggal' => 'string',
        'bulan' => 'integer',
        'tahun' => 'integer',
        'kontak' => 'string',
    ];

    protected array $ket = [
        'tanggal' => 'Tanggal satu hari, format YYYY-MM-DD. Kosongkan untuk hari ini.',
        'bulan' => 'Bulan (1-12) untuk jadwal satu bulan penuh. Harus diisi bareng tahun.',
        'tahun' => 'Tahun (YYYY) untuk jadwal satu bulan penuh. Harus diisi bareng bulan.',
        'kontak' => 'Nomor WhatsApp pengirim (format 62…) kalau ada, untuk cek killswitch layanan. Boleh kosong.',
    ];

    private const LAT = -6.9175;

    private const LNG = 107.6191;

    private const METHOD = 11;

    protected function jalan(Request $request, ?string $kontak): Response
    {
        $tanggal = trim((string) ($request->get('tanggal') ?? ''));
        $bulan = (int) ($request->get('bulan') ?? 0);
        $tahun = (int) ($request->get('tahun') ?? 0);

        try {
            if ($bulan > 0 && $tahun > 0) {
                return $this->jadwalBulan($bulan, $tahun);
            }

            return $this->jadwalHari($tanggal);
        } catch (\Throwable $e) {
            return $this->ditolak('Tidak bisa menghubungi layanan jadwal sholat saat ini, coba lagi sebentar lagi.');
        }
    }

    private function jadwalHari(string $tanggalIso): Response
    {
        $tglAladhan = now()->format('d-m-Y');

        if ($tanggalIso !== '') {
            $bagian = explode('-', $tanggalIso);
            if (count($bagian) === 3) {
                $tglAladhan = sprintf('%02d-%02d-%04d', (int) $bagian[2], (int) $bagian[1], (int) $bagian[0]);
            }
        }

        $resp = Http::timeout(15)->get("https://api.aladhan.com/v1/timings/{$tglAladhan}", [
            'latitude' => self::LAT,
            'longitude' => self::LNG,
            'method' => self::METHOD,
        ]);

        if (! $resp->ok() || (int) $resp->json('code') !== 200) {
            return $this->ditolak('Gagal mengambil jadwal sholat untuk tanggal itu.');
        }

        $t = (array) $resp->json('data.timings');

        return Response::text(json_encode([
            'status' => 'success',
            'tanggal' => $tanggalIso !== '' ? $tanggalIso : now()->format('Y-m-d'),
            'subuh' => self::bersihkanJam($t['Fajr'] ?? null),
            'terbit' => self::bersihkanJam($t['Sunrise'] ?? null),
            'dzuhur' => self::bersihkanJam($t['Dhuhr'] ?? null),
            'ashar' => self::bersihkanJam($t['Asr'] ?? null),
            'maghrib' => self::bersihkanJam($t['Maghrib'] ?? null),
            'isya' => self::bersihkanJam($t['Isha'] ?? null),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function jadwalBulan(int $bulan, int $tahun): Response
    {
        $resp = Http::timeout(20)->get("https://api.aladhan.com/v1/calendar/{$tahun}/{$bulan}", [
            'latitude' => self::LAT,
            'longitude' => self::LNG,
            'method' => self::METHOD,
        ]);

        if (! $resp->ok() || (int) $resp->json('code') !== 200) {
            return $this->ditolak('Gagal mengambil jadwal sholat bulan itu.');
        }

        $hariHari = (array) $resp->json('data');

        $ringkas = array_map(static function (array $h): array {
            $t = (array) ($h['timings'] ?? []);

            return [
                'tanggal' => $h['date']['gregorian']['date'] ?? null,
                'subuh' => self::bersihkanJam($t['Fajr'] ?? null),
                'terbit' => self::bersihkanJam($t['Sunrise'] ?? null),
                'dzuhur' => self::bersihkanJam($t['Dhuhr'] ?? null),
                'ashar' => self::bersihkanJam($t['Asr'] ?? null),
                'maghrib' => self::bersihkanJam($t['Maghrib'] ?? null),
                'isya' => self::bersihkanJam($t['Isha'] ?? null),
            ];
        }, $hariHari);

        return Response::text(json_encode([
            'status' => 'success',
            'bulan' => $bulan,
            'tahun' => $tahun,
            'jadwal' => $ringkas,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private static function bersihkanJam(?string $jam): ?string
    {
        if ($jam === null || $jam === '') {
            return null;
        }

        // Aladhan kadang mengembalikan "04:35 (WIB)" -- ambil HH:MM saja.
        return trim(explode(' ', $jam)[0]);
    }
}
