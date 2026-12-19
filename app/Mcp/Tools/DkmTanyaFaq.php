<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_tanya_faq')]
#[Description('Layanan tanya jawab otomatis resmi (rekening zakat/infak, jadwal petugas, cara zakat, status kurban, kupon/QR surat pengambilan kurban-mustahik milik pengirim, agenda, hari besar, dan obrolan santai). Kirim pertanyaan ASLI pengirim apa adanya, lalu gunakan \'reply_text\' dari hasilnya sebagai balasan WhatsApp. Kalau hasilnya memuat \'qr_url\', itu gambar QR kupon yang harus ikut dilampirkan ke chat.')]
class DkmTanyaFaq extends BaseTool
{
    protected array $butuh = [
        'pertanyaan' => 'string:wajib',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->pilih($request, [
            '__baku' => [
                'method' => 'POST',
                'path' => 'v1/masjid/faq',
                // FR-KRB-09: kontak ikut dikirim -- dipakai FaqService utk
                // mencocokkan kupon kurban/mustahik milik pengirim sendiri.
                'body' => fn (array $n): array => [
                    'question' => (string) ($n['pertanyaan'] ?? ''),
                    'kontak' => $kontak,
                ],
                'wajib' => ['pertanyaan'],
                'pesan_wajib' => 'Butuh pertanyaan pengirim.',
                // Kalau balasannya memuat qr_url (kupon kurban/mustahik),
                // sediakan juga sebagai berkas lokal -- sama pola dgn
                // DkmMustahik aksi 'kupon'.
                'unduh' => 'qr_url',
            ],
        ], null);
    }
}
