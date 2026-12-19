<?php

namespace App\Http\Controllers;

use App\Services\PublicMasjidService;
use Illuminate\View\View;

/**
 * Frontend aplikasi jemaah DKM-HUB (web app / PWA) di route /app.
 *
 * Seluruh data keuangan, jadwal, dan kegiatan terikat dinamis langsung ke database.
 */
class PublicAppController extends Controller
{
    public function __construct(
        protected PublicMasjidService $masjid
    ) {}

    public function index(): View
    {
        return view('public.app', [
            'prayer' => $this->masjid->prayerSchedule(),
            'events' => $this->masjid->upcomingEvents(6),
            'masjidProfile' => $this->masjid->profile(),
            'finance' => $this->masjid->financeReport(),
        ]);
    }
}
