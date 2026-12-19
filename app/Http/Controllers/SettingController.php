<?php

namespace App\Http\Controllers;

use App\Models\KasDompet;
use App\Models\Setting;
use App\Services\SecurityTokenService;
use App\Services\SettingsService;
use App\Services\ZakatFitrahPeriodService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /**
     * Display Pengaturan Sistem with Zakat Fitrah, Profil Masjid, and Kurban Settings
     */
    public function profil()
    {
        $periodeMulai = Setting::get('zakat_fitrah_periode_mulai', '');
        $periodeSelesai = Setting::get('zakat_fitrah_periode_selesai', '');
        $hargaBeras = Setting::get('harga_beras_per_kg', config('masjid.zakat.harga_beras_per_kg_default'));

        $periodService = app(ZakatFitrahPeriodService::class);
        $periodInfo = $periodService->getPeriodInfo();

        // Hari besar Islam (revisi 2026-09-17): data bawaan dari config/hari_besar.php
        // + tanggal editan pemilik (Setting `hari_besar.overrides`).
        $calendarService = app(\App\Services\IslamicCalendarService::class);
        $hariBesarItems = $calendarService->getIslamicHolidays();
        $hariBesarOverrides = $calendarService->dateOverrides();

        $dompets = KasDompet::orderBy('id')->get();

        $tokenSvc = app(SecurityTokenService::class);
        $tokenStatus = [
            'kas_admin_key' => $tokenSvc->status(SecurityTokenService::KAS_ADMIN_KEY),
            'wa_bridge_secret' => $tokenSvc->status(SecurityTokenService::WA_BRIDGE_SECRET),
        ];

        return view('admin.pengaturan.sistem', compact(
            'periodeMulai',
            'periodeSelesai',
            'periodInfo',
            'hargaBeras',
            'hariBesarItems',
            'hariBesarOverrides',
            'dompets',
            'tokenStatus'
        ));
    }

    /**
     * Generate ulang token keamanan (KAS_ADMIN_KEY / WA_BRIDGE_SECRET) dari
     * halaman admin. Nilai plaintext HANYA dikembalikan sekali lewat flash
     * session (`token_baru`) untuk ditampilkan di modal lalu dibuang — tidak
     * pernah disimpan ulang di mana pun setelah respons ini.
     */
    public function keamananTokenGenerate(Request $request, string $nama)
    {
        $diizinkan = [SecurityTokenService::KAS_ADMIN_KEY, SecurityTokenService::WA_BRIDGE_SECRET];

        if (! in_array($nama, $diizinkan, true)) {
            abort(404);
        }

        $plaintext = app(SecurityTokenService::class)->generate($nama, auth()->id());

        $label = $nama === SecurityTokenService::KAS_ADMIN_KEY ? 'Admin Key' : 'Bridge Secret';

        return redirect()->route('admin.pengaturan.sistem')
            ->with('token_baru_nama', $label)
            ->with('token_baru_nilai', $plaintext);
    }

    /**
     * Simpan tanggal Hari Besar Islam hasil edit pemilik (Pengaturan Sistem).
     * Hanya SELISIH terhadap data bawaan yang disimpan, supaya pembaruan data
     * bawaan (config/hari_besar.php) tidak tertimpa sia-sia.
     */
    public function updateHariBesar(Request $request)
    {
        $validated = $request->validate([
            'tanggal'   => 'required|array',
            'tanggal.*' => 'nullable|date_format:Y-m-d',
        ], [
            'tanggal.*.date_format' => 'Format tanggal harus YYYY-MM-DD.',
        ]);

        $bawaan = collect(config('hari_besar.items', []))->keyBy('key');
        $overrides = [];

        foreach ($validated['tanggal'] as $key => $tanggal) {
            if (empty($tanggal)) {
                continue;
            }

            $default = $bawaan[$key]['date'] ?? null;

            // Simpan hanya kalau benar-benar beda dari data bawaan
            if ($default !== $tanggal) {
                $overrides[$key] = $tanggal;
            }
        }

        $userId = auth()->id() ?? 1;

        if ($overrides === []) {
            Setting::where('key', 'hari_besar.overrides')->delete();
            \Illuminate\Support\Facades\Cache::forget('setting_hari_besar.overrides');

            return back()->with('success', 'Tanggal Hari Besar Islam dikembalikan ke data bawaan (tidak ada perubahan).');
        }

        Setting::set('hari_besar.overrides', json_encode($overrides, JSON_UNESCAPED_SLASHES), 'hari_besar', $userId);

        return back()->with('success', 'Tanggal Hari Besar Islam disimpan (' . count($overrides) . ' tanggal disesuaikan).');
    }

    /**
     * Hapus semua penyesuaian tanggal → kembali ke data bawaan.
     */
    public function resetHariBesar()
    {
        Setting::where('key', 'hari_besar.overrides')->delete();
        \Illuminate\Support\Facades\Cache::forget('setting_hari_besar.overrides');

        return back()->with('success', 'Tanggal Hari Besar Islam dikembalikan ke data bawaan.');
    }

    /**
     * Update Unified System Settings (Periode Fitrah, Profil Masjid, & Kurban)
     */
    public function updateSistem(Request $request)
    {
        $validated = $request->validate([
            // Profil Masjid
            'nama_masjid' => 'nullable|string|max:255',
            'alamat_masjid' => 'nullable|string|max:500',
            'bank_masjid' => 'nullable|string|max:100',
            'no_rekening' => 'nullable|string|max:100',
            'nama_rekening' => 'nullable|string|max:255',
            'email_masjid' => 'nullable|email|max:255',
            'kontak_masjid' => 'nullable|string|max:100',
            'logo_masjid' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'hapus_logo'  => 'nullable|boolean',

            // Periode Zakat Fitrah & Harga Beras
            'periode_mulai' => 'nullable|string',
            'periode_selesai' => 'nullable|string',
            'harga_beras' => 'nullable|numeric|min:0',
            // Parameter zakat yang diseragamkan dengan data sumber (SAHABAT)
            'zakat_fitrah_per_jiwa' => 'nullable|numeric|min:0',
            'zakat_fitrah_beras_kg' => 'nullable|numeric|min:0.01|max:10',
            'zakat_fidyah_per_hari' => 'nullable|numeric|min:0',

            // Kurban & Alokasi
            'kurban_mulai' => 'nullable|date',
            'kurban_selesai' => 'nullable|date',
            'alokasi_sapi' => 'required|integer|min:1',
            'alokasi_kambing' => 'required|integer|min:1',
            'estimasi_kambing_biasa' => 'required|numeric|min:0.01',
            'estimasi_kambing_premium' => 'required|numeric|min:0.01',
            'estimasi_sapi_patungan' => 'required|numeric|min:0.01',
            'estimasi_sapi_perorangan' => 'required|numeric|min:0.01',
            'sepertiga_persen' => 'required|numeric|min:0|max:100',
            'paha_cap_kg' => 'required|numeric|min:0.01',
        ]);

        $userId = auth()->id() ?? 1;
        $settingsService = app(SettingsService::class);

        // 1. Simpan Profil Masjid (Dual-write & clear cache agar langsung sinkron ke halaman publik & marbot)
        if (isset($validated['nama_masjid'])) {
            Setting::set('masjid.nama', $validated['nama_masjid'], 'profil', $userId);
            Setting::set('nama_masjid', $validated['nama_masjid'], 'profil', $userId);
            \Illuminate\Support\Facades\Cache::forget('setting_masjid.nama');
            \Illuminate\Support\Facades\Cache::forget('setting_nama_masjid');
        }
        if ($request->boolean('hapus_logo')) {
            $logoLama = Setting::get('masjid.logo') ?? Setting::get('logo_masjid');
            if ($logoLama && Storage::disk('public')->exists($logoLama)) {
                Storage::disk('public')->delete($logoLama);
            }
            Setting::set('masjid.logo', null, 'profil', $userId);
            Setting::set('logo_masjid', null, 'profil', $userId);
            \Illuminate\Support\Facades\Cache::forget('setting_masjid.logo');
            \Illuminate\Support\Facades\Cache::forget('setting_logo_masjid');
        } elseif ($request->hasFile('logo_masjid')) {
            $logoLama = Setting::get('masjid.logo') ?? Setting::get('logo_masjid');
            if ($logoLama && Storage::disk('public')->exists($logoLama)) {
                Storage::disk('public')->delete($logoLama);
            }
            $logoPath = $request->file('logo_masjid')->store('masjid', 'public');
            Setting::set('masjid.logo', $logoPath, 'profil', $userId);
            Setting::set('logo_masjid', $logoPath, 'profil', $userId);
            \Illuminate\Support\Facades\Cache::forget('setting_masjid.logo');
            \Illuminate\Support\Facades\Cache::forget('setting_logo_masjid');
        }
        if (isset($validated['alamat_masjid'])) {
            Setting::set('masjid.alamat', $validated['alamat_masjid'], 'profil', $userId);
            Setting::set('alamat_masjid', $validated['alamat_masjid'], 'profil', $userId);
            \Illuminate\Support\Facades\Cache::forget('setting_masjid.alamat');
            \Illuminate\Support\Facades\Cache::forget('setting_alamat_masjid');
        }
        // Rekening resmi: tulis DUA key — `masjid.rekening_*` adalah key yang
        // DIBACA halaman jemaah (public/zakat/payment-instruction.blade.php),
        // key lama (`masjid.no_rekening`/`masjid.nama_rekening`) tetap disimpan
        // supaya data/laporan lama tidak hilang.
        if (! empty($validated['bank_masjid'])) {
            // Dropdown bank kini mengirim KODE bank (mis. BSI). Nama resmi diambil dari
            // config/bank.php supaya ejaan seragam; tetap toleran bila nilainya masih
            // berupa nama bank (data lama seperti "SEABANK").
            $kodeBank = trim((string) $validated['bank_masjid']);
            $bank = config('bank.daftar.' . $kodeBank);

            // Yang disimpan sebagai `masjid.rekening_bank` = nama SINGKAT (mis. "SEABANK",
            // "BSI") karena dipakai di teks yang dibaca jemaah (halaman zakat, flyer, FAQ).
            Setting::set('masjid.rekening_bank', $bank['singkat'] ?? $kodeBank, 'profil', $userId);
            Setting::set('rekening_bank', $bank['singkat'] ?? $kodeBank, 'profil', $userId);
            \Illuminate\Support\Facades\Cache::forget('setting_masjid.rekening_bank');
            \Illuminate\Support\Facades\Cache::forget('setting_rekening_bank');

            if ($bank) {
                Setting::set('masjid.rekening_kode', $kodeBank, 'profil', $userId);
                \Illuminate\Support\Facades\Cache::forget('setting_masjid.rekening_kode');
            }
        }
        if (isset($validated['no_rekening'])) {
            Setting::set('masjid.no_rekening', $validated['no_rekening'], 'profil', $userId);
            Setting::set('masjid.rekening_no', $validated['no_rekening'], 'profil', $userId);
            Setting::set('rekening_no', $validated['no_rekening'], 'profil', $userId);
            \Illuminate\Support\Facades\Cache::forget('setting_masjid.rekening_no');
            \Illuminate\Support\Facades\Cache::forget('setting_masjid.no_rekening');
            \Illuminate\Support\Facades\Cache::forget('setting_rekening_no');
        }
        if (isset($validated['nama_rekening'])) {
            Setting::set('masjid.nama_rekening', $validated['nama_rekening'], 'profil', $userId);
            Setting::set('masjid.rekening_an', $validated['nama_rekening'], 'profil', $userId);
            Setting::set('rekening_an', $validated['nama_rekening'], 'profil', $userId);
            \Illuminate\Support\Facades\Cache::forget('setting_masjid.rekening_an');
            \Illuminate\Support\Facades\Cache::forget('setting_masjid.nama_rekening');
            \Illuminate\Support\Facades\Cache::forget('setting_rekening_an');
        }
        if (isset($validated['email_masjid'])) {
            Setting::set('masjid.email', $validated['email_masjid'], 'profil', $userId);
            Setting::set('email_masjid', $validated['email_masjid'], 'profil', $userId);
            \Illuminate\Support\Facades\Cache::forget('setting_masjid.email');
            \Illuminate\Support\Facades\Cache::forget('setting_email_masjid');
        }
        if (isset($validated['kontak_masjid'])) {
            Setting::set('masjid.kontak', $validated['kontak_masjid'], 'profil', $userId);
            Setting::set('kontak_masjid', $validated['kontak_masjid'], 'profil', $userId);
            \Illuminate\Support\Facades\Cache::forget('setting_masjid.kontak');
            \Illuminate\Support\Facades\Cache::forget('setting_kontak_masjid');
        }

        // 2. Simpan Periode Zakat Fitrah
        if (! empty($validated['periode_mulai']) && ! empty($validated['periode_selesai'])) {
            $pMulai = $this->normalizePeriodeDate($validated['periode_mulai']);
            $pSelesai = $this->normalizePeriodeDate($validated['periode_selesai']);

            if ($pMulai && $pSelesai) {
                Setting::set('zakat_fitrah_periode_mulai', $pMulai, 'zakat_fitrah', $userId);
                Setting::set('zakat_fitrah_periode_selesai', $pSelesai, 'zakat_fitrah', $userId);
            }
        }
        if (isset($validated['harga_beras'])) {
            Setting::set('harga_beras_per_kg', $validated['harga_beras'], 'zakat_fitrah', $userId);
        }

        // Parameter zakat (fitrah per jiwa, berat beras per jiwa, fidyah per hari):
        // nilainya diseragamkan dengan data sumber SAHABAT (fitrahRate 42.500,
        // fitrahRiceWeight 2,5 kg, fidyahRate 45.000) dan dipakai jawaban bot + form publik.
        if (isset($validated['zakat_fitrah_per_jiwa'])) {
            Setting::set('zakat_fitrah_per_jiwa', $validated['zakat_fitrah_per_jiwa'], 'zakat_fitrah', $userId);
        }
        if (isset($validated['zakat_fitrah_beras_kg'])) {
            Setting::set('zakat_fitrah_beras_kg', $validated['zakat_fitrah_beras_kg'], 'zakat_fitrah', $userId);
        }
        if (isset($validated['zakat_fidyah_per_hari'])) {
            Setting::set('zakat_fidyah_per_hari', $validated['zakat_fidyah_per_hari'], 'zakat_fitrah', $userId);
        }

        // 3. Simpan Kurban & Sync Tanggal
        if (! empty($validated['kurban_mulai'])) {
            $settingsService->syncQurbanDates(
                startDate: $validated['kurban_mulai'],
                endDate: $validated['kurban_selesai'] ?? null,
                userId: $userId
            );
        }

        $kurbanSettings = [
            'kurban.alokasi.sapi' => $validated['alokasi_sapi'],
            'kurban.alokasi.kambing' => $validated['alokasi_kambing'],
            'kurban.estimasi.kambing_biasa' => $validated['estimasi_kambing_biasa'],
            'kurban.estimasi.kambing_premium' => $validated['estimasi_kambing_premium'],
            'kurban.estimasi.sapi_patungan' => $validated['estimasi_sapi_patungan'],
            'kurban.estimasi.sapi_perorangan' => $validated['estimasi_sapi_perorangan'],
            // Dual-write: `kurban.hak.*` = key yang dibaca halaman ini & panel
            // kurban; `kurban.sepertiga_persen`/`kurban.paha_cap_kg` = key lama
            // yang dibaca KurbanService (dulu HANYA ditulis key .hak sehingga
            // nilainya tidak pernah terpakai — revisi 2026-09-17).
            'kurban.hak.sepertiga_persen' => $validated['sepertiga_persen'],
            'kurban.hak.paha_cap_kg' => $validated['paha_cap_kg'],
            'kurban.sepertiga_persen' => $validated['sepertiga_persen'],
            'kurban.paha_cap_kg' => $validated['paha_cap_kg'],
        ];

        foreach ($kurbanSettings as $key => $value) {
            Setting::set($key, $value, 'kurban', $userId);
        }

        return back()->with('success', 'Pengaturan Sistem berhasil diperbarui!');
    }

    /**
     * FR-ADM-02: reset queue worker (broadcast WA) dari panel Pengaturan.
     * Menjalankan `queue:restart` — worker lama berhenti setelah job selesai,
     * worker baru memakai kode terbaru.
     */
    public function resetQueue()
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('queue:restart');
            $keluaran = trim(\Illuminate\Support\Facades\Artisan::output());

            return back()->with('success', 'Queue worker direset. Worker baru akan mengambil alih proses berikutnya.'
                . ($keluaran !== '' ? ' (' . $keluaran . ')' : ''));
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mereset queue worker: ' . $e->getMessage());
        }
    }

    /**
     * Bersihkan cache `Setting::get` (cache 1 jam per kunci). Dipakai bila
     * admin mengubah nilai langsung di database / ingin memastikan halaman
     * lain membaca nilai terbaru tanpa menunggu kedaluwarsa cache.
     */
    public function bersihkanCache()
    {
        $keys = Setting::query()->pluck('key');

        foreach ($keys as $key) {
            \Illuminate\Support\Facades\Cache::forget("setting_{$key}");
        }

        return back()->with('success', 'Cache pengaturan dibersihkan (' . $keys->count() . ' kunci). Halaman lain akan membaca nilai terbaru.');
    }

    private function normalizePeriodeDate(string $date): ?string
    {
        foreach (['Y-m-d', 'd/m/y'] as $format) {
            try {
                $parsed = \Carbon\Carbon::createFromFormat('!' . $format, $date);
                if ($parsed->format($format) === $date) {
                    return $parsed->format('Y-m-d');
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        return null;
    }
    /**
    * Update Zakat Fitrah period dates.
    * Accepts both Y-m-d and d/m/y formats, normalizes to Y-m-d, validates, and stores.
    */
    public function updatePeriodeFitrah(Request $request)
    {
        $rawMulai = $request->input('periode_mulai');
        $rawSelesai = $request->input('periode_selesai');

        $normalize = function (string $date) {
            foreach (['Y-m-d', 'd/m/y'] as $format) {
                try {
                    $parsed = \Carbon\Carbon::createFromFormat('!' . $format, $date);
                    if ($parsed && $parsed->format($format) === $date) {
                        return $parsed->format('Y-m-d');
                    }
                } catch (\Exception $e) {
                    continue;
                }
            }
            return null;
        };

        $periodeMulai = $normalize($rawMulai);
        $periodeSelesai = $normalize($rawSelesai);

        $validator = \Validator::make([
            'periode_mulai' => $periodeMulai,
            'periode_selesai' => $periodeSelesai,
        ], [
            'periode_mulai' => ['required', 'date_format:Y-m-d'],
            'periode_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:periode_mulai'],
        ], [], [
            'periode_mulai' => 'periode mulai',
            'periode_selesai' => 'periode selesai',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator);
        }

        $userId = auth()->id() ?? 1;
        Setting::set('zakat_fitrah_periode_mulai', $periodeMulai, 'zakat_fitrah', $userId);
        Setting::set('zakat_fitrah_periode_selesai', $periodeSelesai, 'zakat_fitrah', $userId);

        return redirect()->back()->with('success', 'Periode Fitrah berhasil diperbarui!');
    }

}
