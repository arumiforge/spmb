<?php

declare(strict_types=1);

/*
 * Laravel Pennant (D-185): module switches per school. Values are stored in each school's own database (`tenant`
 * connection, table `features`); the scope is the school's uuid (App\Tenancy\Tasks\ScopePennantTask).
 */
return [
    'default' => env('PENNANT_STORE', 'database'),

    'stores' => [
        'array' => [
            'driver' => 'array',
        ],

        'database' => [
            'driver' => 'database',
            'connection' => 'tenant',
            'table' => 'features',
        ],
    ],
];
