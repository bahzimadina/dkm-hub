<?php

namespace App\Services;

use App\Models\Event;
use App\Models\KasAkun;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\User;
use App\Models\Zakat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Importer data SAHABAT (Fase 3 migrasi) — membaca tabel staging `migrasi_sahabat_*`
 * (diisi `dkm:stage-sahabat`) lalu memetakannya ke tabel produksi DKM Hub:
 *
 *   migrasi_sahabat_akun       → kas_akuns
 *   migrasi_sahabat_dompet     → kas_dompet
 *   migrasi_sahabat_kas_masuk  → kas_transaksi (tipe/kategori = pemasukan)
 *   migrasi_sahabat_kas_keluar → kas_transaksi (tipe/kategori = pengeluaran)
 *   migrasi_sahabat_zakat      → zakat
 *   migrasi_sahabat_jemaah     → jemaah
 *   migrasi_sahabat_kegiatan   → events (keputusan owner: activities → events)
 *   migrasi_sahabat_setting    → DILEWATI (profil masjid menunggu keputusan owner)
 *
 * Prinsip:
 *  - `--dry-run` menghitung semuanya TANPA menulis apa pun (staging juga tidak diubah).
 *  - Idempoten: baris staging yang sudah `imported` (dan masih ada di tabel tujuan) dilewati;
 *    `kas_transaksi.sumber_ref` jadi kunci kedua untuk kas.
 *  - Apa pun yang tidak bisa dipetakan → status `gagal`/`dilewati` + catatan (tidak mengira-ngira).
 */
class SahabatImportService
{
    public const TABEL = [
        'akun'     => 'migrasi_sahabat_akun',
        'dompet'   => 'migrasi_sahabat_dompet',
        'kas_masuk' => 'migrasi_sahabat_kas_masuk',
        'kas_keluar' => 'migrasi_sahabat_kas_keluar',
        'zakat'    => 'migrasi_sahabat_zakat',
        'jemaah'   => 'migrasi_sahabat_jemaah',
        'kegiatan' => 'migrasi_sahabat_kegiatan',
        'setting'  => 'migrasi_sahabat_setting',
    ];

    public function __construct(private array $map = [])
    {
        $this->map = $this->map ?: (array) config('sahabat_map');
    }

    /** Jalankan impor. $opsi: dry_run (bool), only (array nama tahap), limit (int) */
    public function jalankan(array $opsi = []): array
    {
        $dry    = (bool) ($opsi['dry_run'] ?? false);
        $only   = $opsi['only'] ?? null;
        $limit  = $opsi['limit'] ?? null;
        $tahap  = ['dompet', 'akun', 'kas', 'zakat', 'jemaah', 'kegiatan', 'setting'];

        if (is_array($only) && $only) {
            $tahap = array_values(array_intersect($tahap, $only));
        }

        $laporan = ['dry_run' => $dry, 'tahap' => [], 'mulai' => now()->toDateTimeString()];

        foreach ($tahap as $nama) {
            $laporan['tahap'][$nama] = match ($nama) {
                'dompet'   => $this->imporDompet($dry, $limit),
                'akun'     => $this->imporAkun($dry, $limit),
                'kas'      => $this->imporKas($dry, $limit),
                'zakat'    => $this->imporZakat($dry, $limit),
                'jemaah'   => $this->imporJemaah($dry, $limit),
                'kegiatan' => $this->imporKegiatan($dry, $limit),
                'setting'  => $this->lewatiSetting($dry, $limit),
            };
        }

        $laporan['selesai'] = now()->toDateTimeString();

        return $laporan;
    }

    // ------------------------------------------------------------------ dompet
    private function imporDompet(bool $dry, ?int $limit): array
    {
        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'gagal' => 0, 'catatan' => []];
        $petaRekening = $this->map['rekening_ke_dompet'] ?? [];

        foreach ($this->baris('dompet', $limit) as $row) {
            $d = $this->payload($row);
            $no = trim((string) ($d['rekeningNumber'] ?? ''));
            $konfig = $petaRekening[$no] ?? null;

            $nama = $konfig['nama'] ?? trim((string) ($d['rekeningName'] ?? '')) ?: "Rekening {$no}";
            $tipe = $konfig['tipe_akun'] ?? (($no === '' || $no === '0') ? 'tunai' : 'rekening');

            $ada = KasDompet::where('nama_dompet', $nama)->first();

            if (! $dry) {
                $dompet = KasDompet::updateOrCreate(
                    ['nama_dompet' => $nama],
                    ['tipe_akun' => $tipe, 'nomor_rekening' => ($no === '' || $no === '0') ? null : $no,
                     'is_active' => (bool) ($d['isActive'] ?? true)]
                );
                $this->tandai('dompet', $row->id, 'imported', (string) $dompet->id, null);
            }

            $ada ? $hasil['diperbarui']++ : $hasil['dibuat']++;
        }

        return $hasil;
    }

    // ------------------------------------------------------------------ akun COA
    private function imporAkun(bool $dry, ?int $limit): array
    {
        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'gagal' => 0, 'catatan' => []];

        foreach ($this->baris('akun', $limit) as $row) {
            $d = $this->payload($row);
            $kode = trim((string) ($d['code'] ?? ''));
            $nama = trim((string) ($d['name'] ?? ''));

            if ($kode === '' || $nama === '') {
                $hasil['gagal']++;
                $hasil['catatan'][] = "doc {$row->doc_id}: kode/nama kosong";
                if (! $dry) {
                    $this->tandai('akun', $row->id, 'gagal', null, 'kode/nama akun kosong');
                }
                continue;
            }

            $kategori = ($d['type'] ?? '') === 'expenditure' ? 'pengeluaran' : 'pemasukan';
            $ada = KasAkun::where('kode', $kode)->exists();

            if (! $dry) {
                $akun = KasAkun::updateOrCreate(['kode' => $kode], ['nama' => $nama, 'kategori' => $kategori]);
                $this->tandai('akun', $row->id, 'imported', (string) $akun->id, null);
            }

            $ada ? $hasil['diperbarui']++ : $hasil['dibuat']++;
        }

        return $hasil;
    }

    // ------------------------------------------------------------------ kas
    private function imporKas(bool $dry, ?int $limit): array
    {
        $hasil = [
            'masuk' => ['dibuat' => 0, 'dilewati' => 0, 'gagal' => 0],
            'keluar' => ['dibuat' => 0, 'dilewati' => 0, 'gagal' => 0],
            'per_dompet' => [], 'per_akun' => [], 'internal' => 0, 'penyesuaian' => 0,
            'tanpa_akun' => 0, 'kategori_internal' => $this->map['kategori_internal'] ?? [],
            'catatan' => [],
        ];

        $petaAkun = KasAkun::pluck('id', 'kode')->all();              // kode => id
        $petaDompet = KasDompet::pluck('id', 'nomor_rekening')->all(); // nomor => id
        $dompetTunai = KasDompet::where('tipe_akun', 'tunai')->orderBy('id')->value('id');
        $userId = $this->userId();

        // Untuk DRY-RUN: akun & dompet belum dibuat, jadi diprediksi dari staging/config
        // supaya laporannya realistis (bukan "semua tanpa akun").
        $kodeTersedia = $this->kodeStagingSet();
        $dompetDiprediksi = collect($this->baris('dompet', null))->mapWithKeys(function ($r) {
            $d = $this->payload($r);
            $no = trim((string) ($d['rekeningNumber'] ?? ''));
            $konfig = $this->map['rekening_ke_dompet'][$no] ?? null;

            return [$no => $konfig['nama'] ?? (trim((string) ($d['rekeningName'] ?? '')) ?: "Rekening {$no}")];
        })->all();

        foreach (['kas_masuk' => 'pemasukan', 'kas_keluar' => 'pengeluaran'] as $tahap => $arah) {
            foreach ($this->baris($tahap, $limit) as $row) {
                $d = $this->payload($row);
                $kategoriAsli = $this->bersih($d['category'] ?? '');
                $deskripsi = $this->bersih($d['description'] ?? $d['keterangan'] ?? $d['purpose'] ?? '');
                $ref = trim((string) ($d['refNumber'] ?? ''));
                $nominal = $this->angka($d['amount'] ?? $d['nominal'] ?? 0);
                $dataAda = $this->payloadTgl($d);

                $sumberRef = ($arah === 'pemasukan' ? 'IN:' : 'OUT:') . ($ref !== '' ? $ref : $row->doc_id);

                if ($nominal <= 0 || $dataAda === null) {
                    $kunciGagal = $tahap === 'kas_masuk' ? 'masuk' : 'keluar';
                    $alasan = $nominal <= 0
                        ? 'nominal 0/kosong (tidak diimpor)'
                        : 'tanggal tidak terbaca';
                    $hasil[$kunciGagal]['dilewati']++;
                    $hasil['catatan'][] = "{$row->doc_id}: {$alasan}";
                    if (! $dry) {
                        $this->tandai($tahap, $row->id, 'dilewati', null, $alasan);
                    }
                    continue;
                }

                // ---- akun COA: dari accountId sumber, fallback config
                $kodeAkun = $this->kodeAkun($d, $arah, $kategoriAsli);
                $akunId = $kodeAkun ? ($petaAkun[$kodeAkun] ?? null) : null;
                if (! $akunId && ! ($kodeAkun && isset($kodeTersedia[$kodeAkun]))) {
                    $hasil['tanpa_akun']++;
                }

                // ---- dompet: dari bankAccountId sumber (nomor "0"/CASH = tunai)
                $no = trim((string) ($d['bankAccountId'] ?? $d['bank_account_id'] ?? $d['bank_id'] ?? ''));
                $namaPrediksi = $dompetDiprediksi[$no] ?? null;
                // Pemetaan dompet sesuai data CMS (2026-09-22):
                //   '0'      → dompet kas tunai (wadah CASH/OFFLINE milik CMS)
                //   'CASH' / kosong / tanpa kunci → dompet "Tanpa Rekening (Migrasi Sahabat)"
                //     (di CMS baris seperti ini tidak punya rekening, jadi tidak boleh
                //      ikut menekan saldo kas tunai)
                $pakaiWadah = ($no === '' || strtoupper($no) === 'CASH');
                $pakaiTunai = ($no === '0');

                if ($pakaiWadah) {
                    $dompetId = $this->dompetTanpaRekening();
                } elseif ($pakaiTunai) {
                    $dompetId = $dompetTunai;
                } else {
                    // dompet hasil impor fase sebelumnya (nomor rekening)
                    $dompetId = $petaDompet[$no] ?? null;

                    // dry-run: dompet belum dibuat → cocokkan lewat nama hasil pemetaan config
                    if (! $dompetId && $namaPrediksi) {
                        $dompetId = KasDompet::where('nama_dompet', $namaPrediksi)->value('id');
                    }

                    if (! $dompetId) {
                        // dry-run: dompet belum dibuat → cukup dihitung, jangan banjiri laporan
                        $hasil['dompet_belum_ada'] = ($hasil['dompet_belum_ada'] ?? 0) + 1;
                        if ($hasil['dompet_belum_ada'] <= 3) {
                            $hasil['catatan'][] = "contoh: dompet rekening {$no} belum ada"
                                . ($namaPrediksi ? " (akan dibuat: {$namaPrediksi})" : '');
                        }
                    }
                }

                $internal = $this->apakahInternal($kategoriAsli, $deskripsi);
                $penyesuaian = $this->apakahPenyesuaian($kategoriAsli, $deskripsi);

                $keterangan = '[SAHABAT] ' . ($deskripsi !== '' ? $deskripsi : '(tanpa keterangan)');
                if ($ref !== '') {
                    $keterangan .= " (Ref: {$ref})";
                }
                if ($kategoriAsli !== '' && $kategoriAsli !== $deskripsi) {
                    $keterangan .= ' · ' . $kategoriAsli;
                }

                $sudahAda = KasTransaksi::where('sumber_ref', $sumberRef)->exists();

                if (! $dry && ! $sudahAda) {
                    $kas = KasTransaksi::create([
                        'tanggal'           => $dataAda,
                        'kategori'          => $arah,
                        'nominal'           => $nominal,
                        'keterangan'        => $keterangan,
                        'tipe'              => $arah,
                        'lampiran_nota_url' => $this->bersih($d['proofUrl'] ?? '') ?: null,
                        'sumber'            => $this->map['sumber_kas'] ?? 'migrasi_sahabat',
                        'sumber_ref'        => $sumberRef,
                        'penanda'           => $internal ? 'transfer_internal' : ($penyesuaian ? 'penyesuaian' : null),
                        'status_audit'      => 'normal',
                        'created_by'        => $userId,
                        'dompet_id'         => $dompetId,
                        'akun_id'           => $akunId,
                        'event_id'          => $this->eventIdUntuk($d),
                    ]);
                    $this->tandai($tahap, $row->id, 'imported', (string) $kas->id, $kodeAkun ? "akun {$kodeAkun}" : 'tanpa akun');
                } elseif (! $dry && $row->status !== 'imported') {
                    // Baris staging yang sudah pernah sukses impor TIDAK diturunkan statusnya.
                    $this->tandai($tahap, $row->id, 'dilewati', null, 'sudah ada (sumber_ref sama)');
                }

                $kunci = $tahap === 'kas_masuk' ? 'masuk' : 'keluar';
                $sudahAda ? $hasil[$kunci]['dilewati']++ : $hasil[$kunci]['dibuat']++;

                $namaDompet = $dompetId
                    ? (KasDompet::find($dompetId)?->nama_dompet ?? "(id {$dompetId})")
                    : ($dompetDiprediksi[$no] ?? '(dompet belum ada)');
                $hasil['per_dompet'][$namaDompet] ??= ['masuk' => 0, 'keluar' => 0];
                $hasil['per_dompet'][$namaDompet][$kunci === 'masuk' ? 'masuk' : 'keluar'] += $nominal;

                $labelAkun = $kodeAkun ?: '(tanpa akun)';
                $hasil['per_akun'][$labelAkun] ??= 0;
                $hasil['per_akun'][$labelAkun] += $nominal;

                if ($internal) $hasil['internal']++;
                if ($penyesuaian) $hasil['penyesuaian']++;
            }
        }

        return $hasil;
    }

    // ------------------------------------------------------------------ zakat
    private function imporZakat(bool $dry, ?int $limit): array
    {
        $hasil = ['dibuat' => 0, 'dilewati' => 0, 'gagal' => 0, 'total_nominal' => 0.0,
                  'total_jiwa' => 0, 'per_jenis' => [], 'catatan' => []];
        $userId = $this->userId();

        foreach ($this->baris('zakat', $limit) as $row) {
            $d = $this->payload($row);
            $tanggal = $this->payloadTgl($d, 'createdAt');
            $nominal = $this->angka($d['totalAmount'] ?? 0);
            $nama = $this->bersih($d['muzakkiName'] ?? ($d['muzakkiNames'][0] ?? 'Hamba Allah'));
            $jenis = $this->jenisZakat($d['types'] ?? []);
            $jiwa = (int) (($d['details']['fitrah']['count'] ?? 0) ?: 0);

            if ($tanggal === null || $nama === '') {
                $hasil['gagal']++;
                $hasil['catatan'][] = "{$row->doc_id}: tanggal/nama kosong";
                if (! $dry) {
                    $this->tandai('zakat', $row->id, 'gagal', null, 'tanggal/nama kosong');
                }
                continue;
            }

            // idempotensi: sudah pernah diimpor & barisnya masih ada
            if ($row->status === 'imported' && $row->id_tujuan && Zakat::whereKey($row->id_tujuan)->exists()) {
                $hasil['dilewati']++;
                continue;
            }

            if (! $dry) {
                $zakat = Zakat::create([
                    'jenis'               => $jenis,
                    'nama_jiwa_keluarga'  => mb_substr($nama, 0, 150),
                    'nominal'             => $nominal > 0 ? $nominal : null,
                    'berat_beras_kg'      => null,
                    'jumlah_jiwa'         => $jiwa ?: null,
                    'tanggal'             => $tanggal,
                    'alamat'              => $this->bersih($d['address'] ?? '') ?: null,
                    'bukti_transfer_url'  => $this->bersih($d['proofUrl'] ?? '') ?: null,
                    'status_verifikasi'   => ($d['status'] ?? '') === 'verified' ? 'terverifikasi' : 'menunggu',
                    'transaksi_transfer_id' => null,
                    'created_by'          => $userId,
                ]);
                $this->tandai('zakat', $row->id, 'imported', (string) $zakat->id, "jenis {$jenis}");
            }

            $hasil['dibuat']++;
            $hasil['total_nominal'] += $nominal;
            $hasil['total_jiwa'] += $jiwa;
            $hasil['per_jenis'][$jenis] = ($hasil['per_jenis'][$jenis] ?? 0) + 1;
        }

        return $hasil;
    }

    // ------------------------------------------------------------------ jemaah
    private function imporJemaah(bool $dry, ?int $limit): array
    {
        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'gagal' => 0, 'tanpa_kontak' => 0, 'catatan' => []];

        if (! Schema::hasTable('jemaah')) {
            $hasil['catatan'][] = 'tabel jemaah belum ada — jalankan migrate';
            return $hasil;
        }

        foreach ($this->baris('jemaah', $limit) as $row) {
            $d = $this->payload($row);
            $nama = $this->bersih($d['fullName'] ?? '');
            $kontak = $this->kontak($d['phone'] ?? '');
            $alamat = $this->bersih($d['address'] ?? '');

            if ($nama === '') {
                $hasil['gagal']++;
                if (! $dry) {
                    $this->tandai('jemaah', $row->id, 'gagal', null, 'nama kosong');
                }
                continue;
            }

            if ($kontak === '') {
                $hasil['tanpa_kontak']++;
            }

            $ada = $kontak !== '' && DB::table('jemaah')->where('kontak', $kontak)->exists();

            if (! $dry) {
                $id = DB::table('jemaah')->updateOrInsert(
                    $kontak !== '' ? ['kontak' => $kontak] : ['nama' => $nama, 'alamat' => $alamat],
                    ['nama' => $nama, 'kontak' => $kontak ?: null, 'alamat' => $alamat ?: null,
                     'updated_at' => now(), 'created_at' => now()]
                );
                $this->tandai('jemaah', $row->id, 'imported', null, $kontak ? "kontak {$kontak}" : 'tanpa kontak');
            }

            $ada ? $hasil['diperbarui']++ : $hasil['dibuat']++;
        }

        return $hasil;
    }

    // ------------------------------------------------------------------ kegiatan → events
    private function imporKegiatan(bool $dry, ?int $limit): array
    {
        $hasil = ['dibuat' => 0, 'dilewati' => 0, 'gagal' => 0, 'catatan' => []];
        $aturan = $this->map['activities_ke_events'] ?? [];
        $jenis = $aturan['jenis_default'] ?? 'Kegiatan';

        foreach ($this->baris('kegiatan', $limit) as $row) {
            $d = $this->payload($row);
            $nama = $this->bersih($d['name'] ?? '');
            $tanggal = $this->payloadTgl($d, 'date');

            if ($nama === '' || $tanggal === null) {
                $hasil['gagal']++;
                $hasil['catatan'][] = "{$row->doc_id}: nama/tanggal kosong";
                if (! $dry) {
                    $this->tandai('kegiatan', $row->id, 'gagal', null, 'nama/tanggal kosong');
                }
                continue;
            }

            $deskripsi = $this->bersih($d['description'] ?? '');
            $budget = $this->angka($d['budget'] ?? 0);
            if ($budget > 0) {
                $deskripsi = trim($deskripsi . ' Anggaran: Rp ' . number_format($budget, 0, ',', '.'));
            }

            $sudahAda = Event::where('nama', $nama)->whereDate('tanggal_mulai', $tanggal)->exists();

            // Foto bukti & galeri dokumentasi
            $fotoList = [];
            $folderEvent = storage_path('app/public/events/' . $row->doc_id);
            if (\Illuminate\Support\Facades\File::isDirectory($folderEvent)) {
                $berkas = \Illuminate\Support\Facades\File::files($folderEvent);
                sort($berkas);
                foreach ($berkas as $b) {
                    $fotoList[] = 'events/' . $row->doc_id . '/' . $b->getFilename();
                }
            }
            if (empty($fotoList) && ! empty($d['photoUrls']) && is_array($d['photoUrls'])) {
                $fotoList = $d['photoUrls'];
            }

            $sampul = ! empty($fotoList) ? $fotoList[0] : null;
            $galeri = count($fotoList) > 1 ? array_slice($fotoList, 1) : null;

            if (! $dry && ! $sudahAda) {
                $event = Event::create([
                    'nama'             => mb_substr($nama, 0, 150),
                    'jenis'            => $jenis,
                    'tanggal_mulai'    => Carbon::parse($tanggal . ' 09:00:00'),
                    'tanggal_selesai'  => Carbon::parse($tanggal . ' 11:00:00'),
                    'deskripsi'        => $deskripsi ?: null,
                    'status'           => 'aktif',
                    'tampil_di_publik' => (bool) ($aturan['tampil_di_publik'] ?? true),
                    'gambar_url'       => $sampul,
                    'galeri'           => $galeri,
                ]);
                $this->tandai('kegiatan', $row->id, 'imported', (string) $event->id, null);
            } elseif (! $dry) {
                $this->tandai('kegiatan', $row->id, 'dilewati', null, 'nama+tanggal sudah ada');
            }

            $sudahAda ? $hasil['dilewati']++ : $hasil['dibuat']++;
        }

        return $hasil;
    }

    // ------------------------------------------------------------------ setting (dilewati)
    private function lewatiSetting(bool $dry, ?int $limit): array
    {
        $hasil = ['dilewati' => 0, 'catatan' => ['Profil masjid sumber menunggu keputusan owner (jangan timpa branding DKM Hub otomatis).']];

        foreach ($this->baris('setting', $limit) as $row) {
            $hasil['dilewati']++;
            if (! $dry) {
                $this->tandai('setting', $row->id, 'dilewati', null, 'menunggu keputusan owner');
            }
        }

        return $hasil;
    }

    // ------------------------------------------------------------------ helper
    private function baris(string $tahap, ?int $limit)
    {
        $tabel = self::TABEL[$tahap];
        if (! Schema::hasTable($tabel)) {
            return collect();
        }

        $q = DB::table($tabel)->orderBy('id');
        if ($limit) {
            $q->limit($limit);
        }

        return $q->get();
    }

    private function payload(object $row): array
    {
        return json_decode($row->payload ?? '[]', true) ?: [];
    }

    private function tandai(string $tahap, int $id, string $status, ?string $idTujuan, ?string $catatan): void
    {
        DB::table(self::TABEL[$tahap])->where('id', $id)->update([
            'status'     => $status,
            'id_tujuan'  => $idTujuan,
            'catatan'    => $catatan,
            'updated_at' => now(),
        ]);
    }

    private function bersih(mixed $teks): string
    {
        return trim(preg_replace('/\s+/', ' ', str_replace(["\r", "\n", "\t"], ' ', (string) $teks)));
    }

    private function angka(mixed $nilai): float
    {
        if (is_numeric($nilai)) {
            return (float) $nilai;
        }

        return (float) str_replace(',', '', (string) $nilai);
    }

    /** Tanggal ISO-UTC sumber → tanggal WIB (Asia/Jakarta). */
    private function payloadTgl(array $d, string $field = 'date'): ?string
    {
        $nilai = $d[$field] ?? null;
        if (! $nilai) {
            return null;
        }

        try {
            return Carbon::parse($nilai)->setTimezone('Asia/Jakarta')->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function kodeAkun(array $d, string $arah, string $kategori): ?string
    {
        // 1) accountId yang memang dipakai sumber → kode COA-nya (dari staging akun)
        $idSumber = trim((string) ($d['accountId'] ?? $d['account_id'] ?? ''));
        if ($idSumber !== '' && ($kode = $this->kodeDariStagingAkun($idSumber))) {
            return $kode;
        }

        // 2) peta per "<arah>|<kategori>", lalu fallback baris tanpa accountId
        $kunci = $arah . '|' . $kategori;

        return $this->map['kategori_ke_kode_akun'][$kunci]
            ?? $this->map['fallback_akun_tanpa_id'][$kunci]
            ?? null;
    }

    /**
     * Agenda (`events.id`) dari rujukan kegiatan pada dokumen sumber.
     *
     * Sumber menyimpan rujukan ini dengan nama kunci berbeda antar generasi:
     * `activityId` (baru), `activity_id`, atau `activity` (id atau objek).
     */
    private function eventIdUntuk(array $d): ?int
    {
        static $peta = null;
        if ($peta === null) {
            $peta = \Illuminate\Support\Facades\DB::table('migrasi_sahabat_kegiatan')
                ->whereNotNull('id_tujuan')
                ->pluck('id_tujuan', 'doc_id')
                ->all();
        }

        foreach (['activityId', 'activity_id', 'activity', 'kegiatan', 'activityID'] as $kunci) {
            if (! isset($d[$kunci])) {
                continue;
            }
            $nilai = $d[$kunci];
            if (is_array($nilai)) {
                $nilai = $nilai['_id'] ?? $nilai['id'] ?? null;
            }
            if (is_string($nilai) && trim($nilai) !== '') {
                return isset($peta[trim($nilai)]) ? (int) $peta[trim($nilai)] : null;
            }
        }

        return null;
    }

    /** Dompet wadah untuk transaksi sumber yang tidak punya rujukan rekening. */
    private function dompetTanpaRekening(): int
    {
        static $id = null;
        if ($id !== null) {
            return $id;
        }

        $dompet = KasDompet::firstOrCreate(
            ['nama_dompet' => 'Tanpa Rekening (Migrasi Sahabat)'],
            [
                'tipe_akun'  => 'lainnya',
                'keterangan' => 'Wadah transaksi CMS yang tidak punya rujukan rekening (agar kas tunai sama dengan CMS)',
                'is_active'  => true,
            ]
        );

        return $id = (int) $dompet->id;
    }

    /** kode COA dari payload staging akun (dokumen sumber) */
    private function kodeDariStagingAkun(string $docId): ?string
    {
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            foreach (DB::table(self::TABEL['akun'])->get() as $r) {
                $p = json_decode($r->payload ?? '[]', true) ?: [];
                if (isset($p['_id'])) {
                    $cache[(string) $p['_id']] = trim((string) ($p['code'] ?? '')) ?: null;
                }
            }
        }

        return $cache[$docId] ?? null;
    }

    /** Daftar kode COA yang akan tersedia setelah tahap 'akun' (untuk laporan dry-run). */
    private function kodeStagingSet(): array
    {
        $set = [];
        foreach (DB::table(self::TABEL['akun'])->pluck('payload') as $payload) {
            $p = json_decode($payload ?? '[]', true) ?: [];
            $kode = trim((string) ($p['code'] ?? ''));
            if ($kode !== '') {
                $set[$kode] = true;
            }
        }

        return $set;
    }

    private function apakahInternal(string $kategori, string $deskripsi): bool
    {
        $t = mb_strtolower($kategori . ' ' . $deskripsi);

        foreach ((array) ($this->map['kategori_internal'] ?? []) as $kunci) {
            if ($kunci !== '' && str_contains($t, mb_strtolower($kunci))) {
                return true;
            }
        }

        return false;
    }

    private function apakahPenyesuaian(string $kategori, string $deskripsi): bool
    {
        $t = mb_strtolower($kategori . ' ' . $deskripsi);

        return str_contains($t, 'penyesuaian') || str_contains($t, 'saldo awal');
    }

    private function jenisZakat(mixed $types): string
    {
        $types = is_array($types) ? $types : [$types];
        $peta = ['fitrah' => 'fitrah', 'zakat_fitrah' => 'fitrah', 'maal' => 'maal', 'mal' => 'maal',
                 'zakat_maal' => 'maal', 'zakat_mal' => 'maal', 'infaq' => 'infak', 'infak' => 'infak',
                 'fidyah' => 'fidyah', 'sedekah' => 'sedekah'];

        foreach ($types as $t) {
            $k = mb_strtolower(trim((string) $t));
            if (isset($peta[$k])) {
                return $peta[$k];
            }
        }

        return 'infak';
    }

    private function kontak(mixed $nomor): string
    {
        $n = preg_replace('/\D+/', '', (string) $nomor);
        if ($n === '') {
            return '';
        }
        if (str_starts_with($n, '0')) {
            $n = '62' . substr($n, 1);
        }
        if (str_starts_with($n, '620')) {
            $n = '62' . substr($n, 3);
        }

        return $n;
    }

    private function userId(): int
    {
        static $id = null;

        return $id ??= (int) (User::where('role', 'super_admin')->orderBy('id')->value('id') ?: 1);
    }
}
