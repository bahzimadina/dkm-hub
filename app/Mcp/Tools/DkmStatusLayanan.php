<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_status_layanan')]
#[Description('Cek apakah layanan tanya jawab otomatis WhatsApp sedang aktif. WAJIB dipanggil lebih dulu sebelum menjawab pertanyaan konten apa pun. Kalau aktif=false, balas persis pesan_nonaktif dan jangan menjawab yang lain.')]
class DkmStatusLayanan extends BaseTool
{
    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->keluarkan(DkmHub::panggil('GET', 'v1/masjid/whatsapp-status'));
    }
}
