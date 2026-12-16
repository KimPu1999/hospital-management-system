<?php

return [
    'stateful' => array_filter(explode(',', (string) env('SANCTUM_STATEFUL_DOMAINS', 'localhost,localhost:3000,localhost:3001,localhost:3002,127.0.0.1:3000,127.0.0.1:3001,127.0.0.1:3002'))),
    'guard' => ['web'],
    'expiration' => env('SANCTUM_TOKEN_EXPIRATION', 480),
    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),
    'middleware' => ['authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class, 'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class, 'validate_csrf_token' => Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class],
];
