<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for database operations. This is
    | the connection which will be utilized unless another connection
    | is explicitly specified when you execute a query / statement.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Database connections (docs/rewrite-plan.md §2.2, D-165)
    |--------------------------------------------------------------------------
    |
    | central   spmb_central: schools, domains, plans, platform admins (the default connection)
    | reference spmb_reference: shared read-only reference lists (regions, schools)
    | tenant    one database per school (spmb_s_<slug>); the database name is set by the school switch task,
    |           never from env. Credentials are shared by all schools of an environment.
    |
    */

    'default' => env('DB_CONNECTION', 'central'),

    'connections' => [

        'central' => [
            'driver' => 'pgsql',
            'url' => env('CENTRAL_DB_URL'),
            'host' => env('CENTRAL_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('CENTRAL_DB_PORT', env('DB_PORT', '5432')),
            'database' => env('DB_DATABASE', 'spmb_central'),
            'username' => env('CENTRAL_DB_USERNAME', env('DB_USERNAME', 'spmb')),
            'password' => env('CENTRAL_DB_PASSWORD', env('DB_PASSWORD', '')),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
        ],

        'reference' => [
            'driver' => 'pgsql',
            'url' => env('REFERENCE_DB_URL'),
            'host' => env('REFERENCE_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('REFERENCE_DB_PORT', env('DB_PORT', '5432')),
            'database' => env('REFERENCE_DB_DATABASE', 'spmb_reference'),
            'username' => env('REFERENCE_DB_USERNAME', env('DB_USERNAME', 'spmb')),
            'password' => env('REFERENCE_DB_PASSWORD', env('DB_PASSWORD', '')),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
        ],

        // The owner of the reference database: only `php artisan referensi:import` writes through it (D-211); the
        // application reads through `reference`. Falls back to the reference credentials where both are the same.
        'reference_owner' => [
            'driver' => 'pgsql',
            'url' => env('REFERENCE_OWNER_DB_URL'),
            'host' => env('REFERENCE_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('REFERENCE_DB_PORT', env('DB_PORT', '5432')),
            'database' => env('REFERENCE_DB_DATABASE', 'spmb_reference'),
            'username' => env('REFERENCE_OWNER_DB_USERNAME', env('REFERENCE_DB_USERNAME', env('DB_USERNAME', 'spmb'))),
            'password' => env('REFERENCE_OWNER_DB_PASSWORD', env('REFERENCE_DB_PASSWORD', env('DB_PASSWORD', ''))),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
        ],

        'tenant' => [
            'driver' => 'pgsql',
            'url' => env('TENANT_DB_URL'),
            'host' => env('TENANT_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('TENANT_DB_PORT', env('DB_PORT', '5432')),
            'database' => null,
            'username' => env('TENANT_DB_USERNAME', env('DB_USERNAME', 'spmb')),
            'password' => env('TENANT_DB_PASSWORD', env('DB_PASSWORD', '')),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
        ],

        // Cluster-level work (CREATE/DROP DATABASE, advisory locks of provisioning): the `postgres` database of the
        // central cluster, with the central credentials (D-178, closed in R2).
        'maintenance' => [
            'driver' => 'pgsql',
            'url' => env('MAINTENANCE_DB_URL'),
            'host' => env('CENTRAL_DB_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => env('CENTRAL_DB_PORT', env('DB_PORT', '5432')),
            'database' => env('MAINTENANCE_DB_DATABASE', 'postgres'),
            'username' => env('CENTRAL_DB_USERNAME', env('DB_USERNAME', 'spmb')),
            'password' => env('CENTRAL_DB_PASSWORD', env('DB_PASSWORD', '')),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
        ],

    ],

    // Database cloned for every new school (CREATE DATABASE … TEMPLATE …).
    'tenant_template' => env('TENANT_DB_TEMPLATE', 'spmb_template'),

    // Prefix of school databases: <prefix><slug>.
    'tenant_prefix' => env('TENANT_DB_PREFIX', 'spmb_s_'),

    /*
    | Role the application connects as on servers. Append-only tables (audit logs) revoke UPDATE and DELETE from it
    | when it exists on the cluster (App\Support\Database\AppendOnly, D-187).
    */
    'app_role' => env('DB_APP_ROLE', 'spmb_app'),

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run on the database.
    |
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as Memcached. You may define your connection settings here.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            // spmb:<env>: ; the school part of the key is added by the cache prefix task (rewrite plan §2.4).
            'prefix' => env('REDIS_PREFIX', 'spmb:'.env('APP_ENV', 'local').':'),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

        // The cache may live on its own evicting Valkey instance (servers: `valkey-cache`, D-199); unset, it shares
        // the default instance in another database.
        'cache' => [
            'url' => env('REDIS_CACHE_URL', env('REDIS_URL')),
            'host' => env('REDIS_CACHE_HOST', env('REDIS_HOST', '127.0.0.1')),
            'username' => env('REDIS_CACHE_USERNAME', env('REDIS_USERNAME')),
            'password' => env('REDIS_CACHE_PASSWORD', env('REDIS_PASSWORD')),
            'port' => env('REDIS_CACHE_PORT', env('REDIS_PORT', '6379')),
            'database' => env('REDIS_CACHE_DB', '1'),
            'max_retries' => env('REDIS_MAX_RETRIES', 3),
            'backoff_algorithm' => env('REDIS_BACKOFF_ALGORITHM', 'decorrelated_jitter'),
            'backoff_base' => env('REDIS_BACKOFF_BASE', 100),
            'backoff_cap' => env('REDIS_BACKOFF_CAP', 1000),
        ],

    ],

];
