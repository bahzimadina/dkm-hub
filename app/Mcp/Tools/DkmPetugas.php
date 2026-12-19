<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_petugas')]
#[Description('Data petugas Jumatan dari panel admin (HANYA super admin, termasuk saat melihat). aksi=\'daftar\' (opsional tanggal=YYYY-MM-DD), \'tambah\' (nama, jabatan imam|khatib|muazin|bilal, tanggal_jadwal, kontak), \'ubah\' (id + kolom), \'hapus\' (id). Untuk jadwal petugas versi publik, pakai dkm_flyer_jumat atau dkm_ringkasan_harian.')]
class DkmPetugas extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'tanggal' => 'string',
        'nama' => 'string',
        'jabatan' => 'string',
        'kontak_petugas' => 'string',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/petugas';
        $kolom = fn (array $n): array => self::rapikan([
            'nama' => $n['nama'] ?? null,
            'jabatan' => $n['jabatan'] ?? null,
            'kontak' => $n['kontak_petugas'] ?? null,
            'tanggal_jadwal' => $n['tanggal'] ?? null,
        ]);

        return $this->pilih($request, [
            'daftar' => [
                'path' => $dasar,
                'ambil' => ['tanggal'],
                'limit' => 30,
            ],
            'tambah' => [
                'method' => 'POST',
                'path' => $dasar,
                'body' => $kolom,
                'wajib' => ['nama', 'jabatan', 'tanggal'],
                'pesan_wajib' => 'Butuh nama, jabatan, dan tanggal_jadwal.',
            ],
            'ubah' => [
                'method' => 'PUT',
                'path' => $dasar . '/{id}',
                'body' => $kolom,
                'pesan_id' => 'Butuh id petugas.',
                'khusus' => fn (array $n): ?string => $kolom($n) === [] ? 'Tidak ada kolom yang diubah.' : null,
            ],
            'hapus' => [
                'method' => 'DELETE',
                'path' => $dasar . '/{id}',
                'pesan_id' => 'Butuh id petugas.',
            ],
        ], $kontak);
    }
}
