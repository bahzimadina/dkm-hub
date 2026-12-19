<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // FR-WA-01 (Revisi v1.1): kunci yang wajib dikirim bot (header X-Admin-Key)
    // untuk semua operasi TULIS kas. Marbot hanya boleh membaca info kas.
    'kas_admin_key' => env('KAS_ADMIN_KEY', ''),

    // Revisi 2026-10-13 (anti-bocor OTP lintas identitas): kunci TERPISAH,
    // HANYA dipegang oleh proses WhatsApp bridge (scripts/whatsapp-bridge),
    // dipakai untuk endpoint `v1/masjid/bridge/request-login`. Bridge tahu
    // nomor pengirim WA yang TERVERIFIKASI langsung dari Baileys (bukan dari
    // argumen yang diketik ulang oleh LLM) — jadi endpoint ini bisa percaya
    // body `kontak` tanpa bergantung pada kejujuran AI membaca konteks.
    // Sengaja beda dari kas_admin_key: kunci ini TIDAK boleh dipegang AI/MCP,
    // supaya LLM tidak bisa memanggil endpoint ini mengatasnamakan nomor lain.
    'wa_bridge_secret' => env('WA_BRIDGE_SECRET', ''),

];
