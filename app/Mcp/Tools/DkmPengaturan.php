<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_pengaturan')]
#[Description('Pengaturan sistem masjid (HANYA super admin). aksi=\'lihat\' (profil masjid, kurban, zakat fitrah/maal, hari besar, saklar WhatsApp); \'ubah\' (kirim setelan=object kunci→nilai, mis. {"masjid.nama":"…"}); \'hari_besar\' (nama, tanggal=YYYY-MM-DD); \'reset_hari_besar\'; \'periode_fitrah\' (mulai, selesai); \'zakat_maal\' (nisab_gram, harga_emas, kadar_persen); \'bersihkan_cache\'; \'reset_antrean\'.')]
class DkmPengaturan extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'setelan' => 'object',
        'nama' => 'string',
        'tanggal' => 'string',
        'mulai' => 'string',
        'selesai' => 'string',
        'nisab_gram' => 'number',
        'harga_emas' => 'number',
        'kadar_persen' => 'number',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/pengaturan';

        return $this->pilih($request, [
            'lihat' => ['path' => $dasar],
            'ubah' => [
                'method' => 'POST',
                'path' => $dasar,
                'body' => fn (array $n): array => ['setelan' => (array) ($n['setelan'] ?? [])],
                'wajib' => ['setelan'],
                'pesan_wajib' => 'Kirim setelan (object) yang mau diubah, mis. {"masjid.rekening_bank":"SEABANK"}.',
            ],
            'hari_besar' => [
                'method' => 'POST',
                'path' => $dasar . '/hari-besar',
                'ambil' => ['tanggal', 'nama'],
                'wajib' => ['tanggal'],
                'pesan_wajib' => 'Butuh tanggal (YYYY-MM-DD).',
            ],
            'reset_hari_besar' => ['method' => 'POST', 'path' => $dasar . '/hari-besar/reset'],
            'periode_fitrah' => [
                'method' => 'POST',
                'path' => $dasar . '/periode-fitrah',
                'body' => fn (array $n): array => self::rapikan([
                    'tanggal_mulai' => $n['mulai'] ?? null,
                    'tanggal_selesai' => $n['selesai'] ?? null,
                ]),
                'wajib' => ['mulai', 'selesai'],
                'pesan_wajib' => 'Butuh mulai dan selesai (YYYY-MM-DD).',
            ],
            'zakat_maal' => [
                'method' => 'POST',
                'path' => $dasar . '/zakat-maal',
                'ambil' => ['nisab_gram', 'harga_emas', 'kadar_persen'],
                'khusus' => fn (array $n): ?string => self::rapikan(self::rapikan([
                    'nisab_gram' => $n['nisab_gram'] ?? null,
                    'harga_emas' => $n['harga_emas'] ?? null,
                    'kadar_persen' => $n['kadar_persen'] ?? null,
                ])) === [] ? 'Isi minimal satu: nisab_gram, harga_emas, atau kadar_persen.' : null,
            ],
            'bersihkan_cache' => ['method' => 'POST', 'path' => $dasar . '/cache'],
            'reset_antrean' => ['method' => 'POST', 'path' => $dasar . '/queue'],
        ], $kontak);
    }
}
