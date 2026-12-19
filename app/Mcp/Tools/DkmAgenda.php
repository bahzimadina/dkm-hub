<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_agenda')]
#[Description('Agenda/kegiatan masjid. aksi=\'daftar\' (limit) boleh super admin & marbot dan mengembalikan SELURUH agenda (termasuk yang sudah lewat, ada penanda sudah_lewat) — jangan hanya agenda terdekat; \'tambah\'/\'ubah\'/\'hapus\' HANYA super admin (agenda kurban tidak bisa dihapus dari sini).')]
class DkmAgenda extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'limit' => 'integer',
        'nama' => 'string',
        'jenis' => 'string',
        'tanggal_mulai' => 'string',
        'tanggal_selesai' => 'string',
        'lokasi' => 'string',
        'deskripsi' => 'string',
        'tampil_di_publik' => 'boolean',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        $aksi = (string) ($request->get('aksi') ?? '');
        $info = DkmHub::peran($kontak);

        if (strtolower((string) ($info['role'] ?? '')) === 'marbot' && ! ($info['is_super_admin'] ?? false)) {
            if ($aksi !== 'daftar') {
                return $this->ditolak('Marbot hanya bisa MELIHAT agenda. Tambah/ubah/hapus harus super admin.');
            }

            return $this->pilih($request, [
                'daftar' => [
                    'path' => 'v1/masjid/marbot/agenda',
                    'ambil' => ['limit'],
                    'clamp' => ['limit' => [1, 100]],
                    'limit' => fn (array $n): int => max(1, min((int) ($n['limit'] ?? 20), 100)),
                ],
            ], $kontak);
        }

        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/agenda';
        $kolom = fn (array $n): array => self::rapikan([
            'nama' => $n['nama'] ?? null,
            'jenis' => $n['jenis'] ?? null,
            'tanggal_mulai' => $n['tanggal_mulai'] ?? null,
            'tanggal_selesai' => $n['tanggal_selesai'] ?? null,
            'lokasi' => $n['lokasi'] ?? null,
            'deskripsi' => $n['deskripsi'] ?? null,
        ]) + (array_key_exists('tampil_di_publik', (array) $n) ? ['tampil_di_publik' => (bool) $n['tampil_di_publik']] : []);

        return $this->pilih($request, [
            'daftar' => [
                'path' => $dasar,
                'ambil' => ['limit'],
                'limit' => fn (array $n): int => max(1, min((int) ($n['limit'] ?? 20), 50)),
            ],
            'tambah' => [
                'method' => 'POST',
                'path' => $dasar,
                'body' => $kolom,
                'wajib' => ['nama'],
                'pesan_wajib' => 'Nama agenda wajib diisi.',
            ],
            'ubah' => [
                'method' => 'PUT',
                'path' => $dasar . '/{id}',
                'body' => $kolom,
                'pesan_id' => 'Butuh id agenda.',
                'khusus' => fn (array $n): ?string => $kolom($n) === [] ? 'Tidak ada kolom yang diubah.' : null,
            ],
            'hapus' => [
                'method' => 'DELETE',
                'path' => $dasar . '/{id}',
                'pesan_id' => 'Butuh id agenda.',
            ],
        ], $kontak);
    }
}
