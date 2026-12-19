<?php

declare(strict_types=1);

/**
 * Data Pendaftar: the staff list of registrations and its export (stage R13, D-250, D-252). Mirrors lang/id.
 */
return [
    'title' => 'Applicants',
    'description' => 'Everyone who has registered. Search, filter, then open their details.',

    'columns' => [
        'number' => 'Registration number',
        'name' => 'Name',
        'wave' => 'Wave',
        'classType' => 'Class',
        'originSchool' => 'Previous school',
        'registeredAt' => 'Registered at',
        'status' => 'Registration status',
        'documents' => 'Document status',
    ],

    'search' => 'Search registration number, name or NISN',
    'duplicate' => 'Possible duplicate',
    'duplicateHint' => 'This looks like another applicant. Check before verifying.',
    'openLabel' => 'Open {0}',
    'noOriginSchool' => 'Not filled in yet',

    'filters' => [
        'year' => 'Academic year',
        'currentYear' => 'Current academic year',
        'wave' => 'Wave',
        'allWaves' => 'All waves',
        'classType' => 'Class',
        'allClasses' => 'All classes',
        'status' => 'Registration status',
        'allStatuses' => 'All statuses',
        'documents' => 'Document status',
        'allDocuments' => 'All document statuses',
        'duplicates' => 'Duplicates',
        'allRows' => 'All applicants',
        'duplicatesOnly' => 'Possible duplicates only',
    ],

    'export' => [
        'excel' => 'Download Excel',
        'csv' => 'Download CSV',
        'hint' => 'The file holds the applicants of the current filters.',
    ],

    'add' => 'Add applicant',
    'empty' => [
        'title' => 'No applicants yet',
        'description' => 'Applicants appear here once someone registers.',
    ],
];
