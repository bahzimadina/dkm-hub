<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_link_login')]
#[Description('Minta link login + kode OTP untuk pengurus (Admin/Marbot). HANYA untuk nomor pengirim SENDIRI dan HANYA lewat chat pribadi (DM). diajukan_di_grup WAJIB diisi benar: kalau true, permintaan otomatis ditolak karena kode/link tidak boleh dikirim di grup. kontak harus sama dengan nomor pengirim.')]
class DkmLinkLogin extends BaseTool
{
    protected array $butuh = [
        'kontak' => 'string:wajib',
        'diajukan_di_grup' => 'boolean:wajib',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ((bool) ($request->get('diajukan_di_grup') ?? false)) {
            return $this->ditolak('Kode/link login tidak bisa dikirim lewat grup demi keamanan. Silakan minta lewat chat pribadi ya');
        }

        if ($kontak === '') {
            return $this->ditolak('Nomor pengirim tidak tersedia.');
        }

        $hasil = DkmHub::panggil('POST', 'v1/masjid/request-login', [], ['kontak' => $kontak], $kontak);

        if (in_array($hasil[0], [401, 403], true)) {
            return $this->keluarkan($hasil);
        }

        $wa = DkmHub::wa($hasil[1]);

        if ($wa !== '') {
            return Response::text($wa);
        }

        return $this->keluarkan($hasil);
    }
}
