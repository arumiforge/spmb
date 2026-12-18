<?php

declare(strict_types=1);

/**
 * Error pages on a school's site, English (see lang/id/Error.php).
 */
return [
    '403' => [
        'title' => 'You do not have access to this page',
        'text' => 'This page is only for certain staff. If you think you need it, please contact the admission team.',
    ],
    '404' => [
        'title' => 'Page not found',
        'text' => 'The address may have a typo, or the page has moved. Go back to the home page and look in the menu.',
    ],
    '419' => [
        'title' => 'This page has been open too long',
        'text' => 'For your safety, your form was not sent. Reload the page and send it again.',
    ],
    '429' => [
        'title' => 'Too many attempts',
        'text' => 'Please wait about a minute, then try again.',
    ],
    '500' => [
        'title' => 'Something went wrong on our side',
        'text' => 'This is not your fault. Please try again in a moment. If it still does not work, contact the admission team.',
    ],
    '503' => [
        'title' => 'The site is under maintenance',
        'text' => 'We are tidying up this site. Please come back in a moment.',
    ],
    'code' => 'Code {0}',
    'readGuide' => 'Read the guide',
    'backHome' => 'Back to home',
    'back' => 'Back',
    'reload' => 'Reload page',
];
