<?php

declare(strict_types=1);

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

    // Cloudflare automation for school domains (D-166, D-220). The token, account and tunnel are platform settings
    // (`platform.cloudflare.*`, env CLOUDFLARE_API_TOKEN / _ACCOUNT_ID / _TUNNEL_ID). `fake` binds an in-memory
    // Cloudflare client and DNS resolver, honoured only in local and testing (browser tests). `origin` is the tunnel
    // service of the app (e.g. http://127.0.0.1:8150); empty: copied from the central host's ingress rule.
    'cloudflare' => [
        'fake' => (bool) env('CLOUDFLARE_FAKE', false),
        'origin' => env('CLOUDFLARE_TUNNEL_ORIGIN'),
        'timeout' => 15,
    ],

    // Cloudflare Turnstile on public forms (D-240). The keys are platform settings (`platform.turnstile.*`, env
    // TURNSTILE_SITE_KEY / TURNSTILE_SECRET_KEY). `fake` binds a verifier that passes every token but `fail`,
    // honoured only in local and testing. `timeout` is in seconds.
    'turnstile' => [
        'fake' => (bool) env('TURNSTILE_FAKE', false),
        'timeout' => 5,
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
