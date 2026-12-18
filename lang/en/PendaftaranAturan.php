<?php

declare(strict_types=1);

/**
 * Pendaftaran rules: why the public form is closed (D-243), the next opening, the neutral duplicate hint (D-045) and
 * the robot check (Turnstile, D-240). English keys, friendly values (spmb-copy); id, en and ar carry the same keys.
 */
return [
    'closed' => [
        'online_closed' => 'Online registration is closed for now. Please come to the school or contact the committee.',
        'gate' => 'Online registration cannot be used right now. Please contact the school committee.',
        'no_academic_year' => 'Registration is not open yet. The school is preparing the new school year.',
        'no_open_wave' => 'No registration period is open right now.',
        'wave_full' => 'This registration period is full.',
        'plan_limit' => 'Online registration has reached its limit for this year. Please contact the school committee.',
        'numbers_exhausted' => 'Registration numbers have run out. The committee is fixing this. Please try again later.',
    ],
    'nextOpening' => 'The next registration period opens on :date at :time :zone.',
    'zone' => [
        'Asia_Jakarta' => 'WIB',
        'Asia_Makassar' => 'WITA',
        'Asia_Jayapura' => 'WIT',
    ],
    'duplicate' => [
        'hint' => 'These details look like a registration we already have. If you have registered before, please check the Status page first.',
    ],
    'turnstile' => [
        'required' => 'Please wait a moment for the security check to finish, then send again.',
        'failed' => 'The security check did not pass. Please reload the page and try again.',
    ],
];
