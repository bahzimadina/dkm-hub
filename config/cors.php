<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Sebelum file ini ada, Laravel memakai default bawaan framework:
    | allowed_origins => ['*'] (wildcard) untuk path api/* dan
    | sanctum/csrf-cookie -- ini temuan pentest 22-23 Okt 2026 (Temuan #8).
    |
    | App ini adalah aplikasi Blade monolitik (web + api/* disajikan dari
    | domain yang sama), jadi permintaan browser yang sah selalu same-origin
    | dan TIDAK PERNAH memicu CORS preflight sama sekali. Integrasi lain
    | (bridge WhatsApp/MCP, dll) pakai header rahasia kustom (X-Admin-Key,
    | bridge secret -- lihat VerifyBridgeSecret) dan dipanggil server-ke-server,
    | bukan dari browser, jadi tidak tunduk pada CORS browser.
    |
    | Karena tidak ada kebutuhan cross-origin browser yang diketahui,
    | allowed_origins dikosongkan (bukan wildcard). Kalau nanti ada frontend
    | terpisah (domain lain) yang butuh akses api/* lewat browser, tambahkan
    | origin spesifiknya di sini -- JANGAN kembalikan ke '*'.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
