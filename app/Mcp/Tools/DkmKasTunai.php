<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_kas_tunai')]
#[Description('Kas TUNAI / infak Jumatan (boleh super admin & marbot terdaftar, dompet otomatis tunai). aksi=\'lihat\' (opsional start_date/end_date/limit), \'catat\' (tanggal, tipe, nominal, keterangan, penanda), \'ubah\' (id + kolom), \'hapus\' (id — konfirmasi nominal+keterangan dulu). PENTING: kalau entrinya infak Jumatan/kotak amal Jumat, penanda WAJIB \'infak_jumat\' supaya ikut terhitung di rekap infak Jumat; kalau bukan, pakai \'umum\'.')]
class DkmKasTunai extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'tanggal' => 'string',
        'tipe' => 'string',
        'nominal' => 'number',
        'keterangan' => 'string',
        'penanda' => 'string',
        'start_date' => 'string',
        'end_date' => 'string',
        'limit' => 'integer',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak, DkmHub::ADMIN_MARBOT)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/kas/tunai';

        return $this->pilih($request, [
            'lihat' => [
                'path' => $dasar,
                'ambil' => ['start_date', 'end_date', 'limit'],
                'clamp' => ['limit' => [1, 200]],
                'limit' => fn (array $n): int => max(1, min((int) ($n['limit'] ?? 30), 50)),
            ],
            'catat' => [
                'method' => 'POST',
                'path' => $dasar,
                'ambil' => ['tanggal', 'tipe', 'nominal', 'keterangan', 'penanda'],
                'khusus' => function (array $n): ?string {
                    if (! in_array($n['tipe'] ?? '', ['pemasukan', 'pengeluaran'], true)) {
                        return "Kolom tipe harus 'pemasukan' atau 'pengeluaran'.";
                    }

                    if (! in_array($n['penanda'] ?? '', ['infak_jumat', 'umum'], true)) {
                        return "Kolom penanda wajib: 'infak_jumat' untuk infak/kotak amal Jumatan, atau 'umum' untuk kas biasa.";
                    }

                    return null;
                },
                'wajib' => ['tanggal', 'nominal', 'keterangan'],
                'pesan_wajib' => 'Butuh tanggal (YYYY-MM-DD), nominal, dan keterangan.',
            ],
            'ubah' => [
                'method' => 'PUT',
                'path' => $dasar . '/{id}',
                'pesan_id' => 'Butuh id transaksi tunai.',
                'body' => function (array $n): array {
                    $isi = self::rapikan([
                        'tanggal' => $n['tanggal'] ?? null,
                        'tipe' => $n['tipe'] ?? null,
                        'keterangan' => $n['keterangan'] ?? null,
                        'nominal' => $n['nominal'] ?? null,
                    ]);

                    if (in_array($n['penanda'] ?? '', ['infak_jumat', 'umum'], true)) {
                        $isi['penanda'] = $n['penanda'];
                    }

                    return $isi;
                },
                'khusus' => function (array $n): ?string {
                    $ada = self::rapikan([
                        'tanggal' => $n['tanggal'] ?? null,
                        'tipe' => $n['tipe'] ?? null,
                        'keterangan' => $n['keterangan'] ?? null,
                        'nominal' => $n['nominal'] ?? null,
                    ]);

                    if ($ada === [] && ! in_array($n['penanda'] ?? '', ['infak_jumat', 'umum'], true)) {
                        return 'Tidak ada kolom yang diubah.';
                    }

                    return null;
                },
            ],
            'hapus' => [
                'method' => 'DELETE',
                'path' => $dasar . '/{id}',
                'pesan_id' => 'Butuh id transaksi tunai.',
            ],
        ], $kontak);
    }
}
