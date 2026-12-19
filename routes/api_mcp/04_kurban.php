<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\McpKurbanApiController;
use App\Http\Controllers\Api\MasjidApiController;

/*
|--------------------------------------------------------------------------
| Batch 4 — Kurban, Reminder, Broadcast, Dokumentasi Agenda (MCP Parity)
|--------------------------------------------------------------------------
|
| Dimuat otomatis dari routes/api_mcp.php (glob) yang dipanggil routes/api.php
| di dalam prefix 'api', jadi path di bawah ditulis lengkap sejak 'v1/...'.
|
| Dua gerbang peran:
|  - kas.write.admin : super admin terverifikasi (X-Admin-Key + X-Caller-Kontak
|                      super_admin terdaftar). Dipakai seluruh modul admin di
|                      batch ini (kurban admin, reminder, broadcast, dokumentasi).
|  - kas.write.tunai : super admin ATAU marbot terdaftar. HANYA untuk dua
|                      endpoint marbot kurban (cermin /ui/kurban/manajemen);
|                      controller menolak 403 kurban non-tunai (transfer).
|
*/

Route::prefix('v1/masjid/admin')->middleware('kas.write.admin')->group(function () {
    // ---- KURBAN (manajemen admin) -----------------------------------------
    // Path statis didaftarkan lebih dulu daripada yang ber-parameter.
    Route::get('/kurban', [McpKurbanApiController::class, 'kurbanIndex']);
    Route::get('/kurban/kalkulator', [McpKurbanApiController::class, 'kurbanKalkulator']);
    Route::post('/kurban/terbitkan-kupon', [McpKurbanApiController::class, 'kurbanTerbitkanKupon']);
    Route::post('/kurban/scan', [McpKurbanApiController::class, 'kurbanScan']);
    Route::post('/kurban/redeem', [McpKurbanApiController::class, 'kurbanRedeem']);
    Route::put('/kurban/{id}', [McpKurbanApiController::class, 'kurbanUpdate']);
    Route::post('/kurban/{id}/verifikasi', [McpKurbanApiController::class, 'kurbanVerifikasi']);
    Route::post('/kurban/{id}/tolak', [McpKurbanApiController::class, 'kurbanTolak']);
    Route::post('/kurban/{id}/status', [McpKurbanApiController::class, 'kurbanStatus']);

    // ---- REMINDER ---------------------------------------------------------
    Route::get('/reminder', [McpKurbanApiController::class, 'reminderIndex']);
    Route::post('/reminder', [McpKurbanApiController::class, 'reminderStore']);
    Route::put('/reminder/{id}', [McpKurbanApiController::class, 'reminderUpdate']);
    Route::delete('/reminder/{id}', [McpKurbanApiController::class, 'reminderDestroy']);
    Route::post('/reminder/{id}/toggle', [McpKurbanApiController::class, 'reminderToggle']);
    Route::post('/reminder/{id}/kirim-test', [McpKurbanApiController::class, 'reminderKirimTest']);

    // ---- BROADCAST --------------------------------------------------------
    Route::post('/broadcast/preview', [McpKurbanApiController::class, 'broadcastPreview']);
    Route::post('/broadcast/kirim', [McpKurbanApiController::class, 'broadcastKirim']);
    Route::get('/broadcast/pengaturan', [McpKurbanApiController::class, 'broadcastPengaturanIndex']);
    Route::post('/broadcast/pengaturan', [McpKurbanApiController::class, 'broadcastPengaturanSimpan']);

    // ---- DOKUMENTASI AGENDA ----------------------------------------------
    Route::post('/agenda/{id}/dokumentasi', [McpKurbanApiController::class, 'agendaDokumentasiUnggah']);
    Route::delete('/agenda/{id}/dokumentasi', [McpKurbanApiController::class, 'agendaDokumentasiHapus']);
});

// ---- KURBAN MARBOT (cermin /ui/kurban/manajemen) --------------------------
Route::prefix('v1/masjid')->middleware('kas.write.tunai')->group(function () {
    Route::get('/kurban/daftar-tunai', [McpKurbanApiController::class, 'kurbanDaftarTunai']);
    Route::post('/kurban/{id}/verifikasi-tunai', [McpKurbanApiController::class, 'kurbanVerifikasiTunai']);
});

// =========================================================================
// KUPON KURBAN & RINGKASAN — dipindah dari routes/api.php (F1, 2026-09-29)
//
// ⚠️ Kenapa ada gerbang di sini: rute ini DULU TERBUKA. Hasil pengecekan live
// 2026-09-29: `GET /api/v1/masjid/kurban/coupons` dibalas tanpa login dan
// memuat 31 kupon lengkap dengan nama, nomor HP, dan alamat mustahik;
// `distribute-coupons` juga bisa dipanggil siapa saja (sampai ke validasi).
//
// Gerbang sekarang:
//  - summary           : tetap publik (info ringkas kurban untuk jemaah/bot)
//  - coupons           : kas.write.admin  (super admin / bot MCP)
//  - distribute-coupons: kas.write.admin  (super admin / bot MCP)
//  - validate-coupon   : publik + throttle — dipakai halaman cek kupon
//                        `/scanner`; hanya bisa menjawab bila kode kupon yang
//                        tepat dikirim (kode memuat 6 karakter acak).
//  - redeem-coupon     : BUKAN lagi di API. Penyerahan daging wajib sesi
//                        pengurus → `/ui/kurban/scanner/redeem` (routes/web.php)
// =========================================================================
Route::get('/v1/masjid/kurban/summary', [MasjidApiController::class, 'getKurbanSummary']);

Route::middleware('kas.write.admin')->group(function () {
    Route::get('/v1/masjid/kurban/coupons', [MasjidApiController::class, 'getKurbanCoupons']);
    Route::post('/v1/masjid/kurban/distribute-coupons', [MasjidApiController::class, 'distributeKurbanCoupons']);
});

Route::middleware('throttle:30,1')->group(function () {
    Route::post('/v1/masjid/kurban/validate-coupon', [MasjidApiController::class, 'validateKurbanCoupon']);

    // Kalkulator kurban untuk JEMAAH (publik, read-only agregat masjid --
    // BUKAN cermin /v1/masjid/admin/kurban/kalkulator: sengaja TANPA param
    // kurban_id supaya tidak ada yang bisa menebak/probe id kurban milik
    // orang lain lewat endpoint tanpa login ini. Lihat kurbanKalkulatorPublik().
    Route::get('/v1/masjid/kurban/kalkulator-publik', [McpKurbanApiController::class, 'kurbanKalkulatorPublik']);
});
