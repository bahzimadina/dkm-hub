<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_rekap_kas')]
#[Description('Rekap kas masjid. Isi salah satu: period=\'monthly\' (bulan ini), period=\'yearly\' (tahun ini), atau start_date+end_date (YYYY-MM-DD). Kosongkan semua untuk rekap bulan ini. Info publik.')]
class DkmRekapKas extends BaseTool
{
    protected array $butuh = [
        'period' => 'string',
        'start_date' => 'string',
        'end_date' => 'string',
        'tahun' => 'integer',
        'bulan' => 'integer',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->pilih($request, [
            '__baku' => [
                'path' => 'v1/masjid/kas',
                'body' => function (array $n): array {
                    $q = [];

                    if (in_array($n['period'] ?? '', ['monthly', 'yearly'], true)) {
                        $q['period'] = $n['period'];
                    }

                    if (! empty($n['start_date']) && ! empty($n['end_date'])) {
                        $q['start_date'] = $n['start_date'];
                        $q['end_date'] = $n['end_date'];
                    }

                    if (! empty($n['tahun'])) {
                        $q['tahun'] = (int) $n['tahun'];
                    }

                    if (! empty($n['bulan'])) {
                        $q['bulan'] = (int) $n['bulan'];
                    }

                    return $q === [] ? ['period' => 'monthly'] : $q;
                },
                'limit' => 40,
            ],
        ], $kontak);
    }
}
