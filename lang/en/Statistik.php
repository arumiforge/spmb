<?php

declare(strict_types=1);

/**
 * Statistik pendaftar: counts of registrations for staff (stage R16, D-111, D-152, D-262). Mirrors lang/id.
 */
return [
    'title' => 'Applicant statistics',
    'description' => 'Number of applicants by wave, class, status, previous school and home area. No names or personal data on this page.',

    'filter' => [
        'label' => 'Choose data',
        'year' => 'Academic year',
        'apply' => 'Show',
        'showing' => 'Showing academic year {0}.',
    ],

    'tiles' => [
        'label' => 'Summary',
        'total' => 'All applicants',
        'totalNote' => 'Including cancelled ones',
        'active' => 'In progress',
        'activeNote' => 'Not cancelled',
        'verified' => 'Verified',
        'cancelled' => 'Cancelled',
        'online' => 'Registered online',
        'onlineNote' => 'Sent by the family',
    ],

    'privacy' => [
        'title' => 'Protecting personal data',
        'text' => 'Groups of 1 or 2 children show "< 3", so no child can be recognised from a number.',
    ],

    'sections' => [
        'wave' => [
            'title' => 'By wave',
            'intro' => 'Cancelled registrations are not included.',
            'header' => 'Wave',
        ],
        'classType' => [
            'title' => 'By class',
            'intro' => 'Cancelled registrations are not included.',
            'header' => 'Class',
        ],
        'status' => [
            'title' => 'By status',
            'intro' => 'All registrations of this year, cancelled ones included.',
            'header' => 'Status',
        ],
        'originSchool' => [
            'title' => 'Previous school',
            'intro' => 'Which school the applicants come from. Cancelled registrations are not included.',
            'header' => 'Previous school',
        ],
        'region' => [
            'title' => 'Home area',
            'intro' => 'Regency or city of the home address. Cancelled registrations are not included.',
            'header' => 'Regency/city',
        ],
    ],

    'count' => 'Count',
    'otherSchool' => 'Other schools',
    'otherRegion' => 'Other areas',
    'notFilled' => 'Not filled in',
    'small' => 'fewer than 3',

    'chart' => [
        'summary' => '{0}. Most: {1} ({2}).',
        'summaryNone' => '{0}: no data yet.',
        'top' => 'The chart shows the {0} largest groups. All groups are in the table.',
        'showTable' => 'Show as table',
        'hideTable' => 'Hide table',
    ],

    'download' => 'Download CSV',
    'downloadLabel' => 'Download the {0} table as CSV',

    'empty' => [
        'title' => 'No applicants yet',
        'description' => 'There are no registrations in this academic year. Choose another year, or come back later.',
    ],
    'noYear' => [
        'title' => 'No academic year yet',
        'description' => 'Academic years are set in Settings. Once people register, the numbers show here.',
    ],
];
