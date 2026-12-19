<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_kurban_ringkas')]
#[Description('Ringkasan data kurban (jumlah pendaftar/ekor/status pembayaran). Baca-saja, publik. Untuk verifikasi pembayaran kurban tetap dilakukan amil di website, bukan di sini.')]
class DkmKurbanRingkas extends BaseTool
{
    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->pilih($request, [
            '__baku' => [
                'path' => 'v1/masjid/kurban/summary',
                'limit' => 40,
            ],
        ], $kontak);
    }
}
