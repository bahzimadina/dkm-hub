<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_reminder')]
#[Description('Pengingat terjadwal WhatsApp (HANYA super admin): aksi=\'daftar\', \'tambah\' (judul, pesan, jadwal_at YYYY-MM-DD HH:MM, target grup|jemaah), \'ubah\' (id + kolom), \'hapus\' (id), \'toggle\' (id → aktif/nonaktif), \'kirim_test\' (id).')]
class DkmReminder extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'judul' => 'string',
        'pesan' => 'string',
        'jadwal_at' => 'string',
        'target' => 'string',
        'aktif' => 'boolean',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/reminder';
        $kolom = fn (array $n): array => self::rapikan([
            'judul' => $n['judul'] ?? null,
            'pesan' => $n['pesan'] ?? null,
            'jadwal_at' => $n['jadwal_at'] ?? null,
            'target' => $n['target'] ?? null,
        ]);

        return $this->pilih($request, [
            'daftar' => ['path' => $dasar, 'limit' => 30],
            'tambah' => [
                'method' => 'POST',
                'path' => $dasar,
                'body' => $kolom,
                'wajib' => ['pesan'],
                'pesan_wajib' => 'Isi pesan pengingat.',
            ],
            'ubah' => [
                'method' => 'PUT',
                'path' => $dasar . '/{id}',
                'body' => $kolom,
                'pesan_id' => 'Butuh id pengingat.',
                'khusus' => fn (array $n): ?string => $kolom($n) === [] ? 'Tidak ada kolom yang diubah.' : null,
            ],
            'hapus' => ['method' => 'DELETE', 'path' => $dasar . '/{id}', 'pesan_id' => 'Butuh id pengingat.'],
            'toggle' => [
                'method' => 'POST',
                'path' => $dasar . '/{id}/toggle',
                'pesan_id' => 'Butuh id pengingat.',
                'body' => fn (array $n): array => array_key_exists('aktif', (array) $n) ? ['aktif' => (bool) $n['aktif']] : [],
            ],
            'kirim_test' => [
                'method' => 'POST',
                'path' => $dasar . '/{id}/kirim-test',
                'pesan_id' => 'Butuh id pengingat.',
            ],
        ], $kontak);
    }
}
