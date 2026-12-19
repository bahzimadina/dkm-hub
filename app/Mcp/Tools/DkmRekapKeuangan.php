<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_rekap_keuangan')]
#[Description('Rekap keuangan per kategori/event/dompet (HANYA super admin). Parameter opsional: dompet_id, event_id, kategori, tanggal_mulai, tanggal_selesai (YYYY-MM-DD — bila diisi MENANG atas periode), periode (1_bulan|3_bulan|6_bulan|1_tahun), tahun.')]
class DkmRekapKeuangan extends BaseTool
{
    protected array $butuh = [
        'kontak' => 'string:wajib',
        'dompet_id' => 'integer',
        'event_id' => 'integer',
        'kategori' => 'string',
        'tanggal_mulai' => 'string',
        'tanggal_selesai' => 'string',
        'periode' => 'string',
        'tahun' => 'integer',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        return $this->pilih($request, [
            '__baku' => [
                'path' => 'v1/masjid/admin/rekap-keuangan',
                'ambil' => ['dompet_id', 'event_id', 'kategori', 'tanggal_mulai', 'tanggal_selesai', 'periode', 'tahun'],
                'limit' => 40,
            ],
        ], $kontak);
    }
}
