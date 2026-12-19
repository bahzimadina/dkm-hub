<?php

/**
 * BATCH 2 — Rute parity MCP/bot WhatsApp: Kas, Dompet, Akun (COA), Jumatan, Rekap Keuangan.
 *
 * Dimuat otomatis oleh routes/api_mcp.php (glob + sort), dan routes/api_mcp.php
 * sendiri dimuat dari routes/api.php di dalam grup middleware API + prefix '/api'.
 * Karena itu path ditulis lengkap sejak 'v1/...'.
 *
 * Gerbang: `kas.write.admin` = wajib X-Admin-Key + X-Caller-Kontak yang
 * terdaftar sebagai Super Admin (fail-closed) — sama dengan grup
 * /api/v1/masjid/admin/* FR-WA-04 dan sama dengan batas peran halaman web
 * sumber (/admin/kas, /admin/kas_akun, /admin/rekap-keuangan, /admin/jumatan).
 */

use App\Http\Controllers\Api\McpKasApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/masjid/admin')->middleware('kas.write.admin')->group(function () {
    // ---- Kas: daftar transaksi + ubah transaksi ----
    Route::get('/kas', [McpKasApiController::class, 'kasIndex']);
    Route::put('/kas/{id}', [McpKasApiController::class, 'kasUpdate'])->whereNumber('id');

    // ---- Dompet / rekening ----
    Route::get('/dompet', [McpKasApiController::class, 'dompetIndex']);
    Route::post('/dompet', [McpKasApiController::class, 'dompetStore']);
    Route::put('/dompet/{id}', [McpKasApiController::class, 'dompetUpdate'])->whereNumber('id');
    Route::delete('/dompet/{id}', [McpKasApiController::class, 'dompetDestroy'])->whereNumber('id');

    // ---- Akun / COA ----
    Route::get('/akun', [McpKasApiController::class, 'akunIndex']);
    Route::post('/akun', [McpKasApiController::class, 'akunStore']);
    Route::put('/akun/{id}', [McpKasApiController::class, 'akunUpdate'])->whereNumber('id');
    Route::delete('/akun/{id}', [McpKasApiController::class, 'akunDestroy'])->whereNumber('id');

    // ---- Jumatan: rekap infak (otomatis + manual) ----
    Route::get('/jumatan/rekap', [McpKasApiController::class, 'jumatanRekap']);
    Route::post('/jumatan/infak', [McpKasApiController::class, 'jumatanInfakStore']);
    Route::post('/jumatan/hitung-ulang', [McpKasApiController::class, 'jumatanHitungUlang']);

    // ---- Rekap keuangan per kategori/event/dompet ----
    Route::get('/rekap-keuangan', [McpKasApiController::class, 'rekapKeuangan']);
});
