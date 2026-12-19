<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_petugas_foto')]
#[Description('Unggah berkas FOTO petugas Jumatan (HANYA super admin). Butuh id petugas dan foto_path = lokasi berkas foto di mesin ini (jpeg/png/webp maks 6 MB). Kalau id belum jelas, cari dulu lewat dkm_petugas aksi=\'daftar\'. Bot hanya meneruskan berkas, tidak menilai isinya.')]
class DkmPetugasFoto extends BaseTool
{
    protected array $butuh = [
        'id' => 'integer:wajib',
        'kontak' => 'string:wajib',
        'foto_path' => 'string:wajib',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $id = (int) ($request->get('id') ?? 0);
        $berkas = (string) ($request->get('foto_path') ?? '');

        if ($id <= 0 || $berkas === '') {
            return $this->ditolak('Butuh id petugas dan foto_path.');
        }

        return $this->keluarkan(DkmHub::unggah(
            'v1/masjid/admin/petugas/' . $id . '/foto',
            $berkas,
            'foto',
            $kontak
        ));
    }
}
