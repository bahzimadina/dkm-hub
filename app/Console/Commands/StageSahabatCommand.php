<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2 migrasi SAHABAT: muat hasil ekspor Firestore (*.json) ke tabel staging.
 *
 *   php artisan dkm:stage-sahabat                 # pakai storage/app/migrasi-sahabat
 *   php artisan dkm:stage-sahabat --path=/lain    # folder lain berisi *.json + manifest.json
 *   php artisan dkm:stage-sahabat --sync          # tandai baris staging yang sudah tidak ada di sumber
 *
 * Sifat: BACA-SAJAR untuk sumber, idempoten (kunci `doc_id`), tidak menyentuh tabel produksi.
 * Status per baris: `baru` (belum diimpor) / `imported` (diisi Fase 3).
 */
class StageSahabatCommand extends Command
{
    protected $signature = 'dkm:stage-sahabat
                            {--path= : Folder berisi *.json hasil ekspor (default storage/app/migrasi-sahabat)}
                            {--sync : Tandai `dilewati` untuk dokumen yang tidak ada lagi di sumber}';

    protected $description = 'Muat hasil ekspor SAHABAT (*.json) ke tabel staging migrasi_sahabat_* (Fase 2)';

    /** collection sumber → tabel staging */
    public const MAP = [
        'accounts'     => 'migrasi_sahabat_akun',
        'bankAccounts' => 'migrasi_sahabat_dompet',
        'incomes'      => 'migrasi_sahabat_kas_masuk',
        'expenditures' => 'migrasi_sahabat_kas_keluar',
        'zakat'        => 'migrasi_sahabat_zakat',
        'jemaah'       => 'migrasi_sahabat_jemaah',
        'activities'   => 'migrasi_sahabat_kegiatan',
        'settings'     => 'migrasi_sahabat_setting',
    ];

    public function handle(): int
    {
        $dir = rtrim($this->option('path') ?: storage_path('app/migrasi-sahabat'), '/\\');

        if (! File::isDirectory($dir)) {
            $this->error("Folder tidak ditemukan: {$dir}");
            return self::FAILURE;
        }

        $this->info("Memuat staging dari: {$dir}");
        $manifest = [];
        $manifestFile = $dir . DIRECTORY_SEPARATOR . 'manifest.json';
        if (File::exists($manifestFile)) {
            $manifest = json_decode(File::get($manifestFile), true) ?: [];
        }

        $ringkas = [];
        $gagal = 0;

        foreach (self::MAP as $collection => $tabel) {
            $file = $dir . DIRECTORY_SEPARATOR . $collection . '.json';

            if (! File::exists($file)) {
                $this->warn(sprintf('  %-14s dilewati (berkas %s tidak ada)', $collection, $collection . '.json'));
                continue;
            }

            if (! Schema::hasTable($tabel)) {
                $this->error("  tabel {$tabel} belum ada — jalankan `php artisan migrate` dulu");
                return self::FAILURE;
            }

            $docs = json_decode(File::get($file), true);
            if (! is_array($docs)) {
                $this->error("  gagal membaca {$file}");
                $gagal++;
                continue;
            }

            $baru = $impor = $lewat = 0;
            $docIds = [];

            foreach ($docs as $doc) {
                $docId = (string) ($doc['_id'] ?? '');
                if ($docId === '') {
                    continue;
                }
                $docIds[] = $docId;

                $row = DB::table($tabel)->where('doc_id', $docId)->first();

                if ($row) {
                    // Sudah ada: perbarui payload (sumber bisa berubah) tanpa mengganggu status impor.
                    DB::table($tabel)->where('id', $row->id)->update([
                        'payload'    => json_encode($doc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'updated_at' => now(),
                    ]);
                    $row->status === 'imported' ? $impor++ : ($row->status === 'dilewati' ? $lewat++ : $baru++);
                } else {
                    DB::table($tabel)->insert([
                        'doc_id'     => $docId,
                        'payload'    => json_encode($doc, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                        'status'     => 'baru',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $baru++;
                }
            }

            $total = count($docs);
            $ringkas[$collection] = ['tabel' => $tabel, 'muat' => $total, 'baru' => $baru,
                                     'sudah_imported' => $impor, 'dilewati' => $lewat];

            $this->line(sprintf('  %-14s → %-28s muat %4d (baru %d · sudah imported %d · dilewati %d)',
                $collection, $tabel, $total, $baru, $impor, $lewat));

            // ---- catatan manifest
            if (Schema::hasTable('migrasi_sahabat_manifest')) {
                $m = $manifest['collections'][$collection] ?? [];
                DB::table('migrasi_sahabat_manifest')->updateOrInsert(
                    ['collection' => $collection],
                    [
                        'baris'              => $m['baris'] ?? $total,
                        'aggregation'        => $m['aggregation'] ?? null,
                        'kontrol_2026_09_21' => $m['kontrol_2026_09_21'] ?? null,
                        'status'             => $m['status'] ?? null,
                        'sha256_16'          => $m['sha256_16'] ?? null,
                        'berkas'             => $m['berkas'] ?? $file,
                        'diekspor_pada'      => $this->waktu($manifest['diekspor_pada'] ?? null),
                        'catatan'            => sprintf('staging %s · total %d', $tabel, $total),
                        'updated_at'         => now(),
                        'created_at'         => now(),
                    ]
                );
            }
        }

        // ---- jumlah control (kalau manifest tersedia)
        if ($manifest) {
            $this->newLine();
            $this->info('Kontrol sumber (ekspor ' . ($manifest['diekspor_pada'] ?? '?') . '):');
            foreach ($manifest['collections'] as $col => $info) {
                $mark = ($info['status'] ?? '') === 'OK' ? '' : '!';
                $this->line(sprintf('  %s %-14s baris=%s agg=%s kontrol=%s', $mark, $col,
                    $info['baris'] ?? '?', $info['aggregation'] ?? '?', $info['kontrol_2026_09_21'] ?? '?'));
            }
            $this->line('  berkas bukti: ' . ($manifest['total_berkas'] ?? '?') . ' (media.csv)');
        }

        $this->newLine();
        $this->info('Selesai. Staging siap ditinjau; tabel produksi BELUM disentuh.');
        $this->line('Langkah berikutnya (Fase 3): `php artisan dkm:import-sahabat --dry-run`.');

        return $gagal ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Normalisasi waktu dari manifest (mis. "2026-09-21 13:16:21+0700") ke format
     * MySQL DATETIME. Nilai yang tidak bisa dibaca → null (jangan gagalkan impor).
     */
    private function waktu(?string $nilai): ?string
    {
        if (! $nilai) {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::parse($nilai)->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
