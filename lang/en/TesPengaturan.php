<?php

declare(strict_types=1);

/**
 * TesPengaturan: the "Pengaturan Tes" page (D-060, D-062, `tes.atur`). Field labels come from the settings catalogue;
 * this file holds the title, help and messages. id, en and ar carry the same keys.
 */
return [
    'title' => 'Test settings',
    'description' => 'Choose who is given a test schedule, whether applicants can see their schedule, and the instructions they read.',
    'whoSection' => 'Who takes the test',
    'applicantSection' => 'What applicants see',
    'statuses' => [
        'registered' => 'Registered (documents not checked yet)',
        'verified' => 'Verified (documents checked)',
    ],
    'help' => [
        'eligible_statuses' => 'Only applicants with these statuses can be given a test schedule. Choose at least one.',
        'require_complete_documents' => 'When on, applicants whose documents are not complete are not scheduled.',
        'schedule_visible' => 'When off, applicants do not see their schedule on the status page or the registration card.',
        'instructions' => 'Shown under the test schedule, for example what to bring. Fill in Indonesian first.',
    ],
    'errors' => [
        'statuses' => 'Choose at least one status.',
    ],
];
