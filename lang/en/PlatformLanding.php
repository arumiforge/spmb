<?php

declare(strict_types=1);

/** The portal's front page in English (`/en`, D-109); missing keys fall back to Indonesian. */
return [
    'title' => ':name: new student admission for your school',

    'nav' => [
        'home' => 'Home',
        'features' => 'Features',
        'join' => 'How to join',
        'contact' => 'Contact',
        'register' => 'Register your school',
    ],

    'hero' => [
        'eyebrow' => 'New student admission system',
        'heading' => 'Easy new student admission for your school',
        'lead' => 'One place to open registration, check documents, schedule tests and announce results. Parents register from their phone, without creating an account.',
        'register' => 'Register your school',
        'features' => 'See the features',
        'parents' => 'A future student or a parent? Open the website of the school you want to apply to.',
    ],

    'features' => [
        'title' => 'What your school gets',
        'lead' => 'Everything the admission team needs, from opening registration to welcoming new students.',
        'items' => [
            'website' => [
                'title' => 'Your own admission website',
                'text' => "With your school's address, logo and colours, in Indonesian, English and Arabic.",
            ],
            'forms' => [
                'title' => 'Forms that fit your needs',
                'text' => 'Set the questions, documents, admission paths and schedule yourself.',
            ],
            'check' => [
                'title' => 'Document checks',
                'text' => 'Staff check details and documents, and tell parents when something needs fixing.',
            ],
            'interview' => [
                'title' => 'Tests and interviews',
                'text' => 'Share the schedule, record results and scan participant cards with a QR code.',
            ],
            'announce' => [
                'title' => 'Result announcements',
                'text' => 'Announce the results. Parents only need to open a link to see them.',
            ],
            'safe' => [
                'title' => 'Data kept safe',
                'text' => "Each school's data is stored separately. Personal data is encrypted and only authorised staff can see it.",
            ],
        ],
    ],

    'join' => [
        'title' => 'How a school joins',
        'steps' => [
            'contact' => [
                'title' => 'Contact us',
                'text' => "Tell us about your school's needs by email or phone.",
            ],
            'setup' => [
                'title' => 'We set it up',
                'text' => 'We prepare your website, its address and the School Admin account.',
            ],
            'adjust' => [
                'title' => 'Make it yours',
                'text' => 'The School Admin sets the schedule, forms, fees and staff.',
            ],
            'open' => [
                'title' => 'Open registration',
                'text' => 'Share the website address with future students and parents.',
            ],
        ],
    ],

    'contact' => [
        'title' => 'Contact us',
        'lead' => 'Would you like to use this service for your school? We are happy to help.',
        'email' => 'Email',
        'phone' => 'Phone',
        'none' => 'Our contact details will appear here soon.',
    ],

    'staff' => [
        'title' => 'Already with us?',
        'lead' => "School staff sign in on their own school's website. The service team signs in here.",
        'signIn' => 'Sign in',
    ],
];
