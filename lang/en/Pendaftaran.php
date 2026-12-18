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
];
