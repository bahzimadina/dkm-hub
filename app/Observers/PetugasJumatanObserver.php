<?php

namespace App\Observers;

use App\Models\PetugasJumatan;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class PetugasJumatanObserver
{
    /**
     * Handle the PetugasJumatan "saved" event (created or updated).
     */
    public function saved(PetugasJumatan $petugas): void
    {
        $this->clearCache($petugas);
    }

    /**
     * Handle the PetugasJumatan "deleted" event.
     */
    public function deleted(PetugasJumatan $petugas): void
    {
        $this->clearCache($petugas);
    }

    /**
     * Invalidate cache jadwal jumatan untuk minggu terkait.
     */
    public function clearCache(?PetugasJumatan $petugas = null): void
    {
        if ($petugas && $petugas->tanggal_jadwal) {
            $date = Carbon::parse($petugas->tanggal_jadwal);
            Cache::forget("jadwal-jumatan-{$date->year}-{$date->weekOfYear}");
        }

        // Jika tanggal jadwal diubah dari tanggal sebelumnya
        if ($petugas && $petugas->wasChanged('tanggal_jadwal') && $petugas->getOriginal('tanggal_jadwal')) {
            $oldDate = Carbon::parse($petugas->getOriginal('tanggal_jadwal'));
            Cache::forget("jadwal-jumatan-{$oldDate->year}-{$oldDate->weekOfYear}");
        }

        // Invalidate juga cache minggu berjalan saat ini
        $now = Carbon::now();
        Cache::forget("jadwal-jumatan-{$now->year}-{$now->weekOfYear}");
    }
}
