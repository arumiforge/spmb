<?php

declare(strict_types=1);

/**
 * PengaturanChecklist: the setup checklist on the school dashboard (D-203, D-227). Item texts are read on the server
 * (`items.<key>.label|hint`); the card texts in the browser, where `{name}` placeholders are filled. id, en and ar
 * carry the same keys.
 */
return [
    'title' => 'School setup',
    'intro' => 'Complete these steps so the school is ready to accept registrations.',
    'progress' => '{done} of {total} done',
    'progressLabel' => 'School setup progress',
    'action' => 'Set up now',
    'doneBadge' => 'Done',
    'soon' => 'This page is coming soon',
    'readyTitle' => 'The school is ready to accept registrations',
    'readyText' => 'Every setup step is done. You can still change them at any time from the Settings menu.',
    'hide' => 'Hide',

    'items' => [
        'identity' => [
            'label' => 'Complete the school identity',
            'hint' => 'Fill in the school address and a phone number, WhatsApp number or email people can reach.',
        ],
        'logo' => [
            'label' => 'Upload the school logo',
            'hint' => 'The logo appears on the registration pages and school documents.',
        ],
        'academic_year' => [
            'label' => 'Choose the academic year',
            'hint' => 'Set the academic year for this year\'s registration.',
        ],
        'classes' => [
            'label' => 'Add classes',
            'hint' => 'Offer at least one class future students can choose.',
        ],
        'wave' => [
            'label' => 'Prepare a registration round',
            'hint' => 'Create a round that is open or will open in this academic year.',
        ],
        'documents' => [
            'label' => 'Choose the registration documents',
            'hint' => 'Choose the documents future students need to upload.',
        ],
        'form' => [
            'label' => 'Publish the registration form',
            'hint' => 'Check the form, then publish it so future students can fill it in.',
        ],
        'team' => [
            'label' => 'Add team members',
            'hint' => 'Create accounts for other admission team members so the work can be shared.',
        ],
    ],
];
