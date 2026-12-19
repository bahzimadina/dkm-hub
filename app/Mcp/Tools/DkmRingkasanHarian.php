<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_ringkasan_harian')]
#[Description('Ringkasan kas hari ini (saldo kas, pemasukan/pengeluaran hari ini) + jadwal petugas Jumat terdekat. Info publik, boleh untuk siapa saja.')]
class DkmRingkasanHarian extends BaseTool
{
    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->keluarkan(DkmHub::panggil('GET', 'v1/masjid/summary'));
    }
}
