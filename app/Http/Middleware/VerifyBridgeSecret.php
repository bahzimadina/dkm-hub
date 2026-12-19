<?php

namespace App\Http\Middleware;

use App\Services\SecurityTokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Revisi 2026-10-13 (anti-bocor OTP lintas identitas / kebocoran link login
 * super_admin ke marbot — insiden nyata, lihat skill dkm-hub).
 *
 * Gerbang KHUSUS untuk endpoint yang HANYA boleh dipanggil oleh proses
 * WhatsApp bridge itu sendiri (scripts/whatsapp-bridge/bridge.js), BUKAN oleh
 * AI/MCP/LLM apa pun. Bedanya dengan `kas.key` (X-Admin-Key): kunci di sini
 * (`WA_BRIDGE_SECRET`) TIDAK PERNAH diberikan ke proses MCP/AI — hanya
 * disuntik ke environment proses bridge Node.js. Ini penting karena bridge
 * adalah SATU-SATUNYA pihak yang tahu nomor pengirim WhatsApp asli secara
 * independen dari apa pun yang "diputuskan"/diketik ulang oleh model bahasa.
 *
 * Kalau kunci ini sampai bocor ke AI, seluruh proteksi di endpoint
 * `bridge/request-login` runtuh — JANGAN PERNAH taruh `WA_BRIDGE_SECRET` di
 * `KAS_ADMIN_KEY`, di skill, atau di mana pun yang terbaca oleh proses MCP.
 */
class VerifyBridgeSecret
{
    public function handle(Request $request, Closure $next): Response
    {
        $provided = (string) $request->header('X-Bridge-Secret', '');
        $valid = app(SecurityTokenService::class)->verify(SecurityTokenService::WA_BRIDGE_SECRET, $provided);

        if (! $valid) {
            Log::warning('[VerifyBridgeSecret] Ditolak: X-Bridge-Secret tidak valid.', [
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak. Endpoint ini hanya untuk proses WhatsApp bridge.',
            ], 401);
        }

        return $next($request);
    }
}
