<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Rute khusus PENGUJIAN (scaffolding respons/RBAC + jalur bot lama
            // pra-MCP) — hanya dimuat saat APP_ENV=testing sehingga produksi
            // tidak mengekspos rute tanpa konsumen (F0, 2026-09-28).
            if (app()->environment('testing')) {
                Route::middleware('api')->prefix('api')->group(base_path('routes/testing.php'));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Webhook WhatsApp (FR-WA-02) dipanggil dari luar (bot/gateway),
        // bukan dari browser → bebas CSRF.
        $middleware->validateCsrfTokens(except: [
            'whatsapp/inbound',
            'whatsapp/faq',
            // Endpoint publik pembuat transaksi (dipanggil bot/webhook/eksternal)
            'api/zakat/transfer/ajukan',   // FR-ZKT-03
            'api/kurban/pendaftaran',      // FR-KRB-02
        ]);

        // Akses via ngrok (HTTPS di edge, HTTP ke localhost): percaya header
        // X-Forwarded-* dari ngrok client lokal agar url()/asset() menghasilkan
        // https:// (mencegah Mixed Content di halaman admin).
        //
        // PRODUKSI (audit 2026-10-17): `at: '*'` percaya X-Forwarded-For dari
        // SIAPA PUN termasuk klien langsung -- di belakang reverse proxy asli
        // (nginx/Cloudflare/load balancer) ini artinya penyerang bisa SPOOF IP
        // asal lewat header itu sendiri (bypass rate-limit per-IP, bikin log
        // audit salah catat IP). Set env TRUSTED_PROXIES ke IP/CIDR reverse
        // proxy yang sebenarnya (mis. IP internal load balancer perusahaan)
        // begitu pindah ke infra produksi -- JANGAN biarkan '*' di produksi
        // kalau ada reverse proxy publik di depannya. Default tetap '*' biar
        // dev/ngrok/Sail tidak berubah perilaku.
        $trustedProxies = env('TRUSTED_PROXIES', '*');
        $middleware->trustProxies(at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies)));

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'kas.write' => \App\Http\Middleware\EnsureKasWriteAccess::class,
            'kas.write.admin' => \App\Http\Middleware\EnsureKasWriteAccess::class . ':admin',
            // FR-WA-05: tulis kas TUNAI dari chat — super_admin atau marbot terdaftar.
            'kas.write.tunai' => \App\Http\Middleware\EnsureKasWriteAccess::class . ':tunai',
            // D4 (temuan owner, 2026-10-15): tulis data mustahik (tambah/ubah) dari chat —
            // super_admin atau marbot terdaftar, konsisten dgn akses web /posko/mustahik.
            'kas.write.marbot' => \App\Http\Middleware\EnsureKasWriteAccess::class . ':marbot',
            'kas.key' => \App\Http\Middleware\EnsureKasWriteAccess::class . ':keyonly',
            // Revisi 2026-10-13: endpoint bridge-only (anti-bocor OTP lintas identitas).
            'bridge.secret' => \App\Http\Middleware\VerifyBridgeSecret::class,
            // Revisi 2026-10-17: endpoint "pra-peran" (cek peran by kontak) —
            // bukan publik tanpa syarat lagi, tapi terima X-Admin-Key ATAU
            // X-Bridge-Secret (dua pihak tepercaya yang memang harus bisa
            // memanggilnya sebelum peran pemanggil diketahui).
            'internal.or.bridge' => \App\Http\Middleware\VerifyInternalOrBridgeAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
