<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\AgendaSettingsService;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicEventController extends Controller
{
    public function __construct(
        protected AgendaSettingsService $agendaSettings
    ) {}

    /**
     * Ambil daftar event publik dari database.
     */
    protected function getDbEvents(): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('events')) {
            return [];
        }

        $dbEvents = Event::tampilPublik()
            ->orderBy('tanggal_mulai', 'asc')
            ->get();

        return $dbEvents->map(function (Event $event) {
            $date = $event->tanggal_mulai ?? $event->tanggal_selesai;

            return [
                'id' => $event->id,
                // Nama event hasil migrasi bisa tidak menghasilkan slug (mis. "-"),
                // sehingga `route('public.events.show', '')` melempar error 500.
                // Pakai slug cadangan yang stabil bila itu terjadi.
                'slug' => $event->slug ?? (Str::slug($event->nama ?? '') ?: ('event-' . $event->id)),
                'type' => 'event',
                'title' => $event->nama,
                'category' => $event->jenis,
                'label' => $event->jenis,
                'date' => $date?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'time' => $date?->format('H:i') . ' WIB' ?? '07:00 WIB',
                'lokasi' => 'Masjid Al-Hidayah',
                'status' => 'tampil',
                'highlight' => $event->jenis,
                'gambar' => $event->gambar_url,
                'galeri' => $event->galeri ?? [],
                'summary' => Str::limit(strip_tags((string) ($event->deskripsi ?? 'Kegiatan masjid yang akan datang.')), 160),
                'description' => $event->deskripsi ?? 'Tidak ada deskripsi untuk event ini.',
                'cta' => 'Ikuti Kegiatan',
                'raw' => $event,
            ];
        })->all();
    }

    /**
     * Ambil daftar reminder dari konfigurasi agenda.
     */
    protected function getReminders(): array
    {
        $reminders = $this->agendaSettings->activeCatalog();

        return array_map(function ($reminder) {
            return array_merge($reminder, ['type' => 'reminder']);
        }, $reminders);
    }

    /**
     * Ambil daftar event dan reminder publik.
     */
    protected function allItems(): array
    {
        $events = $this->getDbEvents();
        $reminders = $this->getReminders();
        $combined = array_merge($events, $reminders);

        // Sort by date
        usort($combined, function ($a, $b) {
            $dateA = strtotime($a['date'] ?? '2099-12-31');
            $dateB = strtotime($b['date'] ?? '2099-12-31');
            return $dateA <=> $dateB;
        });

        return $combined;
    }

    public function index(): View
    {
        $items = $this->allItems();
        $events = array_filter($items, fn($item) => $item['type'] === 'event');
        $reminders = array_filter($items, fn($item) => $item['type'] === 'reminder');

        return view('public.events.index', compact('items', 'events', 'reminders'));
    }

    public function show(string $slug): View
    {
        $event = collect($this->allItems())->firstWhere('slug', $slug);

        if (!$event && preg_match('/^(?:event|kegiatan)-(\d+)$/', $slug, $matches)) {
            $eventId = (int) $matches[1];
            $event = collect($this->allItems())->firstWhere('id', $eventId);
        }

        abort_unless($event, 404, 'Event tidak ditemukan atau belum ditampilkan.');

        return view('public.events.show', compact('event'));
    }
}
