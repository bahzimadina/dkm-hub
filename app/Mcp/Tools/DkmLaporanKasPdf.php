<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_laporan_kas_pdf')]
#[Description('Buat laporan kas PDF dan dapatkan tautan unduhannya. Opsi: period=\'monthly\'|\'yearly\' atau start_date+end_date (YYYY-MM-DD). Info publik — kirim tautan pdf_url ke chat.')]
class DkmLaporanKasPdf extends BaseTool
{
    protected array $butuh = [
        'period' => 'string',
        'start_date' => 'string',
        'end_date' => 'string',
        'unduh' => 'boolean',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->pilih($request, [
            '__baku' => [
                'path' => 'v1/masjid/kas/pdf',
                'body' => fn (array $n): array => (! empty($n['start_date']) && ! empty($n['end_date']))
                    ? ['start_date' => $n['start_date'], 'end_date' => $n['end_date']]
                    : (in_array($n['period'] ?? '', ['monthly', 'yearly'], true) ? ['period' => $n['period']] : []),
                'unduh' => 'pdf_url',
            ],
        ], $kontak);
    }
}
