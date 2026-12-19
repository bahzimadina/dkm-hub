<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Dynamic Color (M3) — FR-TEMA-01.
 *
 * Alur: generateDraft() (panggil skrip Node sekali-jalan, simpan hasil
 * sebagai draft/pending) -> admin lihat preview di UI -> terapkanDraft()
 * (draft jadi aktif, tulis CSS terbakar) ATAU buangDraft() (batal).
 * Saklar aktifkan()/nonaktifkan() adalah kill switch independen: non-aktif
 * = abaikan palet_aktif sepenuhnya, kembali ke warna brand statis tanpa
 * menghapus data apa pun (reversibel instan).
 *
 * SEMUA nilai disimpan sebagai JSON string di tabel settings (lewat model
 * Setting yang sudah ada, kategori 'tema') -- tidak perlu tabel/migrasi baru.
 */
class DynamicThemeService
{
    protected const KUNCI_AKTIF = 'tema.dinamis.aktif';
    protected const KUNCI_SUMBER = 'tema.dinamis.sumber_gambar';
    protected const KUNCI_DRAFT = 'tema.dinamis.palet_draft';
    protected const KUNCI_PALET_AKTIF = 'tema.dinamis.palet_aktif';
    protected const KUNCI_DIPERBARUI = 'tema.dinamis.diperbarui_pada';

    /** Path CSS terbakar yang di-link dari layouts.panel (relatif ke public/). */
    public const CSS_PUBLIK = 'css/tema-dinamis.css';

    /**
     * Jalankan skrip Node generate-theme.mjs untuk sebuah gambar dan simpan
     * hasilnya sebagai DRAFT (belum diterapkan ke tampilan).
     *
     * @param  string  $pathAbsolut  Path absolut ke berkas gambar di server.
     * @param  string  $sumberRelatif  Path relatif (utk disimpan sbg metadata, mis. 'masjid/xxx.jpg').
     * @return array{seed_hex:string,monokrom:bool,scheme:array,peringatan_kontras:array}
     *
     * @throws \RuntimeException bila skrip gagal / gambar tidak valid.
     */
    public function generateDraft(string $pathAbsolut, string $sumberRelatif): array
    {
        if (! is_file($pathAbsolut)) {
            throw new \RuntimeException("Berkas gambar tidak ditemukan: {$pathAbsolut}");
        }

        $payload = $this->jalankanSkrip([$pathAbsolut]);

        Setting::set(self::KUNCI_DRAFT, json_encode($payload), 'tema');
        Setting::set(self::KUNCI_SUMBER, $sumberRelatif, 'tema');
        Setting::set(self::KUNCI_DIPERBARUI, now()->toIso8601String(), 'tema');

        return $payload;
    }

    /**
     * Sama seperti generateDraft(), tapi admin pilih warna sendiri lewat
     * color picker -- tidak baca gambar sama sekali. Berguna utk logo
     * monokrom (hitam-putih) ATAU saat admin merasa hasil auto-detect dari
     * logo kurang pas dan mau tentukan sendiri.
     *
     * @param  string  $hex  Warna pilihan admin, format "#rrggbb".
     * @return array{seed_hex:string,monokrom:bool,scheme:array,peringatan_kontras:array}
     *
     * @throws \RuntimeException bila format hex tidak valid / skrip gagal.
     */
    public function generateDraftManual(string $hex): array
    {
        if (! preg_match('/^#?[0-9a-fA-F]{6}$/', $hex)) {
            throw new \RuntimeException("Format warna tidak valid: {$hex} (harus hex 6 digit, mis. #003626).");
        }

        $payload = $this->jalankanSkrip(['--seed', $hex]);

        Setting::set(self::KUNCI_DRAFT, json_encode($payload), 'tema');
        Setting::set(self::KUNCI_SUMBER, 'manual:'.$hex, 'tema');
        Setting::set(self::KUNCI_DIPERBARUI, now()->toIso8601String(), 'tema');

        return $payload;
    }

    /** Jalankan skrip Node generate-theme.mjs dengan argumen tertentu, urai JSON-nya. */
    protected function jalankanSkrip(array $argumen): array
    {
        $skrip = base_path('scripts/dynamic-color/generate-theme.mjs');

        $hasil = Process::timeout(30)->run(array_merge(['node', $skrip], $argumen));

        $stdout = trim($hasil->output());
        $payload = json_decode($stdout, true);

        if (! $hasil->successful() || ! is_array($payload)) {
            $pesan = $payload['error'] ?? ($hasil->errorOutput() ?: 'Keluaran skrip tema tidak valid.');
            throw new \RuntimeException("Gagal membuat tema warna: {$pesan}");
        }

        if (isset($payload['error'])) {
            throw new \RuntimeException("Gagal membuat tema warna: {$payload['error']}");
        }

        return $payload;
    }

    /** Ambil draft yang sedang menunggu konfirmasi (null bila tidak ada). */
    public function draft(): ?array
    {
        $raw = Setting::get(self::KUNCI_DRAFT);

        return $raw ? json_decode($raw, true) : null;
    }

    /** Buang draft tanpa menerapkannya (tidak mengubah palet aktif). */
    public function buangDraft(): void
    {
        Setting::set(self::KUNCI_DRAFT, null);
    }

    /**
     * Terapkan draft yang sedang ada: pindah jadi palet aktif, tulis ulang
     * berkas CSS terbakar. TIDAK otomatis menyalakan saklar aktif/nonaktif
     * -- itu keputusan terpisah (lihat aktifkan()).
     */
    public function terapkanDraft(): array
    {
        $draft = $this->draft();

        if (! $draft) {
            throw new \RuntimeException('Tidak ada draft tema untuk diterapkan. Generate dulu.');
        }

        Setting::set(self::KUNCI_PALET_AKTIF, json_encode($draft), 'tema');
        Setting::set(self::KUNCI_DRAFT, null);

        $this->tulisCssTerbakar($draft['scheme']['light'], $draft['scheme']['dark'] ?? null);

        return $draft;
    }

    /** Palet yang SEDANG AKTIF (null bila belum pernah diterapkan). */
    public function paletAktif(): ?array
    {
        $raw = Setting::get(self::KUNCI_PALET_AKTIF);

        return $raw ? json_decode($raw, true) : null;
    }

    /** Apakah Dynamic Color sedang MENYALA (saklar) -- kill switch. */
    public function aktif(): bool
    {
        return (bool) Setting::get(self::KUNCI_AKTIF, false);
    }

    public function aktifkan(): void
    {
        if (! $this->paletAktif()) {
            throw new \RuntimeException('Belum ada palet yang diterapkan -- generate & terapkan draft dulu sebelum menyalakan.');
        }

        Setting::set(self::KUNCI_AKTIF, '1', 'tema');
    }

    /** Nonaktifkan (kill switch) -- TIDAK menghapus palet_aktif, cuma berhenti dipakai. */
    public function nonaktifkan(): void
    {
        Setting::set(self::KUNCI_AKTIF, '0', 'tema');
    }

    /** Path gambar sumber yang terakhir dipakai (relatif ke storage/app/public). */
    public function sumberGambar(): ?string
    {
        return Setting::get(self::KUNCI_SUMBER);
    }

    /**
     * Warna siap pakai untuk dokumen PDF (kupon, flyer, laporan kas, kuitansi)
     * -- SAMA PERSIS dengan yang dipakai tampilan layar kalau saklar aktif,
     * fallback ke warna brand statis (hijau tua #003626, nilai yang sama
     * dengan --color-primary default app.css) kalau nonaktif/belum ada palet.
     * DomPDF tidak menjalankan JS/baca CSS custom property, jadi nilai hex
     * literal ini WAJIB disuntik langsung ke tiap view PDF lewat parameter
     * `warnaPdf`, bukan lewat stylesheet.
     */
    public function warnaUntukPdf(): array
    {
        $palet = $this->aktif() ? $this->paletAktif() : null;

        if ($palet) {
            $terang = $palet['scheme']['light'];

            return [
                'primary' => $terang['primary'],
                'onPrimary' => $terang['onPrimary'],
                'primaryContainer' => $terang['primaryContainer'],
                'onPrimaryContainer' => $terang['onPrimaryContainer'],
            ];
        }

        return [
            'primary' => '#003626',
            'onPrimary' => '#ffffff',
            'primaryContainer' => '#164E3B',
            'onPrimaryContainer' => '#87BEA6',
        ];
    }

    /**
     * Warna aksen untuk flyer Jumat -- latar NAVY GELAP-nya dipertahankan
     * (bukan bagian dari identitas brand, murni desain festive), tapi warna
     * aksen emasnya ikut dinamis. Pakai skema GELAP (bukan terang) karena
     * token 'primary' M3 mode terang dirancang utk latar putih, kontrasnya
     * bisa jelek di atas navy -- mode gelap M3 memang didesain utk kasus ini.
     */
    public function warnaUntukFlyer(): array
    {
        $palet = $this->aktif() ? $this->paletAktif() : null;
        $aksen = $palet ? $palet['scheme']['dark']['primary'] : '#E9C176';

        return [
            'aksen' => $aksen,
            'aksen_tipis' => $this->hexKeRgba($aksen, 0.25),
        ];
    }

    /** Konversi hex (#rrggbb) ke string rgba() CSS dengan alpha tertentu. */
    protected function hexKeRgba(string $hex, float $alpha): string
    {
        $hex = ltrim($hex, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return "rgba({$r}, {$g}, {$b}, {$alpha})";
    }

    /**
     * Tulis token skema (mode terang) ke berkas CSS publik yang akan
     * di-link SETELAH app.css utama di layouts.panel -- override
     * KEDUA sistem token sekaligus (Tailwind --color-* DAN
     * --md-sys-color-* komponen Material Web) dari SATU sumber,
     * menutup celah drift dua token paralel yang pernah jadi masalah.
     */
    protected function tulisCssTerbakar(array $schemeTerang, ?array $schemeGelap = null): string
    {
        $peta = [
            'primary' => 'primary',
            'onPrimary' => 'on-primary',
            'primaryContainer' => 'primary-container',
            'onPrimaryContainer' => 'on-primary-container',
            'secondary' => 'secondary',
            'onSecondary' => 'on-secondary',
            'secondaryContainer' => 'secondary-container',
            'onSecondaryContainer' => 'on-secondary-container',
            'tertiary' => 'tertiary',
            'onTertiary' => 'on-tertiary',
            'tertiaryContainer' => 'tertiary-container',
            'onTertiaryContainer' => 'on-tertiary-container',
            'error' => 'error',
            'onError' => 'on-error',
            'errorContainer' => 'error-container',
            'onErrorContainer' => 'on-error-container',
            'surface' => 'surface',
            'onSurface' => 'on-surface',
            'surfaceVariant' => 'surface-variant',
            'onSurfaceVariant' => 'on-surface-variant',
            'outline' => 'outline',
            'outlineVariant' => 'outline-variant',
        ];

        $barisTailwind = [];
        $barisMdSys = [];

        foreach ($peta as $kunciSkema => $namaToken) {
            $hex = $schemeTerang[$kunciSkema] ?? null;
            if (! $hex) {
                continue;
            }
            $barisTailwind[] = "  --color-{$namaToken}: {$hex};";
            $barisMdSys[] = "  --md-sys-color-{$namaToken}: {$hex};";
        }

        // Token pendukung untuk portal publik (grad-hero, hero CTA, shalat berikutnya)
        if ($schemeGelap) {
            $darkSurface = $schemeGelap['surface'] ?? '#201a19';
            $darkPrimaryContainer = $schemeGelap['primaryContainer'] ?? ($schemeGelap['primary'] ?? '#930001');
            $darkSecondaryContainer = $schemeGelap['secondaryContainer'] ?? ($schemeGelap['secondary'] ?? '#5d3f3b');
            $barisTailwind[] = "  --grad-hero: linear-gradient(135deg, {$darkSurface} 0%, {$darkPrimaryContainer} 48%, {$darkSecondaryContainer} 100%);";
            $barisTailwind[] = "  --grad-card-head: linear-gradient(90deg, {$darkSurface} 0%, {$darkPrimaryContainer} 62%, {$darkSecondaryContainer} 100%);";
        } else {
            $barisTailwind[] = "  --grad-hero: linear-gradient(135deg, color-mix(in srgb, var(--color-primary) 65%, black) 0%, var(--color-primary) 48%, color-mix(in srgb, var(--color-primary) 80%, black) 100%);";
            $barisTailwind[] = "  --grad-card-head: linear-gradient(90deg, var(--color-primary) 0%, color-mix(in srgb, var(--color-primary) 75%, black) 62%, var(--color-secondary) 100%);";
        }

        $barisTailwind[] = "  --color-secondary-fixed: " . ($schemeTerang['tertiaryContainer'] ?? 'var(--color-tertiary-container)') . ";";
        $barisTailwind[] = "  --color-on-secondary-fixed: " . ($schemeTerang['onTertiaryContainer'] ?? 'var(--color-on-tertiary-container)') . ";";
        $barisTailwind[] = "  --color-primary-fixed: " . ($schemeTerang['primaryContainer'] ?? 'var(--color-primary-container)') . ";";
        $barisTailwind[] = "  --color-on-primary-fixed: " . ($schemeTerang['onPrimaryContainer'] ?? 'var(--color-on-primary-container)') . ";";
        $barisTailwind[] = "  --color-brand: " . ($schemeTerang['primary'] ?? 'var(--color-primary)') . ";";
        $barisTailwind[] = "  --color-brand-deep: " . ($schemeGelap['surface'] ?? '#201a19') . ";";
        $barisTailwind[] = "  --color-brand-mid: " . ($schemeGelap['primaryContainer'] ?? ($schemeTerang['primaryContainer'] ?? 'var(--color-primary-container)')) . ";";
        $barisTailwind[] = "  --color-brand-soft: " . ($schemeTerang['primaryContainer'] ?? 'var(--color-primary-container)') . ";";
        $barisTailwind[] = "  --color-brand-softer: " . ($schemeTerang['onPrimaryContainer'] ?? 'var(--color-on-primary-container)') . ";";
        $barisTailwind[] = "  --color-gold-softdim: " . ($schemeTerang['tertiaryContainer'] ?? 'var(--color-tertiary-container)') . ";";
        $barisTailwind[] = "  --color-gold-soft: " . ($schemeTerang['tertiaryContainer'] ?? 'var(--color-tertiary-container)') . ";";

        $css = "/* Dynamic Color (M3) -- DIBANGKITKAN OTOMATIS, JANGAN EDIT MANUAL.\n"
            . " * Dibuat dari gambar: " . ($this->sumberGambar() ?? '-') . "\n"
            . " * Diperbarui: " . now()->toIso8601String() . " */\n"
            . ":root {\n" . implode("\n", $barisTailwind) . "\n" . implode("\n", $barisMdSys) . "\n}\n";

        $tujuan = public_path(self::CSS_PUBLIK);
        if (! is_dir(dirname($tujuan))) {
            @mkdir(dirname($tujuan), 0775, true);
        }
        file_put_contents($tujuan, $css);

        return self::CSS_PUBLIK;
    }
}
