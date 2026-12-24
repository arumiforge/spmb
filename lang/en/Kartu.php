<?php

declare(strict_types=1);

/**
 * Registration card (D-035, D-247, D-248). Same keys as lang/id/Kartu.php; the printed card stays Indonesian.
 */
return [
    'pdf' => [
        'title' => 'Registration Card',
        'heading' => 'New Student Registration Card :year',
        'number' => 'Registration number',
        'name' => 'Name',
        'birth' => 'Place and date of birth',
        'classType' => 'Chosen class',
        'wave' => 'Intake',
        'schedule' => 'Test schedule',
        'photo' => 'Stick a 3 × 4 photo here',
        'scan' => 'Scan to check the card',
        'cut' => 'cut here',
    ],
    'reasons' => [
        'cancelled' => 'Your registration has been cancelled, so the card cannot be downloaded. Contact the committee if you have questions.',
        'not_checked' => 'You can download the card once the committee has checked your documents. Please check again later.',
    ],
    'download' => 'Download card',
    'downloadHelp' => 'Print the card on A4 paper and cut along the dashed line. Bring the card to the test and to re-registration.',
    'staff' => [
        'print' => 'Print card',
        'renew' => 'Make a new card',
        'renewHelp' => 'The old card stops working. Use this when a card is lost or used by someone else.',
        'renewed' => 'A new card has been made. The old card no longer works.',
        'cancelled' => 'This registration has been cancelled, so its card cannot be printed.',
    ],
    'settings' => [
        'title' => 'Card and status page',
        'description' => 'Choose when applicants can download their card, the note on the card, and what they can do on the status page.',
        'cardSection' => 'Registration card',
        'statusSection' => 'Status page',
        'when' => [
            'immediately' => 'Right after registering',
            'after_check' => 'After the committee checks the documents',
        ],
    ],
];
