<?php

/**
 * Rute KHUSUS PENGUJIAN — hanya dimuat saat APP_ENV=testing
 * (lihat bootstrap/app.php). Produksi & lokal TIDAK mengekspos berkas ini.
 *
 * Alasan berkas ini ada (F0 bersih-bersih alur mati, 2026-09-28):
 *
 *  1. Scaffolding respons API + RBAC untuk tests/Feature/ApiAndRbacTest.php
 *     (`/api/test-success`, `/api/test-error`, `/api/admin-only`, `/api/shared-access`).
 *     Dulu ikut terdaftar di routes/api.php → produksi mengekspos endpoint contoh.
 *
 *  2. Jalur bot LAMA pra-MCP (`/api/v1/hermes/kas*` dan `check-link-access`).
 *     Sejak bot memakai MCP in-process (2026-09-28) tidak ada lagi konsumen di
 *     aplikasi; rutenya dipertahankan DI SINI supaya tes regresi middleware
 *     `kas.write.admin` (KasWriteAccessTest) dan aturan otorisasi link
 *     (HermesSystemRulesTest) tetap hidup. Jangan menambah konsumen baru di sini.
 *
 * CATATAN: `GET /api/v1/hermes/islamic-reminder` TIDAK dipindah ke berkas ini —
 * rute itu masih dipakai cron pengingat hari besar, jadi tetap di routes/api.php.
 */

use App\Http\Controllers\Api\HermesSystemController;
use App\Http\Controllers\Api\TestResponseController;
use App\Http\Controllers\HermesKasApiController;
use Illuminate\Support\Facades\Route;

// ---------------------------------------------------------------------
// 1. Scaffolding respons & RBAC (dipakai ApiAndRbacTest)
// ---------------------------------------------------------------------

Route::get('/test-success', [TestResponseController::class, 'testSuccess']);
Route::get('/test-error', [TestResponseController::class, 'testError']);

Route::middleware(['role:super_admin'])->group(function () {
    Route::get('/admin-only', function () {
        return response()->json([
            'status' => true,
            'message' => 'Access granted for super_admin role',
            'data' => [
                'role' => 'super_admin',
            ],
        ]);
    });
});

Route::middleware(['role:super_admin|marbot'])->group(function () {
    Route::get('/shared-access', function () {
        return response()->json([
            'status' => true,
            'message' => 'Access granted for super_admin or marbot roles',
            'data' => [
                'allowed_roles' => ['super_admin', 'marbot'],
            ],
        ]);
    });
});

// ---------------------------------------------------------------------
// 2. Jalur bot lama pra-MCP — tanpa konsumen produksi (lihat catatan atas)
// ---------------------------------------------------------------------

Route::middleware([\App\Http\Middleware\AppendIslamicReminder::class])->group(function () {
    Route::prefix('v1/hermes')->group(function () {
        // BACA kas (dulu terbuka)
        Route::get('/kas', [HermesKasApiController::class, 'index']);
        Route::get('/kas/{id}', [HermesKasApiController::class, 'show']);

        // TULIS kas — wajib X-Admin-Key + X-Caller-Kontak super_admin
        Route::post('/kas', [HermesKasApiController::class, 'store'])->middleware('kas.write.admin');
        Route::put('/kas/{id}', [HermesKasApiController::class, 'update'])->middleware('kas.write.admin');
        Route::delete('/kas/{id}', [HermesKasApiController::class, 'destroy'])->middleware('kas.write.admin');
        Route::post('/kas/auto-entry', [HermesKasApiController::class, 'autoEntry'])->middleware('kas.write.admin');

        // Aturan otorisasi link (dulu dipanggil bot sebelum mengirim link)
        Route::post('/check-link-access', [HermesSystemController::class, 'checkLinkAccess']);
    });
});
