<?php

declare(strict_types=1);

return [
    'stateful' => array_values(array_unique(array_filter(array_map(
        static fn (string $domain): string => trim($domain),
        explode(',', (string) env('SANCTUM_STATEFUL_DOMAINS', 'localhost,127.0.0.1,::1'))
    )))),
    'guard' => ['web'],
    'expiration' => (int) env('MATIGO_TOKEN_EXPIRATION_MINUTES', 480),
    'token_prefix' => (string) env('SANCTUM_TOKEN_PREFIX', ''),
    'middleware' => [
        'authenticate_session' => Laravel\Sanctum\Http\Middleware\AuthenticateSession::class,
        'encrypt_cookies' => Illuminate\Cookie\Middleware\EncryptCookies::class,
        'validate_csrf_token' => Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    ],
];
