<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IntegrationConfig;
use App\Models\Jemaah;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Setting;
use App\Models\User;
use App\Models\Zakat;
use App\Services\IntegrationConfigService;
use App\Services\IslamicCalendarService;
use App\Services\SettingsService;
use App\Services\ZakatFitrahPeriodService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

/**
 * BATCH 1 — Paritas Kontrak MCP (2026-09-23).
 *
 * Melayani bot WhatsApp / klien MCP untuk fitur panel admin:
 *   - Dashboard (ringkasan kas, aktivitas, grafik)
 *   - Pengaturan Sistem (profil masjid, kurban, fitrah, zakat maal, hari besar)
 *   - Pengguna (CRUD + sinkronisasi peran Spatie)
 *   - Jemaah Mukim (CRUD)
 *   - Integrasi WhatsApp (saklar layanan + kredensial TERENKRIPSI, tanpa plaintext)
 *
 * Semua endpoint digerbangi middleware `kas.write.admin` (X-Admin-Key +
 * X-Caller-Kontak super_admin terdaftar, fail-closed) — sama dengan batas
 * halaman `/admin/*` di web (role:super_admin).
 *
 * Aturan respons mengikuti kontrak: status/message/data + `wa_reply`
 * (teks siap kirim ke WhatsApp). Validasi selalu dijawab JSON 422 (bot tidak
 * selalu mengirim header Accept: application/json, jadi redirect 302 dihindari).
 */
class McpPengaturanApiController extends Controller
{
    /**
     * Kunci setelan yang BOLEH diubah dari chat + kategori `settings.category`
     * + aturan validasi + label ramah untuk `wa_reply`.
     *
     * Sengaja whitelist: nilai di luar daftar ini ditolak dengan pesan ramah
     * supaya bot tidak menulis kunci setelan yang tidak dikenal pemakainya.
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    protected const SETELAN = [
        // Profil masjid
        'masjid.nama'                      => ['profil', 'string|max:255', 'Nama masjid'],
        'masjid.alamat'                    => ['profil', 'string|max:500', 'Alamat masjid'],
        'masjid.email'                     => ['profil', 'nullable|email|max:255', 'Email masjid'],
        'masjid.kontak'                    => ['profil', 'string|max:100', 'Kontak masjid'],
        'masjid.rekening_bank'             => ['profil', 'string|max:100', 'Bank rekening resmi'],
        'masjid.rekening_no'               => ['profil', 'string|max:100', 'Nomor rekening resmi'],
        'masjid.rekening_an'               => ['profil', 'string|max:255', 'Nama pemilik rekening'],
        // Kurban
        'kurban.alokasi.sapi'              => ['kurban', 'integer|min:1|max:1000', 'Kuota slot sapi'],
        'kurban.alokasi.kambing'           => ['kurban', 'integer|min:1|max:1000', 'Kuota slot kambing'],
        'kurban.estimasi.kambing_biasa'    => ['kurban', 'numeric|min:0.01', 'Estimasi kambing biasa'],
        'kurban.estimasi.kambing_premium'  => ['kurban', 'numeric|min:0.01', 'Estimasi kambing premium'],
        'kurban.estimasi.sapi_patungan'    => ['kurban', 'numeric|min:0.01', 'Estimasi sapi patungan'],
        'kurban.estimasi.sapi_perorangan'  => ['kurban', 'numeric|min:0.01', 'Estimasi sapi perorangan'],
        'kurban.hak.sepertiga_persen'      => ['kurban', 'numeric|min:0|max:100', 'Hak pekurban (persen)'],
        'kurban.hak.paha_cap_kg'           => ['kurban', 'numeric|min:0.01', 'Batas paha (kg)'],
        'kurban.periode_mulai'             => ['kurban', 'date', 'Awal periode kurban'],
        'kurban.periode_selesai'           => ['kurban', 'date', 'Akhir periode kurban'],
        // Zakat fitrah & nilai beras
        'harga_beras_per_kg'               => ['zakat_fitrah', 'numeric|min:0', 'Harga beras per kg'],
        'zakat_fitrah_per_jiwa'            => ['zakat_fitrah', 'numeric|min:0', 'Zakat fitrah per jiwa'],
        'zakat_fitrah_beras_kg'            => ['zakat_fitrah', 'numeric|min:0.01|max:10', 'Beras fitrah per jiwa (kg)'],
        'zakat_fidyah_per_hari'            => ['zakat_fitrah', 'numeric|min:0', 'Fidyah per hari'],
        // Zakat maal (kalkulator)
        'zakat_maal_nisab_gram'            => ['zakat_maal', 'numeric|min:0.01', 'Nisab emas (gram)'],
        'zakat_maal_harga_emas_per_gram'   => ['zakat_maal', 'numeric|min:1', 'Harga emas per gram'],
        'zakat_maal_persentase'            => ['zakat_maal', 'numeric|min:0.01|max:100', 'Kadar zakat maal (persen)'],
    ];

    /**
     * Dual-write: kunci ramah ↔ kunci lama yang dibaca modul lain.
     * Meniru perilaku SettingController@updateSistem supaya halaman jemaah,
     * flyer, dan KurbanService tetap membaca nilai yang sama.
     *
     * @var array<string, string>
     */
    protected const SETELAN_KEMBAR = [
        'masjid.rekening_no'          => 'masjid.no_rekening',
        'masjid.rekening_an'          => 'masjid.nama_rekening',
        'kurban.hak.sepertiga_persen' => 'kurban.sepertiga_persen',
        'kurban.hak.paha_cap_kg'      => 'kurban.paha_cap_kg',
    ];

    public function __construct(
        protected SettingsService $settings,
        protected IntegrationConfigService $integrasi,
    ) {
    }

    // ==================================================================
    // DASHBOARD
    // ==================================================================

    /**
     * GET /api/v1/masjid/admin/dashboard?filter=bulanan|harian|mingguan
     *
     * Ringkasan dashboard panel admin: saldo kas, pemasukan/pengeluaran bulan
     * ini, jumlah transaksi, saldo per dompet, aktivitas terbaru, persentase
     * pengeluaran terhadap pemasukan, dan data grafik (AdminDashboardController).
     */
    public function dashboard(Request $request): JsonResponse
    {
        $filter = strtolower((string) $request->query('filter', 'bulanan'));
        if (! in_array($filter, ['harian', 'mingguan', 'bulanan'], true)) {
            $filter = 'bulanan';
        }

        $validasiQuery = $this->validasi(Validator::make($request->query(), [
            'limit_aktivitas' => 'nullable|integer|min:1|max:50',
        ]));
        if ($validasiQuery instanceof JsonResponse) {
            return $validasiQuery;
        }

        $now = Carbon::now();
        $limitAktivitas = max(1, min((int) $request->query('limit_aktivitas', 10), 50));

        $pemasukanBulanIni = (float) KasTransaksi::where('tipe', 'pemasukan')
            ->whereMonth('tanggal', $now->month)->whereYear('tanggal', $now->year)
            ->sum('nominal');

        $pengeluaranBulanIni = (float) KasTransaksi::where('tipe', 'pengeluaran')
            ->whereMonth('tanggal', $now->month)->whereYear('tanggal', $now->year)
            ->sum('nominal');

        $jumlahTransaksiBulanIni = KasTransaksi::whereMonth('tanggal', $now->month)
            ->whereYear('tanggal', $now->year)->count();

        $saldoKas = (float) (KasTransaksi::where('tipe', 'pemasukan')->sum('nominal')
            - KasTransaksi::where('tipe', 'pengeluaran')->sum('nominal'));

        $persentasePengeluaran = $pemasukanBulanIni > 0
            ? round(($pengeluaranBulanIni / $pemasukanBulanIni) * 100, 1)
            : 0.0;

        // Saldo per dompet. `is_active=false` tetap ditampilkan (bot memakai
        // daftar yang sama) tetapi ditandai supaya tidak dijumlahkan keliru.
        $saldoPerDompet = KasDompet::orderBy('id')->get()->map(fn (KasDompet $d) => [
            'id'          => $d->id,
            'nama'        => $d->nama_dompet,
            'tipe_akun'   => $d->tipe_akun,
            'is_active'   => (bool) $d->is_active,
            'saldo'       => (float) $d->saldo,
            'nomor_rekening' => $d->nomor_rekening,
        ])->values();

        return response()->json([
            'status'  => 'success',
            'message' => 'Ringkasan dashboard masjid.',
            'data'    => [
                'tanggal'            => $now->toDateString(),
                'saldo_kas'          => $saldoKas,
                'bulan_ini'          => [
                    'pemasukan'   => $pemasukanBulanIni,
                    'pengeluaran' => $pengeluaranBulanIni,
                    'selisih'     => $pemasukanBulanIni - $pengeluaranBulanIni,
                    'jumlah_transaksi' => $jumlahTransaksiBulanIni,
                    'persentase_pengeluaran_terhadap_pemasukan' => $persentasePengeluaran,
                ],
                'jumlah_transaksi_total' => KasTransaksi::count(),
                'saldo_per_dompet'   => $saldoPerDompet,
                'aktivitas_terbaru'  => $this->aktivitasTerbaru($limitAktivitas),
                'grafik'             => $this->grafik($filter),
            ],
            'wa_reply' => "*Ringkasan Masjid*\n\n"
                . 'Saldo kas: *Rp ' . $this->rupiah($saldoKas) . "*\n"
                . 'Masuk bulan ini: Rp ' . $this->rupiah($pemasukanBulanIni) . "\n"
                . 'Keluar bulan ini: Rp ' . $this->rupiah($pengeluaranBulanIni) . "\n"
                . 'Transaksi bulan ini: ' . $jumlahTransaksiBulanIni . ' catatan',
        ]);
    }

    // ==================================================================
    // PENGATURAN SISTEM
    // ==================================================================

    /** GET /api/v1/masjid/admin/pengaturan — semua setelan yang bisa diubah. */
    public function pengaturanIndex(): JsonResponse
    {
        $kalender = app(IslamicCalendarService::class);

        $profil = [
            'nama'           => $this->settings->get('masjid.nama', config('masjid.nama_masjid')),
            'alamat'         => $this->settings->get('masjid.alamat'),
            'email'          => $this->settings->get('masjid.email'),
            'kontak'         => $this->settings->get('masjid.kontak'),
            'rekening_bank'  => $this->settings->get('masjid.rekening_bank'),
            'rekening_nomor' => $this->settings->get('masjid.rekening_no'),
            'rekening_nama'  => $this->settings->get('masjid.rekening_an'),
        ];

        $kurban = [
            'alokasi_sapi'               => (int) $this->settings->get('kurban.alokasi.sapi', 7),
            'alokasi_kambing'            => (int) $this->settings->get('kurban.alokasi.kambing', 1),
            'estimasi_kambing_biasa'     => (float) $this->settings->get('kurban.estimasi.kambing_biasa', 0),
            'estimasi_kambing_premium'   => (float) $this->settings->get('kurban.estimasi.kambing_premium', 0),
            'estimasi_sapi_patungan'     => (float) $this->settings->get('kurban.estimasi.sapi_patungan', 0),
            'estimasi_sapi_perorangan'   => (float) $this->settings->get('kurban.estimasi.sapi_perorangan', 0),
            'hak_sepertiga_persen'       => (float) $this->settings->get('kurban.hak.sepertiga_persen', 0),
            'paha_cap_kg'                => (float) $this->settings->get('kurban.hak.paha_cap_kg', 0),
            'periode_mulai'              => $this->settings->get('kurban.periode_mulai'),
            'periode_selesai'            => $this->settings->get('kurban.periode_selesai'),
        ];

        $fitrah = [
            'periode_mulai'      => $this->settings->get('zakat_fitrah_periode_mulai'),
            'periode_selesai'    => $this->settings->get('zakat_fitrah_periode_selesai'),
            'harga_beras_per_kg' => (float) $this->settings->get(
                'harga_beras_per_kg',
                config('masjid.zakat.harga_beras_per_kg_default')
            ),
            'per_jiwa'           => (float) $this->settings->get('zakat_fitrah_per_jiwa', 0),
            'beras_per_jiwa_kg'  => (float) $this->settings->get('zakat_fitrah_beras_kg', 0),
            'fidyah_per_hari'    => (float) $this->settings->get('zakat_fidyah_per_hari', 0),
        ];

        $maal = [
            'nisab_gram'         => (float) $this->settings->get('zakat_maal_nisab_gram', 85),
            'harga_emas_per_gram' => (float) $this->settings->get('zakat_maal_harga_emas_per_gram', 1000000),
            'persentase'         => (float) $this->settings->get('zakat_maal_persentase', 2.5),
        ];

        $hariBesar = collect($kalender->getIslamicHolidays())->map(fn (array $item) => [
            'key'                 => $item['key'] ?? null,
            'event'               => $item['event'] ?? null,
            'hijri_date'          => $item['hijri_date'] ?? null,
            'tanggal'             => $item['date'] ?? null,
            'emoji'               => $item['emoji'] ?? null,
            'diubah_manual'       => (bool) ($item['date_diubah_manual'] ?? false),
        ])->values();

        $whatsapp = [
            'aktif'           => (bool) $this->integrasi->get(IntegrationConfigService::KEY_WA_AKTIF, true),
            'obrolan_santai'  => (bool) $this->integrasi->get(IntegrationConfigService::KEY_WA_OBROLAN_SANTAI, true),
        ];

        // Status periode fitrah (dipakai gerbang pengajuan publik).
        $periode = app(ZakatFitrahPeriodService::class)->getPeriodInfo();

        return response()->json([
            'status'  => 'success',
            'message' => 'Setelan sistem masjid.',
            'data'    => [
                'profil'           => $profil,
                'kurban'           => $kurban,
                'zakat_fitrah'     => $fitrah + ['status_periode' => $periode],
                'zakat_maal'       => $maal,
                'hari_besar'       => [
                    'daftar'         => $hariBesar,
                    'diubah_manual'  => $kalender->dateOverrides(),
                ],
                'whatsapp'         => $whatsapp,
                'kunci_diizinkan'  => array_keys(self::SETELAN),
            ],
            'wa_reply' => "*Setelan Sistem Masjid*\n\n"
                . ($profil['nama'] ?: '—') . "\n"
                . ($profil['alamat'] ? '' . $profil['alamat'] . "\n" : '')
                . ($profil['rekening_nomor']
                    ? '' . $profil['rekening_bank'] . ' - ' . $profil['rekening_nomor'] . "\n"
                    : '')
                . 'Kuota slot: sapi ' . $kurban['alokasi_sapi'] . ' · kambing ' . $kurban['alokasi_kambing'] . "\n"
                . 'Harga beras: Rp ' . $this->rupiah($fitrah['harga_beras_per_kg']) . "/kg\n"
                . 'Nisab emas: ' . $maal['nisab_gram'] . ' g · kadar ' . $maal['persentase'] . "%\n"
                . 'Periode fitrah: ' . ($periode['periode_mulai_formatted'] ?? '—')
                . ' s.d. ' . ($periode['periode_selesai_formatted'] ?? '—')
                . ' (' . ($periode['status_label'] ?? '—') . ")\n"
                . 'Bot WhatsApp: ' . ($whatsapp['aktif'] ? 'AKTIF' : 'NONAKTIF')
                . ' · obrolan santai: ' . ($whatsapp['obrolan_santai'] ? 'AKTIF' : 'NONAKTIF'),
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/pengaturan
     *
     * Body: { "setelan": { "masjid.nama": "…", "harga_beras_per_kg": 15000 } }
     * Kunci berwhitelist juga boleh dikirim langsung di root body.
     * Kunci di luar whitelist ditolak dengan pesan ramah (422).
     */
    public function pengaturanUpdate(Request $request): JsonResponse
    {
        $input = $request->input('setelan', []);

        if (! is_array($input)) {
            return $this->galat('Field "setelan" harus berupa objek berisi kunci dan nilai setelan.');
        }

        foreach (array_keys(self::SETELAN) as $kunci) {
            if ($request->has($kunci)) {
                $input[$kunci] = $request->input($kunci);
            }
        }

        if ($input === []) {
            return $this->galat(
                'Tidak ada setelan yang dikirim. Kirim objek "setelan" berisi kunci dan nilai baru.',
                ['kunci_diizinkan' => array_keys(self::SETELAN)]
            );
        }

        $tidakDikenal = array_values(array_diff(array_keys($input), array_keys(self::SETELAN)));

        if ($tidakDikenal !== []) {
            return $this->galat(
                'Setelan berikut belum bisa diubah dari chat: ' . implode(', ', $tidakDikenal) . '.',
                ['kunci_diizinkan' => array_keys(self::SETELAN)]
            );
        }

        // CATATAN PENTING: kunci setelan memuat titik ("masjid.nama"), jadi
        // JANGAN memakai aturan bertingkat (`setelan.masjid.nama`) — resolver
        // dot-path Laravel tidak menemukan nilai bersarang ber-kunci bertitik.
        // Validasi dilakukan PER KUNCI memakai atribut datar "nilai".
        $bersih = [];

        foreach ($input as $kunci => $nilai) {
            $label = self::SETELAN[$kunci][2];
            $validator = Validator::make(['nilai' => $nilai], ['nilai' => self::SETELAN[$kunci][1]], [
                'nilai.integer' => 'harus berupa angka bulat.',
                'nilai.numeric' => 'harus berupa angka.',
                'nilai.email'   => 'harus berupa alamat email yang valid.',
                'nilai.date'    => 'harus berupa tanggal (YYYY-MM-DD).',
                'nilai.min'     => 'nilainya terlalu kecil.',
                'nilai.max'     => 'nilainya terlalu besar.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Setelan ' . $label . ' ' . $validator->errors()->first(),
                    'errors'  => [$kunci => $validator->errors()->all()],
                ], 422);
            }

            $bersih[$kunci] = $nilai;
            $labelTerpilih[$kunci] = $label;
        }

        $userId = $this->callerId($request);
        $diubah = [];

        foreach ($bersih as $kunci => $nilai) {
            [$kategori, , $label] = self::SETELAN[$kunci];

            $this->simpanSetelan($kunci, $nilai, $kategori, $userId);
            $diubah[$kunci] = $nilai;

            // Dual-write kunci lama supaya halaman/fitur lain ikut berubah.
            if (isset(self::SETELAN_KEMBAR[$kunci])) {
                $this->simpanSetelan(self::SETELAN_KEMBAR[$kunci], $nilai, $kategori, $userId);
            }
        }

        $daftarPerubahan = [];
        foreach ($diubah as $kunci => $nilai) {
            $label = self::SETELAN[$kunci][2];
            $tampil = in_array($kunci, ['masjid.nama', 'masjid.alamat', 'masjid.email', 'masjid.kontak',
                'masjid.rekening_bank', 'masjid.rekening_no', 'masjid.rekening_an'], true)
                ? (string) $nilai
                : $this->angkaRamah($kunci, $nilai);
            $daftarPerubahan[] = '• ' . $label . ': *' . $tampil . '*';
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengaturan sistem berhasil diperbarui (' . count($diubah) . ' kunci).',
            'data'    => [
                'diubah'  => $diubah,
                'jumlah'  => count($diubah),
            ],
            'wa_reply' => "*Pengaturan sistem diperbarui*\n\n" . implode("\n", $daftarPerubahan)
                . "\n\nPerubahan langsung berlaku di seluruh halaman & jawaban bot.",
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/pengaturan/hari-besar
     * Body: { "key": "idul_adha_1448", "tanggal": "2027-05-16" }
     * Tanggal kosong = hapus penyesuaian untuk entri itu (kembali ke bawaan).
     */
    public function hariBesarUpdate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'key'     => 'required|string|max:100',
            'tanggal' => 'nullable|date_format:Y-m-d',
        ], [
            'key.required'        => 'Kunci hari besar wajib diisi.',
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ]);

        if ($gagal = $this->validasi($validator)) {
            return $gagal;
        }

        $bersih = $validator->validated();
        $bawaan = collect(config('hari_besar.items', []))->keyBy('key');
        $item = $bawaan[$bersih['key']] ?? null;

        if (! $item) {
            return $this->galat(
                'Hari besar "' . $bersih['key'] . '" tidak dikenal.',
                ['daftar' => $bawaan->map(fn (array $i) => [
                    'key'     => $i['key'] ?? null,
                    'event'   => $i['event'] ?? null,
                    'tanggal' => $i['date'] ?? null,
                ])->values()]
            );
        }

        $kalender = app(IslamicCalendarService::class);
        $overrides = $kalender->dateOverrides();
        $tanggalBaru = $bersih['tanggal'] ?? null;
        $userId = $this->callerId($request);

        // Hanya SELISIH terhadap data bawaan yang disimpan (meniru
        // SettingController@updateHariBesar) supaya pembaruan config bawaan
        // tidak tertimpa sia-sia.
        if (empty($tanggalBaru) || $tanggalBaru === ($item['date'] ?? null)) {
            unset($overrides[$bersih['key']]);
            $kembaliKeBawaan = true;
        } else {
            $overrides[$bersih['key']] = $tanggalBaru;
            $kembaliKeBawaan = false;
        }

        $this->simpanOverridesHariBesar($overrides, $userId);

        $tanggalEfektif = $overrides[$bersih['key']] ?? ($item['date'] ?? null);

        return response()->json([
            'status'  => 'success',
            'message' => $kembaliKeBawaan
                ? 'Tanggal ' . ($item['event'] ?? $bersih['key']) . ' dikembalikan ke data bawaan.'
                : 'Tanggal hari besar berhasil diperbarui.',
            'data'    => [
                'key'             => $bersih['key'],
                'event'           => $item['event'] ?? null,
                'tanggal'         => $tanggalEfektif,
                'diubah_manual'   => ! $kembaliKeBawaan,
                'jumlah_penyesuaian' => count($overrides),
            ],
            'wa_reply' => $kembaliKeBawaan
                ? "*Tanggal hari besar dikembalikan ke bawaan*\n\n" . ($item['event'] ?? $bersih['key'])
                    . "\n" . $this->tanggalIndo($tanggalEfektif) . ' (data bawaan)'
                : "*Tanggal hari besar diperbarui*\n\n" . ($item['event'] ?? $bersih['key'])
                    . "\n" . $this->tanggalIndo($tanggalEfektif),
        ]);
    }

    /** POST /api/v1/masjid/admin/pengaturan/hari-besar/reset — kembali ke config bawaan. */
    public function hariBesarReset(Request $request): JsonResponse
    {
        Setting::where('key', 'hari_besar.overrides')->delete();
        Cache::forget('setting_hari_besar.overrides');

        return response()->json([
            'status'  => 'success',
            'message' => 'Tanggal Hari Besar Islam dikembalikan ke data bawaan.',
            'data'    => ['jumlah_penyesuaian' => 0],
            'wa_reply' => "*Tanggal Hari Besar Islam direset*\n\n"
                . 'Semua tanggal kembali memakai data bawaan sistem.',
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/pengaturan/periode-fitrah
     * Body: { "tanggal_mulai": "2027-02-01", "tanggal_selesai": "2027-03-09" }
     * (`periode_mulai`/`periode_selesai` juga diterima — nama di panel web.)
     */
    public function periodeFitrahUpdate(Request $request): JsonResponse
    {
        $mulai = $request->input('tanggal_mulai', $request->input('periode_mulai'));
        $selesai = $request->input('tanggal_selesai', $request->input('periode_selesai'));

        $mulai = $this->normalisasiTanggal($mulai);
        $selesai = $this->normalisasiTanggal($selesai);

        if (! $mulai || ! $selesai) {
            return $this->galat('Tanggal mulai & tanggal selesai periode fitrah wajib diisi (format YYYY-MM-DD atau DD/M/YYYY).');
        }

        $validator = Validator::make(
            ['tanggal_mulai' => $mulai, 'tanggal_selesai' => $selesai],
            [
                'tanggal_mulai'   => 'required|date_format:Y-m-d',
                'tanggal_selesai' => 'required|date_format:Y-m-d|after_or_equal:tanggal_mulai',
            ],
            ['tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.']
        );

        if ($gagal = $this->validasi($validator)) {
            return $gagal;
        }

        $userId = $this->callerId($request);
        $this->simpanSetelan('zakat_fitrah_periode_mulai', $mulai, 'zakat_fitrah', $userId);
        $this->simpanSetelan('zakat_fitrah_periode_selesai', $selesai, 'zakat_fitrah', $userId);

        $periode = app(ZakatFitrahPeriodService::class)->getPeriodInfo();

        return response()->json([
            'status'  => 'success',
            'message' => 'Periode zakat fitrah berhasil diperbarui.',
            'data'    => [
                'periode_mulai'   => $mulai,
                'periode_selesai' => $selesai,
                'status_periode'  => $periode,
            ],
            'wa_reply' => "*Periode Zakat Fitrah diperbarui*\n\n"
                . $this->tanggalIndo($mulai) . ' s.d. ' . $this->tanggalIndo($selesai) . "\n"
                . 'ℹStatus sekarang: *' . ($periode['status_label'] ?? '—') . '*',
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/pengaturan/zakat-maal
     * Body: { "nisab_gram": 85, "harga_emas_per_gram": 1000000, "persentase": 2.5 }
     * Minimal satu field; field lain tetap (tidak ditimpa).
     */
    public function zakatMaalUpdate(Request $request): JsonResponse
    {
        $input = [
            'nisab_gram'          => $request->input('nisab_gram', $request->input('nisab')),
            'harga_emas_per_gram' => $request->input('harga_emas_per_gram', $request->input('harga_emas')),
            'persentase'          => $request->input('persentase', $request->input('kadar')),
        ];

        $input = array_filter($input, fn ($v) => $v !== null && $v !== '');

        if ($input === []) {
            return $this->galat('Isi minimal satu: nisab_gram, harga_emas_per_gram, atau persentase.');
        }

        $validator = Validator::make($input, [
            'nisab_gram'          => 'sometimes|numeric|min:0.01',
            'harga_emas_per_gram' => 'sometimes|numeric|min:1',
            'persentase'          => 'sometimes|numeric|min:0.01|max:100',
        ], [
            'nisab_gram.min'          => 'Nisab emas harus lebih dari 0 gram.',
            'harga_emas_per_gram.min' => 'Harga emas per gram harus lebih dari 0.',
            'persentase.max'          => 'Persentase zakat tidak boleh lebih dari 100.',
        ]);

        if ($gagal = $this->validasi($validator)) {
            return $gagal;
        }

        $peta = [
            'nisab_gram'          => 'zakat_maal_nisab_gram',
            'harga_emas_per_gram' => 'zakat_maal_harga_emas_per_gram',
            'persentase'          => 'zakat_maal_persentase',
        ];

        $userId = $this->callerId($request);
        $diubah = [];
        $pesan = [];

        foreach ($validator->validated() as $field => $nilai) {
            $this->simpanSetelan($peta[$field], $nilai, 'zakat_maal', $userId);
            $diubah[$field] = $nilai;
        }

        if (array_key_exists('nisab_gram', $diubah)) {
            $pesan[] = '• Nisab emas: *' . $diubah['nisab_gram'] . ' gram*';
        }
        if (array_key_exists('harga_emas_per_gram', $diubah)) {
            $pesan[] = '• Harga emas: *Rp ' . $this->rupiah($diubah['harga_emas_per_gram']) . '/gram*';
        }
        if (array_key_exists('persentase', $diubah)) {
            $pesan[] = '• Kadar zakat: *' . $diubah['persentase'] . '%*';
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengaturan kalkulator zakat maal berhasil disimpan.',
            'data'    => $diubah,
            'wa_reply' => "*Pengaturan Zakat Maal disimpan*\n\n" . implode("\n", $pesan),
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/pengaturan/cache — bersihkan cache pengaturan.
     * `Setting::get()` meng-cache 1 jam (store database); setelah ini halaman
     * lain & bot langsung membaca nilai terbaru.
     */
    public function cacheBersihkan(): JsonResponse
    {
        $kunci = Setting::query()->pluck('key');

        foreach ($kunci as $key) {
            Cache::forget("setting_{$key}");
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Cache pengaturan dibersihkan (' . $kunci->count() . ' kunci).',
            'data'    => ['jumlah_kunci' => $kunci->count()],
            'wa_reply' => "*Cache pengaturan dibersihkan*\n\n"
                . $kunci->count() . " kunci disegarkan.\n"
                . 'Halaman & jawaban bot kini memakai nilai terbaru.',
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/pengaturan/queue
     * Body opsional: { "bersihkan_gagal": true }
     *
     * Meniru tombol "Reset Queue" di Pengaturan (SettingController@resetQueue).
     * `bersihkan_gagal=true` sekaligus mengosongkan daftar antrean gagal.
     */
    public function queueReset(Request $request): JsonResponse
    {
        $bersihkanGagal = $this->toBool($request->input('bersihkan_gagal', false));

        if ($bersihkanGagal === null) {
            return $this->galat('Nilai "bersihkan_gagal" harus ya/tidak (true/false).');
        }

        $menu = (int) (Schema::hasTable('jobs') ? \Illuminate\Support\Facades\DB::table('jobs')->count() : 0);
        $gagal = (int) (Schema::hasTable('failed_jobs') ? \Illuminate\Support\Facades\DB::table('failed_jobs')->count() : 0);

        try {
            Artisan::call('queue:restart');
            $keluaran = trim(Artisan::output());

            if ($bersihkanGagal && Schema::hasTable('failed_jobs')) {
                Artisan::call('queue:flush');
                $gagalTerhapus = $gagal;
                $gagal = 0;
            } else {
                $gagalTerhapus = 0;
            }
        } catch (\Throwable $e) {
            return $this->galat('Gagal mereset queue worker: ' . $e->getMessage(), null, 500);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Queue worker direset.' . ($keluaran !== '' ? ' (' . $keluaran . ')' : ''),
            'data'    => [
                'antrean_menunggu'    => $menu,
                'antrean_gagal'       => $gagal,
                'gagal_dibersihkan'   => $gagalTerhapus,
            ],
            'wa_reply' => "*Antrean WhatsApp direset*\n\n"
                . 'Menunggu: ' . $menu . "\n"
                . 'Gagal: ' . $gagal . "\n"
                . ($gagalTerhapus > 0 ? '' . $gagalTerhapus . " antrean gagal dibersihkan.\n" : '')
                . 'Worker baru akan mengambil alih proses berikutnya.',
        ]);
    }

    // ==================================================================
    // PENGGUNA
    // ==================================================================

    /** GET /api/v1/masjid/admin/pengguna?q=&role=&status=&limit= */
    public function penggunaIndex(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'q'      => 'nullable|string|max:100',
            'role'   => 'nullable|string|max:30',
            'status' => 'nullable|string|max:30',
            'limit'  => 'nullable|integer|min:1|max:200',
        ]);

        if ($gagal = $this->validasi($validator)) {
            return $gagal;
        }

        $query = User::query();

        if ($request->filled('q')) {
            $cari = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($cari) {
                $sub->where('nama', 'like', '%' . $cari . '%')
                    ->orWhere('kontak', 'like', '%' . $cari . '%');
            });
        }
        if ($request->filled('role')) {
            $query->where('role', $request->query('role'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $limit = max(1, min((int) $request->query('limit', 50), 200));
        $daftar = $query->orderByDesc('id')->limit($limit)->get();

        $ringkas = $daftar->map(fn (User $u) => $this->penggunaRingkas($u))->values();

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar pengguna panel.',
            'data'    => [
                'total'       => $ringkas->count(),
                'total_semua' => User::count(),
                'daftar'      => $ringkas,
            ],
            'wa_reply' => "*Daftar Pengguna*\n\n"
                . ($ringkas->isEmpty()
                    ? 'Belum ada pengguna yang cocok.'
                    : $ringkas->take(10)->map(fn (array $u) => '• ' . $u['nama'] . ' — ' . $u['role']
                        . ' (' . ($u['aktif'] ? 'aktif' : 'nonaktif') . ')')->implode("\n")
                        . ($ringkas->count() > 10 ? "\n… dan " . ($ringkas->count() - 10) . ' lainnya.' : '')),
        ]);
    }

    /** POST /api/v1/masjid/admin/pengguna */
    public function penggunaStore(Request $request): JsonResponse
    {
        $kontak = $this->normalkanKontak((string) $request->input('kontak', ''));

        $validator = Validator::make(
            array_merge($request->all(), ['kontak' => $kontak]),
            [
                'nama'     => 'required|string|max:255',
                'kontak'   => 'required|string|max:30|unique:users,kontak',
                'role'     => 'required|in:super_admin,marbot,jemaah',
                'status'   => 'nullable|in:aktif,nonaktif',
                'password' => 'nullable|string|min:6|max:72',
            ],
            [
                'nama.required'   => 'Nama pengguna wajib diisi.',
                'kontak.required' => 'Nomor WhatsApp wajib diisi.',
                'kontak.unique'   => 'Nomor itu sudah terdaftar pada pengguna lain.',
                'role.in'         => 'Peran harus salah satu: super_admin, marbot, jemaah.',
                'password.min'    => 'Password minimal 6 karakter.',
            ]
        );

        if ($gagal = $this->validasi($validator)) {
            return $gagal;
        }

        $bersih = $validator->validated();
        $role = $bersih['role'];
        $password = $bersih['password'] ?? 'password';

        try {
            $user = User::create([
                'nama'          => $bersih['nama'],
                'kontak'        => $kontak,
                'role'          => $role,
                'status'        => $bersih['status'] ?? 'aktif',
                'password_hash' => Hash::make($password),
            ]);
        } catch (QueryException $e) {
            // Tabel `users` produksi memakai ENUM role (super_admin, marbot) —
            // peran baru perlu migrasi pelebaran enum. Jawab ramah, bukan 500.
            return $this->galat(
                'Peran "' . $role . '" belum didukung oleh basis data saat ini. Gunakan super_admin atau marbot.',
                ['role' => $role]
            );
        }

        $this->sinkronPeran($user, $role);

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengguna berhasil ditambahkan.',
            'data'    => $this->penggunaRingkas($user->fresh()),
            'wa_reply' => "*Pengguna baru tersimpan*\n\n"
                . $user->nama . "\n"
                . $user->kontak . "\n"
                . 'Peran: *' . $this->labelPeran($role) . "*\n"
                . 'Status: ' . ($user->status === 'aktif' ? 'aktif' : 'nonaktif'),
        ], 201);
    }

    /** PUT /api/v1/masjid/admin/pengguna/{id} */
    public function penggunaUpdate(Request $request, $id): JsonResponse
    {
        $user = User::find($id);

        if (! $user) {
            return $this->galat('Pengguna tidak ditemukan.', ['id' => $id], 404);
        }

        $kontak = $request->has('kontak')
            ? $this->normalkanKontak((string) $request->input('kontak', ''))
            : $user->kontak;

        $validator = Validator::make(
            array_merge($request->all(), ['kontak' => $kontak]),
            [
                'nama'     => 'sometimes|required|string|max:255',
                'kontak'   => 'sometimes|required|string|max:30|unique:users,kontak,' . $user->id,
                'role'     => 'sometimes|required|in:super_admin,marbot,jemaah',
                'status'   => 'sometimes|required|in:aktif,nonaktif',
                'password' => 'nullable|string|min:6|max:72',
            ],
            [
                'kontak.unique' => 'Nomor itu sudah terdaftar pada pengguna lain.',
                'role.in'       => 'Peran harus salah satu: super_admin, marbot, jemaah.',
                'password.min'  => 'Password minimal 6 karakter.',
            ]
        );

        if ($gagal = $this->validasi($validator)) {
            return $gagal;
        }

        $bersih = $validator->validated();
        $password = $bersih['password'] ?? null;
        unset($bersih['password']);

        if (isset($bersih['kontak'])) {
            $bersih['kontak'] = $kontak;
        }

        $roleBaru = $bersih['role'] ?? null;

        try {
            $user->fill($bersih);

            if ($password !== null && $password !== '') {
                $user->password_hash = Hash::make($password);
            }

            $user->save();
        } catch (QueryException $e) {
            return $this->galat(
                'Peran "' . ($roleBaru ?? $user->role) . '" belum didukung oleh basis data saat ini.',
                null
            );
        }

        if ($roleBaru !== null) {
            $this->sinkronPeran($user, $roleBaru);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Data pengguna berhasil diperbarui.',
            'data'    => $this->penggunaRingkas($user->fresh()),
            'wa_reply' => "*Data pengguna diperbarui*\n\n"
                . $user->nama . "\n"
                . $user->kontak . "\n"
                . 'Peran: *' . $this->labelPeran($user->role) . "*\n"
                . 'Status: ' . ($user->status === 'aktif' ? 'aktif' : 'nonaktif')
                . ($password ? "\nPassword baru disetel." : ''),
        ]);
    }

    /** DELETE /api/v1/masjid/admin/pengguna/{id} */
    public function penggunaDestroy(Request $request, $id): JsonResponse
    {
        $user = User::find($id);

        if (! $user) {
            return $this->galat('Pengguna tidak ditemukan.', ['id' => $id], 404);
        }

        // Pengaman: jangan sampai pengurus mengunci dirinya sendiri.
        if ((int) $user->id === $this->callerId($request)) {
            return $this->galat('Akun yang sedang dipakai tidak bisa dihapus dari chat. Minta pengurus lain melakukannya di panel.');
        }

        $nama = $user->nama;
        $kontak = $user->kontak;
        $user->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengguna berhasil dihapus.',
            'data'    => ['id' => (int) $id, 'nama' => $nama, 'kontak' => $kontak],
            'wa_reply' => "*Pengguna dihapus*\n\n{$nama} ({$kontak})",
        ]);
    }

    // ==================================================================
    // JEMAAH MUKIM
    // ==================================================================

    /** GET /api/v1/masjid/admin/jemaah?q=&status_mukim=&jenis_kelamin=&limit= */
    public function jemaahIndex(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'q'              => 'nullable|string|max:100',
            'status_mukim'   => 'nullable|in:mukim,non_mukim',
            'jenis_kelamin'  => 'nullable|in:L,P',
            'limit'          => 'nullable|integer|min:1|max:200',
        ], [
            'status_mukim.in'      => 'Status mukim harus mukim atau non_mukim.',
            'jenis_kelamin.in'     => 'Jenis kelamin harus L atau P.',
        ]);

        if ($gagal = $this->validasi($validator)) {
            return $gagal;
        }

        $query = Jemaah::query();

        if ($request->filled('q')) {
            $cari = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($cari) {
                $sub->where('nama', 'like', '%' . $cari . '%')
                    ->orWhere('kontak', 'like', '%' . $cari . '%')
                    ->orWhere('alamat', 'like', '%' . $cari . '%');
            });
        }
        if ($request->filled('status_mukim')) {
            $query->where('status_mukim', $request->query('status_mukim'));
        }
        if ($request->filled('jenis_kelamin')) {
            $query->where('jenis_kelamin', $request->query('jenis_kelamin'));
        }

        $limit = max(1, min((int) $request->query('limit', 50), 200));
        $daftar = $query->orderBy('nama')->limit($limit)->get();

        return response()->json([
            'status'  => 'success',
            'message' => 'Daftar jemaah mukim.',
            'data'    => [
                'total'      => $daftar->count(),
                'statistik'  => [
                    'total'      => Jemaah::count(),
                    'mukim'      => Jemaah::where('status_mukim', 'mukim')->count(),
                    'non_mukim'  => Jemaah::where('status_mukim', 'non_mukim')->count(),
                    'ada_kontak' => Jemaah::whereNotNull('kontak')->where('kontak', '!=', '')->count(),
                    'tanggungan' => (int) Jemaah::sum('tanggungan'),
                ],
                'daftar'     => $daftar->map(fn (Jemaah $j) => $this->jemaahRingkas($j))->values(),
            ],
            'wa_reply' => "*Jemaah Mukim*\n\n"
                . 'Total: ' . Jemaah::count() . ' jiwa/KK' . "\n"
                . 'Mukim: ' . Jemaah::where('status_mukim', 'mukim')->count() . "\n"
                . 'Non mukim: ' . Jemaah::where('status_mukim', 'non_mukim')->count() . "\n"
                . 'Ada kontak: ' . Jemaah::whereNotNull('kontak')->where('kontak', '!=', '')->count(),
        ]);
    }

    /** POST /api/v1/masjid/admin/jemaah */
    public function jemaahStore(Request $request): JsonResponse
    {
        $kontak = $this->normalkanKontakOrNull($request->input('kontak'));

        $validator = Validator::make(
            array_merge($request->all(), ['kontak' => $kontak]),
            [
                'nama'          => 'required|string|max:150',
                'status_mukim'  => 'nullable|in:mukim,non_mukim',
                'jenis_kelamin' => 'nullable|in:L,P',
                'tanggungan'    => 'nullable|integer|min:0|max:50',
                'kontak'        => ['nullable', 'string', 'max:30', Rule::unique('jemaah', 'kontak')],
                'alamat'        => 'nullable|string',
                'catatan'       => 'nullable|string',
            ],
            [
                'nama.required'    => 'Nama jemaah wajib diisi.',
                'kontak.unique'    => 'Nomor kontak ini sudah terdaftar pada jemaah lain.',
                'status_mukim.in'  => 'Status mukim harus mukim atau non_mukim.',
                'jenis_kelamin.in' => 'Jenis kelamin harus L (laki-laki) atau P (perempuan).',
            ]
        );

        if ($gagal = $this->validasi($validator)) {
            return $gagal;
        }

        $bersih = $validator->validated();

        $jemaah = Jemaah::create([
            'nama'          => $bersih['nama'],
            'status_mukim'  => $bersih['status_mukim'] ?? 'mukim',
            'jenis_kelamin' => $bersih['jenis_kelamin'] ?? null,
            'tanggungan'    => $bersih['tanggungan'] ?? null,
            'kontak'        => $kontak,
            'alamat'        => $bersih['alamat'] ?? null,
            'catatan'       => $bersih['catatan'] ?? null,
            'sumber'        => 'manual',
            'user_id'       => $this->callerId($request),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Data jemaah mukim berhasil ditambahkan.',
            'data'    => $this->jemaahRingkas($jemaah),
            'wa_reply' => "*Jemaah mukim tersimpan*\n\n"
                . $jemaah->nama . "\n"
                . 'Status: ' . ($jemaah->status_mukim === 'mukim' ? 'Mukim' : 'Non Mukim') . "\n"
                . ($jemaah->kontak ? '' . $jemaah->kontak . "\n" : '')
                . ($jemaah->alamat ? '' . $jemaah->alamat : ''),
        ], 201);
    }

    /** PUT /api/v1/masjid/admin/jemaah/{id} */
    public function jemaahUpdate(Request $request, $id): JsonResponse
    {
        $jemaah = Jemaah::find($id);

        if (! $jemaah) {
            return $this->galat('Data jemaah tidak ditemukan.', ['id' => $id], 404);
        }

        $kontak = $request->has('kontak')
            ? $this->normalkanKontakOrNull($request->input('kontak'))
            : $jemaah->kontak;

        $validator = Validator::make(
            array_merge($request->all(), ['kontak' => $kontak]),
            [
                'nama'          => 'sometimes|required|string|max:150',
                'status_mukim'  => 'sometimes|required|in:mukim,non_mukim',
                'jenis_kelamin' => 'nullable|in:L,P',
                'tanggungan'    => 'nullable|integer|min:0|max:50',
                'kontak'        => ['nullable', 'string', 'max:30', Rule::unique('jemaah', 'kontak')->ignore($jemaah->id)],
                'alamat'        => 'nullable|string',
                'catatan'       => 'nullable|string',
            ],
            [
                'kontak.unique'    => 'Nomor kontak ini sudah terdaftar pada jemaah lain.',
                'status_mukim.in'  => 'Status mukim harus mukim atau non_mukim.',
                'jenis_kelamin.in' => 'Jenis kelamin harus L (laki-laki) atau P (perempuan).',
            ]
        );

        if ($gagal = $this->validasi($validator)) {
            return $gagal;
        }

        $bersih = $validator->validated();

        // Hanya field yang benar-benar dikirim yang diubah (hindari menimpa
        // kolom opsional jadi null tanpa sengaja).
        $isi = [];
        foreach (['nama', 'status_mukim', 'jenis_kelamin', 'tanggungan', 'alamat', 'catatan'] as $kolom) {
            if (array_key_exists($kolom, $bersih)) {
                $isi[$kolom] = $bersih[$kolom];
            }
        }
        if ($request->has('kontak')) {
            $isi['kontak'] = $kontak;
        }

        $jemaah->fill($isi)->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Data jemaah mukim berhasil diperbarui.',
            'data'    => $this->jemaahRingkas($jemaah->fresh()),
            'wa_reply' => "*Data jemaah diperbarui*\n\n"
                . $jemaah->nama . "\n"
                . 'Status: ' . ($jemaah->status_mukim === 'mukim' ? 'Mukim' : 'Non Mukim')
                . ($jemaah->kontak ? "\n" . $jemaah->kontak : ''),
        ]);
    }

    /** DELETE /api/v1/masjid/admin/jemaah/{id} */
    public function jemaahDestroy($id): JsonResponse
    {
        $jemaah = Jemaah::find($id);

        if (! $jemaah) {
            return $this->galat('Data jemaah tidak ditemukan.', ['id' => $id], 404);
        }

        $nama = $jemaah->nama;
        $jemaah->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Data jemaah mukim berhasil dihapus.',
            'data'    => ['id' => (int) $id, 'nama' => $nama],
            'wa_reply' => "*Jemaah dihapus*\n\n{$nama}",
        ]);
    }

    // ==================================================================
    // INTEGRASI WHATSAPP
    // ==================================================================

    /**
     * GET /api/v1/masjid/admin/integrasi/whatsapp
     *
     * Status layanan bot. Kredensial yang tersimpan TERENKRIPSI hanya
     * dikembalikan dalam bentuk masking (•••••••• + 4 digit terakhir) —
     * nilai aslinya tidak pernah keluar dari server.
     */
    public function whatsappStatus(): JsonResponse
    {
        $aktif = (bool) $this->integrasi->get(IntegrationConfigService::KEY_WA_AKTIF, true);
        $obrolan = (bool) $this->integrasi->get(IntegrationConfigService::KEY_WA_OBROLAN_SANTAI, true);
        $nomor = (string) $this->integrasi->get(IntegrationConfigService::KEY_WA_NOMOR, '');

        // Kredensial rahasia → masking. Nilai plaintext TIDAK dikembalikan.
        $kredensial = [];
        $jumlah = 0;

        if (Schema::hasTable('integration_configs')) {
            foreach (IntegrationConfig::where('is_encrypted', true)->orderBy('key')->get() as $row) {
                $kredensial[] = [
                    'kunci'      => $row->key,
                    'masking'    => $this->integrasi->mask((string) $this->integrasi->get($row->key)),
                    'keterangan' => $row->description,
                ];
                $jumlah++;
            }
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Status integrasi WhatsApp.',
            'data'    => [
                'aktif'             => $aktif,
                'obrolan_santai'    => $obrolan,
                'nomor_terhubung'   => $nomor,
                'sender'            => $nomor,
                'mode_grup'         => (string) $this->integrasi->get(IntegrationConfigService::KEY_WA_MODE_GRUP, 'open'),
                'require_mention'   => (bool) $this->integrasi->get(IntegrationConfigService::KEY_WA_REQUIRE_MENTION, true),
                'blokir_untuk'      => (string) $this->integrasi->get(IntegrationConfigService::KEY_WA_BLOKIR_UNTUK, 'jemaah_saja'),
                'bridge_url'        => (string) config('masjid.whatsapp.bridge_url', 'http://127.0.0.1:3000'),
                'kredensial'        => $kredensial,
                'jumlah_kredensial' => $jumlah,
            ],
            'wa_reply' => "*Status Bot WhatsApp*\n\n"
                . 'Layanan: *' . ($aktif ? 'AKTIF' : 'NONAKTIF') . "*\n"
                . 'Obrolan santai: ' . ($obrolan ? 'aktif' : 'nonaktif') . "\n"
                . ($nomor !== '' ? 'Nomor: ' . $nomor . "\n" : '')
                . 'Kredensial tersimpan: ' . $jumlah . ' kunci (tidak ditampilkan demi keamanan)',
        ]);
    }

    /**
     * POST /api/v1/masjid/admin/integrasi/whatsapp
     *
     * Body: { "aktif": true, "obrolan_santai": false,
     *         "nomor_terhubung": "628…", "kredensial": { "secret.wa_gateway_key": "…" } }
     *
     * Kredensial (`secret.*`) disimpan lewat IntegrationConfigService (AES-256-CBC)
     * dan TIDAK pernah dikembalikan dalam bentuk plaintext.
     */
    public function whatsappUpdate(Request $request): JsonResponse
    {
        if (! $request->has('aktif') && ! $request->has('obrolan_santai')
            && ! $request->has('nomor_terhubung') && ! $request->has('kredensial')
            && ! $request->has('blokir_untuk')) {
            return $this->galat('Isi minimal satu: aktif, obrolan_santai, blokir_untuk, nomor_terhubung, atau kredensial.');
        }

        $validator = Validator::make($request->all(), [
            'nomor_terhubung' => 'nullable|string|max:20|regex:/^[0-9]*$/',
            'kredensial'      => 'nullable|array|max:10',
            'blokir_untuk'    => 'nullable|in:jemaah_saja,non_super_admin,semua',
        ], [
            'nomor_terhubung.regex' => 'Nomor WhatsApp hanya boleh berisi angka (awali 62).',
            'blokir_untuk.in'       => 'blokir_untuk harus jemaah_saja, non_super_admin, atau semua.',
        ]);

        if ($gagal = $this->validasi($validator)) {
            return $gagal;
        }

        $aktif = null;
        if ($request->has('aktif')) {
            $aktif = $this->toBool($request->input('aktif'));
            if ($aktif === null) {
                return $this->galat('Nilai "aktif" harus ya/tidak (true/false).');
            }
        }

        $obrolan = null;
        if ($request->has('obrolan_santai')) {
            $obrolan = $this->toBool($request->input('obrolan_santai'));
            if ($obrolan === null) {
                return $this->galat('Nilai "obrolan_santai" harus ya/tidak (true/false).');
            }
        }

        if ($aktif !== null) {
            $this->integrasi->set(
                IntegrationConfigService::KEY_WA_AKTIF,
                $aktif,
                false,
                'Master switch layanan WhatsApp'
            );
        }

        if ($obrolan !== null) {
            $this->integrasi->set(
                IntegrationConfigService::KEY_WA_OBROLAN_SANTAI,
                $obrolan,
                false,
                'FR-WA-06: balas pesan di luar topik dengan obrolan santai'
            );
        }

        if ($request->filled('blokir_untuk')) {
            $this->integrasi->set(
                IntegrationConfigService::KEY_WA_BLOKIR_UNTUK,
                (string) $request->input('blokir_untuk'),
                false,
                'FR-ADM-02: siapa yang diblokir saat layanan WhatsApp nonaktif'
            );
        }

        if ($request->filled('nomor_terhubung')) {
            $this->integrasi->set(
                IntegrationConfigService::KEY_WA_NOMOR,
                (string) $request->input('nomor_terhubung'),
                false,
                'Nomor gateway WhatsApp'
            );
        }

        // Kredensial: kunci WAJIB berawalan `secret.` supaya otomatis terenkripsi.
        $kredensial = $request->input('kredensial');
        $kredensialDisimpan = [];

        if (is_array($kredensial)) {
            $tidakRahasia = [];

            foreach ($kredensial as $kunci => $nilai) {
                if (! is_string($kunci) || ! str_starts_with($kunci, 'secret.')) {
                    $tidakRahasia[] = (string) $kunci;
                    continue;
                }

                $this->integrasi->set((string) $kunci, (string) $nilai, true, 'Kredensial integrasi (terenkripsi)');
                $kredensialDisimpan[] = ['kunci' => (string) $kunci, 'masking' => $this->integrasi->mask((string) $nilai)];
            }

            if ($tidakRahasia !== []) {
                return $this->galat(
                    'Kunci kredensial harus berawalan "secret." — ditolak: ' . implode(', ', $tidakRahasia) . '.',
                    ['kredensial_tersimpan' => $kredensialDisimpan]
                );
            }
        }

        $aktifSekarang = (bool) $this->integrasi->get(IntegrationConfigService::KEY_WA_AKTIF, true);
        $obrolanSekarang = (bool) $this->integrasi->get(IntegrationConfigService::KEY_WA_OBROLAN_SANTAI, true);
        $blokirSekarang = (string) $this->integrasi->get(IntegrationConfigService::KEY_WA_BLOKIR_UNTUK, 'jemaah_saja');

        $baris = [];
        if ($aktif !== null) {
            $baris[] = 'Layanan bot: *' . ($aktifSekarang ? 'AKTIF' : 'NONAKTIF') . '*';
        }
        if ($obrolan !== null) {
            $baris[] = 'Obrolan santai: *' . ($obrolanSekarang ? 'aktif' : 'nonaktif') . '*';
        }
        if ($request->filled('blokir_untuk')) {
            $baris[] = 'Target blokir saat nonaktif: *' . $blokirSekarang . '*';
        }
        if ($request->filled('nomor_terhubung')) {
            $baris[] = 'Nomor bot: ' . $request->input('nomor_terhubung');
        }
        if ($kredensialDisimpan !== []) {
            $baris[] = 'Kredensial diperbarui: ' . count($kredensialDisimpan) . ' kunci (disimpan terenkripsi)';
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Pengaturan integrasi WhatsApp berhasil diperbarui.',
            'data'    => [
                'aktif'              => $aktifSekarang,
                'obrolan_santai'     => $obrolanSekarang,
                'blokir_untuk'       => $blokirSekarang,
                'nomor_terhubung'    => (string) $this->integrasi->get(IntegrationConfigService::KEY_WA_NOMOR, ''),
                // Masking saja — plaintext tidak pernah dikembalikan.
                'kredensial'         => $kredensialDisimpan,
            ],
            'wa_reply' => "*Pengaturan WhatsApp diperbarui*\n\n" . implode("\n", $baris)
                . "\n\n" . ($aktifSekarang
                    ? 'Bot siap melayani pertanyaan jemaah.'
                    : 'Layanan bot nonaktif — jemaah akan diberi tahu bahwa layanan sedang dimatikan sementara.'),
        ]);
    }

    // ==================================================================
    // HELPER
    // ==================================================================

    /**
     * Validasi manual yang SELALU menjawab JSON 422 (klien bot tidak selalu
     * mengirim Accept: application/json, sehingga redirect 302 dihindari).
     * Mengembalikan null bila valid.
     */
    protected function validasi(\Illuminate\Validation\Validator $validator): ?JsonResponse
    {
        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => (string) $validator->errors()->first(),
                'errors'  => $validator->errors()->toArray(),
            ], 422);
        }

        return null;
    }

    /** Jawaban galat ramah yang seragam. */
    protected function galat(string $pesan, ?array $data = null, int $kode = 422): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => $pesan,
            'data'    => $data,
        ], $kode);
    }

    /** Simpan satu setelan + segarkan cache kunci itu. */
    protected function simpanSetelan(string $kunci, mixed $nilai, string $kategori, ?int $userId): void
    {
        $this->settings->set($kunci, $nilai, $kategori, $userId);
        Cache::forget("setting_{$kunci}");
    }

    /** Tulis/hapus peta penyesuaian tanggal hari besar Islam. */
    protected function simpanOverridesHariBesar(array $overrides, ?int $userId): void
    {
        if ($overrides === []) {
            Setting::where('key', 'hari_besar.overrides')->delete();
            Cache::forget('setting_hari_besar.overrides');

            return;
        }

        $this->settings->set(
            'hari_besar.overrides',
            json_encode($overrides, JSON_UNESCAPED_SLASHES),
            'hari_besar',
            $userId
        );
        Cache::forget('setting_hari_besar.overrides');
    }

    /** Sinkronkan kolom `users.role` dengan peran Spatie (middleware `role:`). */
    protected function sinkronPeran(User $user, string $role): void
    {
        try {
            $peran = Role::findOrCreate($role, 'web');
            $user->syncRoles([$peran]);
        } catch (\Throwable $e) {
            // Peran belum dikenal tabel Spatie — kolom `users.role` tetap tersimpan.
        }
    }

    /** Aktivitas transaksi terbaru (kas + zakat), terbaru lebih dulu. */
    protected function aktivitasTerbaru(int $limit = 10): array
    {
        $kas = KasTransaksi::orderByDesc('tanggal')->orderByDesc('id')->limit($limit)->get()
            ->map(fn (KasTransaksi $t) => [
                'jenis'   => 'kas',
                'id'      => $t->id,
                'label'   => 'Kas ' . ucfirst((string) $t->tipe),
                'uraian'  => (string) $t->keterangan,
                'nominal' => (float) $t->nominal,
                'tanggal' => $this->tanggalIso($t->tanggal),
            ]);

        $zakat = Zakat::orderByDesc('tanggal')->orderByDesc('id')->limit($limit)->get()
            ->map(fn (Zakat $z) => [
                'jenis'   => 'zakat',
                'id'      => $z->id,
                'label'   => 'Zakat ' . ucfirst((string) $z->jenis),
                'uraian'  => (string) $z->nama_jiwa_keluarga,
                'nominal' => (float) $z->nominal,
                'tanggal' => $this->tanggalIso($z->tanggal),
            ]);

        return $kas->concat($zakat)
            ->sortByDesc(fn (array $baris) => ($baris['tanggal'] ?? '') . '-' . str_pad((string) $baris['id'], 8, '0', STR_PAD_LEFT))
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * Data grafik kas (mirror AdminDashboardController@getChartData).
     * Memakai whereMonth/whereYear/whereDate — portabel MySQL & SQLite.
     */
    protected function grafik(string $filter): array
    {
        $labels = [];
        $masuk = [];
        $keluar = [];

        if ($filter === 'harian') {
            for ($i = 6; $i >= 0; $i--) {
                $tanggal = Carbon::today()->subDays($i);
                $labels[] = $tanggal->translatedFormat('d M');
                $tanggalStr = $tanggal->toDateString();

                $masuk[] = (float) KasTransaksi::where('tipe', 'pemasukan')
                    ->whereDate('tanggal', $tanggalStr)->sum('nominal');
                $keluar[] = (float) KasTransaksi::where('tipe', 'pengeluaran')
                    ->whereDate('tanggal', $tanggalStr)->sum('nominal');
            }
        } elseif ($filter === 'mingguan') {
            for ($i = 3; $i >= 0; $i--) {
                $mulai = Carbon::today()->startOfWeek()->subWeeks($i);
                $selesai = $mulai->copy()->endOfWeek();
                $labels[] = 'Mg ' . (4 - $i);

                $masuk[] = (float) KasTransaksi::where('tipe', 'pemasukan')
                    ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])->sum('nominal');
                $keluar[] = (float) KasTransaksi::where('tipe', 'pengeluaran')
                    ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])->sum('nominal');
            }
        } else {
            for ($i = 5; $i >= 0; $i--) {
                $bulan = Carbon::now()->subMonths($i);
                $labels[] = $bulan->translatedFormat('M Y');

                $masuk[] = (float) KasTransaksi::where('tipe', 'pemasukan')
                    ->whereMonth('tanggal', $bulan->month)->whereYear('tanggal', $bulan->year)->sum('nominal');
                $keluar[] = (float) KasTransaksi::where('tipe', 'pengeluaran')
                    ->whereMonth('tanggal', $bulan->month)->whereYear('tanggal', $bulan->year)->sum('nominal');
            }
        }

        return ['filter' => $filter, 'labels' => $labels, 'masuk' => $masuk, 'keluar' => $keluar];
    }

    /** Ringkasan pengguna — kolom sensitif (password/api_key) tidak disertakan. */
    protected function penggunaRingkas(User $user): array
    {
        return [
            'id'         => $user->id,
            'nama'       => $user->nama,
            'kontak'     => $user->kontak,
            'role'       => $user->role,
            'peran'      => $this->labelPeran((string) $user->role),
            'status'     => $user->status,
            'aktif'      => $user->status === 'aktif',
            'dibuat'     => $this->tanggalIso($user->created_at),
        ];
    }

    protected function jemaahRingkas(Jemaah $jemaah): array
    {
        return [
            'id'             => $jemaah->id,
            'nama'           => $jemaah->nama,
            'status_mukim'   => $jemaah->status_mukim,
            'jenis_kelamin'  => $jemaah->jenis_kelamin,
            'tanggungan'     => $jemaah->tanggungan,
            'kontak'         => $jemaah->kontak,
            'alamat'         => $jemaah->alamat,
            'catatan'        => $jemaah->catatan,
            'sumber'         => $jemaah->sumber,
        ];
    }

    protected function labelPeran(string $role): string
    {
        return match ($role) {
            'super_admin' => 'Super Admin',
            'marbot'      => 'Marbot',
            'jemaah'      => 'Jemaah',
            default       => ucfirst($role),
        };
    }

    /** Normalisasi nomor: buang non-digit, awalan 0 → 62. */
    protected function normalkanKontak(string $kontak): string
    {
        $angka = preg_replace('/[^0-9]/', '', $kontak) ?? '';

        if ($angka !== '' && str_starts_with($angka, '0')) {
            $angka = '62' . substr($angka, 1);
        }

        return $angka;
    }

    /** Sama seperti normalkanKontak, tapi string kosong → null. */
    protected function normalkanKontakOrNull(mixed $kontak): ?string
    {
        $angka = $this->normalkanKontak((string) ($kontak ?? ''));

        return $angka === '' ? null : $angka;
    }

    /** Terima tanggal 'YYYY-MM-DD' atau 'DD/MM/YYYY' ('' → null). */
    protected function normalisasiTanggal(mixed $tanggal): ?string
    {
        $tanggal = trim((string) ($tanggal ?? ''));

        if ($tanggal === '') {
            return null;
        }

        foreach (['Y-m-d', 'd/m/Y', 'd/m/y'] as $format) {
            try {
                $parsed = Carbon::createFromFormat('!' . $format, $tanggal);
                if ($parsed && $parsed->format($format) === $tanggal) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        return null;
    }

    /**
     * Ubah input chat jadi boolean. Menerima true/false, 1/0, "ya/tidak",
     * "aktif/nonaktif". Mengembalikan null bila tidak dikenali.
     */
    protected function toBool(mixed $nilai): ?bool
    {
        if (is_bool($nilai)) {
            return $nilai;
        }

        if (is_int($nilai) || is_float($nilai)) {
            return (float) $nilai != 0.0;
        }

        if (is_string($nilai)) {
            $teks = strtolower(trim($nilai));

            if (in_array($teks, ['1', 'true', 'ya', 'aktif', 'on', 'hidup', 'yes', 'enable', 'enabled'], true)) {
                return true;
            }
            if (in_array($teks, ['0', 'false', 'tidak', 'nonaktif', 'off', 'mati', 'no', 'disable', 'disabled'], true)) {
                return false;
            }
        }

        return null;
    }

    /** Format rupiah tanpa "Rp" (untuk ditempel di wa_reply). */
    protected function rupiah(mixed $nilai): string
    {
        return number_format((float) $nilai, 0, ',', '.');
    }

    /** Angka ramah untuk wa_reply (rupiah untuk kunci uang, angka biasa untuk lainnya). */
    protected function angkaRamah(string $kunci, mixed $nilai): string
    {
        $kunciUang = [
            'kurban.estimasi.kambing_biasa', 'kurban.estimasi.kambing_premium',
            'kurban.estimasi.sapi_patungan', 'kurban.estimasi.sapi_perorangan',
            'harga_beras_per_kg', 'zakat_fitrah_per_jiwa', 'zakat_fidyah_per_hari',
            'zakat_maal_harga_emas_per_gram',
        ];

        if (in_array($kunci, $kunciUang, true)) {
            return 'Rp ' . $this->rupiah($nilai);
        }

        if ($kunci === 'zakat_maal_persentase' || $kunci === 'kurban.hak.sepertiga_persen') {
            return (string) $nilai . '%';
        }

        if ($kunci === 'zakat_fitrah_beras_kg' || $kunci === 'kurban.hak.paha_cap_kg') {
            return (string) $nilai . ' kg';
        }

        if ($kunci === 'zakat_maal_nisab_gram') {
            return (string) $nilai . ' gram';
        }

        return (string) $nilai;
    }

    /** Format tanggal Indonesia yang aman untuk Carbon maupun string. */
    protected function tanggalIndo(mixed $tanggal): string
    {
        $iso = $this->tanggalIso($tanggal);

        if (! $iso) {
            return '—';
        }

        try {
            return Carbon::parse($iso)->translatedFormat('d F Y');
        } catch (\Throwable $e) {
            return $iso;
        }
    }

    /** Ambil bagian tanggal (Y-m-d) dari Carbon maupun string apa pun. */
    protected function tanggalIso(mixed $tanggal): ?string
    {
        if ($tanggal instanceof \DateTimeInterface) {
            return $tanggal->format('Y-m-d');
        }

        if ($tanggal === null || $tanggal === '') {
            return null;
        }

        $teks = trim((string) $tanggal);

        return $teks === '' ? null : substr($teks, 0, 10);
    }

    /** Identitas pemanggil dari header chat (X-Caller-Kontak). */
    protected function callerId(Request $request): int
    {
        $kontak = $this->normalkanKontak((string) $request->header('X-Caller-Kontak', ''));

        if ($kontak === '') {
            return (int) (auth()->id() ?? 1);
        }

        return (int) (User::where('kontak', $kontak)->value('id') ?? 1);
    }
}
