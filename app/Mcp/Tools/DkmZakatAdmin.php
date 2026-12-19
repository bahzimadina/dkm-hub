<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_zakat_admin')]
#[Description('Zakat dari sisi pengurus (HANYA super admin). aksi=\'daftar\' (filter jenis fitrah|maal|infak, status_verifikasi, q, tahun, limit), \'direct\' (catat zakat manual: nama, alamat, jenis, nominal; opsional berat_beras_kg, harga_beras_per_kg, jumlah_jiwa, tanggal, keterangan), \'verifikasi_tatap_muka\'/\'tolak_tatap_muka\' (id; tolak pakai alasan), \'antrean_transfer\' (pengajuan transfer menunggu), \'verifikasi_transfer\' (id + status valid|ditolak|perlu_tinjauan + opsional catatan), \'kuitansi\' (id → tautan PDF).')]
class DkmZakatAdmin extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'jenis' => 'string',
        'status' => 'string',
        'q' => 'string',
        'tahun' => 'integer',
        'limit' => 'integer',
        'nama' => 'string',
        'alamat' => 'string',
        'nominal' => 'number',
        'berat_beras_kg' => 'number',
        'harga_beras_per_kg' => 'number',
        'jumlah_jiwa' => 'integer',
        'tanggal' => 'string',
        'keterangan' => 'string',
        'catatan' => 'string',
        'alasan' => 'string',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/zakat';

        return $this->pilih($request, [
            'daftar' => [
                'path' => $dasar,
                'body' => fn (array $n): array => self::rapikan([
                    'jenis' => $n['jenis'] ?? null,
                    'status_verifikasi' => $n['status'] ?? null,
                    'q' => $n['q'] ?? null,
                    'tahun' => $n['tahun'] ?? null,
                    'limit' => $n['limit'] ?? null,
                ]),
                'limit' => fn (array $n): int => max(1, min((int) ($n['limit'] ?? 25), 50)),
            ],
            'direct' => [
                'method' => 'POST',
                'path' => $dasar . '/direct',
                'body' => fn (array $n): array => self::rapikan([
                    'nama_jiwa_keluarga' => $n['nama'] ?? null,
                    'jenis' => $n['jenis'] ?? null,
                    'nominal' => $n['nominal'] ?? null,
                    'alamat' => $n['alamat'] ?? null,
                    'tanggal' => $n['tanggal'] ?? null,
                    'keterangan' => $n['keterangan'] ?? null,
                    'berat_beras_kg' => $n['berat_beras_kg'] ?? null,
                    'harga_beras_per_kg' => $n['harga_beras_per_kg'] ?? null,
                    'jumlah_jiwa' => $n['jumlah_jiwa'] ?? null,
                ]),
                'wajib' => ['nama', 'jenis', 'nominal'],
                'pesan_wajib' => 'Butuh nama, jenis, dan nominal.',
            ],
            'verifikasi_tatap_muka' => [
                'method' => 'POST',
                'path' => $dasar . '/tatap-muka/{id}/verifikasi',
                'pesan_id' => 'Butuh id zakat tatap muka.',
            ],
            'tolak_tatap_muka' => [
                'method' => 'POST',
                'path' => $dasar . '/tatap-muka/{id}/tolak',
                'pesan_id' => 'Butuh id zakat tatap muka.',
                'body' => fn (array $n): array => self::rapikan(['alasan' => $n['alasan'] ?? null]),
            ],
            'antrean_transfer' => ['path' => $dasar . '/antrean-transfer', 'limit' => 25],
            'verifikasi_transfer' => [
                'method' => 'POST',
                'path' => $dasar . '/verifikasi/{id}',
                'pesan_id' => 'Butuh id pengajuan dan status valid|ditolak|perlu_tinjauan.',
                'body' => fn (array $n): array => self::rapikan([
                    'status' => $n['status'] ?? null,
                    'catatan' => $n['catatan'] ?? null,
                ]),
                'wajib' => ['id', 'status'],
                'pesan_wajib' => 'Butuh id pengajuan dan status valid|ditolak|perlu_tinjauan.',
            ],
            'kuitansi' => [
                'path' => $dasar . '/kuitansi/{id}',
                'pesan_id' => 'Butuh id zakat.',
                'unduh' => 'kuitansi_url',
            ],
        ], $kontak);
    }
}
