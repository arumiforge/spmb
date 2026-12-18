<?php

declare(strict_types=1);

/**
 * Pengaturan: words shared by every settings page (D-224). Each area has its own file (PengaturanSekolah,
 * PengaturanPendaftaran, PengaturanSistem) and the dashboard's setup checklist has PengaturanChecklist; English keys,
 * friendly values (spmb-copy); id, en and ar carry the same keys.
 */
return [
    'crumb' => 'Settings',
    'save' => 'Save',
    'saved' => 'Your changes are saved.',

    // Shared settings components (app/Modules/Pengaturan/components).
    'readOnly' => 'Set on the server, so it cannot be changed here.',
    'invalid' => 'Not saved yet. Please check the marked fields.',
    'unsaved' => 'You have unsaved changes.',
    'image' => [
        'required' => 'Please choose a picture first.',
        'type' => 'The picture must be a PNG, JPG or WebP file.',
        'size' => 'The picture can be at most :size MB.',
        'saved' => 'The picture is saved.',
        'removed' => 'The picture is removed.',
        'empty' => 'No picture yet',
        'hint' => 'PNG, JPG or WebP, at most {size} MB.',
        'upload' => 'Upload picture',
        'replace' => 'Replace picture',
        'remove' => 'Remove',
        'removeTitle' => 'Remove this picture?',
        'removeBody' => 'The picture will disappear from every page. You can upload it again at any time.',
        'uploading' => 'Uploading…',
    ],
    'secret' => [
        'filled' => 'Filled in',
        'empty' => 'Not filled in',
        'replace' => 'Replace',
        'clear' => 'Clear',
        'cancel' => 'Cancel',
        'willClear' => 'Will be cleared when you save.',
        'placeholder' => 'Type the new value',
        'hidden' => 'The value is hidden for safety.',
    ],
    'color' => [
        'pick' => 'Choose a colour',
        'contrastGood' => 'White text is easy to read on this colour.',
        'contrastLow' => 'White text is hard to read on this colour. Try a darker one.',
        'preview' => 'Sample button',
    ],
    'translation' => [
        'id' => 'Indonesian',
        'en' => 'English',
        'ar' => 'Arabic',
        'optional' => 'optional',
    ],
];
