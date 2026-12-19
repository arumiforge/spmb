<?php

declare(strict_types=1);

// Berkas for staff (D-253): the queue, checks, paper receipts, replacements and the receipt PDF.
return [
    'title' => 'Check Documents',
    'intro' => 'Applicant documents for this school year. Those waiting longest for a check come first.',

    'status' => [
        'belum' => 'Not yet',
        'diunggah' => 'Waiting for a check',
        'diterima' => 'Accepted',
        'ditolak' => 'Rejected',
        'perlu_diperbaiki' => 'Needs fixing',
    ],

    'progress' => [
        'incomplete' => 'Incomplete',
        'pending' => 'Waiting for a check',
        'to_follow' => 'To follow',
        'complete' => 'Complete',
    ],

    'queue' => [
        'search' => 'Search name or registration number',
        'type' => 'Document type',
        'allTypes' => 'All types',
        'status' => 'Document status',
        'allStatuses' => 'All statuses',
        'wave' => 'Wave',
        'allWaves' => 'All waves',
        'number' => 'Registration number',
        'name' => 'Applicant name',
        'waiting' => 'Waiting for a check',
        'waitingCount' => '{count} documents',
        'waitingNone' => 'None',
        'since' => 'since {date}',
        'progress' => 'Completeness',
        'open' => 'Open documents',
        'openLabel' => 'Open documents of {name}',
        'emptyTitle' => 'No matching documents',
        'emptyDescription' => 'Try another search or filter.',
    ],

    'panel' => [
        'title' => 'Documents of {name}',
        'description' => 'Registration number {number}',
        'groupUpload' => 'Uploaded in the form',
        'groupPaper' => 'Paper documents',
        'required' => 'Required',
        'optional' => 'Optional',
        'mayFollow' => 'May follow later',
        'atReregistration' => 'Handed in at re-registration',
        'acceptedEarlier' => 'Already accepted in an earlier registration',
        'uploadedByStaff' => 'Uploaded by {name}',
        'checkedLine' => 'Checked {date} by {name}',
        'receivedLine' => 'Received {date} by {name}',
        'noteLine' => 'Note: {note}',
        'noFile' => 'No file yet.',
        'view' => 'View',
        'viewLabel' => 'View {name}',
        'review' => 'Check',
        'receive' => 'Mark received',
        'replace' => 'Replace file',
        'upload' => 'Upload file',
        'receipt' => 'Print receipt',
        'cancelled' => 'This registration was cancelled, so its documents cannot be changed.',
        'empty' => 'No document types need to be handed in yet.',
        'someone' => 'staff',
        'cancel' => 'Cancel',
    ],

    'review' => [
        'title' => 'Check {name}',
        'verdict' => 'Result',
        'accept' => 'Accept',
        'acceptHelp' => 'The document is right and easy to read.',
        'fix' => 'Ask to fix',
        'fixHelp' => 'The document is unclear or incomplete. The family sends it again.',
        'reject' => 'Reject',
        'rejectHelp' => 'The document is wrong or cannot be used.',
        'note' => 'Note for the applicant',
        'noteHelp' => 'Required when you ask to fix or reject. Say what needs to be done.',
        'save' => 'Save result',
    ],

    'receive' => [
        'title' => 'Mark {name} received',
        'intro' => 'Note that you received this paper document from the family.',
        'note' => 'Note (optional)',
        'noteHelp' => 'For example: 2 photocopies.',
        'save' => 'Save',
    ],

    'replace' => [
        'uploadTitle' => 'Upload {name}',
        'uploadIntro' => 'Upload the file from the family. It still needs a check.',
        'uploadFile' => 'File',
        'title' => 'Replace {name}',
        'intro' => 'Upload the replacement from the family. It still needs a check.',
        'file' => 'Replacement file',
        'help' => 'Format {types}, at most {size}.',
        'save' => 'Upload',
    ],

    'flash' => [
        'diterima' => '{name} accepted.',
        'ditolak' => '{name} rejected.',
        'perlu_diperbaiki' => '{name} sent back for fixing.',
        'received' => '{name} marked as received.',
        'replaced' => '{name} saved and waiting for a check.',
    ],

    'errors' => [
        'verdict' => 'Choose a result.',
        'noteRequired' => 'Write the reason so the applicant knows what to fix.',
        'cancelled' => 'This registration was cancelled, so its documents cannot be changed.',
        'paperOnly' => 'A paper document is only marked as received.',
        'uploadOnly' => 'This document is uploaded, not handed in on paper.',
        'noFile' => 'There is no file to check yet.',
        'file' => 'Choose a file to upload.',
    ],

    'receipt' => [
        'title' => 'Document Receipt',
        'filename' => 'document receipt {number}',
        'number' => 'Registration number',
        'name' => 'Applicant name',
        'wave' => 'Wave',
        'document' => 'Document',
        'date' => 'Date received',
        'by' => 'Received by',
        'rowNote' => 'Note',
        'none' => 'No paper documents received yet.',
        'printed' => 'Printed {date}',
        'signature' => 'Staff',
    ],
];
