<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_kurban_tunai')]
#[Description('Kurban untuk posko (super admin & marbot). aksi=\'daftar\' = kurban TUNAI yang belum lunas; \'pendaftar\' = SELURUH pendaftar kurban (semua status pembayaran, bukan sebagian) — pakai ini kalau marbot minta daftar pekurban / jumlah pendaftar; tambahkan khusus=true untuk pendaftar yang MEMINTA bagian tertentu (paha/sepertiga atau organ khusus) dan belum_lunas=true untuk yang belum bayar; \'verifikasi\' (id → LUNAS; kupon & QR terbuka setelah itu).')]
class DkmKurbanTunai extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'khusus' => 'boolean',
        'belum_lunas' => 'boolean',
        'limit' => 'integer',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak, DkmHub::ADMIN_MARBOT)) {
            return $tolak;
        }

        return $this->pilih($request, [
            'daftar' => ['path' => 'v1/masjid/kurban/daftar-tunai', 'limit' => 30],
            'pendaftar' => [
                'path' => 'v1/masjid/marbot/kurban',
                'ambil' => ['khusus', 'belum_lunas', 'limit'],
                'bool' => ['khusus', 'belum_lunas'],
                'clamp' => ['limit' => [1, 100]],
                'sama' => ['belum_lunas' => false, 'khusus' => false],
                'limit' => fn (array $n): int => max(1, min((int) ($n['limit'] ?? 40), 100)),
            ],
            'verifikasi' => [
                'method' => 'POST',
                'path' => 'v1/masjid/kurban/{id}/verifikasi-tunai',
                'pesan_id' => 'Butuh id pendaftaran kurban.',
            ],
        ], $kontak);
    }
}
