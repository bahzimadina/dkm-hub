<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_laporan_kas_excel')]
#[Description('Buat laporan kas Excel/spreadsheet dan dapatkan tautan unduhannya (bisa dibuka di Excel/Sheets). Opsi: period=\'monthly\'|\'yearly\' atau start_date+end_date (YYYY-MM-DD). Info publik.')]
class DkmLaporanKasExcel extends BaseTool
{
    protected array $butuh = [
        'period' => 'string',
        'start_date' => 'string',
        'end_date' => 'string',
        'format' => 'string',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->pilih($request, [
            '__baku' => [
                'path' => 'v1/masjid/kas/excel',
                'body' => function (array $n): array {
                    $q = [];

                    if (in_array($n['period'] ?? '', ['monthly', 'yearly'], true)) {
                        $q['period'] = $n['period'];
                    }

                    if (! empty($n['start_date']) && ! empty($n['end_date'])) {
                        $q = ['start_date' => $n['start_date'], 'end_date' => $n['end_date']];
                    }

                    if (in_array($n['format'] ?? '', ['xls', 'xlsx'], true)) {
                        $q['format'] = $n['format'];
                    }

                    return $q;
                },
            ],
        ], $kontak);
    }
}
