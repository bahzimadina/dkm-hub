<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Masjid — DKM Hub
|--------------------------------------------------------------------------
| Nilai bisnis yang dipakai lintas modul & layanan (termasuk FAQ WhatsApp).
| Sumber tunggal rekening resmi agar tidak ada inkonsistensi info ke jemaah.
*/

return [

    'nama_masjid' => env('MASJID_NAMA', 'Masjid DKM Hub'),

    /*
    | Rekening resmi zakat/infak.
    | Dipakai oleh: FaqService (FR-WA-02), ZakatController (FR-ZKT-03),
    | dan halaman publik zakat.
    |
    | F-UI-7 (audit, 2026-10): sebelumnya nilai dummy (SEABANK a.n.
    | pengembang). Ditelusuri dari data migrasi SAHABAT (tabel
    | kas_dompet + kas_transaksi, akun 4.4000/4210/5.7000-dst "ZIS") —
    | mayoritas transaksi zakat/infak nyata mengalir ke dompet_id=6,
    | yaitu rekening BSI yang di `keterangan`-nya memang ditandai
    | "Payment & ZIS", BUKAN rekening utama operasional (dompet_id=5).
    */
    'rekening' => [
        'bank'      => 'BSI',
        'nomor'     => '7743543577',
        'atas_nama' => 'Masjid Al-Hikmah PCV',
        'teks'      => 'BSI - 7743543577 (Masjid Al-Hikmah PCV)',
    ],

    /*
    | Parameter zakat — DEFAULT (fallback) bila setelan belum ada di tabel
    | `settings` (Pengaturan Sistem). Nilai efektif SELALU dari Setting::get(),
    | file ini hanya jaring pengaman terakhir supaya default tidak berbeda-beda
    | antar halaman (dulu 15.000 vs 18.000 di tempat berbeda — 2026-09-23).
    */
    'zakat' => [
        'harga_beras_per_kg_default' => (float) env('ZAKAT_HARGA_BERAS_PER_KG', 15000),
    ],

    /*
    | DEFAULT integrasi WhatsApp (FR-ADM-02).
    | Nilai efektif bisa diubah admin via halaman /admin/integrasi/whatsapp
    | dan tersimpan di tabel `integration_configs` (IntegrationConfigService).
    | API key/kredensial TIDAK disimpan di file ini — wajib terenkripsi di DB.
    */
    'whatsapp' => [
        // Master switch integrasi (layanan bot & webhook).
        'aktif' => env('WA_INTEGRASI_AKTIF', true),
        // Nomor WhatsApp yang dipakai gateway (62xxxx, tanpa +).
        'nomor_terhubung' => env('WA_NOMOR_TERHUBUNG', ''),
        // Perilaku grup: open | allowlist | pairing
        'mode_grup' => env('WA_MODE_GRUP', 'open'),
        // Bot hanya menjawab di grup jika @mention (atau reply/slash).
        'require_mention' => env('WA_REQUIRE_MENTION', true),
        // FR-WA-06: pesan di luar topik masjid tetap dijawab dengan obrolan
        // santai (bukan daftar topik kaku). Bisa dimatikan admin di halaman
        // /admin/integrasi/whatsapp (tersimpan di integration_configs).
        'obrolan_santai' => env('WA_OBROLAN_SANTAI', true),
        // Endpoint bridge WhatsApp (POST /send) — diatur otomatis; ubah
        // via .env WA_BRIDGE_URL hanya bila port/alamat bridge diganti.
        'bridge_url' => env('WA_BRIDGE_URL', 'http://127.0.0.1:3000'),
        // FR-WA-03 (anti-ban): jeda antar pesan broadcast (detik).
        // Semakin besar semakin aman utk nomor WhatsApp.
        'broadcast_jeda' => (int) env('WA_BROADCAST_JEDA', 9),
        // Kirim broadcast OTOMATIS (proses latar/inline berjeda) — tanpa perlu
        // menjalankan `php artisan queue:work` manual. false = mode queue lama.
        'broadcast_otomatis' => (bool) env('WA_BROADCAST_OTOMATIS', true),
        // Izinkan spawn proses CLI latar (start /B di Windows / nohup di Unix).
        // false → proses inline di request yang sama (tetap otomatis, lebih lama).
        'broadcast_spawn_latar' => (bool) env('WA_BROADCAST_SPAWN_LATAR', true),
    ],

    /*
    | URL publik (ngrok) untuk self-check webhook & tautan.
    | Kosongkan agar otomatis memakai host request saat halaman dibuka.
    */
    'base_url' => env('MASJID_BASE_URL', ''),

];
