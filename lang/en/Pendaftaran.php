<?php

declare(strict_types=1);

/**
 * Pendaftaran: the public registration form, English. Same keys as lang/id/Pendaftaran.php.
 */
return [
    'title' => 'New Student Admission',
    'formTitle' => 'Registration Form',
    'finishTitle' => 'Registration Complete',
    'closedTitle' => 'Registration Is Not Open Yet',

    'stages' => [
        'registration' => 'Fill in the form',
        'documents' => 'Documents',
        'test' => 'Test',
        'interview' => 'Interview',
        'announcement' => 'Announcement',
        'reregistration' => 'Re-registration',
    ],

    'wave_status' => [
        'not_open' => 'Not open yet',
        'open' => 'Open now',
        'closed' => 'Closed',
        'finished' => 'Finished',
    ],

    'methods' => [
        'question' => 'Who is filling in this form?',
        'mandiri' => [
            'label' => 'I am filling it in myself',
            'help' => 'You fill in the form and upload the documents yourself from home.',
        ],
        'dibantu' => [
            'label' => 'With help from school staff',
            'help' => 'School staff help you fill in the form. Bring the documents when you come to the school.',
        ],
    ],

    'drafts' => [
        'closed' => 'Sorry, registration is not open yet or has already closed.',
        'class' => 'Choose the class you want to join.',
        'classFull' => 'Sorry, this class is full. Please choose another class.',
        'method' => 'Choose who is filling in this form.',
        'none' => 'There is no form in progress. Please start from the beginning.',
        'expired' => 'Your time ran out because there was no activity for a while. Please start again from the beginning.',
        'step' => 'This part of the form was not found.',
        'saved' => 'Your answers have been saved.',
        'check' => 'Some answers need to be checked again.',
        'deleted' => 'The form has been deleted.',
    ],

    'validation' => [
        'rules' => [
            'required' => 'Please fill in :attribute.',
            'present' => 'Please fill in :attribute.',
            'string' => ':attribute must be text.',
            'max' => [
                'string' => ':attribute is too long. Use at most :max characters.',
                'numeric' => ':attribute must be at most :max.',
            ],
            'integer' => ':attribute must be a number.',
            'between' => [
                'numeric' => ':attribute must be between :min and :max.',
            ],
            'digits' => ':attribute must have :digits digits.',
            'digits_between' => ':attribute must be a number with at most :max digits.',
            'regex' => ':attribute is not written correctly.',
            'email' => ':attribute is not written correctly. Example: name@example.com.',
            'date_format' => 'The date for :attribute is not correct.',
            'before' => 'The date for :attribute must be before today.',
            'after' => 'The date for :attribute is not correct.',
            'in' => 'This choice for :attribute is not available.',
            'boolean' => 'Choose Yes or No for :attribute.',
            'enum' => 'This choice for :attribute is not available.',
            'array' => ':attribute is not filled in correctly.',
        ],
        'phone' => ':attribute is not a valid number. Write a mobile number starting with 08, for example 081234567890.',
        'region' => 'Choose :attribute from the list.',
        'school' => 'Choose :attribute from the list, or type its name yourself.',
        'statements' => 'Please tick every required statement.',
        'statements_attribute' => 'statements',
    ],

    // Public form page (R11, Pendaftaran/Formulir): frontend texts, `{name}` placeholders.
    'page' => [
        'optional' => '(optional)',
        'pick' => 'Choose…',
        'yes' => 'Yes',
        'no' => 'No',
        'loading' => 'Loading…',
        'loadFailed' => 'The list could not be loaded. Check your internet, then try again.',
        'searchPlaceholder' => 'Type at least 3 letters to search',
        'noResults' => 'Nothing found. You may type the name yourself.',
        'region' => [
            'parentFirst' => 'Choose {parent} first',
        ],
        'school' => [
            'hint' => 'Search for the previous school in the list. If it is not there, just type its name.',
            'picked' => 'School chosen from the list (NPSN {npsn}).',
            'pickedNoNpsn' => 'School chosen from the list.',
        ],
        'choose' => [
            'title' => 'Choose a class',
            'lead' => 'Choose the class you want to apply for. Then fill in the form step by step.',
            'academicYear' => 'School year {year}',
            'waves' => 'Registration rounds',
            'waveDates' => '{from} to {until}',
            'classes' => 'Open classes',
            'noClasses' => 'No classes are open yet.',
            'stages' => 'Registration stages',
            'start' => 'Start filling in',
            'starting' => 'Preparing the form…',
            'classMissing' => 'Choose a class first.',
            'full' => 'Full',
            'methodMissing' => 'Choose how you will fill in the form first.',
        ],
        'closed' => [
            'title' => 'Registration is closed for now',
            'help' => 'Please come back when registration opens, or contact the school if you have questions.',
        ],
        'stepsLabel' => 'Form steps',
        'next' => 'Save and continue',
        'back' => 'Back',
        'saving' => 'Saving…',
        'autosave' => [
            'saving' => 'Saving…',
            'saved' => 'Saved',
            'unsaved' => 'Not saved yet',
        ],
        'errorSummary' => 'Some answers need fixing.',
        'fixStep' => 'Fix the step {step}',
        'network' => 'Your data was not sent. Check your internet, then try again.',
        'documents' => [
            'required' => 'Required',
            'optional' => 'Optional',
            'mayFollow' => 'Required, may be sent later',
            'bringToSchool' => 'No upload needed. Bring this document to the school.',
            'pick' => 'Choose or drag a file here',
            'uploading' => 'Uploading…',
            'view' => 'View',
            'remove' => 'Remove',
            'removeTitle' => 'Remove the file {name}?',
            'removeHelp' => 'This file will be removed. You can upload a new one.',
            'failed' => 'The file was not uploaded. Please try again.',
            'tooBig' => 'The file is too large. The limit is {size} MB.',
            'example' => 'Download the example',
        ],
        'statements' => [
            'intro' => 'Read and tick each statement below.',
            'cleared' => 'Some answers changed. Please tick the statements again.',
            'allNeeded' => 'Tick all statements to be able to send.',
            'confirm' => 'I confirm that the data I filled in is correct.',
        ],
        'summary' => [
            'edit' => 'Change',
            'editStep' => 'Change {step}',
            'empty' => 'Not filled in',
            'noFile' => 'Not uploaded yet',
        ],
        'send' => 'Send registration',
        'sending' => 'Sending…',
        'expired' => [
            'title' => 'Your time to fill in the form has run out',
            'help' => 'Answers are kept for {minutes} minutes without activity. Please start again.',
            'restart' => 'Start again',
        ],
        'sessionNote' => 'Your answers are saved automatically on this device for {minutes} minutes after your last change.',
    ],
];
