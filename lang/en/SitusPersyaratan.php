<?php

declare(strict_types=1);

/** Public page "Persyaratan" in English (D-109); missing keys fall back to Indonesian. */
return [
    'title' => 'Admission requirements',
    'lead' => 'Get these ready before you register. You can prepare all of them at home.',
    'classes' => [
        'title' => 'Classes open for admission',
        'lead' => 'Choose one class when you fill in the form.',
        'empty' => 'The classes have not been announced yet. Please come back later.',
    ],
    'statements' => [
        'title' => 'Statements to agree to',
        'lead' => 'When you register, you will be asked to agree to these statements.',
        'forClass' => 'Only for {class}',
        'required' => 'Required',
        'optional' => 'Optional',
    ],
    'documents' => [
        'title' => 'Documents to prepare',
        'lead' => 'Documents marked "Required" must be given. Give the others if you have them.',
        'upload' => [
            'title' => 'Uploaded when you register',
            'text' => 'Take a photo or scan of these documents and upload them in the form.',
        ],
        'paper' => [
            'title' => 'Brought to the school',
            'text' => 'Bring these documents on paper when you come to the school.',
        ],
        'required' => 'Required',
        'optional' => 'If you have it',
        'reregistration' => 'At re-registration',
        'formats' => 'File types {formats}, up to {size}',
        'example' => 'See an example',
        'empty' => 'The list of documents has not been announced yet. Please come back later.',
    ],
    'steps' => [
        'title' => 'Registration steps',
        'lead' => 'These are the steps you will go through.',
        'registration' => [
            'title' => 'Fill in the form',
            'text' => "Enter the student's details online and keep your registration number.",
        ],
        'documents' => [
            'title' => 'Document check',
            'text' => 'The committee checks your documents. If something needs fixing, you will be told.',
        ],
        'test' => [
            'title' => 'Test',
            'text' => 'The student takes a test at the school on the scheduled day.',
        ],
        'interview' => [
            'title' => 'Interview',
            'text' => 'The student talks with the committee so you can get to know each other.',
        ],
        'announcement' => [
            'title' => 'Announcement',
            'text' => 'The school announces the results. You can see yours with your registration number.',
        ],
        'reregistration' => [
            'title' => 'Re-registration',
            'text' => 'Accepted students confirm their place at the school.',
        ],
    ],
    'actions' => [
        'title' => 'Ready?',
        'text' => 'Once everything is ready, you can start registering.',
        'schedule' => 'See the schedule',
        'qna' => 'Read the questions and answers',
    ],
    'size' => [
        'kb' => '{size} KB',
        'mb' => '{size} MB',
    ],
];
