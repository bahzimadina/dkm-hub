<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SecurityToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Sumber kebenaran token keamanan internal (KAS_ADMIN_KEY, WA_BRIDGE_SECRET)
 * — dipakai supaya admin bisa generate/regenerate token dari halaman web
 * tanpa ubah `.env` atau restart server.
 *
 * Model: SATU token aktif per `nama` (generate baru = otomatis menonaktifkan
 * yang lama, bukan multi-key). Nilai PLAINTEXT tidak pernah disimpan — hanya
 * hash SHA-256 — jadi begitu modal "token baru" ditutup di UI, nilainya
 * hilang selamanya (sama seperti GitHub/Stripe personal access token).
 *
 * Fallback sementara: kalau belum ada baris aktif di DB untuk suatu nama
 * (mis. baru migrasi, belum sempat generate), verify() jatuh balik ke nilai
 * `.env` lama lewat config('services.*') supaya tidak ada downtime.
 * Fallback ini SENGAJA sementara — setelah admin generate sekali dari UI,
 * baris DB akan selalu menang dan `.env` tidak terpakai lagi.
 */
class SecurityTokenService
{
    public const KAS_ADMIN_KEY = 'kas_admin_key';
    public const WA_BRIDGE_SECRET = 'wa_bridge_secret';

    private const CACHE_TTL_DETIK = 30;

    /**
     * Generate token baru untuk `$nama`, nonaktifkan yang lama, kembalikan
     * nilai PLAINTEXT — HANYA kesempatan ini nilainya bisa dibaca. Pemanggil
     * (controller) wajib langsung tampilkan ke admin sekali lalu buang dari
     * memori/session.
     */
    public function generate(string $nama, ?int $dibuatOleh = null): string
    {
        $plaintext = 'dkm_' . Str::random(48);
        $hash = hash('sha256', $plaintext);

        SecurityToken::where('nama', $nama)->where('aktif', true)->update([
            'aktif' => false,
            'dicabut_at' => now(),
        ]);

        SecurityToken::create([
            'nama' => $nama,
            'token_hash' => $hash,
            'token_preview' => substr($plaintext, -6),
            'token_plain_enkripsi' => encrypt($plaintext),
            'aktif' => true,
            'dibuat_oleh' => $dibuatOleh,
        ]);

        Cache::forget($this->cacheKey($nama));

        return $plaintext;
    }

    /** Info tampilan (TANPA plaintext) buat halaman admin. */
    public function status(string $nama): array
    {
        $aktif = SecurityToken::where('nama', $nama)->where('aktif', true)->latest()->first();

        if (! $aktif) {
            $fallbackAda = trim((string) config("services.{$nama}", '')) !== '';

            return [
                'sumber' => $fallbackAda ? 'env_fallback' : 'belum_ada',
                'preview' => null,
                'dibuat_pada' => null,
            ];
        }

        return [
            'sumber' => 'database',
            'preview' => '••••••' . $aktif->token_preview,
            'dibuat_pada' => $aktif->created_at,
        ];
    }

    /**
     * Cocokkan token yang diberikan (header request) dengan token aktif.
     * DB dulu; kalau belum ada baris aktif sama sekali, jatuh balik ke
     * `.env` (lihat docblock kelas).
     */
    public function verify(string $nama, string $diberikan): bool
    {
        if ($diberikan === '') {
            return false;
        }

        $hashAktif = Cache::remember(
            $this->cacheKey($nama),
            self::CACHE_TTL_DETIK,
            fn () => SecurityToken::where('nama', $nama)->where('aktif', true)->value('token_hash')
        );

        if ($hashAktif) {
            return hash_equals($hashAktif, hash('sha256', $diberikan));
        }

        // Fallback sementara migrasi: belum pernah di-generate dari UI.
        $envValue = (string) config("services.{$nama}", '');

        return $envValue !== '' && hash_equals($envValue, $diberikan);
    }

    /**
     * Nilai token aktif untuk dipakai PANGGILAN INTERNAL (mis. DkmHub::kirim()
     * menyuntik X-Admin-Key ke dirinya sendiri). TIDAK untuk endpoint HTTP
     * publik mana pun — hanya proses in-process yang memang berhak tahu.
     */
    public function nilaiUntukPanggilanInternal(string $nama): string
    {
        // KAS_ADMIN_KEY dipakai in-process: kita tidak punya plaintext-nya
        // di DB (cuma hash), jadi untuk kasus in-process INI SAJA kita
        // simpan plaintext terenkripsi terpisah supaya DkmHub::kirim() bisa
        // menyuntiknya tanpa tahu hash. Lihat kolom `token_plain_enkripsi`.
        $aktif = SecurityToken::where('nama', $nama)->where('aktif', true)->latest()->first();

        if ($aktif && $aktif->token_plain_enkripsi) {
            try {
                return (string) decrypt($aktif->token_plain_enkripsi);
            } catch (\Throwable) {
                // enkripsi tidak terbaca (APP_KEY berubah?) -> jatuh ke fallback
            }
        }

        return (string) config("services.{$nama}", '');
    }

    private function cacheKey(string $nama): string
    {
        return "security_token_hash:{$nama}";
    }
}
