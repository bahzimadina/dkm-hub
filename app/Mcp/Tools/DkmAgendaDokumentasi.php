<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_agenda_dokumentasi')]
#[Description('Dokumentasi foto agenda masjid (HANYA super admin): aksi=\'unggah\' (id agenda + foto_path dari berkas yang baru dikirim ke chat), \'hapus\' (id agenda + foto path/URL yang mau dibuang).')]
class DkmAgendaDokumentasi extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer:wajib',
        'foto_path' => 'string',
        'foto' => 'string',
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

        if ($id <= 0) {
            return $this->ditolak('Butuh id agenda.');
        }

        $aksi = (string) ($request->get('aksi') ?? '');
        $dasar = 'v1/masjid/admin/agenda/' . $id . '/dokumentasi';

        if ($aksi === 'unggah') {
            $berkas = (string) ($request->get('foto_path') ?? '');

            if ($berkas === '') {
                return $this->ditolak('Butuh foto_path (berkas foto yang dikirim ke chat).');
            }

            return $this->keluarkan(DkmHub::unggah($dasar, $berkas, 'foto[]', $kontak));
        }

        if ($aksi === 'hapus') {
            $foto = (string) ($request->get('foto') ?? '');

            if ($foto === '') {
                return $this->ditolak('Butuh foto (path/URL foto yang mau dihapus).');
            }

            return $this->keluarkan(DkmHub::panggil('DELETE', $dasar, [], ['foto' => $foto], $kontak));
        }

        return $this->ditolak('aksi harus unggah/hapus.');
    }
}
