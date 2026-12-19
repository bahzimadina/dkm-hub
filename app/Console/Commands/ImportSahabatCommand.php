<?php

namespace App\Console\Commands;

use App\Services\SahabatImportService;
use Illuminate\Console\Command;

/**
 * Fase 3 migrasi SAHABAT: impor staging `migrasi_sahabat_*` → tabel produksi DKM Hub.
 *
 *   php artisan dkm:import-sahabat --dry-run          # WAJIB dicoba lebih dulu (tidak menulis apa pun)
 *   php artisan dkm:import-sahabat --force            # impor sungguhan
 *   php artisan dkm:import-sahabat --only=kas --limit=20 --dry-run
 *
 * Tanpa `--force`, perintah ini menolak menulis (hanya boleh --dry-run) supaya tidak
 * ada impor tak sengaja ke data masjid yang sedang dipakai.
 */
class ImportSahabatCommand extends Command
{
    protected $signature = 'dkm:import-sahabat
                            {--dry-run : Hitung & laporkan saja, tidak menulis apa pun}
                            {--force : Izinkan penulisan ke tabel produksi}
                            {--only=* : Tahap tertentu saja (dompet, akun, kas, zakat, jemaah, kegiatan, setting)}
                            {--limit= : Batasi jumlah baris per tahap (untuk uji coba)}';

    protected $description = 'Impor data staging SAHABAT ke tabel produksi DKM Hub (Fase 3 migrasi)';

    public function handle(SahabatImportService $service): int
    {
        $dry = (bool) $this->option('dry-run');

        if (! $dry && ! $this->option('force')) {
            $this->error('Perintah ini menulis ke tabel produksi. Jalankan dengan --dry-run dulu,');
            $this->line('lalu tambahkan --force bila laporan dry-run sudah ditinjau.');
            return self::FAILURE;
        }

        $only = $this->option('only') ?: null;
        $limit = $this->option('limit') ? (int) $this->option('limit') : null;

        $this->info($dry ? 'MODE DRY-RUN (tidak menulis apa pun)' : 'MODE TULIS (--force)');
        $this->line('Tahap: ' . ($only ? implode(', ', $only) : 'semua') . ($limit ? " · limit {$limit}" : ''));
        $this->newLine();

        $laporan = $service->jalankan(['dry_run' => $dry, 'only' => $only, 'limit' => $limit]);

        // ---- dompet & akun
        foreach (['dompet' => 'Dompet (kas_dompet)', 'akun' => 'Akun COA (kas_akuns)'] as $tahap => $judul) {
            if (! isset($laporan['tahap'][$tahap])) {
                continue;
            }
            $t = $laporan['tahap'][$tahap];
            $this->line(sprintf('<comment>%s</comment> — dibuat %d · diperbarui %d · gagal %d',
                $judul, $t['dibuat'], $t['diperbarui'], $t['gagal']));
        }

        // ---- kas
        if (isset($laporan['tahap']['kas'])) {
            $k = $laporan['tahap']['kas'];
            $this->newLine();
            $this->line('<comment>Kas (kas_transaksi)</comment>');
            $this->line(sprintf('  pemasukan : dibuat %d · dilewati %d · gagal %d',
                $k['masuk']['dibuat'], $k['masuk']['dilewati'], $k['masuk']['gagal']));
            $this->line(sprintf('  pengeluaran: dibuat %d · dilewati %d · gagal %d',
                $k['keluar']['dibuat'], $k['keluar']['dilewati'], $k['keluar']['gagal']));
            $this->line(sprintf('  baris transfer internal: %d · penyesuaian: %d · tanpa akun: %d · dompet belum dibuat: %d',
                $k['internal'], $k['penyesuaian'], $k['tanpa_akun'], $k['dompet_belum_ada'] ?? 0));

            if ($k['per_dompet']) {
                $this->newLine();
                $this->line('  Per dompet:');
                foreach ($k['per_dompet'] as $nama => $n) {
                    $this->line(sprintf('    %-34s masuk %14s · keluar %14s', mb_substr($nama, 0, 34),
                        number_format($n['masuk'], 0, ',', '.'), number_format($n['keluar'], 0, ',', '.')));
                }
            }

            if ($k['catatan']) {
                $this->newLine();
                $this->line('  Catatan (maks 10): ' . implode(' | ', array_slice($k['catatan'], 0, 10)));
            }
        }

        // ---- zakat
        if (isset($laporan['tahap']['zakat'])) {
            $z = $laporan['tahap']['zakat'];
            $this->newLine();
            $this->line(sprintf('<comment>Zakat</comment> — dibuat %d · dilewati %d · gagal %d · total Rp %s · %d jiwa',
                $z['dibuat'], $z['dilewati'], $z['gagal'],
                number_format($z['total_nominal'], 0, ',', '.'), $z['total_jiwa']));
            if ($z['per_jenis']) {
                $this->line('  per jenis: ' . json_encode($z['per_jenis']));
            }
        }

        // ---- jemaah, kegiatan, setting
        foreach (['jemaah' => 'Jemaah', 'kegiatan' => 'Kegiatan → events (keputusan owner)', 'setting' => 'Setting sumber'] as $tahap => $judul) {
            if (! isset($laporan['tahap'][$tahap])) {
                continue;
            }
            $t = $laporan['tahap'][$tahap];
            $this->newLine();
            $this->line(sprintf('<comment>%s</comment> — %s', $judul, json_encode($t, JSON_UNESCAPED_UNICODE)));
        }

        $this->newLine();
        $this->info($dry
            ? 'Dry-run selesai — tidak ada perubahan data. Tinjau angkanya, lalu jalankan dengan --force.'
            : 'Impor selesai. Langkah berikutnya: rekonsiliasi saldo & jumlah baris vs laporan di atas.');

        return self::SUCCESS;
    }
}
