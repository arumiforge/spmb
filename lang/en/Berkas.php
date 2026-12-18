<?php

declare(strict_types=1);

/**
 * Berkas: uploading documents on the registration form (D-244). English keys, friendly values (spmb-copy); id, en
 * and ar carry the same keys.
 */
return [
    'title' => 'Documents',
    'uploadTitle' => 'Upload Documents',
    'exampleTitle' => 'Example File',
    'or' => 'or',
    'exampleFileName' => 'Example :name',
    'required' => 'Please choose a file to upload first.',
    'failed' => 'The file did not arrive properly. Please try uploading it again.',
    'noDraft' => 'Your form is no longer active because it was left open too long. Reload the page, then carry on filling it in.',
    'refused' => [
        'notAccepted' => 'This document does not need to be uploaded in the form.',
        'failed' => 'The file did not arrive properly. Please try uploading it again.',
        'type' => 'This type of file cannot be accepted. Please choose a :types file.',
        'tooBig' => 'The file is larger than :size. Please choose a smaller file.',
        'imageTooBig' => 'The photo is larger than :size. Please choose a smaller photo.',
        'unreadable' => 'This photo cannot be opened. Please take it again or choose another photo.',
        'storageFull' => 'Sorry, the school\'s file storage is full, so the file cannot be uploaded right now. Please contact the school\'s admission team.',
        'missing' => 'The file ":name" needs to be uploaded again. Please upload it, then send the form.',
    ],
];
