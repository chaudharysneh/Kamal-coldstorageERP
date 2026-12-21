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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Optional paid remove.bg — if it fails, free local GD remover is used automatically
    'removebg' => [
        'key' => env('REMOVEBG_API_KEY'),
    ],

    // Optional free self-hosted remover (rembg / withoutBG Docker). Example:
    // BG_REMOVAL_URL=http://127.0.0.1:8000/v1/remove-background
    'bg_removal' => [
        'url' => env('BG_REMOVAL_URL'),
    ],

    // Free Personal WhatsApp (local Baileys bridge — unique from other ERPs on same host)
    'whatsapp_session' => [
        'prefix' => env('WHATSAPP_SESSION_PREFIX', 'poojasaman'),
        'url' => env('WHATSAPP_SESSION_URL', env('WHATSAPP_BRIDGE_URL', 'http://127.0.0.1:3001')),
        'secret' => env('WHATSAPP_SESSION_SECRET', env('WHATSAPP_BRIDGE_SECRET', 'wa_session_secret_key_2026')),
        'timeout' => (int) env('WHATSAPP_SESSION_TIMEOUT', 15),
        'socket' => env('WHATSAPP_SESSION_SOCKET', '/tmp/wa_poojasaman.sock'),
        'port' => (int) env('WHATSAPP_SESSION_PORT', 3001),
    ],

];
