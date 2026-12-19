<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_dompet')]
#[Description('Dompet kas (HANYA super admin): aksi=\'daftar\', \'tambah\' (nama, tipe_akun tunai|bank|lainnya, bank, nomor_rekening, atas_nama, is_active), \'ubah\' (id + kolom), \'hapus\' (id). Dompet kas tunai & rekening resmi tidak bisa dihapus.')]
class DkmDompet extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'nama' => 'string',
        'tipe_akun' => 'string',
        'bank' => 'string',
        'nomor_rekening' => 'string',
        'atas_nama' => 'string',
        'is_active' => 'boolean',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/dompet';
        $kolom = fn (array $n): array => self::rapikan([
            'nama' => $n['nama'] ?? null,
            'tipe_akun' => $n['tipe_akun'] ?? null,
            'bank' => $n['bank'] ?? null,
            'nomor_rekening' => $n['nomor_rekening'] ?? null,
            'atas_nama' => $n['atas_nama'] ?? null,
        ]) + (array_key_exists('is_active', (array) $n) ? ['is_active' => (bool) $n['is_active']] : []);

        return $this->pilih($request, [
            'daftar' => ['path' => $dasar],
            'tambah' => [
                'method' => 'POST',
                'path' => $dasar,
                'body' => $kolom,
                'wajib' => ['nama'],
                'pesan_wajib' => 'Nama dompet wajib diisi.',
            ],
            'ubah' => [
                'method' => 'PUT',
                'path' => $dasar . '/{id}',
                'body' => $kolom,
                'pesan_id' => 'Butuh id dompet.',
                'khusus' => fn (array $n): ?string => $kolom($n) === [] ? 'Tidak ada kolom yang diubah.' : null,
            ],
            'hapus' => ['method' => 'DELETE', 'path' => $dasar . '/{id}', 'pesan_id' => 'Butuh id dompet.'],
        ], $kontak);
    }
}
