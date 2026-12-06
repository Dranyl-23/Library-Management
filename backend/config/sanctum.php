<?php

use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;

return [

    /*
    |--------------------------------------------------------------------------
    | Stateless Bearer Token Mode
    |--------------------------------------------------------------------------
    |
    | Folio deploys the Vue 3 SPA and Laravel REST API independently and
    | authenticates exclusively with short-lived Sanctum Personal Access Tokens
    | (see docs/adr/0001-sanctum-bearer-token-auth.md). Stateful cookie guards
    | and CSRF-cookie routes are deliberately disabled to avoid mixing modes.
    |
    */

    'stateful' => [],

    'guard' => [],

    'routes' => false,

    /*
    |--------------------------------------------------------------------------
    | Expiration Minutes
    |--------------------------------------------------------------------------
    |
    | Controls how many minutes an issued Personal Access Token remains valid.
    | Default: 480 minutes (8 hours).
    |
    */

    'expiration' => (static function (): int {
        $raw = env('SANCTUM_TOKEN_EXPIRATION');
        if ($raw === null || $raw === '' || ! is_numeric($raw) || (int) $raw <= 0) {
            return 480;
        }

        return (int) $raw;
    })(),

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', 'lc_'),

    'middleware' => [
        'authenticate_session' => AuthenticateSession::class,
        'encrypt_cookies' => EncryptCookies::class,
        'validate_csrf_token' => ValidateCsrfToken::class,
    ],

];
