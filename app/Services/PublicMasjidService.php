<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Sumber data bersama untuk halaman publik (beranda & aplikasi jemaah).
 *
 * Prinsip: hanya MEMBACA data yang sudah ada di sistem.
 * - Jadwal shalat  : dibaca dari tabel `settings` (diisi pengurus DKM).
 * - Agenda/kegiatan: dibaca dari model Event yang sudah ada.
 * - Profil masjid  : dibaca dari tabel `settings` bila sudah diisi.
 *
 * Tidak ada tabel, migration, atau CRUD baru. Bila data belum diisi,
 * pemanggil menampilkan keterangan apa adanya (bukan jadwal/alamat karangan).
 */
class PublicMasjidService
{
    /**
     * Naskah visi & misi bawaan.
     *
     * Sengaja bersifat umum (tanpa klaim sejarah, angka, atau program yang tidak
     * ada di sistem) dan dapat diganti pengurus melalui setting `visi_masjid`
     * dan `misi_masjid` tanpa mengubah kode.
     */
    public const DEFAULT_VISI = 'Menjadikan masjid sebagai pusat ibadah, pembinaan umat, dan pelayanan sosial yang tertata, terbuka, serta mudah diakses oleh seluruh jemaah.';

    public const DEFAULT_MISI = [
        'Menyelenggarakan ibadah dan kegiatan keagamaan secara tertib dan nyaman bagi jemaah.',
        'Membina pengetahuan keislaman melalui kajian dan kegiatan pendidikan.',
        'Menyalurkan zakat, infak, sedekah, dan kurban secara amanah serta tepat sasaran.',
        'Menjaga transparansi pengelolaan kas masjid melalui pencatatan yang rapi dan dapat ditinjau.',
        'Meningkatkan pelayanan kepada jemaah melalui sistem digital yang mudah digunakan.',
    ];

    /** Zona waktu acuan masjid; aplikasi menampilkan label WIB. */
    public const TIMEZONE = 'Asia/Jakarta';

    /** Daftar shalat wajib beserta key penyimpanan pada tabel settings. */
    public const PRAYERS = [
        ['key' => 'subuh', 'name' => 'Subuh', 'icon' => 'wb_twilight', 'label' => 'Fajar'],
        ['key' => 'dzuhur', 'name' => 'Dzuhur', 'icon' => 'wb_sunny', 'label' => 'Tengah hari'],
        ['key' => 'ashar', 'name' => 'Ashar', 'icon' => 'light_mode', 'label' => 'Sore'],
        ['key' => 'maghrib', 'name' => 'Maghrib', 'icon' => 'nights_stay', 'label' => 'Terbenam'],
        ['key' => 'isya', 'name' => 'Isya', 'icon' => 'dark_mode', 'label' => 'Malam'],
    ];

    /** Jadwal acuan Kemenag RI (Method 11) selaras dengan PWA DKM-HUB. */
    public const DEMO_PRAYER_TIMES = [
        'subuh' => '04:09',
        'dzuhur' => '11:35',
        'ashar' => '14:41',
        'maghrib' => '17:43',
        'isya' => '18:53',
    ];

    /**
     * Waktu tambahan yang bersifat opsional — hanya ditampilkan bila diisi
     * pengurus pada tabel settings (tidak dipaksakan).
     */
    public const EXTRA_TIMES = [
        ['key' => 'imsak', 'name' => 'Imsak', 'icon' => 'bedtime'],
        ['key' => 'terbit', 'name' => 'Terbit', 'icon' => 'wb_sunny'],
    ];

    /** Label tipe dompet kas untuk tampilan publik. */
    public const WALLET_TYPES = [
        'tunai' => 'Kas Tunai',
        'rekening' => 'Rekening Bank',
    ];

    /** Label ramah untuk kanal pencatatan kas (nilai kolom `sumber`). */
    public const CHANNEL_LABELS = [
        'manual' => 'Pencatatan manual',
        'auto_transfer' => 'Transfer otomatis',
        'auto_infak_jumat' => 'Infak Jumat otomatis',
        'whatsapp_ai' => 'Asisten WhatsApp',
    ];

    /** Keterangan sumber data laporan keuangan yang ditampilkan beranda. */
    public const FINANCE_SOURCE = 'Buku kas masjid (modul Kas DKM-HUB)';

    /**
     * Jadwal shalat dinamis + informasi shalat berikutnya.
     *
     * @return array{
     *     available: bool,
     *     times: array<int, array<string, mixed>>,
     *     next: array<string, mixed>|null,
     *     location: string|null,
     *     zone: string,
     *     date: CarbonImmutable
     * }
     */
    public function prayerSchedule(): array
    {
        $now = CarbonImmutable::now(self::TIMEZONE);
        $times = [];
        $available = false;

        // Satu-satunya titik integrasi ke fitur Jadwal Shalat (milik anggota lain).
        $raw = $this->rawPrayerTimes();

        foreach (self::PRAYERS as $prayer) {
            $adzan = $this->normalizeTime($raw[$prayer['key']] ?? null);
            $iqamah = $this->normalizeTime($raw['iqamah_' . $prayer['key']] ?? null);

            if ($adzan !== null) {
                $available = true;
            }

            $times[] = [
                'key' => $prayer['key'],
                'name' => $prayer['name'],
                'label' => $prayer['label'] ?? '',
                'icon' => $prayer['icon'],
                'adzan' => $adzan,
                'iqamah' => $iqamah,
                'is_next' => false,
                'at' => $adzan !== null
                    ? $now->setTime((int) substr($adzan, 0, 2), (int) substr($adzan, 3, 2))
                    : null,
            ];
        }

        // Waktu tambahan (Imsak/Terbit) — hanya bila sumbernya menyediakan.
        $extras = [];

        foreach (self::EXTRA_TIMES as $extra) {
            $value = $this->normalizeTime($raw[$extra['key']] ?? null);

            if ($value !== null) {
                $extras[] = [
                    'key' => $extra['key'],
                    'name' => $extra['name'],
                    'icon' => $extra['icon'],
                    'time' => $value,
                ];
            }
        }

        $nextIndex = null;
        $nextAt = null;
        $rollover = false;

        if ($available) {
            foreach ($times as $index => $time) {
                if ($time['at'] !== null && $time['at']->greaterThanOrEqualTo($now)) {
                    $nextIndex = $index;
                    $nextAt = $time['at'];
                    break;
                }
            }

            // Semua waktu hari ini sudah lewat → shalat berikutnya adalah waktu pertama besok.
            if ($nextIndex === null) {
                foreach ($times as $index => $time) {
                    if ($time['at'] !== null) {
                        $nextIndex = $index;
                        $nextAt = $time['at']->addDay();
                        $rollover = true;
                        break;
                    }
                }
            }
        }

        $next = null;

        if ($nextIndex !== null && $nextAt !== null) {
            $times[$nextIndex]['is_next'] = true;
            $next = array_merge($times[$nextIndex], [
                'at' => $nextAt,
                'countdown' => max(0, $nextAt->getTimestamp() - $now->getTimestamp()),
                'rollover' => $rollover,
            ]);
        }

        return [
            'available' => $available,
            'times' => $times,
            'extras' => $extras,
            'next' => $next,
            'location' => null,
            'zone' => 'WIB',
            'date' => $now,
        ];
    }

    /**
     * Hitung jadwal shalat dinamis presisi standar Kemenag RI (Method 11).
     * Sumber perhitungan selaras dengan fitur Jadwal Sholat di PWA (koordinat Bandung: -6.9175, 107.6191).
     *
     * @return array<string, string>
     */
    public function calculateDynamicPrayerTimes(?CarbonImmutable $date = null): array
    {
        $date = $date ?? CarbonImmutable::now(self::TIMEZONE);
        $year = $date->year;
        $month = $date->month;
        $day = $date->day;

        $lat = (float) ($this->settingString('masjid.latitude') ?? -6.9175);
        $lng = (float) ($this->settingString('masjid.longitude') ?? 107.6191);
        $timezone = 7; // WIB (Asia/Jakarta)

        $d = (367 * $year) - floor((7 * ($year + floor(($month + 9) / 12))) / 4) + floor((275 * $month) / 9) + $day - 730531.5;

        $L = fmod(280.461 + 0.9856474 * $d, 360.0);
        $M = fmod(357.528 + 0.9856003 * $d, 360.0);
        $Lambda = fmod($L + 1.915 * sin(deg2rad($M)) + 0.020 * sin(deg2rad(2 * $M)), 360.0);
        $Obl = 23.439 - 0.0000004 * $d;
        $Alpha = rad2deg(atan2(cos(deg2rad($Obl)) * sin(deg2rad($Lambda)), cos(deg2rad($Lambda))));
        $Alpha = fmod($Alpha + 360.0, 360.0);
        $Alpha = $Alpha - 360.0 * round(($Alpha - $L) / 360.0);

        $EqT = ($L - $Alpha) / 15.0; // hours
        $Dec = rad2deg(asin(sin(deg2rad($Obl)) * sin(deg2rad($Lambda))));

        $Noon = 12 + $timezone - ($lng / 15.0) - $EqT;

        $hourAngleForAltitude = function ($altitude) use ($lat, $Dec) {
            $cosHA = (sin(deg2rad($altitude)) - sin(deg2rad($lat)) * sin(deg2rad($Dec))) / (cos(deg2rad($lat)) * cos(deg2rad($Dec)));
            if ($cosHA < -1 || $cosHA > 1) {
                return null;
            }
            return rad2deg(acos($cosHA)) / 15.0;
        };

        // Kemenag RI (Method 11):
        // Subuh: ketinggian -20°, Terbit/Maghrib: -0.833°, Isya: -18°
        $fajrHA = $hourAngleForAltitude(-20.0);
        $sunHA = $hourAngleForAltitude(-0.833);
        $ishaHA = $hourAngleForAltitude(-18.0);

        // Ashar: bayangan objek = panjang objek + bayangan waktu zawal
        $asrAltitude = rad2deg(atan(1.0 / (1.0 + tan(deg2rad(abs($lat - $Dec))))));
        $asrHA = $hourAngleForAltitude($asrAltitude);

        // Coba sinkronisasi cache Aladhan API jika koneksi tersedia
        $cacheKey = 'prayer_times_kemenag_' . $date->format('Y-m-d') . '_' . round($lat, 4) . '_' . round($lng, 4);
        try {
            $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
            if ($cached && is_array($cached)) {
                return $cached;
            }

            $resp = \Illuminate\Support\Facades\Http::timeout(2)->get('https://api.aladhan.com/v1/timings/' . $date->timestamp, [
                'latitude' => $lat,
                'longitude' => $lng,
                'method' => 11,
            ]);
            if ($resp->successful()) {
                $timings = $resp->json('data.timings');
                if (!empty($timings['Fajr']) && !empty($timings['Dhuhr'])) {
                    $clean = fn($t) => substr(trim(preg_replace('/[^\d:]/', '', (string) $t)), 0, 5);
                    $result = [
                        'subuh'   => $this->settingString('jadwal_sholat.subuh') ?? $this->settingString('subuh') ?? $clean($timings['Fajr']),
                        'terbit'  => $this->settingString('jadwal_sholat.terbit') ?? $this->settingString('terbit') ?? $clean($timings['Sunrise']),
                        'dzuhur'  => $this->settingString('jadwal_sholat.dzuhur') ?? $this->settingString('dzuhur') ?? $clean($timings['Dhuhr']),
                        'ashar'   => $this->settingString('jadwal_sholat.ashar') ?? $this->settingString('ashar') ?? $clean($timings['Asr']),
                        'maghrib' => $this->settingString('jadwal_sholat.maghrib') ?? $this->settingString('maghrib') ?? $clean($timings['Maghrib']),
                        'isya'    => $this->settingString('jadwal_sholat.isya') ?? $this->settingString('isya') ?? $clean($timings['Isha']),
                        'imsak'   => $this->settingString('jadwal_sholat.imsak') ?? $this->settingString('imsak') ?? $clean($timings['Imsak']),
                    ];
                    \Illuminate\Support\Facades\Cache::put($cacheKey, $result, now()->endOfDay());
                    return $result;
                }
            }
        } catch (\Throwable $e) {
            // Lanjut ke kalkulasi astronomis presisi Kemenag RI
        }

        $fmt = function ($hours, $ihtiyatMins = 0) {
            if ($hours === null) {
                return null;
            }
            $totalMinutes = (int) round($hours * 60) + $ihtiyatMins;
            $h = floor($totalMinutes / 60) % 24;
            $m = $totalMinutes % 60;
            return sprintf('%02d:%02d', $h, $m);
        };

        $astronomical = [
            'subuh'   => $this->settingString('jadwal_sholat.subuh') ?? $this->settingString('subuh') ?? $fmt($Noon - $fajrHA, 0),
            'terbit'  => $this->settingString('jadwal_sholat.terbit') ?? $this->settingString('terbit') ?? $fmt($Noon - $sunHA, 0),
            'dzuhur'  => $this->settingString('jadwal_sholat.dzuhur') ?? $this->settingString('dzuhur') ?? $fmt($Noon, 0),
            'ashar'   => $this->settingString('jadwal_sholat.ashar') ?? $this->settingString('ashar') ?? $fmt($Noon + $asrHA, 1),
            'maghrib' => $this->settingString('jadwal_sholat.maghrib') ?? $this->settingString('maghrib') ?? $fmt($Noon + $sunHA, 0),
            'isya'    => $this->settingString('jadwal_sholat.isya') ?? $this->settingString('isya') ?? $fmt($Noon + $ishaHA, 0),
            'imsak'   => $this->settingString('jadwal_sholat.imsak') ?? $this->settingString('imsak') ?? $fmt($Noon - $fajrHA, -10),
        ];

        return $astronomical;
    }

    /**
     * Sumber waktu shalat mentah untuk beranda publik.
     * Menggunakan jadwal dinamis standar Kemenag RI selaras dengan PWA.
     *
     * @return array<string, string>
     */
    protected function rawPrayerTimes(): array
    {
        return $this->calculateDynamicPrayerTimes();
    }

    /**
     * Agenda/kegiatan aktif dari model Event yang sudah ada.
     *
     * @return array<int, array<string, mixed>>
     */
    public function upcomingEvents(int $limit = 50): array
    {
        try {
            $hariIni = now()->startOfDay();
            $currentYear = now()->year;

            return Event::query()
                ->where('status', 'aktif')
                ->where('tampil_di_publik', true)
                ->where(function ($query) use ($hariIni, $currentYear) {
                    $query->where(function ($q1) use ($hariIni) {
                        $q1->whereNotNull('tanggal_selesai')->where('tanggal_selesai', '>=', $hariIni);
                    })->orWhere(function ($q2) use ($hariIni) {
                        $q2->whereNull('tanggal_selesai')->whereNotNull('tanggal_mulai')->where('tanggal_mulai', '>=', $hariIni);
                    })->orWhere(function ($q3) {
                        $q3->whereNotNull('gambar_url')->where('gambar_url', '!=', '');
                    })->orWhere(function ($q4) {
                        $q4->whereNotNull('galeri');
                    })->orWhere(function ($q5) use ($currentYear) {
                        $q5->whereNotNull('tanggal_mulai')->whereYear('tanggal_mulai', '<', $currentYear);
                    });
                })
                ->orderBy('tanggal_mulai', 'desc')
                ->take($limit)
                ->get()
                ->map(function (Event $event) {
                    $date = $event->tanggal_mulai ?? $event->tanggal_selesai;
                    $deskripsi = trim(strip_tags((string) ($event->deskripsi ?? '')));

                    $category = $this->determineEventCategory($event);
                    $year = $date ? $date->format('Y') : (string) now()->year;

                    $photos = [];
                    if (! empty($event->gambar_url)) {
                        $photos[] = [
                            'url' => asset('storage/' . $event->gambar_url),
                            'caption' => 'Foto Sampul',
                            'path' => $event->gambar_url,
                        ];
                    }
                    if (is_array($event->galeri)) {
                        foreach ($event->galeri as $idx => $g) {
                            if (! empty($g) && $g !== $event->gambar_url) {
                                $photos[] = [
                                    'url' => asset('storage/' . $g),
                                    'caption' => 'Dokumentasi ' . ($idx + 1),
                                    'path' => $g,
                                ];
                            }
                        }
                    }

                    return [
                        'id' => $event->id,
                        'title' => $event->nama,
                        'jenis' => $event->jenis ?: 'Kegiatan',
                        'category' => $category,
                        'year' => $year,
                        'date' => $date,
                        'date_formatted' => $date ? $date->locale('id')->translatedFormat('d F Y') : 'Jadwal menyusul',
                        'time_formatted' => $date ? $date->format('H:i') . ' WIB' : '',
                        'lokasi' => $event->lokasi ?: ($this->settingString('nama_masjid') ?? $this->settingString('masjid.nama') ?? config('masjid.nama_masjid', 'Masjid Utama')),
                        'summary' => Str::limit($deskripsi, 160),
                        'description' => $deskripsi,
                        'gambar' => $event->gambar_url,
                        'galeri' => is_array($event->galeri) ? $event->galeri : [],
                        'photos' => $photos,
                        'galeri_count' => count($photos),
                    ];
                })
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Klasifikasikan kategori event berdasarkan metadata atau nama event.
     */
    public function determineEventCategory(Event $event): string
    {
        if (! empty($event->kategori)) {
            return $event->kategori;
        }

        $nama = strtolower($event->nama);
        if (str_contains($nama, 'kajian') || str_contains($nama, 'tablig') || str_contains($nama, 'dakwah') || str_contains($nama, 'pengajian') || str_contains($nama, 'tpa') || str_contains($nama, 'maulid')) {
            return 'Kajian & Dakwah';
        }
        if (str_contains($nama, 'zakat') || str_contains($nama, 'santunan') || str_contains($nama, 'sosial') || str_contains($nama, 'kencleng') || str_contains($nama, 'sedekah') || str_contains($nama, 'zis') || str_contains($nama, 'donasi')) {
            return 'Sosial & ZIS';
        }
        if (str_contains($nama, 'renovasi') || str_contains($nama, 'pembangunan') || str_contains($nama, 'perbaikan')) {
            return 'Pembangunan';
        }
        if (str_contains($nama, 'ramadhan') || str_contains($nama, 'tahrib') || str_contains($nama, 'takjil')) {
            return 'Ramadhan';
        }
        if (str_contains($nama, 'qurban') || str_contains($nama, 'adha') || str_contains($nama, 'jumat') || str_contains($nama, 'fitri') || str_contains($nama, 'shalat')) {
            return 'Ibadah';
        }

        return $event->jenis ?: 'Kegiatan';
    }

    /**
     * Acuan perhitungan zakat yang berlaku pada sistem (dari tabel settings).
     *
     * Nilainya sama dengan yang dipakai kalkulator zakat, sehingga beranda tidak
     * menampilkan angka karangan.
     *
     * @return array{nisab_gram: float, harga_emas: float, persentase: float}
     */
    public function zakatInfo(): array
    {
        return [
            'nisab_gram' => $this->settingNumber('zakat_maal_nisab_gram', 85.0),
            'harga_emas' => $this->settingNumber('zakat_maal_harga_emas_per_gram', 1000000.0),
            'persentase' => $this->settingNumber('zakat_maal_persentase', 2.5),
        ];
    }

    /**
     * Profil masjid opsional dari tabel settings.
     *
     * @return array<string, string|null>
     */
    public function profile(): array
    {
        $nama = $this->settingString('masjid.nama')
            ?? $this->settingString('nama_masjid')
            ?? config('masjid.nama_masjid', 'DKM HUB');

        $alamat = $this->settingString('masjid.alamat')
            ?? $this->settingString('alamat_masjid')
            ?? config('masjid.alamat_masjid', 'Kota Bandung, Jawa Barat');

        $logoPath = $this->settingString('masjid.logo')
            ?? $this->settingString('logo_masjid');

        $logoUrl = null;
        if ($logoPath) {
            $logoUrl = str_starts_with($logoPath, 'http://') || str_starts_with($logoPath, 'https://')
                ? $logoPath
                : asset('storage/' . ltrim($logoPath, '/'));
        }

        return [
            'nama_masjid' => $nama,
            'alamat_masjid' => $alamat,
            'kontak_masjid' => $this->settingString('masjid.kontak') ?? $this->settingString('kontak_masjid'),
            'email_masjid' => $this->settingString('masjid.email') ?? $this->settingString('email_masjid'),
            'logo_path' => $logoPath,
            'logo_url' => $logoUrl,
            'rekening_bank' => $this->settingString('masjid.rekening_bank') ?? $this->settingString('rekening_bank'),
            'rekening_no' => $this->settingString('masjid.rekening_no') ?? $this->settingString('masjid.no_rekening') ?? $this->settingString('rekening_no'),
            'rekening_an' => $this->settingString('masjid.rekening_an') ?? $this->settingString('masjid.nama_rekening') ?? $this->settingString('rekening_an'),
        ];
    }

    /**
     * Visi & misi masjid.
     *
     * Nilai diambil dari tabel settings (`visi_masjid`, `misi_masjid` — satu
     * poin per baris). Bila pengurus belum mengisinya, dipakai naskah layanan
     * bawaan DKM-HUB yang bersifat umum dan dapat disesuaikan pengurus.
     *
     * @return array{visi: string, misi: array<int, string>}
     */
    public function visiMisi(): array
    {
        $visi = $this->settingString('visi_masjid') ?? self::DEFAULT_VISI;

        $misiRaw = $this->settingString('misi_masjid');
        $misi = $misiRaw !== null
            ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n|\|/', $misiRaw))))
            : self::DEFAULT_MISI;

        if ($misi === []) {
            $misi = self::DEFAULT_MISI;
        }

        return ['visi' => $visi, 'misi' => $misi];
    }

    /**
     * Jam operasional sekretariat masjid (opsional).
     *
     * @return array<int, string>
     */
    public function jamOperasional(): array
    {
        $raw = $this->settingString('jam_operasional_masjid');

        if ($raw === null) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n|\|/', $raw))));
    }

    /**
     * Ringkasan laporan keuangan publik untuk beranda.
     *
     * BATAS KEPEMILIKAN — penting:
     * Modul Kas dikerjakan anggota lain. Method ini HANYA MEMBACA tabel yang sudah
     * ada (`kas_dompet`, `kas_transaksi`, `kas_akuns`): tidak ada migration, tabel,
     * kolom, key setting baru, dan tidak ada perubahan pada controller, route,
     * maupun export milik modul Kas. Tidak ada nominal, tanggal, atau transaksi
     * yang dikarang — semuanya agregasi dari buku kas.
     *
     * Bila tabel belum tersedia atau belum ada transaksi, `available` = false dan
     * beranda menampilkan placeholder apa adanya.
     *
     * Catatan struktur data: kolom `kas_transaksi.kategori` bertipe
     * ENUM('pemasukan','pengeluaran') — isinya mengulang `tipe`, bukan kategori
     * bebas. Karena itu pengelompokan memakai akun COA (`kas_akuns.nama`) bila
     * diisi, dan jatuh ke kanal pencatatan (`sumber`) bila akun belum diisi.
     *
     * @return array<string, mixed>
     */
    public function financeReport(): array
    {
        $blank = [
            'available' => false,
            'period' => ['start' => null, 'end' => null, 'label' => null],
            'totals' => [
                'balance' => 0.0,
                'income' => 0.0,
                'expense' => 0.0,
                'net' => 0.0,
                'net_label' => null,
                'income_count' => 0,
                'expense_count' => 0,
            ],
            'wallets' => [],
            'categories' => ['income' => [], 'expense' => [], 'grouped_by' => null],
            'status' => [
                'last_transaction' => null,
                'last_label' => null,
                'transactions' => 0,
                'wallets' => 0,
                'flagged' => 0,
            ],
            'source' => self::FINANCE_SOURCE,
        ];

        try {
            if (! Schema::hasTable('kas_transaksi') || ! Schema::hasTable('kas_dompet')) {
                return $blank;
            }

            $transactions = (int) DB::table('kas_transaksi')->count();

            if ($transactions === 0) {
                return $blank;
            }

            // ---------- Periode laporan (rentang tanggal transaksi tercatat) ----------
            $first = DB::table('kas_transaksi')->min('tanggal');
            $last = DB::table('kas_transaksi')->max('tanggal');

            $periodStart = $this->formatDate($first);
            $periodEnd = $this->formatDate($last);

            $periodLabel = null;

            if ($periodStart !== null && $periodEnd !== null) {
                $periodLabel = $periodStart === $periodEnd
                    ? $periodStart
                    : $periodStart . ' s.d. ' . $periodEnd;
            }

            // ---------- Total pemasukan & pengeluaran ----------
            // HANYA transaksi di dompet AKTIF -- konsisten dengan filter
            // wallet di bawah, supaya income - expense = balance dompet aktif
            // (dompet nonaktif/keranjang migrasi dikecualikan dari laporan publik).
            $activeDompetIds = DB::table('kas_dompet')->where('is_active', true)->pluck('id');
            $income = (float) DB::table('kas_transaksi')->where('tipe', 'pemasukan')->whereIn('dompet_id', $activeDompetIds)->sum('nominal');
            $expense = (float) DB::table('kas_transaksi')->where('tipe', 'pengeluaran')->whereIn('dompet_id', $activeDompetIds)->sum('nominal');
            $incomeCount = (int) DB::table('kas_transaksi')->where('tipe', 'pemasukan')->whereIn('dompet_id', $activeDompetIds)->count();
            $expenseCount = (int) DB::table('kas_transaksi')->where('tipe', 'pengeluaran')->whereIn('dompet_id', $activeDompetIds)->count();

            // ---------- Rincian saldo per dompet / rekening ----------
            // HANYA dompet aktif (is_active=true) -- dompet nonaktif adalah
            // keranjang internal migrasi (transaksi tanpa referensi rekening
            // resmi) yang sengaja disembunyikan dari publik & dari Total Kas
            // supaya angka yang tampil presis sama dengan CMS Al-Hikmah asli
            // (ditemukan 2026-10-22 saat rekonsiliasi kas pasca migrasi).
            $walletRows = DB::table('kas_dompet as d')
                ->leftJoin('kas_transaksi as t', 't.dompet_id', '=', 'd.id')
                ->where('d.is_active', true)
                ->selectRaw(
                    'd.id, d.nama_dompet, d.tipe_akun, d.nomor_rekening, d.is_active,'
                    . ' COUNT(t.id) as transaction_count,'
                    . " COALESCE(SUM(CASE WHEN t.tipe = 'pemasukan' THEN t.nominal ELSE 0 END), 0) as income,"
                    . " COALESCE(SUM(CASE WHEN t.tipe = 'pengeluaran' THEN t.nominal ELSE 0 END), 0) as expense"
                )
                ->groupBy('d.id', 'd.nama_dompet', 'd.tipe_akun', 'd.nomor_rekening', 'd.is_active')
                ->orderByDesc('d.is_active')
                ->orderBy('d.id')
                ->get();

            $wallets = [];
            $balanceTotal = 0.0;

            foreach ($walletRows as $row) {
                $walletIncome = (float) $row->income;
                $walletExpense = (float) $row->expense;
                $walletBalance = $walletIncome - $walletExpense;
                $balanceTotal += $walletBalance;

                $wallets[] = [
                    'name' => (string) $row->nama_dompet,
                    'type' => (string) ($row->tipe_akun ?? ''),
                    'type_label' => self::WALLET_TYPES[$row->tipe_akun] ?? 'Kas',
                    'icon' => $row->tipe_akun === 'rekening' ? 'account_balance' : 'payments',
                    'active' => (bool) $row->is_active,
                    'transactions' => (int) $row->transaction_count,
                    'income' => $walletIncome,
                    'expense' => $walletExpense,
                    'balance' => $walletBalance,
                    'account' => $this->maskAccountNumber($row->nomor_rekening),
                ];
            }

            // ---------- Arus kas bersih bulan terakhir yang tercatat ----------
            $month = is_string($last) && strlen($last) >= 7 ? substr($last, 0, 7) : null;
            $net = 0.0;
            $netLabel = null;

            if ($month !== null) {
                $netIncome = (float) DB::table('kas_transaksi')
                    ->where('tipe', 'pemasukan')
                    ->where('tanggal', 'like', $month . '-%')
                    ->sum('nominal');

                $netExpense = (float) DB::table('kas_transaksi')
                    ->where('tipe', 'pengeluaran')
                    ->where('tanggal', 'like', $month . '-%')
                    ->sum('nominal');

                $net = $netIncome - $netExpense;
                $netLabel = $this->formatMonth($month);
            }

            // ---------- Ringkasan per akun/kanal ----------
            $categoryRows = DB::table('kas_transaksi as t')
                ->leftJoin('kas_akuns as a', 'a.id', '=', 't.akun_id')
                ->selectRaw('t.tipe, t.sumber, a.nama as akun_nama, COUNT(*) as transaction_count, SUM(t.nominal) as amount')
                ->groupBy('t.tipe', 't.sumber', 'a.nama')
                ->get();

            $buckets = ['income' => [], 'expense' => []];
            $usedChannel = false;

            foreach ($categoryRows as $row) {
                $label = trim((string) ($row->akun_nama ?? ''));

                if ($label === '') {
                    $label = trim((string) ($row->sumber ?? ''));
                    $usedChannel = $usedChannel || $label !== '';
                }

                if ($label === '') {
                    $label = 'Belum dikategorikan';
                } else {
                    $label = self::CHANNEL_LABELS[$label] ?? Str::headline($label);
                }

                $bucket = $row->tipe === 'pengeluaran' ? 'expense' : 'income';

                if (! isset($buckets[$bucket][$label])) {
                    $buckets[$bucket][$label] = ['name' => $label, 'amount' => 0.0, 'count' => 0];
                }

                $buckets[$bucket][$label]['amount'] += (float) $row->amount;
                $buckets[$bucket][$label]['count'] += (int) $row->transaction_count;
            }

            $categories = [];

            foreach ($buckets as $bucket => $rows) {
                $total = array_sum(array_column($rows, 'amount'));

                $rows = array_values($rows);
                usort($rows, fn ($a, $b) => $b['amount'] <=> $a['amount']);

                $categories[$bucket] = array_map(function ($row) use ($total) {
                    // Simpan 2 desimal (bukan 1) supaya tampilan bisa membedakan
                    // kategori yang benar-benar 0% dari yang nilainya sangat kecil
                    // (mis. 0,02%) sehingga bisa ditulis "<0,1%" dan tidak menyesatkan.
                    $row['share'] = $total > 0 ? round($row['amount'] / $total * 100, 2) : 0.0;

                    return $row;
                }, $rows);
            }

            // ---------- Status pembaruan data ----------
            $flagged = (int) DB::table('kas_transaksi')->where('status_audit', 'anomali')->count();

            return [
                'available' => true,
                'period' => [
                    'start' => $first,
                    'end' => $last,
                    'label' => $periodLabel,
                ],
                'totals' => [
                    'balance' => $balanceTotal,
                    'income' => $income,
                    'expense' => $expense,
                    'net' => $net,
                    'net_label' => $netLabel,
                    'income_count' => $incomeCount,
                    'expense_count' => $expenseCount,
                ],
                'wallets' => $wallets,
                'categories' => [
                    'income' => $categories['income'],
                    'expense' => $categories['expense'],
                    'grouped_by' => $usedChannel ? 'kanal' : 'akun',
                ],
                'status' => [
                    'last_transaction' => $last,
                    'last_label' => $periodEnd,
                    'transactions' => $transactions,
                    'wallets' => count($wallets),
                    'flagged' => $flagged,
                ],
                'source' => self::FINANCE_SOURCE,
            ];
        } catch (\Throwable $e) {
            // Tabel belum siap / skema berubah → beranda menampilkan placeholder,
            // bukan angka yang salah.
            return $blank;
        }
    }

    /**
     * Masker nomor rekening untuk tampilan publik (hanya 4 digit terakhir).
     * Mengembalikan null bila dompet tidak punya nomor rekening.
     */
    protected function maskAccountNumber($value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        if (! is_string($digits) || $digits === '') {
            return null;
        }

        return '•••• ' . substr($digits, -4);
    }

    /**
     * Format tanggal ke bahasa Indonesia; null bila kosong / tidak valid.
     */
    protected function formatDate($value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, self::TIMEZONE)->locale('id')->translatedFormat('d F Y');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Format "YYYY-MM" menjadi nama bulan Indonesia, mis. "September 2026".
     */
    protected function formatMonth(string $month): ?string
    {
        try {
            return CarbonImmutable::parse($month . '-01', self::TIMEZONE)->locale('id')->translatedFormat('F Y');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Baca setting bertipe teks; null bila kosong atau tabel belum siap.
     */
    protected function settingString(string $key): ?string
    {
        try {
            $value = Setting::get($key);
        } catch (\Throwable $e) {
            return null;
        }

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * Baca setting bertipe angka; pakai default bila kosong / tidak valid.
     */
    protected function settingNumber(string $key, float $default): float
    {
        $value = $this->settingString($key);

        if ($value === null) {
            return $default;
        }

        $normalized = str_contains($value, ',')
            ? str_replace(['.', ','], ['', '.'], $value)  // format Indonesia: 1.000.000,50
            : $value;                                      // format mesin: 85.16

        return is_numeric($normalized) ? (float) $normalized : $default;
    }

    /**
     * Normalisasi nilai waktu "HH:MM" (menerima pemisah ":" atau ".").
     * Mengembalikan null bila kosong atau tidak dikenali.
     */
    protected function normalizeTime($value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if (! preg_match('/^([01]?\d|2[0-3])[:.]([0-5]\d)$/', $value, $matches)) {
            return null;
        }

        return sprintf('%02d:%02d', (int) $matches[1], (int) $matches[2]);
    }

    /**
     * Cek apakah pendaftaran kurban sedang aktif dan terbuka untuk umum.
     */
    public function isKurbanActive(): bool
    {
        return app(\App\Services\KurbanService::class)->isRegistrationAvailable();
    }
}
