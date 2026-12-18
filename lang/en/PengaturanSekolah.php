<?php

declare(strict_types=1);

/**
 * PengaturanSekolah: school identity, branding, languages and time zone pages (D-224, `pengaturan.sekolah`).
 * Field labels come from the settings catalogue; this file holds titles, help and messages. id, en and ar carry the
 * same keys; `{name}` placeholders are filled in the browser, `:name` ones on the server.
 */
return [
    'identity' => [
        'title' => 'School identity',
        'description' => 'The school name, address and contacts shown on the public pages, cards and messages.',
        'sections' => [
            'main' => 'School details',
            'mainHelp' => 'The official name and numbers of the school.',
            'contact' => 'Address and contacts',
            'contactHelp' => 'Parents use these to reach and find the school.',
            'social' => 'Social media',
            'socialHelp' => 'Write the full address of the school page, starting with https://. Leave unused ones empty.',
            'motto' => 'Motto',
            'mottoHelp' => 'Shown on the home page. Translations are optional.',
            'parent' => 'Parent organisation',
            'parentHelp' => 'The foundation or organisation the school belongs to, if any.',
            'mail' => 'Outgoing email',
            'mailHelp' => 'Sender name and reply address for email the system sends.',
        ],
        'networks' => [
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'youtube' => 'YouTube',
            'tiktok' => 'TikTok',
        ],
        'mapHelp' => 'Copy the address from Share > Embed a map in Google Maps.',
        'socialUnknown' => 'This social network cannot be used yet.',
        'socialInvalid' => 'Write the full address, starting with https://.',
    ],
    'look' => [
        'title' => 'Appearance',
        'description' => 'The colour, logos and photos that make the school pages easy to recognise.',
        'sections' => [
            'color' => 'School colour',
            'colorHelp' => 'Used for buttons, links and important parts.',
            'logos' => 'Logos and icons',
            'logosHelp' => 'Each picture is saved as soon as it is uploaded.',
            'hero' => 'Cover photos',
            'heroHelp' => 'Shown in turn on the home page. At most {max} photos.',
        ],
        'accent' => 'Colour of the decorative pictures',
        'accents' => [
            'follow' => 'Follow the school colour',
            'hijau' => 'Green',
        ],
        'accentUnknown' => 'This picture colour is not available yet.',
        'heroEmpty' => 'No cover photos yet.',
        'heroAdd' => 'Add photo',
        'heroCount' => '{count} of {max} photos',
        'heroAlt' => 'Cover photo {number}',
    ],
    'images' => [
        'heroFull' => 'There are already :max cover photos. Remove one before adding another.',
    ],
    'locale' => [
        'title' => 'Language and time',
        'description' => 'The languages of the public pages and the time zone for school schedules.',
        'sections' => [
            'languages' => 'Public page languages',
            'languagesHelp' => 'Indonesian is always on. Visitors can choose the other languages you turn on.',
            'timezone' => 'Time zone',
            'timezoneHelp' => 'Every schedule and time in the system follows this time zone.',
        ],
        'names' => [
            'id' => 'Indonesian',
            'en' => 'English',
            'ar' => 'Arabic',
        ],
        'zones' => [
            'Asia/Jakarta' => 'WIB (Western Indonesia Time)',
            'Asia/Makassar' => 'WITA (Central Indonesia Time)',
            'Asia/Jayapura' => 'WIT (Eastern Indonesia Time)',
        ],
        'locked' => 'Always on',
        'notInPlan' => 'Not in your school plan yet',
    ],
];
