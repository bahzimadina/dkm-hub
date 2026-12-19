<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_slot_sapi')]
#[Description('Status seluruh sapi kurban (kelompok, kuota slot per ekor, sisa slot, shohibul). Opsi kelompok untuk menyaring satu sapi. Baca-saja, publik.')]
class DkmSlotSapi extends BaseTool
{
    protected array $butuh = [
        'kelompok' => 'string',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->pilih($request, [
            '__baku' => [
                'path' => 'v1/masjid/kurban/slot-sapi',
                'ambil' => ['kelompok'],
                'limit' => 40,
            ],
        ], $kontak);
    }
}
