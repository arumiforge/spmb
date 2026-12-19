<?php

declare(strict_types=1);

/*
 * Backup form (formulir cadangan, R13, D-254): staff enter a registration for a family. Lines used by PHP take
 * `:name`; lines under `ui` are read by the page and take `{name}`. id, en and ar carry the same keys.
 */
return [
    'page' => [
        'title' => 'Add applicant',
        'list' => 'Applicants',
        'description' => ':wave · Academic year :year',
    ],
    'flash' => [
        'saved' => 'Registration :number saved.',
    ],
    'errors' => [
        'check' => 'Some answers still need fixing. See the red notes below.',
    ],
    'closed' => [
        'title' => 'Applicants cannot be added yet',
    ],
    'ui' => [
        'intro' => 'Fill in the details as the family tells you. Documents can follow: upload them later on the Documents page.',
        'method' => [
            'title' => 'How they register',
        ],
        'statements' => [
            'hint' => 'Read these statements to the family, then tick the ones they agree to.',
            'chooseClass' => 'Choose a class first to see the statements the family needs to agree to.',
        ],
        'closed' => [
            'title' => 'Applicants cannot be added yet',
            'back' => 'Back to Applicants',
        ],
        'fixErrors' => 'Some answers still need fixing. See the red notes below.',
        'cancel' => 'Cancel',
        'save' => 'Save registration',
        'saving' => 'Saving...',
    ],
];
