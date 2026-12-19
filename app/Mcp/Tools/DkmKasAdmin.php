<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_kas_admin')]
#[Description('Kas dompet utama/bank dari chat (HANYA super admin): aksi=\'daftar\' (filter q, dompet_id, tipe, start_date, end_date, tahun, bulan, limit), \'ubah\' (id + kolom: tanggal, tipe, kategori, nominal, keterangan, dompet_id, akun_id, event_id).')]
class DkmKasAdmin extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'q' => 'string',
        'dompet_id' => 'integer',
        'tipe' => 'string',
        'start_date' => 'string',
        'end_date' => 'string',
        'tahun' => 'integer',
        'bulan' => 'integer',
        'limit' => 'integer',
        'tanggal' => 'string',
        'kategori' => 'string',
        'nominal' => 'number',
        'keterangan' => 'string',
        'akun_id' => 'integer',
        'event_id' => 'integer',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/kas';
        $kolom = fn (array $n): array => self::rapikan([
            'tanggal' => $n['tanggal'] ?? null,
            'tipe' => $n['tipe'] ?? null,
            'kategori' => $n['kategori'] ?? null,
            'keterangan' => $n['keterangan'] ?? null,
            'nominal' => $n['nominal'] ?? null,
            'dompet_id' => $n['dompet_id'] ?? null,
            'akun_id' => $n['akun_id'] ?? null,
            'event_id' => $n['event_id'] ?? null,
        ]);

        return $this->pilih($request, [
            'daftar' => [
                'path' => $dasar,
                'ambil' => ['q', 'dompet_id', 'tipe', 'start_date', 'end_date', 'tahun', 'bulan', 'limit'],
                'limit' => fn (array $n): int => max(1, min((int) ($n['limit'] ?? 25), 50)),
            ],
            'ubah' => [
                'method' => 'PUT',
                'path' => $dasar . '/{id}',
                'body' => $kolom,
                'pesan_id' => 'Butuh id transaksi.',
                'khusus' => fn (array $n): ?string => $kolom($n) === [] ? 'Tidak ada kolom yang diubah.' : null,
            ],
        ], $kontak);
    }
}
