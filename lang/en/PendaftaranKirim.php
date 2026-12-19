<?php

declare(strict_types=1);

/**
 * Sending the public form and the finish page (D-241). English keys, friendly values (spmb-copy); id, en and ar carry
 * the same keys. `page.*` and `again.*` are read by the page (`{name}` placeholders); the rest by the server (`:name`).
 * The stored consent text is always the Indonesian `confirm.text`.
 */
return [
    'title' => 'Registration sent',
    'sent' => 'Your registration has been sent.',
    'confirm' => [
        'text' => 'I declare that the information I have entered is correct.',
    ],
    'errors' => [
        'none' => 'The registration form has not been started yet. Please start from the registration page.',
        'expired' => 'Your time to fill in the form has run out. Please start again from the registration page.',
        'sent' => 'This registration has already been sent. You do not need to send it again.',
        'check' => 'Some details need to be corrected. Please check them again.',
        'incomplete' => 'Something still needs to be completed in the ":step" step.',
        'document' => 'Please upload :name first.',
        'confirm' => 'Please tick the statement that your information is correct.',
        'wave' => 'The registration period has changed. Please start again from the registration page.',
        'classFull' => 'Sorry, the :class class is full. Please choose another class.',
    ],
    'page' => [
        'heading' => 'Your registration has been sent',
        'lead' => 'Thank you. We have received the registration details.',
        'number' => 'Registration number',
        'name' => "Student's name",
        'class' => 'Chosen class',
        'wave' => 'Registration period',
        'save' => 'Keep this number. You can take a screenshot or write it down.',
        'linkTitle' => 'Your private link',
        'linkText' => 'With this link you can follow your registration. It is shown only once. Keep it safe and do not share it with anyone.',
        'copy' => 'Copy link',
        'copied' => 'Link copied.',
        'nextTitle' => 'Next steps',
        'status' => 'Check status',
        'home' => 'Back to home',
    ],
    'again' => [
        'title' => 'Registration already sent',
        'heading' => 'Your registration has already been sent',
        'text' => 'A registration from this device has already been sent. The number and private link are shown only once, right after sending.',
        'link' => 'To follow it, open the private link you saved.',
        'status' => 'To follow it, open the private link you saved or use Check status.',
    ],
    'steps' => [
        'documents' => [
            'title' => 'Document check',
            'text' => 'The committee checks your documents. If something needs fixing, you will be told.',
        ],
        'test' => [
            'title' => 'Test',
            'text' => 'The test schedule will be announced. Follow it through your private link.',
        ],
        'interview' => [
            'title' => 'Interview',
            'text' => 'The committee will let you know the interview schedule.',
        ],
        'announcement' => [
            'title' => 'Announcement',
            'text' => "The results are announced on the school's schedule.",
        ],
        'reregistration' => [
            'title' => 'Re-registration',
            'text' => 'If accepted, complete the re-registration on schedule.',
        ],
    ],
];
