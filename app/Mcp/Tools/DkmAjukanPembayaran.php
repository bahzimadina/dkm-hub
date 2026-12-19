<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_ajukan_pembayaran')]
#[Description('Jemaah ingin bayar/transfer (zakat_fitrah, zakat_maal, infak, kurban, atau donasi_event) langsung dari chat. WAJIB panggil aksi=status LEBIH DULU sebelum menanyakan "mau bayar jenis apa" ke jemaah -- zakat_fitrah dan kurban PUNYA PERIODE AKTIF yang mengikuti pengaturan website, jangan sodorkan pilihan yang sedang tidak dibuka. aksi=ajukan (default) terbitkan kode unik + instruksi pembayaran (rekening atau QRIS, unduh=true untuk kirim QRIS sebagai gambar). Setelah ajukan, jemaah transfer lalu kirim foto struk -> gunakan dkm_verifikasi_transfer dengan kode_unik yang sama.')]
class DkmAjukanPembayaran extends BaseTool
{
    protected array $butuh = [
        'aksi' => 'string',
        'jenis' => 'string',
        'nominal' => 'number',
        'metode' => 'string',
        'nama' => 'string',
        'event_id' => 'number',
        'kontak' => 'string',
    ];

    protected array $ket = [
        'aksi' => "'status' (cek jenis mana saja yang sedang bisa diajukan, PANGGIL INI DULU) atau 'ajukan' (default, buat pengajuan baru).",
        'kontak' => 'Nomor WhatsApp pengirim PERSIS dari konteks pesan (format 62…), dipakai untuk mencatat siapa pengaju & notifikasi admin.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->pilih($request, [
            'status' => [
                'path' => 'v1/masjid/ajukan-pembayaran/status',
            ],
            'ajukan' => [
                'method' => 'POST',
                'path' => 'v1/masjid/ajukan-pembayaran',
                'pilihan' => [
                    'jenis' => ['zakat_fitrah', 'zakat_maal', 'infak', 'kurban', 'donasi_event'],
                    'metode' => ['transfer', 'qris'],
                ],
                'pesan_pilihan' => [
                    'jenis' => "jenis harus salah satu dari: zakat_fitrah, zakat_maal, infak, kurban, donasi_event.",
                    'metode' => "metode harus 'transfer' atau 'qris'.",
                ],
                'body' => fn (array $n): array => self::rapikan([
                    'jenis' => $n['jenis'] ?? null,
                    'nominal' => $n['nominal'] ?? null,
                    'metode' => $n['metode'] ?? null,
                    'nama' => $n['nama'] ?? null,
                    'event_id' => $n['event_id'] ?? null,
                ]),
                'wajib' => ['jenis', 'nominal', 'metode'],
                'pesan_wajib' => 'Butuh jenis pembayaran, nominal, dan metode (transfer/qris).',
                'unduh' => 'qris_url',
            ],
            '__baku' => [
                'method' => 'POST',
                'path' => 'v1/masjid/ajukan-pembayaran',
                'pilihan' => [
                    'jenis' => ['zakat_fitrah', 'zakat_maal', 'infak', 'kurban', 'donasi_event'],
                    'metode' => ['transfer', 'qris'],
                ],
                'pesan_pilihan' => [
                    'jenis' => "jenis harus salah satu dari: zakat_fitrah, zakat_maal, infak, kurban, donasi_event.",
                    'metode' => "metode harus 'transfer' atau 'qris'.",
                ],
                'body' => fn (array $n): array => self::rapikan([
                    'jenis' => $n['jenis'] ?? null,
                    'nominal' => $n['nominal'] ?? null,
                    'metode' => $n['metode'] ?? null,
                    'nama' => $n['nama'] ?? null,
                    'event_id' => $n['event_id'] ?? null,
                ]),
                'wajib' => ['jenis', 'nominal', 'metode'],
                'pesan_wajib' => 'Butuh jenis pembayaran, nominal, dan metode (transfer/qris).',
                'unduh' => 'qris_url',
            ],
        ], $kontak);
    }
}
