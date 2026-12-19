<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_mustahik')]
#[Description('Data mustahik. aksi=\'daftar\' (opsional q untuk cari, limit) boleh super admin & marbot — untuk marbot datanya TANPA kontak (dipakai pembagian kupon); \'tambah\'/\'ubah\' boleh super admin & marbot (D4, 2026-10-15 -- konsisten dgn akses web); \'kategori\',\'hapus\',\'kupon\',\'qr\' (qr = kirim ulang gambar QR kupon milik penerima by id, FR-KRB-09) HANYA super admin. Jangan pernah membocorkan daftar mustahik ke jemaah/grup.')]
class DkmMustahik extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'q' => 'string',
        'limit' => 'integer',
        'nama' => 'string',
        'alamat' => 'string',
        'kontak_mustahik' => 'string',
        'kategori' => 'string',
        'tanggungan' => 'integer',
        'status_penerimaan_kupon' => 'string',
        'unduh' => 'boolean',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        $aksi = (string) ($request->get('aksi') ?? '');
        $info = DkmHub::peran($kontak);

        // D4 (temuan owner, 2026-10-15): marbot boleh lihat, tambah, dan ubah
        // data mustahik (konsisten dgn akses web /posko/mustahik yang sejak
        // awal mengizinkan marbot). Hapus/kategori/kupon/qr ulang tetap
        // super_admin saja (lewat $this->gate() di bawah).
        if (strtolower((string) ($info['role'] ?? '')) === 'marbot' && ! ($info['is_super_admin'] ?? false)) {
            if (! in_array($aksi, ['daftar', 'tambah', 'ubah'], true)) {
                return $this->ditolak('Marbot hanya bisa lihat, tambah, dan ubah data mustahik. Hapus/kupon/kategori harus super admin.');
            }

            if ($aksi === 'daftar') {
                return $this->pilih($request, [
                    'daftar' => [
                        'path' => 'v1/masjid/marbot/mustahik',
                        'ambil' => ['q', 'limit'],
                        'limit' => fn (array $n): int => max(1, min((int) ($n['limit'] ?? 20), 50)),
                    ],
                ], $kontak);
            }

            $kolomMarbot = fn (array $n): array => self::rapikan([
                'nama' => $n['nama'] ?? null,
                'alamat' => $n['alamat'] ?? null,
                'kontak' => $n['kontak_mustahik'] ?? null,
                'kategori' => $n['kategori'] ?? null,
                'tanggungan' => $n['tanggungan'] ?? null,
                'status_penerimaan_kupon' => $n['status_penerimaan_kupon'] ?? null,
            ]);

            return $this->pilih($request, [
                'tambah' => [
                    'method' => 'POST',
                    'path' => 'v1/masjid/admin/mustahik',
                    'body' => $kolomMarbot,
                    'wajib' => ['nama', 'alamat'],
                    'pesan_wajib' => 'Nama dan alamat mustahik wajib diisi.',
                ],
                'ubah' => [
                    'method' => 'PUT',
                    'path' => 'v1/masjid/admin/mustahik/{id}',
                    'body' => $kolomMarbot,
                    'id' => 'id',
                    'pesan_id' => 'Butuh id mustahik.',
                    'khusus' => fn (array $n): ?string => $kolomMarbot($n) === [] ? 'Tidak ada kolom yang diubah.' : null,
                ],
            ], $kontak);
        }

        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/mustahik';
        $potong = fn (array $n): int => max(1, min((int) ($n['limit'] ?? 20), 50));
        $kolom = fn (array $n): array => self::rapikan([
            'nama' => $n['nama'] ?? null,
            'alamat' => $n['alamat'] ?? null,
            'kontak' => $n['kontak_mustahik'] ?? null,
            'kategori' => $n['kategori'] ?? null,
            'tanggungan' => $n['tanggungan'] ?? null,
            'status_penerimaan_kupon' => $n['status_penerimaan_kupon'] ?? null,
        ]);

        return $this->pilih($request, [
            'daftar' => [
                'path' => $dasar,
                'ambil' => ['q', 'limit'],
                'limit' => $potong,
            ],
            'kategori' => [
                'path' => 'v1/masjid/admin/kategori-mustahik',
                'limit' => 30,
            ],
            'tambah' => [
                'method' => 'POST',
                'path' => $dasar,
                'body' => $kolom,
                'wajib' => ['nama', 'alamat'],
                'pesan_wajib' => 'Nama dan alamat mustahik wajib diisi.',
            ],
            'ubah' => [
                'method' => 'PUT',
                'path' => $dasar . '/{id}',
                'body' => $kolom,
                'id' => 'id',
                'pesan_id' => 'Butuh id mustahik.',
                'khusus' => fn (array $n): ?string => $kolom($n) === [] ? 'Tidak ada kolom yang diubah.' : null,
            ],
            'hapus' => [
                'method' => 'DELETE',
                'path' => $dasar . '/{id}',
                'pesan_id' => 'Butuh id mustahik.',
            ],
            'kupon' => [
                'path' => $dasar . '/{id}/kupon',
                'pesan_id' => 'Butuh id mustahik.',
                'unduh' => 'kupon_url',
            ],
            'qr' => [
                'path' => $dasar . '/{id}/qr',
                'pesan_id' => 'Butuh id mustahik.',
                'unduh' => 'qr_url',
            ],
        ], $kontak);
    }
}
