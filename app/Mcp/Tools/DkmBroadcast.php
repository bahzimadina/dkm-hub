<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_broadcast')]
#[Description('Pengumuman massal WhatsApp (HANYA super admin). aksi=\'preview\' (pesan, target grup|jemaah|semua → daftar penerima + perkiraan jumlah), \'kirim\' (pesan + target, konfirmasi dulu ke pengirim), \'pengaturan\' (lihat target/jadwal default), \'simpan_pengaturan\' (target_default, jam_kirim).')]
class DkmBroadcast extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'pesan' => 'string',
        'target' => 'string',
        'target_default' => 'string',
        'jam_kirim' => 'string',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/broadcast';

        return $this->pilih($request, [
            'preview' => [
                'method' => 'POST',
                'path' => $dasar . '/preview',
                'ambil' => ['pesan', 'target'],
                'wajib' => ['pesan'],
                'pesan_wajib' => 'Isi pesan pengumuman.',
                'limit' => 20,
            ],
            'kirim' => [
                'method' => 'POST',
                'path' => $dasar . '/kirim',
                'ambil' => ['pesan', 'target'],
                'wajib' => ['pesan'],
                'pesan_wajib' => 'Isi pesan pengumuman.',
            ],
            'pengaturan' => ['path' => $dasar . '/pengaturan'],
            'simpan_pengaturan' => [
                'method' => 'POST',
                'path' => $dasar . '/pengaturan',
                'ambil' => ['target_default', 'jam_kirim'],
                'khusus' => fn (array $n): ?string => (DkmHub::terisi($n['target_default'] ?? null) || DkmHub::terisi($n['jam_kirim'] ?? null))
                    ? null
                    : 'Tidak ada setelan yang dikirim.',
            ],
        ], $kontak);
    }
}
