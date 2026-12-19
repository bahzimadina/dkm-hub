<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_slot_sapi_gantung')]
#[Description('Daftar sapi kurban yang slotnya BELUM penuh (masih bisa diisi). Baca-saja, publik.')]
class DkmSlotSapiGantung extends BaseTool
{
    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->pilih($request, [
            '__baku' => [
                'path' => 'v1/masjid/kurban/slot-sapi/gantung',
                'limit' => 40,
            ],
        ], $kontak);
    }
}
