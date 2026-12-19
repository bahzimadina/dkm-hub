<?php

/**
 * BATCH 1 — Paritas panel admin via bot WhatsApp / klien MCP (2026-09-23).
 *
 * Modul: Dashboard · Pengaturan Sistem · Pengguna · Jemaah Mukim · Integrasi WhatsApp.
 *
 * Berkas ini dimuat otomatis oleh routes/api_mcp.php (yang dipanggil dari
 * routes/api.php di dalam grup prefix 'api'), jadi path ditulis lengkap sejak
 * 'v1/...'. JANGAN menambah require di routes/api.php.
 *
 * Gerbang: middleware `kas.write.admin` = X-Admin-Key (KAS_ADMIN_KEY) +
 * X-Caller-Kontak yang terdaftar sebagai super_admin (fail-closed) — sama
 * seperti middleware halaman `/admin/*` (role:super_admin) di web.
 */

use App\Http\Controllers\Api\McpPengaturanApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/masjid/admin')->middleware('kas.write.admin')->group(function () {

    // ---------------------------------------------------------------- Dashboard
    // Ringkasan kas, transaksi bulan ini, saldo per dompet, aktivitas terbaru,
    // persentase pengeluaran terhadap pemasukan, dan data grafik.
    Route::get('/dashboard', [McpPengaturanApiController::class, 'dashboard']);

    // ------------------------------------------------------------- Pengaturan
    Route::get('/pengaturan', [McpPengaturanApiController::class, 'pengaturanIndex']);
    Route::post('/pengaturan', [McpPengaturanApiController::class, 'pengaturanUpdate']);

    // Hari besar Islam (satu entri / reset ke config/hari_besar.php).
    Route::post('/pengaturan/hari-besar', [McpPengaturanApiController::class, 'hariBesarUpdate']);
    Route::post('/pengaturan/hari-besar/reset', [McpPengaturanApiController::class, 'hariBesarReset']);

    // Periode zakat fitrah, kalkulator zakat maal, cache & antrean.
    Route::post('/pengaturan/periode-fitrah', [McpPengaturanApiController::class, 'periodeFitrahUpdate']);
    Route::post('/pengaturan/zakat-maal', [McpPengaturanApiController::class, 'zakatMaalUpdate']);
    Route::post('/pengaturan/cache', [McpPengaturanApiController::class, 'cacheBersihkan']);
    Route::post('/pengaturan/queue', [McpPengaturanApiController::class, 'queueReset']);

    // ---------------------------------------------------------------- Pengguna
    Route::get('/pengguna', [McpPengaturanApiController::class, 'penggunaIndex']);
    Route::post('/pengguna', [McpPengaturanApiController::class, 'penggunaStore']);
    Route::put('/pengguna/{id}', [McpPengaturanApiController::class, 'penggunaUpdate']);
    Route::delete('/pengguna/{id}', [McpPengaturanApiController::class, 'penggunaDestroy']);

    // ------------------------------------------------------------ Jemaah mukim
    Route::get('/jemaah', [McpPengaturanApiController::class, 'jemaahIndex']);
    Route::post('/jemaah', [McpPengaturanApiController::class, 'jemaahStore']);
    Route::put('/jemaah/{id}', [McpPengaturanApiController::class, 'jemaahUpdate']);
    Route::delete('/jemaah/{id}', [McpPengaturanApiController::class, 'jemaahDestroy']);

    // ------------------------------------------------------- Integrasi WhatsApp
    Route::get('/integrasi/whatsapp', [McpPengaturanApiController::class, 'whatsappStatus']);
    Route::post('/integrasi/whatsapp', [McpPengaturanApiController::class, 'whatsappUpdate']);
});
