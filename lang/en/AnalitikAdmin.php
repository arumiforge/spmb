<?php

declare(strict_types=1);

/**
 * Pengunjung situs for staff: visitor numbers and the footer counter switch (stage R16, D-106, D-265). Mirrors
 * lang/id.
 */
return [
    'title' => 'Website visitors',
    'description' => 'How many people open the school website each day, the pages they open most, and where they come from.',
    'range' => [
        'label' => 'Period',
        'days' => '{0} days',
        'year' => 'This year',
        'yearHint' => '"This year" counts from 1 January.',
        'from' => 'From',
        'until' => 'To',
        'apply' => 'Show',
        'custom' => 'Choose your own dates',
        'showing' => 'Showing {0} to {1} ({2} days).',
        'errors' => [
            'dates' => 'Fill in both dates correctly. For now, the last 30 days are shown.',
            'future' => 'The end date can be today at the latest. For now, the last 30 days are shown.',
            'order' => 'The start date must be on or before the end date. For now, the last 30 days are shown.',
            'long' => 'A period can be one year at most. For now, the last 30 days are shown.',
        ],
    ],
    'tiles' => [
        'label' => 'Summary',
        'visitorsToday' => 'Visitors today',
        'viewsToday' => 'Pages opened today',
        'visitors' => 'Visitors',
        'views' => 'Pages opened',
        'inRange' => 'Sum of the {0} days shown',
        'up' => 'Up {0} from the {1} days before',
        'down' => 'Down {0} from the {1} days before',
        'same' => 'Same as the {0} days before',
    ],
    'chart' => [
        'title' => 'Visitors per day',
        'intro' => 'One person counts once a day, however many pages they open.',
        'date' => 'Date',
        'visitors' => 'Visitors',
        'views' => 'Pages opened',
        'summary' => 'Chart of {0} days: {1} visitors and {2} pages opened. Busiest day {3} with {4} visitors.',
        'showTable' => 'View as table',
        'hideTable' => 'Hide table',
        'tableLabel' => 'Table of visitors per day',
    ],
    'sections' => [
        'page' => [
            'title' => 'Most opened pages',
            'intro' => 'Pages in all languages are counted together.',
            'header' => 'Page',
            'count' => 'Opened',
        ],
        'referrer' => [
            'title' => 'Where visitors come from',
            'intro' => '"Direct" means they typed the address, opened a link from a messaging app, or the origin is unknown.',
            'header' => 'Origin',
            'count' => 'Visits',
        ],
        'device' => [
            'title' => 'Device',
            'intro' => 'What people used to open the pages.',
            'header' => 'Device',
            'count' => 'Opened',
        ],
        'language' => [
            'title' => 'Language',
            'intro' => 'Language of the opened pages.',
            'header' => 'Language',
            'count' => 'Opened',
        ],
    ],
    'breakdown' => [
        'summary' => '{0}. Most: {1} ({2}).',
        'none' => 'No data in this period yet.',
    ],
    'direct' => 'Direct',
    'other' => 'Other',
    'otherPages' => 'Other pages',
    'devices' => [
        'mobile' => 'Phone',
        'tablet' => 'Tablet',
        'desktop' => 'Computer',
    ],
    'languages' => [
        'id' => 'Indonesian',
        'en' => 'English',
        'ar' => 'Arabic',
    ],
    'pages' => [
        'home' => 'Home',
        'requirements' => 'Requirements',
        'schedule' => 'Schedule',
        'questions' => 'Questions and answers',
        'guide' => 'Registration guide',
        'form' => 'Registration form',
        'formDone' => 'Registration complete',
        'privateLink' => 'Private applicant link',
        'status' => 'Check status',
        'statusData' => 'Check status: applicant data',
        'statusEdit' => 'Check status: change data',
        'statusCard' => 'Check status: registration card',
        'cardCheck' => 'Registration card check',
        'announcements' => 'Announcements',
        'announcement' => 'Announcement page',
    ],
    'how' => [
        'title' => 'How we count',
        'sum' => 'Visitors over several days are the sum of the visitors of each day. Someone who comes on three different days counts three times.',
        'today' => 'Today\'s numbers are still growing and are updated every few minutes.',
        'excluded' => 'Signed-in staff, search engines and automatic programs are not counted.',
        'privacy' => 'No personal data of visitors is stored.',
    ],
    'empty' => [
        'title' => 'No visitors yet',
        'description' => 'Numbers appear once people open the school website. Visits by signed-in staff are not counted.',
    ],
    'emptyRange' => [
        'title' => 'No visitors in this period',
        'description' => 'Try a longer period.',
    ],
    'settings' => [
        'title' => 'Counter on the website',
        'intro' => 'Choose whether the public sees the number of visitors.',
        'footer' => 'Show the number of visitors at the bottom of the website',
        'footerHelp' => 'Visitors today, this month and in total appear in small text at the very bottom of every website page. This page keeps counting when this is off.',
        'save' => 'Save settings',
        'saved' => 'The visitor counter settings were saved.',
    ],
];
