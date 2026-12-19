<?php

namespace App\Http\Controllers;

use App\Services\PublicMasjidService;
use Illuminate\View\View;

/**
 * Halaman Beranda (homepage) publik DKM-HUB.
 */
class PublicHomeController extends Controller
{
    public function __construct(
        protected PublicMasjidService $masjid
    ) {}

    public function index(): View
    {
        return view('public.home', [
            'events' => $this->masjid->upcomingEvents(50),
            'masjidProfile' => $this->masjid->profile(),
            'prayer' => $this->masjid->prayerSchedule(),
            'visiMisi' => $this->masjid->visiMisi(),
            'jamOperasional' => $this->masjid->jamOperasional(),
            'zakatInfo' => $this->masjid->zakatInfo(),
            'finance' => $this->masjid->financeReport(),
            'kurbanActive' => $this->masjid->isKurbanActive(),
        ]);
    }
}
