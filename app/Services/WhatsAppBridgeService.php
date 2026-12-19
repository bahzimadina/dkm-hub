<?php

namespace App\Services;

use RuntimeException;

/**
 * Klien HTTP Bridge WhatsApp (Baileys) — satu-satunya jembatan kirim
 * pesan keluar Laravel → WhatsApp.
 *
 * Alamat bridge diambil otomatis dari config/masjid.php (default
 * http://127.0.0.1:3000); TIDAK ada kolom isian admin untuk ini.
 *
 * F-UI-9 (audit): dulu panggil Http::...->get(baseUrl()...) langsung,
 * yang GAGAL dari dalam container Docker (127.0.0.1 container != host)
 * — broadcast & reminder otomatis selalu gagal walau bot online. Sekarang
 * lewat WhatsAppBridgeResolver yang otomatis coba host.docker.internal
 * dengan header Host dipalsukan kalau base URL biasa tidak terjangkau.
 *
 * Endpoint yang dipakai:
 *  - POST /send        → kirim teks ke chatId (grup @g.us / pribadi @lid)
 *  - GET  /chat/:id    → metadata grup + daftar peserta (@lid)
 */
class WhatsAppBridgeService
{
    /**
     * Kirim pesan teks. Sukses → kembalikan messageId; gagal → throw.
     */
    public function sendText(string $chatId, string $message): array
    {
        $response = WhatsAppBridgeResolver::request(15)->post('/send', [
            'chatId'  => $chatId,
            'message' => $message,
        ]);

        $body = $response->json() ?? [];

        if (! $response->successful() || ($body['success'] ?? false) !== true) {
            throw new RuntimeException('Bridge /send gagal: HTTP ' . $response->status());
        }

        return [
            'messageId' => (string) ($body['messageId'] ?? ($body['messageIds'][0] ?? '')),
        ];
    }

    /**
     * Ambil metadata grup + daftar peserta (ID @lid). Gagal → throw.
     *
     * @return array{name:string,is_group:bool,participants:array<int,string>}
     */
    public function fetchGroup(string $groupJid): array
    {
        $response = WhatsAppBridgeResolver::request(10)->get('/chat/' . urlencode($groupJid));
        $body = $response->json() ?? [];

        if (! $response->successful() || ! isset($body['participants']) || ! is_array($body['participants'])) {
            throw new RuntimeException('Bridge /chat gagal: HTTP ' . $response->status());
        }

        return [
            'name'         => (string) ($body['name'] ?? $groupJid),
            'is_group'     => (bool) ($body['isGroup'] ?? true),
            'participants' => array_values(array_filter(array_map('strval', $body['participants']))),
        ];
    }
}
