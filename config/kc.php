<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Payload signature verification
    |--------------------------------------------------------------------------
    | Controls the HMAC-SHA256 request-signing layer (VerifySignature middleware).
    */
    'signature' => [
        // Max clock skew / replay window, in seconds. Nonces live in Redis this long.
        'tolerance_seconds' => (int) env('KC_SIGNATURE_TOLERANCE', 300),

        // Optional single dev client, resolved before the api_clients table.
        'dev_key' => env('KC_SIGNATURE_DEV_KEY'),
        'dev_secret' => env('KC_SIGNATURE_DEV_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin portal
    |--------------------------------------------------------------------------
    | The admin login lives at a non-guessable path rather than /admin.
    */
    'admin' => [
        'login_path' => env('KC_ADMIN_LOGIN_PATH', 'control-center'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Object storage (Cloudflare R2 / S3-compatible)
    |--------------------------------------------------------------------------
    */
    'storage' => [
        'disk' => env('KC_STORAGE_DISK', 'r2'),
        'public_base_url' => env('KC_STORAGE_PUBLIC_URL'),
    ],
];
