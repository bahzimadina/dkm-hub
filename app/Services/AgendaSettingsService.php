<?php

namespace App\Services;

class AgendaSettingsService
{
    protected string $configPath = 'agenda';

    /**
     * Mengambil item mentah dari konfigurasi tanpa mutasi dinamis.
     *
     * @return array<int, array<string, mixed>>
     */
    public function rawCatalog(): array
    {
        $items = config($this->configPath, []);

        if (! is_array($items)) {
            return [];
        }

        if (isset($items['items']) && is_array($items['items'])) {
            return $items['items'];
        }

        return array_values(array_filter($items, function ($item) {
            return is_array($item) && isset($item['slug']);
        }));
    }

    /**
     * Mengambil semua agenda dari katalog konfigurasi, tersinkronisasi dengan Settings.
     *
     * @return array<int, array<string, mixed>>
     */
    public function catalog(): array
    {
        $list = $this->rawCatalog();

        try {
            $settingsService = app(SettingsService::class);
            $qurbanMulai = $settingsService->get('kurban.periode_mulai');

            if ($qurbanMulai) {
                foreach ($list as &$item) {
                    $slug = $item['slug'] ?? '';
                    if (in_array($slug, ['idul-adha', 'kurban']) || str_contains(strtolower($slug), 'kurban') || str_contains(strtolower($slug), 'adha')) {
                        $item['date'] = $qurbanMulai;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika SettingsService belum siap
        }

        return $list;
    }

    /**
     * Mengambil agenda yang boleh ditampilkan di halaman publik.
     *
     * @return array<int, array<string, mixed>>
     */
    public function activeCatalog(): array
    {
        // Revisi 2026-09-17: agenda yang SUDAH LEWAT tidak lagi ditampilkan di
        // halaman publik (dulu item bawaan Juni/Agustus 2026 masih muncul).
        $hariIni = \Carbon\Carbon::today()->toDateString();

        return array_values(array_filter($this->catalog(), function ($item) use ($hariIni) {
            $statusTampil = isset($item['status']) && strtolower((string) $item['status']) === 'tampil';

            if (! $statusTampil) {
                return false;
            }

            $tanggal = $item['date'] ?? null;

            // Item tanpa tanggal tetap ditampilkan (mis. pengumuman umum)
            if (! $tanggal) {
                return true;
            }

            try {
                return \Carbon\Carbon::parse($tanggal)->toDateString() >= $hariIni;
            } catch (\Throwable $e) {
                return true;
            }
        }));
    }

    /**
     * Mengambil status visibilitas halaman publik untuk Kurban dan Zakat.
     *
     * @return array<string, bool>
     */
    public function pageVisibility(): array
    {
        $config = config($this->configPath, []);
        $rawVisibility = [];

        if (is_array($config) && isset($config['page_visibility']) && is_array($config['page_visibility'])) {
            $rawVisibility = $config['page_visibility'];
        } elseif (is_array($config) && isset($config['items']) && is_array($config['items'])) {
            $rawVisibility = $config['page_visibility'] ?? [];
        }

        $defaultVisibility = [
            'zakat' => true,
            'kurban' => true,
            'idul_fitri' => true,
            'ramadhan' => true,
        ];

        foreach ($defaultVisibility as $key => $value) {
            if (! array_key_exists($key, $rawVisibility)) {
                $rawVisibility[$key] = $value;
            }
        }

        return [
            'zakat' => filter_var($rawVisibility['zakat'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'kurban' => filter_var($rawVisibility['kurban'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'idul_fitri' => filter_var($rawVisibility['idul_fitri'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'ramadhan' => filter_var($rawVisibility['ramadhan'] ?? true, FILTER_VALIDATE_BOOLEAN),
        ];
    }

    /**
     * Simpan katalog agenda baru dan sinkronkan data tanggal Qurban ke Settings/Database.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, bool>  $pageVisibility
     * @return void
     */
    public function save(array $items, array $pageVisibility = []): void
    {
        // Deteksi pembaruan tanggal Qurban dan sinkronkan ke Settings & Event DB
        try {
            foreach ($items as $item) {
                $slug = $item['slug'] ?? '';
                if ((in_array($slug, ['idul-adha', 'kurban']) || str_contains(strtolower($slug), 'kurban') || str_contains(strtolower($slug), 'adha')) && ! empty($item['date'])) {
                    $settingsService = app(SettingsService::class);
                    $settingsService->syncQurbanDates(
                        startDate: (string) $item['date'],
                        endDate: null,
                        userId: auth()->id() ?? null,
                        syncAgendaCatalog: false
                    );
                }
            }
        } catch (\Throwable $e) {
            // Abaikan kegagalan sinkronisasi DB jika tidak tersedia
        }

        $this->saveRaw($items, $pageVisibility);
    }

    /**
     * Simpan langsung ke file konfigurasi tanpa recursive sync.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, bool>  $pageVisibility
     * @return void
     */
    public function saveRaw(array $items, array $pageVisibility = []): void
    {
        $normalizedVisibility = $pageVisibility ?: $this->pageVisibility();
        $payload = [
            'page_visibility' => [
                'zakat' => (bool) filter_var($normalizedVisibility['zakat'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'kurban' => (bool) filter_var($normalizedVisibility['kurban'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'idul_fitri' => (bool) filter_var($normalizedVisibility['idul_fitri'] ?? true, FILTER_VALIDATE_BOOLEAN),
                'ramadhan' => (bool) filter_var($normalizedVisibility['ramadhan'] ?? true, FILTER_VALIDATE_BOOLEAN),
            ],
            'items' => $items,
        ];

        // PENTING (perbaikan 2026-09-28): jangan pernah menulis ke
        // config/agenda.php saat MODE TES. Dulu satu tes (form admin agenda)
        // menulis ke berkas config ASLI sehingga visibilitas halaman publik di
        // server ikut berubah (Ramadhan & Idul Fitri jadi 404) tiap kali suite
        // dijalankan. Saat tes, tulis ke berkas sementara saja.
        $path = app()->runningUnitTests()
            ? storage_path('app/tests/agenda.php')
            : config_path('agenda.php');

        if (! is_dir(dirname($path))) {
            @mkdir(dirname($path), 0775, true);
        }

        $content = "<?php\n\nreturn " . var_export($payload, true) . ";\n";

        @file_put_contents($path, $content);
        config(['agenda' => $payload]);
    }

    /**
     * Toggle status publik satu agenda.
     *
     * @param  string  $slug
     * @return array<string, mixed>|null
     */
    public function toggle(string $slug): ?array
    {
        $catalog = $this->catalog();
        $found = null;

        foreach ($catalog as $index => $item) {
            if (($item['slug'] ?? null) === $slug) {
                $catalog[$index]['status'] = (($item['status'] ?? 'draft') === 'tampil') ? 'draft' : 'tampil';
                $found = $catalog[$index];
                break;
            }
        }

        if ($found === null) {
            return null;
        }

        $this->save($catalog);

        return $found;
    }
}
