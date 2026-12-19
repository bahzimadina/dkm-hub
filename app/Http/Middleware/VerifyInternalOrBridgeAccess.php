<?php

namespace App\Http\Middleware;

use App\Services\SecurityTokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gerbang untuk endpoint "pra-peran" (dipanggil SEBELUM peran pemanggil
 * diketahui, mis. cek peran by kontak) yang TIDAK bisa digerbangi RBAC biasa
 * tapi TETAP tidak boleh publik tanpa syarat apa pun.
 *
 * Audit keamanan 2026-10-17 menemukan `GET /v1/masjid/user-role?kontak=...`
 * bisa dipanggil SIAPA PUN tanpa kredensial apa pun untuk mengecek peran
 * (termasuk status super_admin) nomor telepon MANA PUN yang diminta —
 * risiko rekon untuk social engineering/phishing bertarget ke admin masjid.
 * Endpoint ini tidak bisa digerbangi X-Admin-Key SAJA (lihat `kas.write.admin`)
 * karena bridge WhatsApp (proses Node, tidak pernah memegang kunci admin)
 * JUGA butuh memanggilnya untuk tahu peran pengirim sebelum membalas.
 *
 * Solusi: terima kredensial dari SALAH SATU dari dua pihak yang memang sudah
 * dipercaya di sistem ini, tanpa menambah rahasia baru:
 * - `X-Admin-Key` (`KAS_ADMIN_KEY`) — disuntik OTOMATIS oleh
 *   `DkmHub::kirim()` di SETIAP panggilan tool MCP/AI in-process (lihat file
 *   itu), jadi AI/Hermes tetap bisa pakai tanpa perubahan apa pun.
 * - `X-Bridge-Secret` (`WA_BRIDGE_SECRET`) — sudah dipegang proses bridge
 *   WhatsApp Node.js untuk endpoint bridge-only lain (`bridge/request-login`,
 *   lihat `VerifyBridgeSecret`), dipakai juga di sini untuk alasan yang sama.
 *
 * Siapa pun di luar DUA proses tepercaya ini (termasuk request HTTP acak dari
 * internet yang tidak tahu salah satu kunci) ditolak 401 — tidak lagi publik
 * tanpa syarat.
 */
class VerifyInternalOrBridgeAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $svc = app(SecurityTokenService::class);

        $adminKeyDiberikan = (string) $request->header('X-Admin-Key', '');
        $bridgeSecretDiberikan = (string) $request->header('X-Bridge-Secret', '');

        $lolosAdminKey = $svc->verify(SecurityTokenService::KAS_ADMIN_KEY, $adminKeyDiberikan);
        $lolosBridgeSecret = $svc->verify(SecurityTokenService::WA_BRIDGE_SECRET, $bridgeSecretDiberikan);

        if (! $lolosAdminKey && ! $lolosBridgeSecret) {
            Log::warning('[VerifyInternalOrBridgeAccess] Ditolak: tidak ada kredensial valid.', [
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak. Endpoint ini hanya untuk proses internal/bridge.',
            ], 401);
        }

        return $next($request);
    }
}
