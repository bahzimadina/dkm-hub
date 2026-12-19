<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_zakat_tatap_muka')]
#[Description('Zakat/infak TATAP MUKA (super admin & marbot). aksi=\'daftar\' = LIHAT daftar penerimaan + status verifikasi (opsional status_filter=\'menunggu\'|\'terverifikasi\', limit) — pakai ini kalau marbot minta \'daftar penerimaan/verifikasi zakat tatap muka\'; kalau hasilnya kosong, katakan belum ada yang tercatat (jangan menolak dengan alasan \'ranah pengurus\'). aksi=\'catat\' (default) = catat baru: jenis=\'fitrah\'|\'maal\'|\'infak\', nama_jiwa_keluarga, tanggal, nominal/berat_beras_kg, status_verifikasi (\'terverifikasi\' → uang tunai langsung masuk kas, \'menunggu\' → belum masuk kas sampai pengurus verifikasi). Beras murni: nominal 0.')]
class DkmZakatTatapMuka extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string',
        'kontak' => 'string:wajib',
        'jenis' => 'string',
        'nama_jiwa_keluarga' => 'string',
        'tanggal' => 'string',
        'alamat' => 'string',
        'nominal' => 'number',
        'berat_beras_kg' => 'number',
        'harga_beras_per_kg' => 'number',
        'status_verifikasi' => 'string',
        'status_filter' => 'string',
        'limit' => 'integer',
        'tanggal_mulai' => 'string',
        'tanggal_selesai' => 'string',
    ];

    protected array $ket = [
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…). Jangan menebak atau memakai nomor orang lain.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        if ($tolak = $this->gate($kontak, DkmHub::ADMIN_MARBOT)) {
            return $tolak;
        }

        $catat = [
            'method' => 'POST',
            'path' => 'v1/masjid/zakat/tatap-muka',
            'baku' => ['status_verifikasi' => 'menunggu'],
            'ambil' => ['jenis', 'nama_jiwa_keluarga', 'tanggal', 'status_verifikasi', 'alamat',
                'nominal', 'berat_beras_kg', 'harga_beras_per_kg'],
            'pilihan' => [
                'jenis' => ['fitrah', 'maal', 'infak'],
                'status_verifikasi' => ['menunggu', 'terverifikasi'],
            ],
            'pesan_pilihan' => [
                'jenis' => "jenis harus 'fitrah', 'maal', atau 'infak'.",
                'status_verifikasi' => "status_verifikasi harus 'menunggu' atau 'terverifikasi'.",
            ],
            'wajib' => ['nama_jiwa_keluarga', 'tanggal'],
            'pesan_wajib' => 'Butuh nama_jiwa_keluarga dan tanggal (YYYY-MM-DD).',
            'khusus' => fn (array $n): ?string => (empty($n['nominal']) && empty($n['berat_beras_kg']))
                ? 'Isi nominal (uang) dan/atau berat_beras_kg.'
                : null,
        ];

        return $this->pilih($request, [
            'daftar' => [
                'path' => 'v1/masjid/marbot/zakat-tatap-muka',
                'body' => fn (array $n): array => self::rapikan([
                    'status' => $n['status_filter'] ?? null,
                    'limit' => $n['limit'] ?? null,
                    'start_date' => $n['tanggal_mulai'] ?? null,
                    'end_date' => $n['tanggal_selesai'] ?? null,
                ]),
                'limit' => fn (array $n): int => max(1, min((int) ($n['limit'] ?? 30), 50)),
                'wa' => true,
            ],
            'catat' => $catat,
            '__baku' => $catat,
        ], $kontak);
    }
}
