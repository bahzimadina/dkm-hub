<?php

namespace App\Support;

/**
 * Daftar menu panel DKM Hub — SATU sumber untuk mode Admin & Posko.
 *
 * Sebelumnya menu ditulis tangan di dalam dua layout (`layouts.admin` dan
 * `layouts.admin-sidebar`) dan tidak lengkap: hanya 16 tautan padahal ada 37
 * halaman, sehingga banyak halaman hanya bisa dibuka kalau alamatnya dihafal.
 *
 * Aturan:
 *  - `route`  : nama rute Laravel (wajib ada — diuji di PanelShellTest).
 *  - `ikon`   : Material Symbols.
 *  - `aktif`  : pola request()->is() untuk menyorot menu aktif.
 *  - `syarat` : kunci pageVisibility() dari AgendaSettingsService (opsional).
 *  - `hak`    : 'super_admin' | 'marbot' (siapa yang boleh melihat grup ini).
 */
class MenuPanel
{
    /** Kelompok menu untuk pengurus. */
    private const ADMIN = [
        [
            'kunci' => 'ringkasan',
            'label' => 'Ringkasan',
            'ikon' => 'dashboard',
            'hak' => 'super_admin',
            'item' => [
                ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'ikon' => 'space_dashboard', 'aktif' => ['admin', 'admin/dashboard*']],
            ],
        ],
        [
            'kunci' => 'kas',
            'label' => 'Kas & Rekap',
            'ikon' => 'account_balance_wallet',
            'hak' => 'super_admin',
            'item' => [
                ['label' => 'Kas Transaksi', 'route' => 'admin.kas.index', 'ikon' => 'receipt_long', 'aktif' => ['admin/kas', 'admin/kas/*']],
                ['label' => 'Pos Pemasukan & Pengeluaran', 'route' => 'admin.kas_akun.index', 'ikon' => 'list_alt', 'aktif' => ['admin/kas_akun*']],
                ['label' => 'Rekap Keuangan', 'route' => 'admin.rekap-keuangan.index', 'ikon' => 'insights', 'aktif' => ['admin/rekap-keuangan*']],
            ],
        ],
        [
            'kunci' => 'zakat',
            'label' => 'Zakat & Mustahik',
            'ikon' => 'volunteer_activism',
            'hak' => 'super_admin',
            'syarat' => 'zakat',
            'item' => [
                ['label' => 'Ringkasan Zakat', 'route' => 'admin.zakat.index', 'ikon' => 'dashboard', 'aktif' => ['admin/zakat']],
                ['label' => 'Data Zakat', 'route' => 'admin.zakat.data', 'ikon' => 'table_view', 'aktif' => ['admin/zakat/data*']],
                ['label' => 'Setor di Masjid (Tatap Muka)', 'route' => 'admin.zakat.tatap-muka', 'ikon' => 'storefront', 'aktif' => ['admin/zakat/tatap-muka*', 'posko/zakat/tatap-muka*']],
                ['label' => 'Verifikasi Transfer', 'route' => 'admin.zakat.verifikasi', 'ikon' => 'verified_user', 'aktif' => ['admin/zakat/verifikasi*', 'posko/zakat/verifikasi*']],
                ['label' => 'Kalkulator Zakat Maal', 'route' => 'admin.pengaturan.zakat-maal', 'ikon' => 'calculate', 'aktif' => ['admin/pengaturan/zakat-maal*']],
                ['label' => 'Data Mustahik', 'route' => 'admin.mustahik.index', 'ikon' => 'groups', 'aktif' => ['admin/mustahik*', 'posko/mustahik*']],
                ['label' => 'Kategori Mustahik', 'route' => 'admin.kategori-mustahik.index', 'ikon' => 'category', 'aktif' => ['admin/kategori-mustahik*']],
            ],
        ],
        [
            'kunci' => 'kurban',
            'label' => 'Kurban',
            'ikon' => 'sapi',
            'hak' => 'super_admin',
            'syarat' => 'kurban',
            'item' => [
                ['label' => 'Manajemen Kurban', 'route' => 'admin.kurban.index', 'ikon' => 'inventory_2', 'aktif' => ['admin/kurban', 'admin/kurban/penerima*', 'posko/kurban/manajemen*']],
                ['label' => 'Kalkulator Kurban', 'route' => 'admin.kurban.kalkulator', 'ikon' => 'calculate', 'aktif' => ['admin/kurban/kalkulator*']],
                ['label' => 'Scanner Penyerahan', 'route' => 'kurban.scanner', 'ikon' => 'qr_code_scanner', 'aktif' => ['posko/scanner*']],
                ['label' => 'Jatah Sapi', 'route' => 'admin.kurban.slot-sapi', 'ikon' => 'sapi', 'aktif' => ['admin/kurban/slot-sapi*', 'posko/kurban/slot-sapi*']],
            ],
        ],
        [
            'kunci' => 'jadwal',
            'label' => 'Jadwal & Data',
            'ikon' => 'calendar_month',
            'hak' => 'super_admin',
            'item' => [
                ['label' => 'Jumatan & Infak', 'route' => 'admin.jumatan.index', 'ikon' => 'mosque', 'aktif' => ['admin/jumatan*', 'posko/jumatan*', 'posko/petugas*']],
                ['label' => 'Petugas Jumatan', 'route' => 'admin.petugas.index', 'ikon' => 'badge', 'aktif' => ['admin/petugas*']],
                ['label' => 'Agenda & Kegiatan', 'route' => 'admin.modul.agenda', 'ikon' => 'event', 'aktif' => ['admin/modul/agenda*', 'posko/agenda*']],
                ['label' => 'Pengingat Terjadwal', 'route' => 'admin.modul.reminder', 'ikon' => 'notifications_active', 'aktif' => ['admin/modul/reminder*']],
                ['label' => 'Pengguna', 'route' => 'admin.pengguna.index', 'ikon' => 'manage_accounts', 'aktif' => ['admin/pengguna', 'admin/pengguna/*'], 'kecuali' => ['admin/pengguna/mukim*']],
                ['label' => 'Jemaah Mukim', 'route' => 'admin.mukim.index', 'ikon' => 'diversity_3', 'aktif' => ['admin/pengguna/mukim*']],
            ],
        ],
        [
            'kunci' => 'sistem',
            'label' => 'Sistem',
            'ikon' => 'settings',
            'hak' => 'super_admin',
            'item' => [
                ['label' => 'Bot WhatsApp', 'route' => 'admin.integrasi.whatsapp', 'ikon' => 'smart_toy', 'aktif' => ['admin/integrasi/whatsapp*']],
                ['label' => 'Integrasi & Diagnostik', 'route' => 'admin.integrasi.index', 'ikon' => 'hub', 'aktif' => ['admin/integrasi', 'admin/integrasi/status*']],
                ['label' => 'Broadcast WhatsApp', 'route' => 'admin.broadcast.index', 'ikon' => 'campaign', 'aktif' => ['admin/broadcast*']],
                ['label' => 'Pengaturan Sistem', 'route' => 'admin.pengaturan.sistem', 'ikon' => 'tune', 'aktif' => ['admin/pengaturan/sistem*']],
                ['label' => 'Hak Akses', 'route' => 'admin.pengaturan.hak-akses', 'ikon' => 'lock_person', 'aktif' => ['admin/pengaturan/hak-akses*']],
                ['label' => 'Profil Akun', 'route' => 'admin.pengaturan.profil', 'ikon' => 'person', 'aktif' => ['admin/pengaturan/profil*']],
            ],
        ],
    ];

    /** Tugas posko (marbot) — 5 tugas utama + pintasan yang sudah ada. */
    private const POSKO = [
        [
            'kunci' => 'tugas',
            'label' => 'Tugas Posko',
            'ikon' => 'checklist',
            'hak' => 'marbot',
            'jenis' => 'tugas',
            'item' => [
                ['label' => 'Catat Infak Jumat', 'route' => 'infak.index', 'ikon' => 'volunteer_activism', 'aktif' => ['posko/jumatan*']],
                ['label' => 'Setor Zakat / Beras', 'route' => 'marbot.zakat.tatap-muka', 'ikon' => 'storefront', 'aktif' => ['posko/zakat/tatap-muka*']],
                ['label' => 'Verifikasi Kurban', 'route' => 'kurban.admin', 'ikon' => 'verified', 'aktif' => ['posko/kurban/manajemen*']],
                ['label' => 'Mustahik & Kupon', 'route' => 'mustahik.index', 'ikon' => 'groups', 'aktif' => ['posko/mustahik*']],
                ['label' => 'Kas Tunai', 'route' => 'marbot.kas.index', 'ikon' => 'payments', 'aktif' => ['posko/kas-tunai*']],
            ],
        ],
        [
            'kunci' => 'lain',
            'label' => 'Pekerjaan Lain',
            'ikon' => 'more_horiz',
            'hak' => 'marbot',
            'item' => [
                ['label' => 'Scanner Penyerahan Daging', 'route' => 'kurban.scanner', 'ikon' => 'qr_code_scanner', 'aktif' => ['posko/scanner*']],
                ['label' => 'Verifikasi Transfer Zakat', 'route' => 'zakat.verifikasi', 'ikon' => 'verified_user', 'aktif' => ['posko/zakat/verifikasi*']],
                ['label' => 'Jadwal Petugas', 'route' => 'petugas.index', 'ikon' => 'badge', 'aktif' => ['posko/petugas*']],
                ['label' => 'Agenda & Kegiatan', 'route' => 'marbot.agenda.index', 'ikon' => 'event', 'aktif' => ['posko/agenda*']],
                ['label' => 'Jatah Sapi', 'route' => 'kurban.slot-sapi', 'ikon' => 'sapi', 'aktif' => ['posko/kurban/slot-sapi*']],
            ],
        ],
    ];

    /**
     * Menu yang sudah disaring: peran + visibilitas halaman, dan tiap item sudah
     * membawa penanda `aktif` (menyorot menu yang sedang dibuka).
     *
     * @param  array<string,bool>  $visibilitas  hasil AgendaSettingsService::pageVisibility()
     * @return array<int,array<string,mixed>>
     */
    public static function untuk(?string $peran, array $visibilitas = [], ?string $path = null): array
    {
        $sumber = $peran === 'super_admin' ? self::ADMIN : self::POSKO;
        $path = $path ?? request()->path();

        $hasil = [];
        foreach ($sumber as $grup) {
            if (isset($grup['syarat']) && array_key_exists($grup['syarat'], $visibilitas) && ! $visibilitas[$grup['syarat']]) {
                continue; // halaman dimatikan pengurus (mis. di luar musim kurban)
            }

            $item = [];
            foreach ($grup['item'] as $it) {
                $cocok = self::sedangDibuka($it['aktif'] ?? [], $path);
                // F-UI-1 (audit): 'kecuali' mencegah dua menu nyala bersamaan saat
                // pola salah satu menu (mis. 'admin/pengguna/*') kebetulan juga
                // cocok dengan path menu LAIN yang lebih spesifik (mis. Jemaah
                // Mukim di 'admin/pengguna/mukim'). Tanpa ini sidebar bisa nyorot
                // dua menu sekaligus.
                if ($cocok && ! empty($it['kecuali']) && self::sedangDibuka($it['kecuali'], $path)) {
                    $cocok = false;
                }
                $it['aktif'] = $cocok;
                $item[] = $it;
            }
            if ($item === []) {
                continue;
            }
            $grup['item'] = $item;
            // Grup dibuka kalau berisi halaman yang sedang dibuka; kalau tidak ada
            // yang cocok (mis. halaman turunan), grup pertama tetap dibuka supaya
            // pengguna tidak melihat sidebar kosong.
            $grup['terbuka'] = collect($item)->contains(fn (array $i) => $i['aktif']);
            $hasil[] = $grup;
        }

        if ($hasil !== [] && ! collect($hasil)->contains(fn (array $g) => $g['terbuka'])) {
            $hasil[0]['terbuka'] = true;
        }

        return $hasil;
    }

    /** Apakah salah satu pola cocok dengan path sekarang? */
    private static function sedangDibuka(array $pola, string $path): bool
    {
        if ($path === 'posko') {
            return in_array('posko', $pola, true);
        }
        foreach ($pola as $p) {
            if (fnmatch($p, $path)) {
                return true;
            }
        }

        return false;
    }

    /** Semua nama rute yang dipakai menu (dipakai tes cakupan). */
    public static function semuaRoute(): array
    {
        $out = [];
        foreach (array_merge(self::ADMIN, self::POSKO) as $grup) {
            foreach ($grup['item'] as $it) {
                $out[$it['route']] = $grup['label'] . ' → ' . $it['label'];
            }
        }

        return $out;
    }
}
