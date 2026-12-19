<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_verifikasi_transfer')]
#[Description('Catat hasil verifikasi bukti transfer jemaah setelah struk benar-benar diperiksa (jenis, nominal PERSIS pengajuan, kode_unik 3 digit penanda pengajuan, tanggal \'YYYY-MM-DD HH:MM:SS\' dari struk, nomor_referensi unik dari bank, rekening tujuan, bukti_hash SHA-256 foto struknya sendiri untuk cegah foto dipakai ulang). status=\'valid\' kalau asli, \'edited\' kalau terindikasi editan, \'warning\' kalau perlu tinjauan. Kas tercatat otomatis hanya saat terverifikasi, dan respons akan sertakan admin_kontak + identitas pengaju supaya bot bisa kirim notifikasi+foto struk ke super admin sendiri.')]
class DkmVerifikasiTransfer extends BaseTool
{
    protected array $butuh = [
        'jenis' => 'string:wajib',
        'nominal' => 'number:wajib',
        'kode_unik' => 'string:wajib',
        'tanggal' => 'string',
        'nomor_referensi' => 'string',
        'rekening' => 'string',
        'status' => 'string',
        'bukti_hash' => 'string',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->pilih($request, [
            '__baku' => [
                'method' => 'POST',
                'path' => 'v1/masjid/verify-payment',
                'pilihan' => [
                    'jenis' => ['zakat', 'infak', 'kurban'],
                    'status' => ['valid', 'edited', 'warning'],
                ],
                'pesan_pilihan' => [
                    'jenis' => "jenis harus 'zakat', 'infak', atau 'kurban'.",
                    'status' => "status harus 'valid', 'edited', atau 'warning'.",
                ],
                'baku' => ['status' => 'valid'],
                'body' => fn (array $n): array => self::rapikan([
                    'jenis' => $n['jenis'] ?? null,
                    'nominal' => $n['nominal'] ?? null,
                    'kode_unik' => (string) ($n['kode_unik'] ?? ''),
                    'status' => $n['status'] ?? 'valid',
                    'tanggal' => $n['tanggal'] ?? null,
                    'nomor_referensi' => $n['nomor_referensi'] ?? null,
                    'rekening' => $n['rekening'] ?? null,
                    'bukti_hash' => $n['bukti_hash'] ?? null,
                ]),
                'wajib' => ['nominal', 'kode_unik'],
                'pesan_wajib' => 'Butuh nominal PERSIS pengajuan dan kode_unik 3 digit.',
            ],
        ], null);
    }
}
