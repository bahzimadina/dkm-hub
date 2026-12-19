<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_flyer_jumat')]
#[Description('Info flyer Jumat terdekat: daftar petugas (imam/khatib/muazin/bilal) + tautan flyer. Opsi tanggal=YYYY-MM-DD (default Jumat terdekat), unduh=true untuk menyimpan berkas PDF lokal agar bisa dilampirkan ke chat. Boleh untuk siapa saja.')]
class DkmFlyerJumat extends BaseTool
{
    protected array $butuh = [
        'tanggal' => 'string',
        'unduh' => 'boolean',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->pilih($request, [
            '__baku' => [
                'path' => 'v1/masjid/jumatan/flyer',
                'ambil' => ['tanggal'],
                'unduh' => 'flyer_url',
            ],
        ], $kontak);
    }
}
