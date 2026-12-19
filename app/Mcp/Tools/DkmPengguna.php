<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_pengguna')]
#[Description('Kelola pengguna sistem (HANYA super admin): aksi=\'daftar\' (opsional q), \'tambah\' (nama, kontak 62…, role super_admin|marbot|jemaah, status aktif|nonaktif), \'ubah\' (id + kolom), \'hapus\' (id — konfirmasi nama+kontak dulu).')]
class DkmPengguna extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'q' => 'string',
        'nama' => 'string',
        'kontak_pengguna' => 'string',
        'role' => 'string',
        'status' => 'string',
        'password' => 'string',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/pengguna';
        $kolom = fn (array $n): array => self::rapikan([
            'nama' => $n['nama'] ?? null,
            'kontak' => $n['kontak_pengguna'] ?? null,
            'role' => $n['role'] ?? null,
            'status' => $n['status'] ?? null,
            'password' => $n['password'] ?? null,
        ]);

        return $this->pilih($request, [
            'daftar' => ['path' => $dasar, 'ambil' => ['q', 'limit'], 'sama' => ['limit' => 50]],
            'tambah' => [
                'method' => 'POST',
                'path' => $dasar,
                'body' => $kolom,
                'wajib' => ['nama'],
                'pesan_wajib' => 'Nama pengguna wajib diisi.',
            ],
            'ubah' => [
                'method' => 'PUT',
                'path' => $dasar . '/{id}',
                'body' => $kolom,
                'pesan_id' => 'Butuh id pengguna.',
                'khusus' => fn (array $n): ?string => $kolom($n) === [] ? 'Tidak ada kolom yang diubah.' : null,
            ],
            'hapus' => ['method' => 'DELETE', 'path' => $dasar . '/{id}', 'pesan_id' => 'Butuh id pengguna.'],
        ], $kontak);
    }
}
