<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    // RajaOngkir Komerce V2. Paket Starter = 100 hit per hari untuk SEMUA endpoint, jadi hasil dicache.
    'rajaongkir' => [
        'key' => env('RAJAONGKIR_API_KEY'),
        'base_url' => env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'),
        'daily_quota' => (int) env('RAJAONGKIR_DAILY_QUOTA', 100),
    ],

    // Cloudflare: token hanya hidup dari IP VPS (filter IP), dipakai untuk purge cache sesudah deploy
    'cloudflare' => [
        'token' => env('CF_API_TOKEN'),
        'zone_id' => env('CF_ZONE_ID'),
    ],

    // Firebase Cloud Messaging (push ke tiga app Android, App\Support\Fcm): file JSON service account project
    // teh-erma-snack, di luar git dan di luar folder publik. Tanpa file ini push dilewati tanpa error.
    'fcm' => [
        'kredensial' => env('FCM_KREDENSIAL', storage_path('app/private/firebase/teh-erma-snack-adminsdk.json')),
    ],

];
