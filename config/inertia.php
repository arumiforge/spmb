<?php

declare(strict_types=1);

/*
 * Inertia (D-140). Server-side rendering runs only for routes with the `ssr` middleware (public pages, D-142;
 * the switch is registered in bootstrap/app.php): the `ssr` service renders bootstrap/ssr/ssr.js
 * (`pnpm run build`). When it is absent, down or slower than the timeout, the page renders in the browser.
 */
return [
    'ssr' => [
        'enabled' => (bool) env('INERTIA_SSR_ENABLED', true),
        'runtime' => env('INERTIA_SSR_RUNTIME', 'node'),
        'ensure_runtime_exists' => false,
        'url' => env('INERTIA_SSR_URL', 'http://127.0.0.1:13714'),
        'hot_url' => env('INERTIA_SSR_HOT_URL'),

        // Seconds to connect and to answer before the page falls back to rendering in the browser.
        'timeout' => (float) env('INERTIA_SSR_TIMEOUT', 1.5),

        // Skip the SSR request when the bundle is not built (tests, fresh checkouts).
        'ensure_bundle_exists' => (bool) env('INERTIA_SSR_ENSURE_BUNDLE_EXISTS', true),
        'bundle' => base_path('bootstrap/ssr/ssr.js'),

        'throw_on_error' => (bool) env('INERTIA_SSR_THROW_ON_ERROR', false),
    ],

    'pages' => [
        'ensure_pages_exist' => false,
        'paths' => [
            resource_path('js/pages'),
            app_path('Modules'),
        ],
        'extensions' => ['tsx'],
    ],

    'testing' => [
        // Page components are built by the frontend; PHP tests check the page name and props only.
        'ensure_pages_exist' => false,
    ],

    'expose_shared_prop_keys' => true,

    'store_previous_url' => false,

    'history' => [
        'encrypt' => (bool) env('INERTIA_ENCRYPT_HISTORY', false),
    ],

    'devtools' => [
        'enabled' => env('INERTIA_DEVTOOLS_ENABLED', false),
        'except' => ['telescope*', 'horizon*', '_inertia/devtools*'],
        'storage' => [
            'path' => storage_path('inertia-devtools'),
            'ttl' => (int) env('INERTIA_DEVTOOLS_TTL_HOURS', 24),
            'prune_interval' => (int) env('INERTIA_DEVTOOLS_PRUNE_INTERVAL_SECONDS', 300),
            'limit' => (int) env('INERTIA_DEVTOOLS_LIMIT', 100),
        ],
        'middleware' => ['web'],
        'gate' => env('INERTIA_DEVTOOLS_GATE'),
        'redact' => [
            'keys' => [
                'password', 'password_confirmation', 'current_password', 'token', '_token', 'access_token',
                'refresh_token', 'secret', 'client_secret', 'api_key', 'nik', 'nisn', 'no_kk',
            ],
            'headers' => ['cookie', 'set-cookie', 'authorization', 'proxy-authorization', 'x-xsrf-token', 'x-csrf-token'],
        ],
    ],

    'preserve_big_integers' => (bool) env('INERTIA_PRESERVE_BIG_INTEGERS', false),
];
