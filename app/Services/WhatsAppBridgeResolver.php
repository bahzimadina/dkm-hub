<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;

/**
 * Resolusi alamat Bridge WhatsApp yang BENAR-BENAR bisa dijangkau.
 *
 * F-UI-9 (audit, 2026-10): WhatsAppBridgeService (dipakai broadcast &
 * reminder) memukul config('masjid.whatsapp.bridge_url') apa adanya
 * (default http://127.0.0.1:3000) tanpa penyesuaian apa pun. Ini GAGAL
 * total kalau Laravel jalan di dalam container Docker, karena
 * "127.0.0.1" di dalam container menunjuk ke container itu sendiri,
 * BUKAN ke host (WSL) tempat bridge WhatsApp sungguhan jalan — jadi
 * broadcast/reminder selalu gagal kirim walau bot online, dan dari
 * sisi pengguna kelihatan "belum terhubung ke Hermes sama sekali".
 *
 * Akar masalah sama persis dengan yang ditemukan di
 * AdminIntegrasiController::bridgeStatus() (status koneksi selalu
 * "offline" walau online) — method ini dipakai bersama supaya kedua
 * tempat konsisten memakai cara yang sama untuk menjangkau bridge:
 * 1. Coba base URL apa adanya (benar kalau app TIDAK di Docker).
 * 2. Kalau base-nya loopback dan gagal, coba host.docker.internal
 *    dengan header Host dipalsukan jadi 127.0.0.1 (bridge menolak
 *    Host header non-loopback demi keamanan — "Invalid Host header.
 *    Bridge accepts loopback hosts only.").
 */
class WhatsAppBridgeResolver
{
    /**
     * Base URL bridge yang terbukti bisa dijangkau, dicache 5 menit.
     * Jangan dipakai untuk endpoint yang butuh respons cepat/sinkron
     * ketat — ini melakukan 1 request /health ekstra saat cache kosong.
     */
    public static function resolveBaseUrl(): string
    {
        $configured = (string) config('masjid.whatsapp.bridge_url', 'http://127.0.0.1:3000');

        return Cache::remember('whatsapp_bridge_resolved_base', 300, function () use ($configured) {
            if (self::reachable($configured)) {
                return $configured;
            }

            $host = parse_url($configured, PHP_URL_HOST);
            if (in_array($host, ['127.0.0.1', 'localhost'], true)) {
                $viaDocker = preg_replace('#//(127\.0\.0\.1|localhost)#', '//host.docker.internal', $configured, 1);
                if ($viaDocker && self::reachable($viaDocker, hostHeaderOverride: '127.0.0.1')) {
                    return $viaDocker;
                }
            }

            // Tidak ada yang terjangkau — kembalikan apa adanya supaya
            // pesan error pemanggil tetap informatif (bukan silently wrong URL).
            return $configured;
        });
    }

    /**
     * Apakah base URL ini perlu header Host dipalsukan jadi 127.0.0.1
     * (kasus host.docker.internal yang lolos dari resolveBaseUrl()).
     */
    public static function needsLoopbackHostHeader(string $base): bool
    {
        return parse_url($base, PHP_URL_HOST) === 'host.docker.internal';
    }

    /** Buat PendingRequest siap pakai (timeout + header Host kalau perlu). */
    public static function request(int $timeoutSeconds = 10): PendingRequest
    {
        $base = self::resolveBaseUrl();
        $req = Http::timeout($timeoutSeconds)->baseUrl(rtrim($base, '/'));

        if (self::needsLoopbackHostHeader($base)) {
            $req = $req->withHeaders(['Host' => '127.0.0.1']);
        }

        return $req;
    }

    protected static function reachable(string $base, ?string $hostHeaderOverride = null): bool
    {
        try {
            $req = Http::timeout(4);
            if ($hostHeaderOverride) {
                $req = $req->withHeaders(['Host' => $hostHeaderOverride]);
            }
            $res = $req->get(rtrim($base, '/') . '/health');

            return $res->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }
}
