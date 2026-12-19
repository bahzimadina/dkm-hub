<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_kas_superadmin')]
#[Description('Tambah/hapus transaksi kas dompet utama (bank/tunai bebas). HANYA untuk super admin terverifikasi. aksi=\'tambah\' (butuh tanggal, tipe, kategori, nominal, keterangan) atau aksi=\'hapus\' (butuh id). Sebelum menghapus, konfirmasi dulu nominal + keterangan ke pengirim.')]
class DkmKasSuperadmin extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'tanggal' => 'string',
        'tipe' => 'string',
        'kategori' => 'string',
        'nominal' => 'number',
        'keterangan' => 'string',
        'dompet_id' => 'integer',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        return $this->pilih($request, [
            'tambah' => [
                'method' => 'POST',
                'path' => 'v1/masjid/kas',
                'ambil' => ['tanggal', 'tipe', 'kategori', 'nominal', 'keterangan', 'dompet_id'],
                'khusus' => fn (array $n): ?string => in_array($n['tipe'] ?? '', ['pemasukan', 'pengeluaran'], true)
                    ? null
                    : "Kolom tipe harus 'pemasukan' atau 'pengeluaran'.",
                'wajib' => ['tanggal', 'kategori', 'nominal', 'keterangan'],
                'pesan_wajib' => 'Butuh tanggal (YYYY-MM-DD), kategori, nominal, dan keterangan.',
            ],
            'hapus' => [
                'method' => 'DELETE',
                'path' => 'v1/masjid/kas/{id}',
                'pesan_id' => 'Butuh id transaksi yang akan dihapus.',
            ],
        ], $kontak);
    }
}
