<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_kurban_admin')]
#[Description('Kelola kurban dari chat (HANYA super admin). aksi=\'daftar\' (filter q, status_pembayaran, payment_method tunai|transfer, jenis_hewan, limit), \'ubah\' (id + berat_bersih, hak_persen, hak_paha_cap_kg, jatah_per_jiwa_gram, opsi_daging, organ_detail, nomor_kelompok, nomor_whatsapp, atas_nama), \'verifikasi\' (id → LUNAS), \'tolak\' (id + alasan), \'status\' (id + status pendaftaran|tiba|disembelih|siap_diambil|selesai), \'kalkulator\' (opsional kurban_id/berat_bersih/jatah_per_jiwa_gram), \'terbitkan_kupon\' (kurban_id + sumber_penerima mustahik|jemaah|semua, opsional jemaah_ids/mustahik_ids), \'scan\' (kode kupon → validasi), \'redeem\' (kode kupon + opsional berat_gram).')]
class DkmKurbanAdmin extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string:wajib',
        'kontak' => 'string:wajib',
        'id' => 'integer',
        'q' => 'string',
        'status_pembayaran' => 'string',
        'payment_method' => 'string',
        'jenis_hewan' => 'string',
        'limit' => 'integer',
        'berat_bersih' => 'number',
        'hak_persen' => 'number',
        'hak_paha_cap_kg' => 'number',
        'jatah_per_jiwa_gram' => 'number',
        'opsi_daging' => 'string',
        'organ_detail' => 'string',
        'nomor_kelompok' => 'string',
        'nomor_whatsapp' => 'string',
        'atas_nama' => 'string',
        'alasan' => 'string',
        'status' => 'string',
        'kurban_id' => 'integer',
        'sumber_penerima' => 'string',
        'jemaah_ids' => 'array',
        'mustahik_ids' => 'array',
        'kode' => 'string',
        'berat_gram' => 'number',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak)) {
            return $tolak;
        }

        $dasar = 'v1/masjid/admin/kurban';
        $nomorKurban = fn (array $n): int => (int) (($n['kurban_id'] ?? 0) ?: ($n['id'] ?? 0));
        $kolom = fn (array $n): array => self::rapikan([
            'opsi_daging' => $n['opsi_daging'] ?? null,
            'organ_detail' => $n['organ_detail'] ?? null,
            'nomor_kelompok' => $n['nomor_kelompok'] ?? null,
            'nomor_whatsapp' => $n['nomor_whatsapp'] ?? null,
            'atas_nama' => $n['atas_nama'] ?? null,
            'berat_bersih' => $n['berat_bersih'] ?? null,
            'hak_persen' => $n['hak_persen'] ?? null,
            'hak_paha_cap_kg' => $n['hak_paha_cap_kg'] ?? null,
            'jatah_per_jiwa_gram' => $n['jatah_per_jiwa_gram'] ?? null,
        ]);

        return $this->pilih($request, [
            'daftar' => [
                'path' => $dasar,
                'ambil' => ['q', 'status_pembayaran', 'payment_method', 'jenis_hewan', 'limit'],
                'limit' => fn (array $n): int => max(1, min((int) ($n['limit'] ?? 25), 50)),
            ],
            'ubah' => [
                'method' => 'PUT',
                'path' => $dasar . '/{id}',
                'body' => $kolom,
                'pesan_id' => 'Butuh id kurban.',
                'khusus' => fn (array $n): ?string => $kolom($n) === [] ? 'Tidak ada kolom yang diubah.' : null,
            ],
            'verifikasi' => ['method' => 'POST', 'path' => $dasar . '/{id}/verifikasi', 'pesan_id' => 'Butuh id kurban.'],
            'tolak' => [
                'method' => 'POST',
                'path' => $dasar . '/{id}/tolak',
                'pesan_id' => 'Butuh id kurban.',
                'body' => fn (array $n): array => self::rapikan(['alasan' => $n['alasan'] ?? null]),
            ],
            'status' => [
                'method' => 'POST',
                'path' => $dasar . '/{id}/status',
                'pesan_id' => 'Butuh id kurban dan status baru.',
                'body' => fn (array $n): array => self::rapikan(['status' => $n['status'] ?? null]),
                'wajib' => ['id', 'status'],
                'pesan_wajib' => 'Butuh id kurban dan status baru.',
            ],
            'kalkulator' => [
                'path' => $dasar . '/kalkulator',
                'body' => fn (array $n): array => self::rapikan([
                    'kurban_id' => $nomorKurban($n),
                    'berat_bersih' => $n['berat_bersih'] ?? null,
                    'jatah_per_jiwa_gram' => $n['jatah_per_jiwa_gram'] ?? null,
                ]),
            ],
            'terbitkan_kupon' => [
                'method' => 'POST',
                'path' => $dasar . '/terbitkan-kupon',
                'body' => fn (array $n): array => self::rapikan([
                    'kurban_id' => $nomorKurban($n),
                    'sumber_penerima' => $n['sumber_penerima'] ?? null,
                    'jemaah_ids' => $n['jemaah_ids'] ?? null,
                    'mustahik_ids' => $n['mustahik_ids'] ?? null,
                ]),
                'limit' => 30,
            ],
            'scan' => [
                'method' => 'POST',
                'path' => $dasar . '/scan',
                'body' => fn (array $n): array => self::rapikan(['kode_kupon' => $n['kode'] ?? null]),
                'wajib' => ['kode'],
                'pesan_wajib' => 'Butuh kode kupon.',
            ],
            'redeem' => [
                'method' => 'POST',
                'path' => $dasar . '/redeem',
                'body' => fn (array $n): array => self::rapikan([
                    'kode_kupon' => $n['kode'] ?? null,
                    'berat_daging_gram' => $n['berat_gram'] ?? null,
                ]),
                'wajib' => ['kode'],
                'pesan_wajib' => 'Butuh kode kupon.',
            ],
        ], $kontak);
    }
}
