<?php

declare(strict_types=1);

/*
 * Laravel Horizon (D-199, D-221): the queue workers of the `horizon` container and the dashboard at `/horizon`.
 *
 * - The dashboard is served on the FIRST central host only (App\Providers\HorizonServiceProvider sets `domain`
 *   from DomainSchoolFinder::centralHosts() before Horizon registers its routes), for Platform Admins only.
 * - Keys live on the `default` Valkey connection under their own prefix, next to the queues.
 * - The queues of rewrite plan §2.4 on two supervisors: `spmb-users` (high, default, messages, pdf; balanced
 *   automatically) and `spmb-background` (provisioning, maintenance, low; in that order, one worker by default).
 *   No notifications or mail: alerts come from the ops panels (D-198).
 */
return [
    'name' => env('HORIZON_NAME', 'SPMB'),

    // Set at runtime to the first central host (App\Providers\HorizonServiceProvider); never null on a server.
    'domain' => null,

    'path' => 'horizon',

    'use' => env('REDIS_QUEUE_CONNECTION', 'default'),

    'prefix' => env('HORIZON_PREFIX', 'spmb:'.env('APP_ENV', 'local').':horizon:'),

    // Sign-in on the central host, then Horizon::auth (Platform Admins only).
    'middleware' => ['web', 'central', 'auth:platform'],

    // Seconds a job may wait before Horizon raises a LongWaitDetected event (logged; no notification is sent).
    'waits' => [
        'redis:high' => 30,
        'redis:default' => 60,
        'redis:messages' => 120,
        'redis:pdf' => 120,
        'redis:provisioning' => 300,
        'redis:maintenance' => 600,
        'redis:low' => 900,
    ],

    // Minutes jobs are kept in Horizon's lists.
    'trim' => [
        'recent' => 60,
        'pending' => 60,
        'completed' => 60,
        'recent_failed' => 10080,
        'failed' => 10080,
        'monitored' => 1440,
    ],

    'silenced' => [],

    'silenced_tags' => [],

    'metrics' => [
        'trim_snapshots' => [
            'job' => 24,
            'queue' => 24,
        ],
    ],

    'fast_termination' => false,

    // MB of the master process before it restarts.
    'memory_limit' => (int) env('HORIZON_MASTER_MEMORY', 64),

    'defaults' => [
        // Users first (D-199): deadline work, messages and PDFs, balanced automatically between the four queues.
        'spmb-users' => [
            'connection' => 'redis',
            'queue' => ['high', 'default', 'messages', 'pdf'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'minProcesses' => 1,
            'maxProcesses' => (int) env('HORIZON_MAX_PROCESSES', 5),
            'balanceMaxShift' => 1,
            'balanceCooldown' => 3,
            'maxTime' => 3600,
            'maxJobs' => 1000,
            'memory' => (int) env('HORIZON_WORKER_MEMORY', 128),
            'tries' => 3,
            // Below the queue's retry_after (config/queue.php, 90 s), so a slow job is not run twice.
            'timeout' => (int) env('HORIZON_TIMEOUT', 80),
            'nice' => 0,
        ],
        // Background work in priority order on its own small pool, so it never takes the users' workers.
        'spmb-background' => [
            'connection' => 'redis',
            'queue' => ['provisioning', 'maintenance', 'low'],
            'balance' => false,
            'minProcesses' => 1,
            'maxProcesses' => (int) env('HORIZON_BACKGROUND_PROCESSES', 1),
            'maxTime' => 3600,
            'maxJobs' => 1000,
            'memory' => (int) env('HORIZON_WORKER_MEMORY', 128),
            'tries' => 3,
            'timeout' => (int) env('HORIZON_TIMEOUT', 80),
            'nice' => 5,
        ],
    ],

    // Every environment uses the defaults; the sizes come from app.env.
    'environments' => [
        '*' => [
            'spmb-users' => [],
            'spmb-background' => [],
        ],
    ],

    'watch' => [
        'app',
        'bootstrap',
        'config/**/*.php',
        'database/**/*.php',
        'routes',
        'composer.lock',
        '.env',
    ],
];
