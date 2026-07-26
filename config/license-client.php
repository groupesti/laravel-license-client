<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | The license token
    |--------------------------------------------------------------------------
    |
    | The signed license token issued by the server. It can also be supplied at
    | runtime: License::check($token).
    |
    */

    'token' => env('LICENSE_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Offline verification
    |--------------------------------------------------------------------------
    |
    | Public key (PEM or base64) matching the server's signing key, its
    | algorithm (EdDSA/Ed25519 or RS256) and the expected issuer.
    |
    */

    'public_key' => env('LICENSE_PUBLIC_KEY'),
    'algorithm'  => env('LICENSE_ALGORITHM', 'EdDSA'),
    'issuer'     => env('LICENSE_ISSUER'),
    'clock_skew' => (int) env('LICENSE_CLOCK_SKEW', 60),

    /*
    |--------------------------------------------------------------------------
    | Online verification (heartbeat)
    |--------------------------------------------------------------------------
    |
    | Base URL of the licensing server and the validation path. Used only when
    | the token requires online verification. 'fail_open' keeps the license
    | valid within the grace window when the server is unreachable.
    |
    */

    'server_url'    => env('LICENSE_SERVER_URL'),
    'validate_path' => env('LICENSE_VALIDATE_PATH', 'api/v1/license/validate'),
    'device_id'     => env('LICENSE_DEVICE_ID'),
    'timeout'       => (int) env('LICENSE_HTTP_TIMEOUT', 5),
    'fail_open'     => (bool) env('LICENSE_FAIL_OPEN', true),

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Where the last successful heartbeat is stored.
    |
    */

    'cache' => [
        'store' => env('LICENSE_CACHE_STORE'),
        'key'   => env('LICENSE_CACHE_KEY', 'license-client.heartbeat'),
    ],
];
