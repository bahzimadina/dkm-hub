<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_jumatan_infak')]
#[Description('Rekap infak Jumat (super admin & marbot). aksi=\'lihat\' (opsional tanggal=YYYY-MM-DD), \'input\' (tanggal, tunai, transfer, catatan — menggabung ke baris tanggal itu + entri kas), \'hitung_ulang\' (opsional tanggal) menghitung ulang rekap dari catatan kas tunai bertanda infak Jumat.')]
class DkmJumatanInfak extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'tanggal' => 'string',
        'tunai' => 'number',
        'transfer' => 'number',
        'catatan' => 'string',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak, DkmHub::ADMIN_MARBOT)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/jumatan';

        return $this->pilih($request, [
            'lihat' => [
                'path' => $dasar . '/rekap',
                'body' => fn (array $n): array => self::rapikan(['tanggal' => $n['tanggal'] ?? null]),
            ],
            'input' => [
                'method' => 'POST',
                'path' => $dasar . '/infak',
                'body' => fn (array $n): array => self::rapikan([
                    'tanggal' => $n['tanggal'] ?? null,
                    'tunai' => (float) ($n['tunai'] ?? 0),
                    'transfer' => (float) ($n['transfer'] ?? 0),
                    'catatan' => $n['catatan'] ?? null,
                ]),
                'wajib' => ['tanggal'],
                'pesan_wajib' => 'Butuh tanggal Jumat (YYYY-MM-DD).',
            ],
            'hitung_ulang' => [
                'method' => 'POST',
                'path' => $dasar . '/hitung-ulang',
                'body' => fn (array $n): array => self::rapikan(['tanggal' => $n['tanggal'] ?? null]),
            ],
        ], $kontak);
    }
}
