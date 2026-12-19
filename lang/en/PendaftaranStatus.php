<?php

declare(strict_types=1);

/**
 * Cek Status and the private link (D-245). Same keys as lang/id/PendaftaranStatus.php.
 */
return [
    'title' => 'Check Registration Status',
    'errors' => [
        'failed' => 'We could not find this registration. Please check the registration number and date of birth, then try again.',
        'throttled' => 'Too many tries. Please wait one minute, then try again.',
        'turnstile' => 'The security check did not succeed. Please try again.',
    ],
    'page' => [
        'heading' => 'Check Registration Status',
        'lead' => 'Enter the registration number and the child\'s date of birth to see how the registration is going.',
        'number' => 'Registration number',
        'numberHelp' => 'You can find this number on the page shown after sending the registration and on the registration card.',
        'birthDate' => 'Child\'s date of birth',
        'submit' => 'Check status',
        'checking' => 'Checking…',
        'numberNeeded' => 'Enter the registration number.',
        'birthNeeded' => 'Enter the child\'s date of birth.',
        'expired' => 'To keep the data safe, the registration page was closed after a while without use. Please sign in again.',
        'signedOut' => 'You have left the registration data.',
        'linkTip' => 'Do you have a private link from the page after registering? Open that link to see the data straight away.',
        'forgot' => 'Forgot the registration number? Contact the admissions team with the child\'s full name and date of birth.',
        'notYet' => 'Not registered yet?',
        'register' => 'Register now',
    ],
];
