<?php

/**
 * Batch 3 — Zakat & Kategori Mustahik (kontrak MCP Parity 2026-09-23).
 *
 * Berkas ini dimuat otomatis dari routes/api_mcp.php (di-require oleh
 * routes/api.php di dalam prefix '/api'), jadi path di bawah ditulis mulai
 * 'v1/...'.
 *
 * Gerbang peran: `kas.write.admin` = X-Admin-Key + X-Caller-Kontak super_admin
 * terdaftar (fail-closed). Sama seperti halaman panel sumber:
 *   - daftar/direct/tatap-muka/antrean transfer/verifikasi/kuitansi → /admin/zakat/*
 *   - kategori mustahik (CRUD)                                     → /admin/kategori-mustahik
 */

use App\Http\Controllers\Api\McpZakatApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/masjid/admin')->middleware('kas.write.admin')->group(function () {
    // --- Zakat --------------------------------------------------------
    // Daftar zakat + ringkasan (filter: jenis, status_verifikasi, q, tahun, limit)
    Route::get('/zakat', [McpZakatApiController::class, 'index']);

    // Input zakat/infak manual oleh admin (cermin /admin/zakat/direct)
    Route::post('/zakat/direct', [McpZakatApiController::class, 'storeDirect']);

    // Verifikasi / tolak zakat TATAP MUKA (berstatus menunggu → uang tunai masuk kas)
    Route::post('/zakat/tatap-muka/{id}/verifikasi', [McpZakatApiController::class, 'verifikasiTatapMuka']);
    Route::post('/zakat/tatap-muka/{id}/tolak', [McpZakatApiController::class, 'tolakTatapMuka']);

    // Antrean pengajuan transfer untuk ditinjau amil (baca-saja)
    Route::get('/zakat/antrean-transfer', [McpZakatApiController::class, 'antreanTransfer']);

    // Proses verifikasi transfer (valid | ditolak | perlu_tinjauan + catatan)
    Route::post('/zakat/verifikasi/{id}', [McpZakatApiController::class, 'prosesVerifikasi']);

    // Kuitansi PDF siap dikirim ke jemaah (tautan berkas)
    Route::get('/zakat/kuitansi/{id}', [McpZakatApiController::class, 'kuitansi']);

    // --- Kategori Mustahik (CRUD, cermin /admin/kategori-mustahik) -----
    Route::get('/kategori-mustahik', [McpZakatApiController::class, 'kategoriIndex']);
    Route::post('/kategori-mustahik', [McpZakatApiController::class, 'kategoriStore']);
    Route::put('/kategori-mustahik/{id}', [McpZakatApiController::class, 'kategoriUpdate']);
    Route::delete('/kategori-mustahik/{id}', [McpZakatApiController::class, 'kategoriDestroy']);
});
