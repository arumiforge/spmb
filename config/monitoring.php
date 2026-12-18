<?php

declare(strict_types=1);

/*
 * Browser error reports (`POST /errors`, D-198, D-222): scrubbed like server errors and forwarded to GlitchTip's
 * project `spmb-browser`. Without a DSN a report is accepted (204) and dropped.
 */
return [
    'browser_dsn' => env('SENTRY_BROWSER_DSN'),

    // Reports per minute from one IP address, per host.
    'browser_per_minute' => (int) env('SENTRY_BROWSER_PER_MINUTE', 10),

    // Shown on the "Kondisi server" page (configured or not, never the values). Nightly dumps are made by the
    // `spmb backup` command on the server (D-216); WAL archiving to R2 comes in stage S4.
    'backup' => [
        'pgbackrest_stanza' => env('BACKUP_PGBACKREST_STANZA'),
        'r2_bucket' => env('BACKUP_R2_BUCKET'),
    ],
];
