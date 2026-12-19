<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * Al-Qur'an (teks Arab + latin + terjemahan Indonesia), mirror dari fitur
 * Quran di PWA (resources/views/app/quran/*.blade.php) -- PWA sendiri cuma
 * pembungkus tampilan di atas API publik equran.id (lihat
 * app/quran/surah.blade.php baris ~100, `fetch(equran.id/api/v2/surat/...)`),
 * jadi tool ini memanggil API yang sama persis, bukan database DKM Hub
 * sendiri. Publik, boleh siapa saja.
 */
#[Name('dkm_quran')]
#[Description("Al-Qur'an: teks Arab + latin + terjemahan Indonesia per ayat, sumber sama dengan fitur Quran di PWA (API publik equran.id). Tanpa parameter = daftar 114 surah (nomor, nama, arti, jumlah ayat). Isi cari=<kata> = cari surah berdasarkan nama/arti. Isi surah=<nomor 1-114> = info surah + ayat 1-10 (default) atau atur ayat_mulai/ayat_akhir (maksimal rentang 20 ayat per permintaan, supaya tidak jadi satu pesan WA raksasa).")]
class DkmQuran extends BaseTool
{
    protected array $butuh = [
        'surah' => 'integer',
        'ayat_mulai' => 'integer',
        'ayat_akhir' => 'integer',
        'cari' => 'string',
        'kontak' => 'string',
    ];

    protected array $ket = [
        'surah' => 'Nomor surah, 1-114.',
        'ayat_mulai' => 'Nomor ayat awal yang ditampilkan (default 1).',
        'ayat_akhir' => 'Nomor ayat akhir yang ditampilkan (default ayat_mulai+9, maksimal rentang 20 ayat).',
        'cari' => 'Cari surah berdasarkan nama latin atau arti (mis. "yasin", "cahaya", "kisah").',
        'kontak' => 'Nomor WhatsApp pengirim (format 62…) kalau ada, untuk cek killswitch layanan. Boleh kosong.',
    ];

    protected function jalan(Request $request, ?string $kontak): Response
    {
        $nomorSurah = (int) ($request->get('surah') ?? 0);
        $cari = trim((string) ($request->get('cari') ?? ''));

        try {
            if ($nomorSurah > 0) {
                return $this->bacaSurah($request, $nomorSurah);
            }

            if ($cari !== '') {
                return $this->cariSurah($cari);
            }

            return $this->daftarSurah();
        } catch (\Throwable $e) {
            return $this->ditolak('Tidak bisa menghubungi layanan Al-Qur\'an saat ini, coba lagi sebentar lagi.');
        }
    }

    private function daftarSurah(): Response
    {
        $resp = Http::timeout(15)->get('https://equran.id/api/v2/surat');

        if (! $resp->ok() || (int) $resp->json('code') !== 200) {
            return $this->ditolak('Gagal mengambil daftar surah.');
        }

        $daftar = array_map(static fn (array $s): array => [
            'nomor' => $s['nomor'],
            'nama_latin' => $s['namaLatin'],
            'arti' => $s['arti'],
            'jumlah_ayat' => $s['jumlahAyat'],
            'tempat_turun' => $s['tempatTurun'],
        ], (array) $resp->json('data'));

        return Response::text(json_encode([
            'status' => 'success',
            'jumlah_surah' => count($daftar),
            'surah' => $daftar,
            'catatan' => "Kirim lagi dengan surah=<nomor 1-114> untuk baca isinya.",
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function cariSurah(string $kata): Response
    {
        $resp = Http::timeout(15)->get('https://equran.id/api/v2/surat');

        if (! $resp->ok() || (int) $resp->json('code') !== 200) {
            return $this->ditolak('Gagal mengambil daftar surah.');
        }

        $kataKecil = mb_strtolower($kata);
        $cocok = array_values(array_filter((array) $resp->json('data'), static function (array $s) use ($kataKecil): bool {
            return str_contains(mb_strtolower($s['namaLatin']), $kataKecil)
                || str_contains(mb_strtolower($s['arti']), $kataKecil);
        }));

        if ($cocok === []) {
            return $this->ditolak("Tidak ada surah yang cocok dengan \"{$kata}\".");
        }

        return Response::text(json_encode([
            'status' => 'success',
            'surah' => array_map(static fn (array $s): array => [
                'nomor' => $s['nomor'],
                'nama_latin' => $s['namaLatin'],
                'arti' => $s['arti'],
                'jumlah_ayat' => $s['jumlahAyat'],
            ], $cocok),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function bacaSurah(Request $request, int $nomorSurah): Response
    {
        if ($nomorSurah < 1 || $nomorSurah > 114) {
            return $this->ditolak('Nomor surah harus antara 1 dan 114.');
        }

        $resp = Http::timeout(15)->get("https://equran.id/api/v2/surat/{$nomorSurah}");

        if (! $resp->ok() || (int) $resp->json('code') !== 200) {
            return $this->ditolak("Gagal mengambil Surah #{$nomorSurah}.");
        }

        $data = (array) $resp->json('data');
        $semuaAyat = (array) ($data['ayat'] ?? []);
        $totalAyat = count($semuaAyat);

        $mulai = max(1, (int) ($request->get('ayat_mulai') ?? 1));
        $akhir = (int) ($request->get('ayat_akhir') ?? ($mulai + 9));
        $akhir = min($akhir, $mulai + 19, $totalAyat); // maksimal rentang 20 ayat per permintaan
        $akhir = max($akhir, $mulai);

        if ($mulai > $totalAyat) {
            return $this->ditolak("Surah {$data['namaLatin']} cuma punya {$totalAyat} ayat.");
        }

        $potongan = array_values(array_filter($semuaAyat, static fn (array $a): bool =>
            $a['nomorAyat'] >= $mulai && $a['nomorAyat'] <= $akhir
        ));

        $ayatRingkas = array_map(static fn (array $a): array => [
            'nomor_ayat' => $a['nomorAyat'],
            'arab' => $a['teksArab'],
            'latin' => $a['teksLatin'],
            'terjemahan' => $a['teksIndonesia'],
        ], $potongan);

        return Response::text(json_encode([
            'status' => 'success',
            'nomor_surah' => $data['nomor'],
            'nama_latin' => $data['namaLatin'],
            'arti' => $data['arti'],
            'tempat_turun' => $data['tempatTurun'],
            'jumlah_ayat_total' => $totalAyat,
            'rentang_ditampilkan' => "{$mulai}-{$akhir}",
            'ayat' => $ayatRingkas,
            'catatan' => $akhir < $totalAyat
                ? "Masih ada ayat {$akhir}+1 sampai {$totalAyat}. Kirim lagi dengan surah={$nomorSurah}&ayat_mulai=" . ($akhir + 1) . ' untuk lanjut baca.'
                : 'Ini ayat terakhir surah ini.',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
