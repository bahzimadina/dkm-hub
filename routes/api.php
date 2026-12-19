<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\HermesSystemController;
use App\Http\Controllers\Api\MasjidApiController;
use App\Http\Controllers\Api\HermesAdminApiController;
use App\Http\Controllers\Api\MarbotKasApiController;
use App\Http\Controllers\Api\KurbanSlotApiController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\WhatsappController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider or bootstrap/app.php.
|
*/

// ---------------------------------------------------------------------------
// F0 bersih-bersih (2026-09-28): scaffolding tes & jalur bot lama pra-MCP
// (`/api/v1/hermes/kas*`, `/api/v1/hermes/check-link-access`) DIPINDAH ke
// routes/testing.php (hanya dimuat saat APP_ENV=testing). Produksi tidak lagi
// mengekspos endpoint contoh/tanpa konsumen. Lihat berkas itu untuk alasannya.
// ---------------------------------------------------------------------------

Route::prefix('v1')->group(function () {
    // B16 (2026-09-15): CRUD Event via API = Super Admin saja (FR-EVT-01).
    // Sebelumnya TANPA middleware → anon bisa POST/PUT/DELETE agenda.
    // 'web' dipasang eksplisit karena grup /api/* tidak memuat session, jadi
    // tanpa itu `auth` selalu kosong dan endpoint ini mati untuk semua orang
    // (hanya bisa dites via actingAs). Kalau nanti perlu dikonsumsi AI/eksternal,
    // tambahkan auth berbasis key (pola X-Admin-Key seperti endpoint kas).
    // Nama rute diberi prefix 'api.' (bukan default 'events.*') -- tanpa ini
    // BENTROK dengan Route::resource('events', ...) di web.php yang sama-sama
    // pakai nama default 'events.index' dkk. Dulu lolos diam-diam (Laravel
    // cuma pakai definisi yang terdaftar TERAKHIR untuk route(), tidak error)
    // TAPI `php artisan route:cache` (langkah wajib produksi) GAGAL HARD
    // dengan "Another route has already been assigned name" begitu dicoba --
    // ketahuan saat uji build Dockerfile produksi (2026-10-18), bukan dari
    // kode-reading. Tidak ada `route('events.*')` di app ini yang memang
    // menunjuk ke resource API ini (semua pemakaian route('events.*') adalah
    // rute WEB di web.php), jadi aman diberi nama baru.
    Route::apiResource('events', EventController::class)->middleware(['web', 'role:super_admin'])->names('api.events');
});

/*
|--------------------------------------------------------------------------
| API Routes untuk Hermes Agent & DKM Hub
|--------------------------------------------------------------------------
|
| Middleware AppendIslamicReminder auto-inject `islamic_reminder` ke
| setiap JSON response pada seluruh endpoint API jika mendekati/bertepatan
| dengan hari raya Islam.
|
*/

Route::middleware([\App\Http\Middleware\AppendIslamicReminder::class])->group(function () {

    // F0 (2026-09-28): jalur bot lama `/api/v1/hermes/kas*` &
    // `/api/v1/hermes/check-link-access` sudah tanpa konsumen (bot memakai MCP
    // in-process) → dipindah ke routes/testing.php.
    //
    // ⚠️ Rute di bawah INI MASIH DIPAKAI: cron pengingat hari besar Hermes
    // (setiap 15 menit) memanggil `?ignore_time=1`. JANGAN dihapus.
    Route::get('/v1/hermes/islamic-reminder', [HermesSystemController::class, 'getIslamicReminder']);

    Route::get('/v1/masjid/summary', [MasjidApiController::class, 'getSummary']);
    Route::get('/v1/masjid/whatsapp-status', [MasjidApiController::class, 'whatsappStatus']);  // FR-ADM-02: cek master switch oleh bot
    Route::get('/v1/masjid/kas', [MasjidApiController::class, 'getKasReport']);       // Rekap bulanan/tahunan/range
    Route::get('/v1/masjid/kas/pdf', [MasjidApiController::class, 'exportKasPdf']);    // Generate PDF
    // FR-KAS-03 (revisi 2026-09-17): laporan Excel via bot → kembalikan URL unduhan
    Route::get('/v1/masjid/kas/excel', [MasjidApiController::class, 'exportKasExcel']);
    Route::post('/v1/masjid/kas', [MasjidApiController::class, 'storeKas'])->middleware('kas.write.admin');           // Tambah kas (CRUD) — super admin only
    Route::delete('/v1/masjid/kas/{id}', [MasjidApiController::class, 'deleteKas'])->middleware('kas.write.admin');
    Route::post('/v1/masjid/verify-payment', [MasjidApiController::class, 'verifyPayment'])->middleware('kas.write');

    // Ajukan pembayaran (zakat/infak/kurban/donasi event) langsung dari chat --
    // PUBLIK (jemaah manapun boleh), bukan 'kas.write' (itu menolak kontak
    // non-super_admin). Dibatasi throttle supaya pool kode_unik tidak dibanjiri.
    Route::post('/v1/masjid/ajukan-pembayaran', [MasjidApiController::class, 'ajukanPembayaranChat'])
        ->middleware('throttle:10,1');
    Route::get('/v1/masjid/ajukan-pembayaran/status', [MasjidApiController::class, 'statusPengajuanPembayaran']);
    // Dipakai HANYA oleh bridge Node.js untuk menyaring kode unik dari teks
    // balasan AI sebelum terkirim ke jemaah -- lihat kodeUnikAktif().
    Route::get('/v1/masjid/kode-unik-aktif', [MasjidApiController::class, 'kodeUnikAktif'])
        ->middleware('throttle:30,1');

    // FR-JUM-04b (2026-09-18): info flyer Jumat (publik) — bot mengirim tautan/
    // berkas flyer PDF ke chat. Flyer-nya sendiri tetap di /ui/jumatan/{tgl}/flyer.
    Route::get('/v1/masjid/jumatan/flyer', [MasjidApiController::class, 'flyerJumatInfo']);

    // Helper cek peran user by nomor kontak (dipakai bot untuk verifikasi identitas pengirim, FR-WA-01).
    // SECURITY FIX (2026-10-17): sebelumnya publik tanpa syarat apa pun (celah
    // rekon -- siapa pun bisa cek status super_admin nomor mana pun). Sekarang
    // wajib X-Admin-Key (AI/MCP, disuntik otomatis oleh DkmHub::kirim()) ATAU
    // X-Bridge-Secret (proses bridge WhatsApp) -- lihat VerifyInternalOrBridgeAccess.
    Route::get('/v1/masjid/user-role', [MasjidApiController::class, 'userRole'])
        ->middleware(['throttle:20,1', 'internal.or.bridge']);

    // FR-WA-02: Layanan Tanya Jawab Otomatis — endpoint untuk bot WhatsApp
    Route::post('/v1/masjid/faq', [WhatsappController::class, 'faqReply']);

    // Endpoint Otomasi Magic Login Link via WhatsApp.
    // DILINDUNGI kas.key: butuh X-Admin-Key agar OTP+link tidak bisa
    // diambil sembarang orang dari URL publik. Anti-bocor lintas role
    // dicek di controller (X-Caller-Kontak harus sama dengan kontak body).
    Route::post('/v1/masjid/request-login', [MasjidApiController::class, 'requestLoginLink'])->middleware('kas.key');

    // Revisi 2026-10-13: jalur TERVERIFIKASI, dipanggil langsung oleh proses
    // WhatsApp bridge (bukan AI/MCP) dengan nomor pengirim asli dari Baileys.
    // Lihat VerifyBridgeSecret & MasjidApiController::requestLoginLinkFromBridge.
    Route::post('/v1/masjid/bridge/request-login', [MasjidApiController::class, 'requestLoginLinkFromBridge'])->middleware('bridge.secret');

    // Endpoint kupon kurban (summary, coupons, distribute-coupons, validate-coupon)
    // kini dikelola di `routes/api_mcp/04_kurban.php` — F1 2026-09-29: rutenya
    // dulu TERBUKA (daftar kupon berisi nama/HP/alamat mustahik bisa dibaca
    // siapa saja) dan sekarang ber-gerbang peran + throttle. `redeem-coupon`
    // dipindah ke sesi web `/ui/kurban/scanner/redeem` (routes/web.php).

    // FR-KRB-12: status slot sapi + USULAN penempatan (baca-saja, publik
    // seperti rekap kurban; mutasi hanya dari panel admin super_admin).
    Route::get('/v1/masjid/kurban/slot-sapi', [KurbanSlotApiController::class, 'index']);
    Route::get('/v1/masjid/kurban/slot-sapi/gantung', [KurbanSlotApiController::class, 'gantung']);
    Route::get('/v1/masjid/kurban/slot-sapi/usulan', [KurbanSlotApiController::class, 'usulan']);

    // FR-KRB-12 (revisi 2026-09-17): MUTASI slot sapi dari chat WhatsApp.
    // DIBUKA HANYA untuk super_admin terverifikasi (kas.write.admin:
    // X-Admin-Key + X-Caller-Kontak super_admin terdaftar, fail-closed).
    // Marbot/jemaah/anon → 401/403. Jalur utama tetap panel admin.
    Route::middleware('kas.write.admin')->group(function () {
        Route::post('/v1/masjid/kurban/slot-sapi/alokasi', [MasjidApiController::class, 'slotAlokasi']);
        Route::post('/v1/masjid/kurban/slot-sapi/subsidi', [MasjidApiController::class, 'slotSubsidi']);
        Route::post('/v1/masjid/kurban/slot-sapi/konversi', [MasjidApiController::class, 'slotKonversi']);
        Route::post('/v1/masjid/kurban/slot-sapi/reshuffle', [MasjidApiController::class, 'slotReshuffle']);
    });

    // =====================================================================
    // FR-WA-04 (revisi 2026-09-17): CRUD lewat chat WhatsApp — HANYA
    // super_admin terverifikasi (kas.write.admin, fail-closed). Melayani:
    // mustahik, petugas Jumatan, agenda masjid. Marbot = read-only (tidak
    // boleh baca data pribadi mustahik maupun menulis apa pun di sini).
    // Verifikasi pembayaran kurban TIDAK dilayani bot — tetap amil di web
    // (/ui/kurban/manajemen).
    // =====================================================================
    Route::prefix('v1/masjid/admin')->middleware('kas.write.admin')->group(function () {
        // Mustahik: hapus, kategori, kupon/QR ulang tetap super_admin only.
        // Tambah/ubah dipindah ke grup kas.write.marbot di bawah (D4, 2026-10-15).
        Route::get('/mustahik', [HermesAdminApiController::class, 'mustahikIndex']);
        Route::delete('/mustahik/{id}', [HermesAdminApiController::class, 'mustahikDestroy']);
        Route::get('/kategori-mustahik', [HermesAdminApiController::class, 'kategoriIndex']);

        // Petugas Jumatan
        Route::get('/petugas', [HermesAdminApiController::class, 'petugasIndex']);
        Route::post('/petugas', [HermesAdminApiController::class, 'petugasStore']);
        Route::put('/petugas/{id}', [HermesAdminApiController::class, 'petugasUpdate']);
        Route::delete('/petugas/{id}', [HermesAdminApiController::class, 'petugasDestroy']);
        // FR-WA-04b (2026-09-18): unggah foto petugas + cetak kupon dari chat
        Route::post('/petugas/{id}/foto', [HermesAdminApiController::class, 'petugasFoto']);
        Route::get('/mustahik/{id}/kupon', [HermesAdminApiController::class, 'mustahikKupon']);
        // FR-KRB-09 (2026-10-14): super admin/marbot bisa minta ulang QR
        // kupon milik penerima tertentu (mis. penerima kehilangan pesan
        // kuponnya) -- QR-nya sama persis dgn yg dikirim ke penerima sendiri.
        Route::get('/mustahik/{id}/qr', [HermesAdminApiController::class, 'mustahikQr']);

        // Agenda / Event
        Route::get('/agenda', [HermesAdminApiController::class, 'agendaIndex']);
        Route::post('/agenda', [HermesAdminApiController::class, 'agendaStore']);
        Route::put('/agenda/{id}', [HermesAdminApiController::class, 'agendaUpdate']);
        Route::delete('/agenda/{id}', [HermesAdminApiController::class, 'agendaDestroy']);
    });

    // =====================================================================
    // FR-WA-05 (revisi 2026-09-17): KAS TUNAI dari chat WhatsApp.
    // Caller = super_admin ATAU marbot terdaftar (kas.write.tunai). Dompet
    // SELALU dipaksa ke dompet TUNAI; marbot tidak bisa menyentuh dompet
    // bank/rekening maupun transaksi nontunai (ditegakkan di controller).
    // =====================================================================
    Route::middleware('kas.write.tunai')->group(function () {
        Route::get('/v1/masjid/kas/tunai', [MarbotKasApiController::class, 'index']);
        Route::post('/v1/masjid/kas/tunai', [MarbotKasApiController::class, 'store']);
        Route::put('/v1/masjid/kas/tunai/{id}', [MarbotKasApiController::class, 'update']);
        Route::delete('/v1/masjid/kas/tunai/{id}', [MarbotKasApiController::class, 'destroy']);

        // Zakat/infak TATAP MUKA (tunai & beras) — mitra /ui/zakat/tatap-muka.
        Route::post('/v1/masjid/zakat/tatap-muka', [MarbotKasApiController::class, 'zakatTatapMuka']);

        // ------------------------------------------------------------------
        // BACA untuk posko/marbot (super_admin & marbot) — temuan UAT 2026-09-28:
        // marbot butuh MELIHAT data yang mereka catat (zakat tatap muka, pendaftar
        // kurban + permintaan khusus, mustahik untuk distribusi kupon, seluruh
        // agenda) tanpa harus jadi super_admin.
        // ------------------------------------------------------------------
        Route::get('/v1/masjid/marbot/zakat-tatap-muka', [MarbotKasApiController::class, 'zakatTatapMukaIndex']);
        Route::get('/v1/masjid/marbot/kurban', [MarbotKasApiController::class, 'kurbanIndex']);
        Route::get('/v1/masjid/marbot/mustahik', [MarbotKasApiController::class, 'mustahikIndex']);
        Route::get('/v1/masjid/marbot/agenda', [MarbotKasApiController::class, 'agendaIndex']);
    });

    // D4 (temuan owner, 2026-10-15): tambah/ubah mustahik dari chat -- super_admin
    // ATAU marbot, konsisten dengan akses web /posko/mustahik (role:marbot sejak
    // awal boleh tambah/ubah/hapus mustahik). Bot sebelumnya menolak marbot total
    // padahal website mengizinkan -- disamakan di sini. Hapus/kupon/QR ulang
    // tetap admin-only (lihat grup kas.write.admin di atas).
    Route::prefix('v1/masjid/admin')->middleware('kas.write.marbot')->group(function () {
        Route::post('/mustahik', [HermesAdminApiController::class, 'mustahikStore']);
        Route::put('/mustahik/{id}', [HermesAdminApiController::class, 'mustahikUpdate']);
    });

    // =====================================================================
    // Paritas fitur panel admin & marbot lewat bot/MCP (2026-09-23).
    // Rute per modul ada di routes/api_mcp/*.php (dimuat oleh routes/api_mcp.php)
    // supaya penambahan modul baru tidak perlu menyunting berkas ini.
    // =====================================================================
    require __DIR__ . '/api_mcp.php';

});