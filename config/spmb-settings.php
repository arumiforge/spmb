<?php

declare(strict_types=1);

/*
 * Environment variables that override settings of the catalogue (App\Platform\Settings\SettingsCatalogue, rewrite
 * plan §5, F-005). A setting whose definition names an `env` variable reads it from this map. The values are read
 * here, in a config file, so they still work when the configuration is cached (`env()` returns null outside config
 * files then). A variable that is unset or empty does not override anything. Every `env` name of the catalogue
 * must be listed here (a test checks it).
 */
return [
    'env' => [
        'AI_ENABLED' => env('AI_ENABLED'),

        'MAIL_MAILER' => env('MAIL_MAILER'),
        'MAIL_SCHEME' => env('MAIL_SCHEME'),
        'MAIL_HOST' => env('MAIL_HOST'),
        'MAIL_PORT' => env('MAIL_PORT'),
        'MAIL_USERNAME' => env('MAIL_USERNAME'),
        'MAIL_PASSWORD' => env('MAIL_PASSWORD'),
        'MAIL_FROM_ADDRESS' => env('MAIL_FROM_ADDRESS'),
        'MAIL_FROM_NAME' => env('MAIL_FROM_NAME'),

        'CLOUDFLARE_API_TOKEN' => env('CLOUDFLARE_API_TOKEN'),
        'CLOUDFLARE_ACCOUNT_ID' => env('CLOUDFLARE_ACCOUNT_ID'),
        'CLOUDFLARE_TUNNEL_ID' => env('CLOUDFLARE_TUNNEL_ID'),

        'STORAGE_DRIVER' => env('STORAGE_DRIVER'),
        'STORAGE_ENDPOINT' => env('STORAGE_ENDPOINT'),
        'STORAGE_REGION' => env('STORAGE_REGION'),
        'STORAGE_BUCKET' => env('STORAGE_BUCKET'),
        'STORAGE_ACCESS_KEY_ID' => env('STORAGE_ACCESS_KEY_ID'),
        'STORAGE_SECRET_ACCESS_KEY' => env('STORAGE_SECRET_ACCESS_KEY'),

        'TURNSTILE_SITE_KEY' => env('TURNSTILE_SITE_KEY'),
        'TURNSTILE_SECRET_KEY' => env('TURNSTILE_SECRET_KEY'),

        'PDF_GOTENBERG_URL' => env('PDF_GOTENBERG_URL'),

        'BACKUP_PGBACKREST_STANZA' => env('BACKUP_PGBACKREST_STANZA'),
        'BACKUP_R2_BUCKET' => env('BACKUP_R2_BUCKET'),
    ],

    /*
     * How long the stored settings of one school stay in the (per-school) cache. Every write clears them.
     */
    'cache_seconds' => 86400,
];
