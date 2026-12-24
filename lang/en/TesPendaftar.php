<?php

declare(strict_types=1);

/**
 * TesPendaftar: how the state of a test seat reads to the applicant on the status page (D-062). id, en and ar carry
 * the same keys.
 */
return [
    'status' => [
        'scheduled' => 'Scheduled',
        'rescheduled' => 'Schedule changed',
        'present' => 'Attended',
        'absent' => 'Did not attend',
        'finished' => 'Test finished',
    ],
];
