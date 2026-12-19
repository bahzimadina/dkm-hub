<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_jemaah_mukim')]
#[Description('Data jemaah mukim / warga masjid (HANYA super admin): aksi=\'daftar\' (opsional q, limit), \'tambah\' (nama, alamat; opsional kontak, status_mukim, jenis_kelamin, tanggungan, catatan), \'ubah\' (id + kolom), \'hapus\' (id — konfirmasi nama dulu).')]
class DkmJemaahMukim extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'q' => 'string',
        'limit' => 'integer',
        'nama' => 'string',
        'alamat' => 'string',
        'kontak_jemaah' => 'string',
        'status_mukim' => 'string',
        'jenis_kelamin' => 'string',
        'tanggungan' => 'integer',
        'catatan' => 'string',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/jemaah';
        $kolom = fn (array $n): array => self::rapikan([
            'nama' => $n['nama'] ?? null,
            'alamat' => $n['alamat'] ?? null,
            'kontak' => $n['kontak_jemaah'] ?? null,
            'status_mukim' => $n['status_mukim'] ?? null,
            'jenis_kelamin' => $n['jenis_kelamin'] ?? null,
            'tanggungan' => $n['tanggungan'] ?? null,
            'catatan' => $n['catatan'] ?? null,
        ]);

        return $this->pilih($request, [
            'daftar' => [
                'path' => $dasar,
                'ambil' => ['q', 'limit'],
                'limit' => fn (array $n): int => max(1, min((int) ($n['limit'] ?? 30), 50)),
            ],
            'tambah' => [
                'method' => 'POST',
                'path' => $dasar,
                'body' => $kolom,
                'wajib' => ['nama'],
                'pesan_wajib' => 'Nama jemaah wajib diisi.',
            ],
            'ubah' => [
                'method' => 'PUT',
                'path' => $dasar . '/{id}',
                'body' => $kolom,
                'pesan_id' => 'Butuh id jemaah.',
                'khusus' => fn (array $n): ?string => $kolom($n) === [] ? 'Tidak ada kolom yang diubah.' : null,
            ],
            'hapus' => ['method' => 'DELETE', 'path' => $dasar . '/{id}', 'pesan_id' => 'Butuh id jemaah.'],
        ], $kontak);
    }
}
