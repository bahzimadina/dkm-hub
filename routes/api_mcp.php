<?php

/**
 * Rute API tambahan untuk bot WhatsApp / klien MCP (paritas fitur panel & marbot).
 *
 * Setiap modul menaruh rutenya di berkas terpisah di folder ini supaya
 * beberapa orang/agen bisa bekerja paralel tanpa berebut routes/api.php:
 *
 *   routes/api_mcp/01_pengaturan.php   -> pengaturan, pengguna, jemaah mukim, integrasi, dashboard
 *   routes/api_mcp/02_kas.php          -> kas (daftar/ubah), dompet, akun (COA), jumatan/infak, rekap keuangan
 *   routes/api_mcp/03_zakat.php        -> zakat (daftar/direct/verifikasi/tatap muka/kuitansi), kategori mustahik
 *   routes/api_mcp/04_kurban.php       -> kurban (verifikasi/status/edit/kupon), reminder, broadcast, dokumentasi agenda
 *
 * Berkas ini dimuat dari routes/api.php (di dalam grup middleware API + prefix
 * /api), jadi rute di bawah ini cukup menulis path relatif tanpa prefix 'api'.
 */

$berkas = glob(__DIR__ . '/api_mcp/*.php') ?: [];

sort($berkas);

foreach ($berkas as $file) {
    require $file;
}
