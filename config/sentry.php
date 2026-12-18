<?php

declare(strict_types=1);

use App\Monitoring\SentryScrubber;

/*
 * Error reports to SIGRAK's GlitchTip through the Sentry SDK (D-198, D-222). Without a DSN nothing is sent (tests,
 * local work). No personal data: no default PII, no request bodies, no SQL bindings, and every event and breadcrumb
 * goes through App\Monitoring\SentryScrubber. Browser errors arrive through `POST /errors` and use their own DSN
 * (config/monitoring.php, project `spmb-browser`). Every key here goes to the SDK, which refuses unknown ones.
 */
return [
    'dsn' => env('SENTRY_LARAVEL_DSN'),

    'release' => env('SENTRY_RELEASE'),

    'environment' => env('SENTRY_ENVIRONMENT'),

    'sample_rate' => (float) env('SENTRY_SAMPLE_RATE', 1.0),

    // 0 (default) switches tracing off completely.
    'traces_sample_rate' => (float) env('SENTRY_TRACES_SAMPLE_RATE', 0) > 0 ? (float) env('SENTRY_TRACES_SAMPLE_RATE') : null,

    'profiles_sample_rate' => null,

    'send_default_pii' => false,

    'max_request_body_size' => 'never',

    'enable_logs' => false,

    'enable_metrics' => false,

    // Scrubbers as 'Class::method' strings: closures cannot be stored by `config:cache`.
    'before_send' => SentryScrubber::class.'::beforeSend',

    'before_send_transaction' => SentryScrubber::class.'::beforeSend',

    'before_breadcrumb' => SentryScrubber::class.'::beforeBreadcrumb',

    'ignore_transactions' => [
        '/up',
        '/kesehatan',
        '/^\/horizon(\/|$)/',
    ],

    'breadcrumbs' => [
        'logs' => true,
        'cache' => false,
        'livewire' => false,
        'sql_queries' => true,
        'sql_bindings' => false,
        'queue_info' => true,
        'command_info' => true,
        'http_client_requests' => true,
        'notifications' => false,
    ],

    'crons' => [
        'monitor_scheduled_tasks' => false,
        'exclude_scheduled_tasks' => [],
    ],

    'tracing' => [
        'queue_job_transactions' => true,
        'queue_jobs' => true,
        'sql_queries' => true,
        'sql_bindings' => false,
        'sql_origin' => true,
        'sql_origin_threshold_ms' => 100,
        'views' => false,
        'livewire' => false,
        'http_client_requests' => true,
        'http_client_requests_origin' => false,
        'http_client_requests_origin_threshold_ms' => 250,
        'cache' => false,
        'redis_commands' => false,
        'redis_origin' => false,
        'notifications' => false,
        'missing_routes' => false,
        'continue_after_response' => true,
        'gen_ai' => false,
        'default_integrations' => true,
    ],

    // The checklist of the SDK's setup hint is done (D-222): no hint on artisan or test output.
    'agent_setup_complete' => true,
];
