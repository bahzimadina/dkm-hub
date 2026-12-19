<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\Support\DkmHub;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/**
 * Dasar semua tool MCP DKM Hub.
 *
 * Tiap tool cukup mendeklarasikan:
 *   - `$butuh` : peta parameter → tipe (`string`, `integer`, `number`,
 *                `boolean`, `array`, tambahkan `:wajib` bila wajib diisi);
 *   - `jalan()`: gerbang peran + daftar aksi (lihat `pilih()`).
 *
 * Semua panggilan ke data masjid lewat `DkmHub` (in-process, rute API asli)
 * sehingga RBAC backend tetap berlaku apa adanya.
 */
abstract class BaseTool extends Tool
{
    /** @var array<string, string> */
    protected array $butuh = [];

    /** Keterangan tambahan per parameter (opsional). */
    protected array $ket = [];

    public function handle(Request $request): Response
    {
        $kontak = array_key_exists('kontak', $this->butuh)
            ? DkmHub::kontak((string) ($request->get('kontak') ?? ''))
            : null;

        // FR-ADM-02 (revisi 2026-10-15): killswitch WAJIB dicek DI SINI juga
        // (bukan cuma di DkmHub::kirim()) — beberapa tool "publik" (jadwal
        // sholat, Quran, doa harian, arah kiblat, kalkulator kurban) memanggil
        // API luar atau kalkulasi lokal LANGSUNG, tanpa pernah lewat
        // DkmHub::panggil()/kirim() sama sekali, jadi gerbang di sana
        // terlewati total (bug nyata ditemukan 2026-10-15: dkm_jadwal_sholat
        // tetap menjawab walau layanan sudah dinonaktifkan). handle() adalah
        // SATU-SATUNYA titik yang benar-benar dilalui SEMUA tool tanpa
        // kecuali — gerbang WAJIB ada di sini, DkmHub::kirim() cuma lapis
        // tambahan (defense in depth) untuk tool yang memang proxy ke sana.
        //
        // Pakai `$request->get('kontak')` LANGSUNG (bukan cuma $kontak di
        // atas) karena tool yang TIDAK mendeklarasikan 'kontak' di $butuh
        // (public, tidak wajib kontak) tetap harus bisa diidentifikasi kalau
        // AI kebetulan mengirimkannya — fail-closed: kalau benar-benar tidak
        // ada kontak sama sekali, dianggap TIDAK DIKENAL (diperlakukan sama
        // seperti jemaah, bukan pengurus) demi keamanan.
        $kontakMentah = (string) ($request->get('kontak') ?? '');
        $kontakUntukGerbang = $kontak ?? ($kontakMentah !== '' ? DkmHub::kontak($kontakMentah) : '');

        // 'platform' SELALU dibaca langsung dari request (bukan $butuh) --
        // sama seperti fallback kontak di atas. WAJIB diisi 'whatsapp' oleh
        // AI/bot setiap kali sesi sedang melayani WhatsApp; kalau sesi
        // Telegram/CLI/lain, JANGAN diisi 'whatsapp' sama sekali (boleh
        // dikosongkan). Killswitch FR-ADM-02 cuma berlaku saat platform
        // PERSIS 'whatsapp' -- lihat DkmHub::gerbangKillswitchTool().
        $platform = (string) ($request->get('platform') ?? '');

        if ($blokir = DkmHub::gerbangKillswitchTool(static::class, $kontakUntukGerbang, $platform)) {
            return Response::text((string) ($blokir->getContent() ?: ''));
        }

        return $this->jalan($request, $kontak);
    }

    abstract protected function jalan(Request $request, ?string $kontak): Response;

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        $keluar = [];

        foreach ($this->butuh as $nama => $spek) {
            [$tipe, $sifat] = array_pad(explode(':', $spek, 2), 2, null);

            $kolom = match ($tipe) {
                'integer' => $schema->integer(),
                'number' => $schema->number(),
                'boolean' => $schema->boolean(),
                'object' => $schema->object(),
                'array' => $schema->array()->items($schema->integer()),
                default => $schema->string(),
            };

            $ket = $this->ket[$nama] ?? null;
            if ($ket !== null && method_exists($kolom, 'description')) {
                $kolom = $kolom->description($ket);
            }

            if ($sifat === 'wajib' && method_exists($kolom, 'required')) {
                $kolom = $kolom->required();
            }

            $keluar[$nama] = $kolom;
        }

        return $keluar;
    }

    // ------------------------------------------------------------------
    // Gerbang & keluaran
    // ------------------------------------------------------------------

    /** @param array<int, string> $diizinkan */
    protected function gate(?string $kontak, array $diizinkan = DkmHub::ADMIN): ?Response
    {
        [$boleh, $pesan] = DkmHub::boleh($kontak, $diizinkan);

        return $boleh ? null : Response::text(DkmHub::tolak($pesan));
    }

    /** @param array{0: int, 1: mixed} $hasil */
    protected function keluarkan(array $hasil, int $limit = 0): Response
    {
        return Response::text(DkmHub::out($hasil[0], $hasil[1], [], $limit));
    }

    protected function ditolak(string $pesan): Response
    {
        return Response::text(DkmHub::tolak($pesan));
    }

    /** Buang kolom yang kosong (meniru perilaku tool lama). */
    protected static function rapikan(array $baris): array
    {
        $keluar = [];

        foreach ($baris as $kolom => $nilai) {
            if (DkmHub::terisi($nilai)) {
                $keluar[$kolom] = $nilai;
            }
        }

        return $keluar;
    }

    // ------------------------------------------------------------------
    // Mesin aksi (meniru persis perilaku tool lama)
    // ------------------------------------------------------------------

    /**
     * Jalankan aksi yang dipilih model berdasarkan tabel rute.
     *
     * Bentuk satu rute:
     *   'method'   => 'GET' | 'POST' | 'PUT' | 'DELETE'   (default GET)
     *   'path'     => 'v1/...' atau closure(array $nilai): string
     *   'ambil'    => [kolom, ...]   kolom yang diteruskan (query bila GET,
     *                                body bila POST/PUT/DELETE)
     *   'body'     => closure(array $nilai): array  (bila bentuk body khusus)
     *   'tambah'   => [kolom => nilai tetap]
     *   'wajib'    => [kolom, ...] + 'pesan_wajib'
     *   'pilihan'  => [kolom => [nilai sah, ...]] + 'pesan_pilihan'
     *                 (nilai kosong / tidak dikenal = ditolak)
     *   'baku'     => [kolom => nilai default] (diisi bila model tidak mengirim)
     *   'bool'     => [kolom, ...]  kolom boolean yang tetap dikirim saat false
     *   'clamp'    => [kolom => [min, maks]]
     *   'id'       => nama kolom sumber {id} (default 'id') + 'pesan_id'
     *   'khusus'   => closure(array $nilai): ?string  (pesan tolak bila ada)
     *   'limit'    => batas jumlah baris keluaran (int atau closure(array): int)
     *   'wa'       => true → kolom `wa_reply` dari backend diprioritaskan
     *   'unduh'    => nama kolom berisi URL berkas (untuk unduh=true)
     *
     * @param  array<string, mixed>  $rute
     */
    protected function pilih(Request $request, array $rute, ?string $kontak): Response
    {
        $aksi = (string) ($request->get('aksi') ?? '');

        if ($aksi === '' && array_key_exists('__baku', $rute)) {
            $aksi = '__baku';
        }

        if (! array_key_exists($aksi, $rute)) {
            $daftar = array_values(array_diff(array_keys($rute), ['__baku']));

            return $this->ditolak('aksi harus ' . implode('/', $daftar) . '.');
        }

        $rt = $rute[$aksi];
        $nilai = $request->all();

        if (isset($rt['baku']) && is_array($rt['baku'])) {
            $nilai = array_merge($rt['baku'], array_filter($nilai, fn ($v) => $v !== null));
        }

        if (isset($rt['sama']) && is_array($rt['sama'])) {
            $nilai = array_merge($nilai, $rt['sama']);
        }

        foreach (($rt['pilihan'] ?? []) as $kolom => $sah) {
            $isi = (string) ($nilai[$kolom] ?? '');

            if (! in_array($isi, $sah, true)) {
                return $this->ditolak(
                    $rt['pesan_pilihan'][$kolom] ?? "Nilai kolom {$kolom} tidak dikenal."
                );
            }
        }

        $kurang = [];
        foreach (($rt['wajib'] ?? []) as $kolom) {
            if (! DkmHub::terisi($nilai[$kolom] ?? null)) {
                $kurang[] = $kolom;
            }
        }

        if ($kurang !== []) {
            return $this->ditolak($rt['pesan_wajib'] ?? 'Butuh ' . implode(', ', $kurang) . '.');
        }

        $path = $rt['path'];
        if (is_callable($path)) {
            $path = (string) $path($nilai);
        }

        if (str_contains($path, '{id}')) {
            $id = (int) ($nilai[$rt['id'] ?? 'id'] ?? 0);

            if ($id <= 0) {
                return $this->ditolak($rt['pesan_id'] ?? 'Butuh id.');
            }

            $path = str_replace('{id}', (string) $id, $path);
        }

        if (isset($rt['khusus']) && is_callable($rt['khusus'])) {
            $pesan = $rt['khusus']($nilai, $rt);

            if (is_string($pesan) && $pesan !== '') {
                return $this->ditolak($pesan);
            }
        }

        $isi = [];
        if (isset($rt['body']) && is_callable($rt['body'])) {
            $isi = (array) $rt['body']($nilai);
        } else {
            foreach (($rt['ambil'] ?? []) as $kolom) {
                $nilaiKolom = $nilai[$kolom] ?? null;
                $bolehFalse = in_array($kolom, $rt['bool'] ?? [], true);

                if ($bolehFalse && array_key_exists($kolom, $nilai)) {
                    $nilaiKolom = (bool) $nilaiKolom;
                } elseif (! DkmHub::terisi($nilaiKolom)) {
                    continue;
                }

                if (isset($rt['clamp'][$kolom])) {
                    [$min, $maks] = $rt['clamp'][$kolom];
                    $nilaiKolom = max($min, min($maks, (int) $nilaiKolom));
                }

                $isi[$kolom] = $nilaiKolom;
            }
        }

        foreach (($rt['tambah'] ?? []) as $kolom => $nilaiTetap) {
            $isi[$kolom] = $nilaiTetap;
        }

        $method = strtoupper((string) ($rt['method'] ?? 'GET'));
        $query = $method === 'GET' ? $isi : [];
        $body = $method === 'GET' ? [] : $isi;

        $hasil = DkmHub::panggil($method, $path, $query, $body, $kontak);

        if (isset($rt['unduh']) && is_array($hasil[1]) && (bool) ($request->get('unduh') ?? false)) {
            $url = $hasil[1][$rt['unduh']] ?? null;

            if (is_string($url) && $url !== '') {
                $hasil[1] = array_merge($hasil[1], DkmHub::unduhKeLokal($url));
            }
        }

        if (($rt['wa'] ?? false) === true) {
            $wa = DkmHub::wa($hasil[1]);

            if ($wa !== '') {
                return Response::text($wa);
            }
        }

        $batas = $rt['limit'] ?? 0;
        $batas = is_callable($batas) ? (int) $batas($nilai) : (int) $batas;

        return Response::text(DkmHub::out($hasil[0], $hasil[1], $rt['keys'] ?? [], $batas));
    }
}
