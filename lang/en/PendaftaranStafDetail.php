<?php

declare(strict_types=1);

/*
 * Staff registration page (R13, D-251). Lines used by PHP take `:name`; lines under `ui` are read by the page and
 * take `{name}`.
 */
return [
    'page' => [
        'list' => 'Applicants',
        'description' => 'Registration number :number',
    ],
    'data' => [
        'staffSection' => 'Filled in by staff',
        'yes' => 'Yes',
        'no' => 'No',
        'school' => ':name (NPSN :npsn)',
    ],
    'history' => [
        'areas' => [
            'status' => 'Registration status',
            'class' => 'Class changed',
            'wave' => 'Wave changed',
            'deleted' => 'Registration deleted',
            'data_student' => 'Student details changed',
            'data_guardians' => 'Parent or guardian details changed',
            'data_contact' => 'Contact changed',
            'data_origin_school' => 'Previous school changed',
            'data_custom' => 'Extra details changed',
            'document_status' => 'Document completeness',
        ],
        'document' => 'Document :name',
    ],
    'duplicates' => [
        'match' => [
            'nik' => 'the same NIK',
            'nisn' => 'the same NISN',
            'name_birth_date' => 'the same name and birth date',
        ],
    ],
    'errors' => [
        'cancelled' => 'This registration has been cancelled. Restore it before changing its details.',
        'alreadyCancelled' => 'This registration has already been cancelled.',
        'notCancelled' => 'This registration is not cancelled.',
        'class' => 'Choose a class that is still open.',
        'wave' => 'Choose a wave that is still open in this school year.',
        'reasonRequired' => 'Please write the reason for the change.',
        'reasonShort' => 'The reason is too short. Write at least 5 characters.',
        'reasonLong' => 'The reason is too long. At most 500 characters.',
    ],
    'warnings' => [
        'waveOverQuota' => 'This wave is now over its quota.',
        'classOverQuota' => 'This class is now over its quota.',
    ],
    'flash' => [
        'saved' => 'The changes have been saved.',
        'unchanged' => 'Nothing changed.',
        'moved' => 'The class or wave has been changed.',
        'cancelled' => 'The registration has been cancelled.',
        'restored' => 'The registration has been restored.',
        'deleted' => 'The registration of :name has been deleted.',
    ],
    'ui' => [
        'tabs' => [
            'label' => 'Applicant sections',
            'data' => 'Details',
            'documents' => 'Documents',
            'history' => 'History',
        ],
        'summary' => [
            'number' => 'Registration number',
            'status' => 'Status',
            'wave' => 'Wave',
            'classType' => 'Class',
            'academicYear' => 'School year',
            'channel' => 'Registered through',
            'registeredAt' => 'Registered on',
        ],
        'actions' => [
            'edit' => 'Edit details',
            'placement' => 'Change class or wave',
            'testSchedule' => 'Test schedule',
            'cardPrint' => 'Print card',
            'cardRenew' => 'Make a new card',
            'cancel' => 'Cancel registration',
            'restore' => 'Restore registration',
            'delete' => 'Delete registration',
            'more' => 'More actions',
        ],
        'cardRenew' => [
            'title' => 'Make a new card for {name}?',
            'description' => 'The old card stops working, including printed copies. Use this when the card is lost or used by someone else, then print the new card.',
            'confirm' => 'Yes, make a new card',
        ],
        'data' => [
            'empty' => 'Not filled in',
            'nothing' => 'There are no details to show yet.',
        ],
        'edit' => [
            'title' => 'Edit applicant details',
            'description' => 'Change only what is needed. The registration number stays the same.',
            'save' => 'Save changes',
            'cancel' => 'Cancel',
            'cancelledNote' => 'This registration has been cancelled. Restore it first to change its details.',
            'reasonTitle' => 'Why are you changing the details?',
            'reasonBody' => 'Write a short reason. It is kept in the applicant\'s history.',
            'fixErrors' => 'Some fields need fixing. Check the red notes below.',
        ],
        'placement' => [
            'title' => 'Change class or wave',
            'description' => 'The registration number stays the same. Waves whose quota is full cannot be chosen.',
            'classType' => 'Class',
            'wave' => 'Wave',
            'full' => '{name} (full)',
            'save' => 'Save',
        ],
        'reason' => [
            'label' => 'Reason',
            'hint' => 'The reason is kept in the registration history.',
            'placeholder' => 'For example: the parents asked to correct the name to match the birth certificate.',
            'cancelButton' => 'Cancel',
        ],
        'cancel' => [
            'title' => 'Cancel the registration of {name}?',
            'description' => 'The registration is not deleted and can be restored later. While cancelled, it does not count toward the quota.',
            'confirm' => 'Yes, cancel',
        ],
        'restore' => [
            'title' => 'Restore the registration of {name}?',
            'description' => 'The registration becomes active again with its previous status, if its wave still has room.',
            'confirm' => 'Restore',
        ],
        'delete' => [
            'title' => 'Delete the registration of {name}?',
            'description' => 'The registration disappears from the list. Delete it only if it is wrong or a duplicate.',
            'confirm' => 'Yes, delete',
        ],
        'documents' => [
            'emptyTitle' => 'Documents cannot be shown yet',
            'emptyBody' => 'The applicant\'s documents will appear here.',
        ],
        'history' => [
            'emptyTitle' => 'No history yet',
            'emptyBody' => 'Every change to this registration is recorded here.',
            'change' => '{from} → {to}',
            'reason' => 'Reason: {reason}',
            'note' => 'Note: {reason}',
            'by' => 'By {name}, {at}',
            'at' => '{at}',
            'system' => 'system',
        ],
        'duplicates' => [
            'title' => 'Possibly the same applicant',
            'body' => 'Another registration this school year has {matches}. Please check:',
        ],
    ],
];
