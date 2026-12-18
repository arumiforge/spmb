<?php

declare(strict_types=1);

/**
 * PengaturanSistem: technical settings, PDF engines and module switches (D-224, `sistem.pengaturan`,
 * `sistem.modul`). Super Admin pages, so technical words are allowed. Field labels come from the settings
 * catalogue. id, en and ar carry the same keys; `{name}` placeholders are filled in the browser, `:name` ones on the
 * server.
 */
return [
    'system' => [
        'title' => 'System settings',
        'description' => 'Technical settings of this school. Secret codes are never shown again once saved.',
    ],
    'groups' => [
        'registration' => [
            'title' => 'Registration',
            'description' => 'Protects the registration form from bots.',
        ],
        'documents' => [
            'title' => 'Files and photos',
            'description' => 'Uploaded photos are made smaller automatically with these rules.',
        ],
        'messages' => [
            'title' => 'WhatsApp messages',
            'description' => 'Sending service, number and sending speed.',
        ],
    ],
    'choices' => [
        'messages' => [
            'driver' => [
                'none' => 'Not sent',
                'fake' => 'Test mode (messages are not really sent)',
                'fonnte' => 'Fonnte',
            ],
        ],
    ],
    'pdf' => [
        'title' => 'PDF creation',
        'description' => 'Choose the PDF engine for each document and the backup engines used when the main one fails.',
        'sections' => [
            'documents' => 'Engine per document',
            'documentsHelp' => 'The engine tried first for each document.',
            'fallback' => 'Backup engines',
            'fallbackHelp' => 'Tried in order when the main engine fails.',
            'engines' => 'Available engines',
        ],
        'engines' => [
            'gotenberg' => 'Gotenberg',
            'mpdf' => 'mPDF',
            'browser' => 'User browser',
        ],
        'hints' => [
            'gotenberg' => 'Made on the server, the neatest result.',
            'mpdf' => 'Made on the server, light and fast.',
            'browser' => 'Printed from the user browser with its print menu.',
        ],
        'notInPlan' => 'Not in your school plan yet',
    ],
    'modules' => [
        'title' => 'Features',
        'description' => 'Turn features on or off as the school needs. Core features are always on.',
        'core' => ':name is always on and cannot be turned off.',
        'enabled' => ':name is turned on.',
        'disabled' => ':name is turned off.',
        'notInPlan' => 'The :name feature is not in your school plan yet.',
        'coreBadge' => 'Always on',
        'on' => 'On',
        'off' => 'Off',
        'notInPlanBadge' => 'Not in plan',
        'toggle' => 'Turn on {name}',
        'confirmOffTitle' => 'Turn off {name}?',
        'confirmOffBody' => 'The {name} menu and pages will be hidden. Its data stays stored and comes back when the feature is turned on again.',
        'confirmOff' => 'Turn off',
        'coreSection' => 'Core features',
        'optionalSection' => 'Optional features',
        'empty' => 'No optional features yet.',
    ],
];
