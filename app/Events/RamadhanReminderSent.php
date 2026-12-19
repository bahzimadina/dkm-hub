<?php

namespace App\Events;

use Carbon\Carbon;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RamadhanReminderSent
{
    use Dispatchable, SerializesModels;

    /**
     * Jenis pengingat: 'ramadhan_awal' atau 'ramadhan_akhir'.
     */
    public string $jenis;

    /**
     * Judul pengingat.
     */
    public string $judul;

    /**
     * Isi pesan pengingat.
     */
    public string $pesan;

    /**
     * Tanggal evaluasi.
     */
    public Carbon $date;

    /**
     * Hari ke-N di bulan Ramadhan.
     */
    public int $hijriDay;

    /**
     * Tahun Hijriah.
     */
    public int $hijriYear;

    /**
     * Create a new event instance.
     */
    public function __construct(
        string $jenis,
        string $judul,
        string $pesan,
        Carbon $date,
        int $hijriDay,
        int $hijriYear
    ) {
        $this->jenis = $jenis;
        $this->judul = $judul;
        $this->pesan = $pesan;
        $this->date = $date;
        $this->hijriDay = $hijriDay;
        $this->hijriYear = $hijriYear;
    }
}
