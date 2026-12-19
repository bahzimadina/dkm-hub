<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_dashboard')]
#[Description('Ringkasan dashboard masjid (HANYA super admin): saldo kas, pemasukan/pengeluaran bulan ini, persentase pengeluaran, saldo per dompet, transaksi terbaru, dan data grafik bulanan.')]
class DkmDashboard extends BaseTool
{
    protected array $butuh = [
        'kontak' => 'string:wajib',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        return $this->keluarkan(DkmHub::panggil('GET', 'v1/masjid/admin/dashboard', [], [], $kontak));
    }
}
