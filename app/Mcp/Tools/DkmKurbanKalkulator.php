<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('dkm_kurban_kalkulator')]
#[Description('Kalkulator distribusi daging kurban masjid (publik, boleh jemaah). Baca-saja/simulasi: tanpa parameter → angka distribusi aktual saat ini (total ekor, karkas, hak pekurban, untuk penerima, jumlah KK/jiwa, jatah per jiwa). Dengan opsional berat_bersih dan/atau jatah_per_jiwa_gram → SIMULASI apa-jika (what-if) diterapkan ke seluruh data, tidak pernah disimpan. TIDAK bisa mengecek kurban milik orang tertentu (itu lewat dkm_kurban_ringkas atau kupon pribadi).')]
class DkmKurbanKalkulator extends BaseTool
{
    protected array $butuh = [
        'berat_bersih' => 'number',
        'jatah_per_jiwa_gram' => 'integer',
        'kontak' => 'string',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        return $this->pilih($request, [
            '__baku' => [
                'path' => 'v1/masjid/kurban/kalkulator-publik',
                'ambil' => ['berat_bersih', 'jatah_per_jiwa_gram'],
            ],
        ], $kontak);
    }
}
