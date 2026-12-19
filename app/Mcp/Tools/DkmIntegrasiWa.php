<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_integrasi_wa')]
#[Description('Saklar layanan WhatsApp (HANYA super admin): aksi=\'status\' (aktif/nonaktif + obrolan santai + target blokir), \'ubah\' (aktif=true/false, obrolan_santai=true/false, dan/atau blokir_untuk=jemaah_saja/non_super_admin/semua -- siapa yang diblokir total saat aktif=false). Tidak pernah menampilkan kunci rahasia.')]
class DkmIntegrasiWa extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'aktif' => 'boolean',
        'obrolan_santai' => 'boolean',
        'blokir_untuk' => 'string',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
        'blokir_untuk' => "jemaah_saja (default, longgar: hanya non-pengurus diblokir), non_super_admin (jemaah+marbot diblokir), atau semua (SEMUA nomor diblokir termasuk super_admin sendiri).",
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/integrasi/whatsapp';

        return $this->pilih($request, [
            'status' => ['path' => $dasar],
            'ubah' => [
                'method' => 'POST',
                'path' => $dasar,
                'ambil' => ['aktif', 'obrolan_santai', 'blokir_untuk'],
                'bool' => ['aktif', 'obrolan_santai'],
                'khusus' => function (array $n): ?string {
                    if (! array_key_exists('aktif', $n) && ! array_key_exists('obrolan_santai', $n) && ! array_key_exists('blokir_untuk', $n)) {
                        return 'Kirim aktif, obrolan_santai, dan/atau blokir_untuk.';
                    }
                    if (array_key_exists('blokir_untuk', $n) && DkmHub::terisi($n['blokir_untuk'] ?? null)
                        && ! in_array((string) $n['blokir_untuk'], ['jemaah_saja', 'non_super_admin', 'semua'], true)) {
                        return 'blokir_untuk harus jemaah_saja, non_super_admin, atau semua.';
                    }

                    return null;
                },
            ],
        ], $kontak);
    }
}
