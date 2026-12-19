<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\KasTransaksi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Tautkan transaksi kas hasil migrasi SAHABAT ke agenda (`events`).
 *
 * Sumber menyimpan rujukan kegiatan di tiap transaksi dengan nama kunci yang
 * beda-beda antar generasi dokumen: `activityId` (baru), `activity_id`, atau
 * `activity` (bisa string id atau objek). Perintah ini membaca staging,
 * mencocokkan ke `migrasi_sahabat_kegiatan` (doc_id → events.id), lalu mengisi
 * `kas_transaksi.event_id`. Idempoten: hanya mengisi yang masih NULL.
 */
class TautkanEventKasCommand extends Command
{
    protected $signature = 'dkm:tautkan-event-kas {--paksa : timpa event_id yang sudah terisi}';

    protected $description = 'Isi kas_transaksi.event_id dari rujukan kegiatan pada data staging migrasi SAHABAT';

    private const KUNCI = ['activityId', 'activity_id', 'activity', 'kegiatan', 'activityID'];

    public function handle(): int
    {
        $petaKegiatan = DB::table('migrasi_sahabat_kegiatan')
            ->whereNotNull('id_tujuan')
            ->pluck('id_tujuan', 'doc_id')
            ->all();

        if (empty($petaKegiatan)) {
            $this->error('Staging kegiatan kosong / belum diimpor. Jalankan dkm:stage-sahabat & dkm:import-sahabat dulu.');

            return self::FAILURE;
        }

        $paksa = (bool) $this->option('paksa');
        $hasil = ['diperiksa' => 0, 'tertaut' => 0, 'tanpa_kegiatan' => 0, 'kegiatan_tak_dikenal' => 0];

        foreach (['migrasi_sahabat_kas_masuk', 'migrasi_sahabat_kas_keluar'] as $tabel) {
            DB::table($tabel)->select('id', 'doc_id', 'payload', 'id_tujuan')->chunkById(200, function ($rows) use ($petaKegiatan, $paksa, &$hasil) {
                foreach ($rows as $row) {
                    $idKas = (int) $row->id_tujuan;
                    $d = json_decode((string) $row->payload, true) ?: [];

                    $rujukan = $this->rujukanKegiatan($d);

                    if ($rujukan === null) {
                        $hasil['tanpa_kegiatan']++;

                        continue;
                    }

                    $hasil['diperiksa']++;

                    $eventId = $petaKegiatan[$rujukan] ?? null;
                    if (! $eventId) {
                        $hasil['kegiatan_tak_dikenal']++;

                        continue;
                    }

                    if (! $idKas) {
                        continue;
                    }

                    $kas = KasTransaksi::find($idKas);
                    if (! $kas || (! $paksa && $kas->event_id)) {
                        continue;
                    }

                    $kas->event_id = (int) $eventId;
                    $kas->save();
                    $hasil['tertaut']++;
                }
            });
        }

        $this->info('Selesai menautkan transaksi ke agenda.');
        $this->line(sprintf(
            'Diperiksa: %d · tertaut: %d · tanpa rujukan kegiatan: %d · rujukan tak dikenal: %d',
            $hasil['diperiksa'],
            $hasil['tertaut'],
            $hasil['tanpa_kegiatan'],
            $hasil['kegiatan_tak_dikenal']
        ));

        $per = KasTransaksi::whereNotNull('event_id')->count();
        $total = KasTransaksi::count();
        $this->line("Transaksi bertaut agenda: {$per} dari {$total}");

        return self::SUCCESS;
    }

    /** Ambil rujukan kegiatan dari payload (mendukung beberapa generasi kunci). */
    private function rujukanKegiatan(array $d): ?string
    {
        foreach (self::KUNCI as $kunci) {
            if (! isset($d[$kunci])) {
                continue;
            }

            $nilai = $d[$kunci];

            if (is_array($nilai)) {                       // dokumen referensi
                $nilai = $nilai['_id'] ?? $nilai['id'] ?? null;
            }

            if (is_string($nilai) && trim($nilai) !== '') {
                return trim($nilai);
            }
        }

        return null;
    }
}
