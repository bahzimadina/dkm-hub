<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_slot_sapi_mutasi')]
#[Description('Mutasi slot sapi kurban (HANYA super admin): aksi=\'alokasi\' (kelompok, nama_shohibul, jumlah_slot, opsi_daging), \'subsidi\' (kelompok, nama_donatur), \'konversi\' (kelompok, jumlah_slot, tipe_paket, status_pembayaran), \'reshuffle\' (kelompok_asal, kelompok_tujuan, jumlah_slot). Cek dulu sisa slot lewat dkm_slot_sapi_gantung supaya tidak menabrak kuota.')]
class DkmSlotSapiMutasi extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'kelompok' => 'string',
        'kelompok_asal' => 'string',
        'kelompok_tujuan' => 'string',
        'nama_shohibul' => 'string',
        'nama_donatur' => 'string',
        'jumlah_slot' => 'integer',
        'opsi_daging' => 'string',
        'tipe_paket' => 'string',
        'status_pembayaran' => 'string',
        'slot_id' => 'integer',
        'catatan' => 'string',
        'kurban_id' => 'integer',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/kurban/slot-sapi';

        return $this->pilih($request, [
            'alokasi' => [
                'method' => 'POST',
                'path' => $dasar . '/alokasi',
                'ambil' => ['nama_shohibul', 'jumlah_slot', 'kelompok', 'opsi_daging', 'catatan', 'kurban_id'],
                'wajib' => ['nama_shohibul', 'jumlah_slot'],
                'pesan_wajib' => 'Butuh nama_shohibul dan jumlah_slot.',
            ],
            'subsidi' => [
                'method' => 'POST',
                'path' => $dasar . '/subsidi',
                'ambil' => ['kelompok', 'nama_donatur', 'catatan'],
                'wajib' => ['kelompok'],
                'pesan_wajib' => 'Butuh kelompok sapi.',
            ],
            'konversi' => [
                'method' => 'POST',
                'path' => $dasar . '/konversi',
                'ambil' => ['kelompok', 'jumlah_slot', 'tipe_paket', 'status_pembayaran', 'slot_id'],
                'wajib' => ['kelompok', 'jumlah_slot'],
                'pesan_wajib' => 'Butuh kelompok dan jumlah_slot.',
            ],
            'reshuffle' => [
                'method' => 'POST',
                'path' => $dasar . '/reshuffle',
                'ambil' => ['kelompok_asal', 'kelompok_tujuan', 'jumlah_slot', 'slot_id'],
                'wajib' => ['kelompok_asal', 'kelompok_tujuan', 'jumlah_slot'],
                'pesan_wajib' => 'Butuh kelompok_asal, kelompok_tujuan, dan jumlah_slot.',
            ],
        ], $kontak);
    }
}
