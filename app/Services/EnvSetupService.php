<?php

namespace App\Services;

/**
 * FR-SETUP-01 (2026-09-20): pengelola file `.env` untuk instalasi baru.
 *
 * Latar belakang: repo ini diserahkan/di-clone ke komputer lain (mis. laptop
 * pembimbing). `.env` TIDAK ikut ter-commit (dan memang tidak boleh), sehingga
 * nilai seperti `APP_KEY` dan `KAS_ADMIN_KEY` harus dibuat di sisi pengguna.
 * Command `php artisan dkm:setup` memakai service ini supaya proses itu cukup
 * satu perintah dan kunci admin tidak perlu diminta ke developer lain.
 *
 * Aturan keselamatan:
 *  - nilai yang SUDAH ada tidak pernah ditimpa kecuali pemanggil meminta
 *    (`$timpa = true`) — jadi aman dijalankan berulang kali (idempoten);
 *  - file dicadangkan lebih dulu (`.env.bak.<tanggal-jam>`) sebelum diubah;
 *  - urutan baris, komentar, dan format lama dipertahankan; baris baru
 *    ditambahkan di akhir file.
 */
class EnvSetupService
{
    /**
     * Setelan dasar yang ditambahkan HANYA bila barisnya belum ada di `.env`.
     * Key yang sudah ada (walau nilainya kosong) dibiarkan apa adanya — bisa
     * jadi memang disengaja (mis. DB_PASSWORD kosong di XAMPP).
     *
     * APP_KEY & KAS_ADMIN_KEY tidak di sini: keduanya dibuat dari nilai acak.
     */
    public const SETELAN_DASAR = [
        'APP_LOCALE' => 'id',
        'APP_FALLBACK_LOCALE' => 'en',
        'APP_TIMEZONE' => 'Asia/Jakarta',
        'TRANSFER_TIMEZONE' => 'Asia/Jakarta',
        'APP_URL' => 'http://localhost',
        'DB_CONNECTION' => 'mysql',
        'DB_HOST' => '127.0.0.1',
        'DB_PORT' => '3306',
        'DB_DATABASE' => 'db-dkm',
        'DB_USERNAME' => 'root',
        'DB_PASSWORD' => '',
        'SESSION_DRIVER' => 'database',
        'QUEUE_CONNECTION' => 'database',
        'CACHE_STORE' => 'database',
    ];

    /** @var array<int,string>|null buffer baris file (null = belum dibaca) */
    protected ?array $baris = null;

    protected bool $kotor = false;

    public function __construct(protected string $path)
    {
    }

    public function path(): string
    {
        return $this->path;
    }

    public function ada(): bool
    {
        return is_file($this->path);
    }

    /**
     * Nilai sebuah key (null bila barisnya tidak ada).
     */
    public function nilai(string $key): ?string
    {
        foreach ($this->baris() as $baris) {
            if (preg_match($this->pola($key), $baris, $cocok)) {
                return $this->bersihkanNilai($cocok[1]);
            }
        }

        return null;
    }

    public function kotor(): bool
    {
        return $this->kotor;
    }

    /**
     * Set nilai satu key.
     *
     * @return string 'ditambah' (baris baru), 'diisi' (baris kosong diisi),
     *                'diubah' (nilai lama ditimpa), 'tetap' (tidak diubah)
     */
    public function set(string $key, string $nilai, bool $timpa = false): string
    {
        $baris = $this->baris();

        foreach ($baris as $i => $satuBaris) {
            if (! preg_match($this->pola($key), $satuBaris, $cocok)) {
                continue;
            }

            $lama = $this->bersihkanNilai($cocok[1]);

            if ($lama === $nilai) {
                return 'tetap';
            }

            if ($lama !== '' && ! $timpa) {
                return 'tetap';
            }

            $baris[$i] = $key . '=' . $this->formatNilai($nilai);
            $this->baris = $baris;
            $this->kotor = true;

            return $lama === '' ? 'diisi' : 'diubah';
        }

        $baris[] = $key . '=' . $this->formatNilai($nilai);
        $this->baris = $baris;
        $this->kotor = true;

        return 'ditambah';
    }

    /**
     * Salin file ke `.env.bak.<Ymd-His>`. Mengembalikan path cadangan.
     */
    public function cadangkan(): ?string
    {
        if (! $this->ada()) {
            return null;
        }

        $tujuan = $this->path . '.bak.' . date('Ymd-His');

        return copy($this->path, $tujuan) ? $tujuan : null;
    }

    /**
     * Tulis buffer ke disk (hanya bila ada perubahan).
     */
    public function simpan(): bool
    {
        if (! $this->kotor) {
            return false;
        }

        $isi = implode("\n", $this->baris());

        if (! str_ends_with($isi, "\n")) {
            $isi .= "\n";
        }

        file_put_contents($this->path, $isi);
        $this->kotor = false;

        return true;
    }

    /**
     * @return array<int,string>
     */
    protected function baris(): array
    {
        if ($this->baris === null) {
            $isi = $this->ada() ? (string) file_get_contents($this->path) : '';
            $isi = str_replace(["\r\n", "\r"], "\n", $isi);

            $this->baris = $isi === '' ? [] : explode("\n", rtrim($isi, "\n"));
        }

        return $this->baris;
    }

    protected function pola(string $key): string
    {
        return '/^\s*' . preg_quote($key, '/') . '\s*=(.*)$/';
    }

    /**
     * Buang pembungkus kutip + spasi tepi supaya perbandingan nilai akurat.
     */
    protected function bersihkanNilai(string $nilai): string
    {
        $nilai = trim($nilai);

        if (strlen($nilai) >= 2
            && ($nilai[0] === '"' || $nilai[0] === "'")
            && str_ends_with($nilai, $nilai[0])) {
            $nilai = substr($nilai, 1, -1);
        }

        return $nilai;
    }

    /**
     * Beri kutip hanya bila diperlukan (nilai mengandung spasi/karakter khusus),
     * supaya baris .env tetap sama seperti format bawaan Laravel.
     */
    protected function formatNilai(string $nilai): string
    {
        if ($nilai === '') {
            return '';
        }

        if (preg_match('/[\s#"\'$]/', $nilai)) {
            return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $nilai) . '"';
        }

        return $nilai;
    }
}
