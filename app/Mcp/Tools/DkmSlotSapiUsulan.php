<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_slot_sapi_usulan')]
#[Description('Usulan penempatan slot sapi terbaiik (best-fit) untuk sejumlah slot yang diminta, beserta alasannya. Baca-saja, publik.')]
class DkmSlotSapiUsulan extends BaseTool
{
    protected array $butuh = [
        'jumlah_slot' => 'integer:wajib',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->pilih($request, [
            '__baku' => [
                'path' => 'v1/masjid/kurban/slot-sapi/usulan',
                'ambil' => ['jumlah_slot'],
            ],
        ], $kontak);
    }
}
