<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class SettingsService
{
    public function get(string $key, mixed $default = null): mixed
    {
        try {
            if (! Schema::hasTable('settings')) {
                return $default;
            }
        } catch (\Throwable $e) {
            return $default;
        }

        $setting = Setting::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public function set(
        string $key,
        mixed $value,
        string $kategori = 'umum',
        ?int $userId = null
    ): Setting {
        // Kolom live = 'category' (bukan 'kategori') — lihat migration
        // 2026_09_02_000002_create_settings_table & model Setting.
        return Setting::updateOrCreate(
            ['key' => $key],
            [
                'value' => (string) $value,
                'category' => $kategori,
                'updated_by' => $userId,
            ]
        );
    }

    /**
     * Sinkronisasi tanggal pendaftaran Qurban ke Settings, Event (DB), dan Agenda Catalog.
     */
    public function syncQurbanDates(
        string $startDate,
        ?string $endDate = null,
        ?int $userId = null,
        bool $syncAgendaCatalog = true
    ): void {
        $this->set('kurban.periode_mulai', $startDate, 'kurban', $userId);

        if ($endDate) {
            $this->set('kurban.periode_selesai', $endDate, 'kurban', $userId);
        }

        // 1. Sync ke DB Events jika tabel events ada
        try {
            if (Schema::hasTable('events')) {
                $startCarbon = Carbon::parse($startDate)->startOfDay();
                $endCarbon = $endDate ? Carbon::parse($endDate)->endOfDay() : $startCarbon->copy()->addDays(7)->endOfDay();

                $event = Event::whereRaw('LOWER(jenis) = ?', ['kurban'])
                    ->orWhereRaw('LOWER(nama) LIKE ?', ['%kurban%'])
                    ->orWhereRaw('LOWER(nama) LIKE ?', ['%idul adha%'])
                    ->first();

                if ($event) {
                    $event->update([
                        'tanggal_mulai' => $startCarbon,
                        'tanggal_selesai' => $endCarbon,
                        'status' => 'aktif',
                    ]);
                } else {
                    Event::create([
                        'nama' => 'Idul Adha & Qurban',
                        'jenis' => 'Kurban',
                        'tanggal_mulai' => $startCarbon,
                        'tanggal_selesai' => $endCarbon,
                        'deskripsi' => 'Pelaksanaan ibadah kurban dan pembagian daging kurban.',
                        'status' => 'aktif',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Abaikan jika database/tabel belum dimigrasi di environment tertentu
        }

        // 2. Sync ke Agenda Catalog
        if ($syncAgendaCatalog) {
            try {
                $agendaService = app(AgendaSettingsService::class);
                $catalog = $agendaService->rawCatalog();
                $changed = false;

                foreach ($catalog as $index => $item) {
                    $slug = $item['slug'] ?? '';
                    if (in_array($slug, ['idul-adha', 'kurban']) || str_contains(strtolower($slug), 'kurban') || str_contains(strtolower($slug), 'adha')) {
                        $catalog[$index]['date'] = $startDate;
                        $changed = true;
                    }
                }

                if ($changed) {
                    $agendaService->saveRaw($catalog);
                }
            } catch (\Throwable $e) {
                // Abaikan jika konfigurasi tidak dapat ditulis
            }
        }
    }
}