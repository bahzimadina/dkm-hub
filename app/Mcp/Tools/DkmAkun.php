<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_akun')]
#[Description('Master akun / COA kas (HANYA super admin): aksi=\'daftar\' (opsional q), \'tambah\' (kode, nama, kategori), \'ubah\' (id + kolom), \'hapus\' (id).')]
class DkmAkun extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'q' => 'string',
        'kode' => 'string',
        'nama' => 'string',
        'kategori' => 'string',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/akun';
        $kolom = fn (array $n): array => self::rapikan([
            'kode' => $n['kode'] ?? null,
            'nama' => $n['nama'] ?? null,
            'kategori' => $n['kategori'] ?? null,
        ]);

        return $this->pilih($request, [
            'daftar' => ['path' => $dasar, 'ambil' => ['q']],
            'tambah' => [
                'method' => 'POST',
                'path' => $dasar,
                'body' => $kolom,
                'wajib' => ['kode', 'nama'],
                'pesan_wajib' => 'Butuh kode dan nama akun.',
            ],
            'ubah' => [
                'method' => 'PUT',
                'path' => $dasar . '/{id}',
                'body' => $kolom,
                'pesan_id' => 'Butuh id akun.',
                'khusus' => fn (array $n): ?string => $kolom($n) === [] ? 'Tidak ada kolom yang diubah.' : null,
            ],
            'hapus' => ['method' => 'DELETE', 'path' => $dasar . '/{id}', 'pesan_id' => 'Butuh id akun.'],
        ], $kontak);
    }
}
