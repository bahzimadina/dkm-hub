<?php

namespace App\Http\Controllers;

use App\Models\InfakJumat;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Kurban;
use App\Models\Mustahik;
use App\Models\Setting;
use App\Models\Zakat;
use App\Services\PublicMasjidService;
use Carbon\Carbon;

/**
 * GERBANG MARBOT / POSKO (D2 — keputusan owner, 2026-09-29).
 *
 * Marbot punya gerbang SENDIRI yang terpisah dari panel pengurus `/admin/*`:
 * halaman ini adalah pintu masuknya (5 tombol tugas utama). Seluruh halaman
 * kerja marbot berada di bawah `/posko/*`:
 *
 *   1. Catat infak Jumat   → /posko/jumatan (rekap) + /posko/petugas (jadwal)
 *   2. Setor zakat/beras   → /posko/zakat/tatap-muka
 *   3. Verifikasi kurban   → /posko/kurban/manajemen (tunai)
 *   4. Mustahik & kupon    → /posko/mustahik
 *   5. Kas tunai           → /posko/kas-tunai
 *   Tambahan: scanner penyerahan daging /posko/scanner, verifikasi transfer
 *   /posko/zakat/verifikasi, agenda /posko/agenda, slot sapi /posko/kurban/slot-sapi.
 *
 * Gerbang: `role:super_admin|marbot` (lihat routes/web.php). Alamat lama `/ui/*`
 * tetap hidup sebagai 301 supaya tautan/QR lama tidak mati.
 */
class PoskoController extends Controller
{
    public function index()
    {
        // Telemetri ringkasan posko marbot untuk kartu metrik operasional (Material Design 3)
        $ringkasan = [
            'saldo_tunai' => 0,
            'saldo_tunai_formatted' => 'Rp0',
            'infak_terakhir_nominal' => 0,
            'infak_terakhir_nominal_formatted' => 'Rp0',
            'infak_terakhir_tanggal' => null,
            'infak_terakhir_tanggal_formatted' => null,
            'zakat_count' => 0,
            'mustahik_count' => 0,
            'kurban_count' => 0,
            'jadwal_sholat_berikutnya' => null,
            'waktu_sekarang' => Carbon::now('Asia/Jakarta'),
        ];

        try {
            $dompetTunai = KasDompet::dompetTunai();
            $ringkasan['saldo_tunai'] = (float) ($dompetTunai?->saldo ?? 0);
            $ringkasan['saldo_tunai_formatted'] = 'Rp' . number_format($ringkasan['saldo_tunai'], 0, ',', '.');
        } catch (\Throwable $e) {}

        try {
            $infak = InfakJumat::orderByDesc('tanggal')->first();
            if ($infak) {
                $ringkasan['infak_terakhir_nominal'] = (float) $infak->total;
                $ringkasan['infak_terakhir_nominal_formatted'] = 'Rp' . number_format((float) $infak->total, 0, ',', '.');
                $ringkasan['infak_terakhir_tanggal'] = $infak->tanggal;
                $ringkasan['infak_terakhir_tanggal_formatted'] = Carbon::parse($infak->tanggal)->translatedFormat('d M Y');
            }
        } catch (\Throwable $e) {}

        try {
            $ringkasan['zakat_count'] = Zakat::count();
        } catch (\Throwable $e) {}

        try {
            $ringkasan['mustahik_count'] = Mustahik::count();
        } catch (\Throwable $e) {}

        try {
            $ringkasan['kurban_count'] = Kurban::count();
        } catch (\Throwable $e) {}

        try {
            $prayerService = app(PublicMasjidService::class);
            $prayerData = $prayerService->prayerSchedule();
            if (!empty($prayerData['next'])) {
                $ringkasan['jadwal_sholat_berikutnya'] = [
                    'nama' => $prayerData['next']['name'] ?? 'Shalat',
                    'jam' => $prayerData['next']['adzan'] ?? '',
                ];
            }
        } catch (\Throwable $e) {}

        // 5 tugas utama posko — sengaja ditulis sebagai data supaya gampang diubah
        // (dan nanti bisa disamakan dengan menu bernomor di bot WhatsApp).
        $tugas = [
            [
                'judul' => 'Catat Infak Jumat',
                'keterangan' => 'Kotak amal Jumatan & rekap mingguan',
                'ikon' => 'volunteer_activism',
                'url' => route('infak.index'),
                'aksen' => '#775A19',
                'badge' => $ringkasan['infak_terakhir_tanggal_formatted'] ? 'Terakhir ' . $ringkasan['infak_terakhir_tanggal_formatted'] : 'Siap Dicatat',
                'meta' => $ringkasan['infak_terakhir_nominal'] > 0 ? $ringkasan['infak_terakhir_nominal_formatted'] : 'Belum ada data',
                'meta_label' => 'Rekap Terakhir',
                'cta' => 'Buka Rekap Jumatan',
            ],
            [
                'judul' => 'Setor Zakat / Beras',
                'keterangan' => 'Zakat & infak tunai atau beras di masjid',
                'ikon' => 'inventory_2',
                'url' => route('marbot.zakat.tatap-muka'),
                'aksen' => '#0F766E',
                'badge' => 'Tatap Muka',
                'meta' => $ringkasan['zakat_count'] . ' Transaksi',
                'meta_label' => 'Total Terdata',
                'cta' => 'Input Penerimaan ZIS',
            ],
            [
                'judul' => 'Verifikasi Kurban',
                'keterangan' => 'Cek pembayaran tunai & status hewan',
                'ikon' => 'verified',
                'url' => route('kurban.admin'),
                'aksen' => '#B45309',
                'badge' => 'Idul Adha',
                'meta' => $ringkasan['kurban_count'] . ' Pekurban',
                'meta_label' => 'Terdaftar',
                'cta' => 'Kelola Data Kurban',
            ],
            [
                'judul' => 'Mustahik & Kupon',
                'keterangan' => 'Daftar penerima & cetak surat pengambilan',
                'ikon' => 'groups',
                'url' => route('mustahik.index'),
                'aksen' => '#7C3AED',
                'badge' => 'Distribusi',
                'meta' => $ringkasan['mustahik_count'] . ' Mustahik',
                'meta_label' => 'Penerima Manfaat',
                'cta' => 'Kelola Penerima',
            ],
            [
                'judul' => 'Kas Tunai',
                'keterangan' => 'Catatan uang tunai / tromol posko',
                'ikon' => 'payments',
                'url' => route('marbot.kas.index'),
                'aksen' => '#003626',
                'badge' => 'Tromol Posko',
                'meta' => $ringkasan['saldo_tunai_formatted'],
                'meta_label' => 'Saldo Dompet Tunai',
                'cta' => 'Buka Kas Tunai',
            ],
        ];

        // Pekerjaan pendukung (dipakai saat pembagian daging / hari besar).
        $lainnya = [
            [
                'judul' => 'Scanner Penyerahan Daging',
                'keterangan' => 'Scan QR kode surat pengambilan daging kurban',
                'ikon' => 'qr_code_scanner',
                'url' => route('kurban.scanner'),
            ],
            [
                'judul' => 'Verifikasi Transfer Zakat',
                'keterangan' => 'Pengecekan bukti setor transfer muzakki',
                'ikon' => 'fact_check',
                'url' => route('zakat.verifikasi'),
            ],
            [
                'judul' => 'Jadwal Petugas Jumat',
                'keterangan' => 'Daftar khatib, imam, muadzin, dan bilal',
                'ikon' => 'calendar_month',
                'url' => route('petugas.index'),
            ],
            [
                'judul' => 'Agenda & Kegiatan',
                'keterangan' => 'Jadwal pengajian, tabligh akbar, & majelis',
                'ikon' => 'event',
                'url' => route('marbot.agenda.index'),
            ],
            [
                'judul' => 'Jatah / Slot Sapi',
                'keterangan' => 'Status kelompok shohibul kurban sapi',
                'ikon' => 'sapi',
                'url' => route('kurban.slot-sapi'),
            ],
        ];

        return view('posko.index', compact('tugas', 'lainnya', 'ringkasan'));
    }
}
