<?php

namespace App\Services;

use App\Models\IntegrationConfig;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

/**
 * FR-ADM-02 / TECH §5.7 & Bagian 6 — Konfigurasi Integrasi Pihak Ketiga.
 *
 * Menyimpan kredensial/API key WhatsApp Gateway & layanan verifikasi dengan
 * ENKRIPSI (AES-256-CBC via Laravel Crypt + APP_KEY) di tabel
 * `integration_configs`. Nilai rahasia TIDAK pernah disimpan plaintext dan
 * TIDAK pernah ditampilkan mentah di UI (masking di controller/view).
 *
 * Aturan penyimpanan:
 *   - key berawalan 'secret.' atau disimpan via set(..., secret: true)
 *     → nilai dienkripsi (kolom value = ciphertext, is_encrypted = true)
 *   - selain itu → plaintext (setting operasional non-rahasia)
 *
 * Fallback: bila baris belum ada, get() membaca default dari config
 * (config/masjid.php blok 'whatsapp') — sehingga fresh install langsung jalan.
 */
class IntegrationConfigService
{
    public const KEY_WA_AKTIF            = 'whatsapp.aktif';
    public const KEY_WA_NOMOR            = 'whatsapp.nomor_terhubung';
    public const KEY_WA_MODE_GRUP        = 'whatsapp.mode_grup';
    public const KEY_WA_REQUIRE_MENTION  = 'whatsapp.require_mention';
    public const KEY_WA_GROUP_ALLOW_FROM = 'whatsapp.group_allow_from';
    public const KEY_WA_GRUP_REMINDER    = 'whatsapp.grup_reminder';
    /** FR-WA-06: balas pesan di luar topik masjid dengan obrolan santai. */
    public const KEY_WA_OBROLAN_SANTAI   = 'whatsapp.obrolan_santai';
    /**
     * FR-ADM-02 (revisi 2026-10-15): siapa yang kena blokir total saat
     * KEY_WA_AKTIF=false. Nilai: 'jemaah_saja' (default, paling longgar —
     * hanya nomor TIDAK terdaftar sebagai pengurus yang diblokir, marbot &
     * super_admin tetap bisa pakai bot kelola sistem), 'non_super_admin'
     * (jemaah + marbot diblokir, hanya super_admin lolos), atau 'semua'
     * (SEMUA nomor diblokir tanpa kecuali, termasuk super_admin sendiri —
     * kalau ini dipilih, nyalakan lagi lewat dashboard web, bukan via bot).
     */
    public const KEY_WA_BLOKIR_UNTUK     = 'whatsapp.blokir_untuk';

    /** Pesan standar saat layanan WhatsApp dinonaktifkan (FR-ADM-02). */
    public const PESAN_NONAKTIF = 'Layanan tanya jawab otomatis WhatsApp sedang dinonaktifkan sementara oleh pengurus DKM. Untuk informasi lebih lanjut, silakan hubungi pengurus masjid.';

    protected bool $tableReady = false;

    protected function tableAvailable(): bool
    {
        if (! $this->tableReady) {
            $this->tableReady = Schema::hasTable('integration_configs');
        }

        return $this->tableReady;
    }

    /**
     * Ambil nilai (di-decrypt otomatis bila tersimpan terenkripsi).
     */
    public function get(string $key, mixed $default = null): mixed
    {
        if ($this->tableAvailable()) {
            $row = IntegrationConfig::query()->where('key', $key)->first();
            if ($row) {
                return $row->is_encrypted
                    ? $this->decrypt((string) $row->value)
                    : $row->value;
            }
        }

        // Fallback default (config/masjid.php blok whatsapp).
        if (str_starts_with($key, 'whatsapp.')) {
            $cfgKey = substr($key, strlen('whatsapp.'));
            $cfg = config('masjid.whatsapp.' . $cfgKey, $default);

            return match ($cfgKey) {
                'aktif'           => (bool) filter_var($cfg, FILTER_VALIDATE_BOOLEAN),
                'require_mention' => (bool) filter_var($cfg, FILTER_VALIDATE_BOOLEAN),
                'obrolan_santai'  => (bool) filter_var($cfg, FILTER_VALIDATE_BOOLEAN),
                default           => $cfg,
            };
        }

        return $default;
    }

    /**
     * Simpan nilai. Secret otomatis dienkripsi (AES-256-CBC, APP_KEY).
     */
    public function set(string $key, mixed $value, bool $secret = false, ?string $description = null): void
    {
        if (! $this->tableAvailable()) {
            return; // tabel belum ada (mis. sebelum migrate) — jangan gagalkan request
        }

        $isSecret = $secret || str_starts_with($key, 'secret.');

        IntegrationConfig::query()->updateOrCreate(
            ['key' => $key],
            [
                'value'        => $isSecret ? $this->encrypt((string) $value) : (is_scalar($value) ? $value : json_encode($value)),
                'is_encrypted' => $isSecret,
                'description'  => $description,
            ]
        );
    }

    public function has(string $key): bool
    {
        return $this->tableAvailable() && IntegrationConfig::query()->where('key', $key)->exists();
    }

    public function forget(string $key): void
    {
        if ($this->tableAvailable()) {
            IntegrationConfig::query()->where('key', $key)->delete();
        }
    }

    /** Enkripsi nilai rahasia. */
    protected function encrypt(string $plain): string
    {
        return Crypt::encryptString($plain);
    }

    /** Dekripsi nilai rahasia. */
    protected function decrypt(string $cipher): string
    {
        try {
            return Crypt::decryptString($cipher);
        } catch (\Throwable $e) {
            return ''; // APP_KEY berubah → tak bisa didekripsi; aman dikosongkan
        }
    }

    /** Label masking utk ditampilkan di UI: •••• + 4 digit terakhir. */
    public function mask(?string $plain): string
    {
        if ($plain === null || $plain === '') {
            return '';
        }

        $tail = strlen($plain) > 4 ? substr($plain, -4) : $plain;

        return '••••••••' . $tail;
    }
}
