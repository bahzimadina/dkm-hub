<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_diagnostik')]
#[Description('Cek kesehatan jalur data ke sistem DKM (HANYA super admin). Keluarannya memuat status layanan & kunci — jangan pernah dibagikan ke marbot/jemaah maupun di grup.')]
class DkmDiagnostik extends BaseTool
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

        $rute = DkmHub::panggil('GET', 'v1/masjid/whatsapp-status');
        $basis = 'gagal';

        try {
            \Illuminate\Support\Facades\DB::connection()->getPdo();
            $basis = 'ok';
        } catch (\Throwable) {
            $basis = 'gagal';
        }

        return Response::text(DkmHub::fmt([
            'mode' => 'dalam aplikasi (tanpa jaringan)',
            'rute_ok' => $rute[0] === 200,
            'http' => $rute[0],
            'kunci_admin' => (string) config('services.kas_admin_key', '') !== '',
            'database' => $basis,
        ]));
    }
}
