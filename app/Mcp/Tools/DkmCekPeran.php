<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_cek_peran')]
#[Description('Cek identitas & peran pemilik nomor WhatsApp (terdaftar/tidak, role, is_super_admin, nama) -- HANYA untuk cek nomor PENGIRIM PESAN ITU SENDIRI, bukan untuk mencari tahu identitas orang lain. `kontak` WAJIB nomor asli pengirim dari konteks pesan, jangan pernah nomor orang lain -- hasilnya memuat nama asli pemiliknya, itu data pribadi.')]
class DkmCekPeran extends BaseTool
{
    protected array $butuh = [
        'kontak' => 'string:wajib',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        $nomor = (string) ($request->get('kontak') ?? '');

        return $this->keluarkan(DkmHub::panggil('GET', 'v1/masjid/user-role', [
            'kontak' => DkmHub::kontak($nomor),
        ]));
    }
}
