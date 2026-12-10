<?php

/** Texts of the React public pages of the Situs module in English (D-109); see ../id/SitusPublik.php. */
return [
    'common' => [
        'register'        => 'Register now',
        'checkStatus'     => 'Check status',
        'seeRequirements' => 'See the requirements',
        'seeSchedule'     => 'See the schedule',
        'readGuide'       => 'Read the guide',
        'academicYear'    => 'School year {0}',
        'opensNewTab'     => '(opens in a new tab)',
    ],

    'home' => [
        'description'  => 'New student admission at {0}: requirements, registration rounds, how to register online and how to contact the admission team.',
        'introOpen'    => 'Registration for new students is open. Register online from your phone or computer, with no need to come to the school.',
        'introOffline' => 'Registration is taking place at the school. Please come in person and the admission team will help you.',
        'introClosed'  => 'Registration for new students is not open yet. In the meantime, read the requirements and the schedule so you are ready when it opens.',
        'introGuide'   => 'Read the registration guide to learn the steps.',
        'slidesLabel'  => 'Photos of the school',

        'stepsTitle' => 'How to register',
        'stepsIntro' => 'Just four steps. Most of them can be done from a phone.',
        'step'       => 'Step {0}',
        'steps'      => [
            ['title' => 'Prepare the details and documents', 'text' => 'Read the requirements and prepare the documents asked for. Some documents are uploaded right in the form.'],
            ['title' => 'Fill in the form', 'text' => 'Enter the details of the future student, the previous school and the parents or guardian. Upload the documents in the last step.'],
            ['title' => 'Keep the number and card', 'text' => 'Keep the registration number and the private link. Download the card on the Check status page.'],
            ['title' => 'Take the test and see the result', 'text' => 'Come to the test on the scheduled day, then see the result on the Check status page.'],
        ],

        'wavesTitle' => 'Registration rounds',
        'wavesIntro' => 'Register in the round that is open now. Each round has its own test and announcement dates.',
        'wavesAll'   => 'See the full schedule',

        'requirementsTitle' => 'Requirements',
        'requirementsIntro' => 'Documents you upload while filling in the form, and original documents you bring to the school.',
        'requirementsMore'  => '+{0} more documents',
        'requirementsAll'   => 'See all requirements',

        'faqTitle' => 'Frequently asked questions',
        'faqIntro' => 'Short answers to the questions parents ask.',
        'faqAll'   => 'See all questions and answers',

        'contactTitle' => 'Location and contact',
        'contactIntro' => 'Visit us, call or send a message. The admission team is happy to help.',
        'address'      => 'Address',
        'phone'        => 'Phone',
        'whatsapp'     => 'Admission team on WhatsApp',
        'email'        => 'Email',
        'directions'   => 'Get directions',
    ],

    'waves' => [
        'status' => [
            'belum_dibuka' => 'Opening soon',
            'aktif'        => 'Open now',
            'ditutup'      => 'Closed',
            'selesai'      => 'Finished',
        ],
        'opens'          => 'Opens',
        'closes'         => 'Closes',
        'quota'          => 'Places',
        'quotaValue'     => '{0} students',
        'test'           => 'Placement test',
        'testPending'    => 'Will be announced on the official SPMB website and by WhatsApp to the registered number',
        'announcement'   => 'Results announced',
        'reregistration' => 'Re-registration',
        'notYet'         => 'Will be announced',
        'range'          => '{0} – {1}',
        'emptyTitle'     => 'The schedule has not been announced yet',
        'emptyText'      => 'The admission team is preparing the registration schedule. Please check again later.',
    ],

    'documents' => [
        'required'          => 'Required',
        'optional'          => 'Optional',
        'mayFollow'         => 'Can be sent later',
        'upload'            => 'Uploaded in the form',
        'uploadLater'       => 'Uploaded on Check status',
        'paper'             => 'Original document',
        'dueRegistration'   => 'Bring it when you register',
        'dueReregistration' => 'Bring it at re-registration',
        'dueNone'           => 'No need to bring it',
        'fileRule'          => '{0} format, at most {1}',
    ],

    'persyaratan' => [
        'title'        => 'Admission requirements',
        'description'  => 'The documents to prepare to register at {0}, and the registration steps.',
        'intro'        => 'Prepare the following documents before you register so that everything goes smoothly.',
        'uploadsTitle' => 'Documents to upload',
        'uploadsIntro' => 'Take a clear photo or scan of each document. All the writing must be readable.',
        'paperTitle'   => 'Original documents to bring',
        'paperIntro'   => 'You do not upload these. Bring the originals to the school and the admission team will check them.',
        'emptyTitle'   => 'The list of documents has not been announced yet',
        'emptyText'    => 'The admission team is preparing the list of documents. Please check again later or contact the team.',
        'stepsTitle'   => 'How to register',
        'steps'        => [
            'prepare'       => 'Prepare the documents listed above.',
            'prepareNoDocs' => 'Prepare the details of the future student and of the parents or guardian.',
            'form'          => 'Fill in the online registration form, or come to the school and the admission team will help you.',
            'number'        => 'Keep the registration number and the private link shown after you register.',
            'upload'        => 'Follow the document check on the Check status page. Upload a new file if the team asks for one.',
            'card'          => 'Download and print the registration card.',
            'test'          => 'Take the test on the date announced by the admission team.',
        ],
    ],

    'jadwal' => [
        'title'       => 'Registration schedule',
        'description' => 'Registration rounds for new students at {0}: opening and closing dates, placement test, announcement and re-registration.',
        'intro'       => 'Registration is held in several rounds. Register in the round that is open now.',
        'timesNote'   => 'All times are in Western Indonesian Time (WIB).',
    ],

    'tanyaJawab' => [
        'title'       => 'Questions and answers',
        'description' => 'Answers to the questions parents ask most often about new student admission at {0}.',
        'intro'       => 'Answers to the questions parents and future students ask most often. Choose a question to read its answer.',
        'topics'      => 'Topics',
        'searchLabel' => 'Search the questions',
        'searchHint'  => 'Type a word, for example "fee" or "uniform"',
        'searchFound' => '{0} matching questions.',
        'searchNone'  => 'No question matches yet. Try another word, or ask us directly using the contacts below.',
        'searchClear' => 'Clear the search',
        'emptyTitle'  => 'No questions and answers yet',
        'emptyText'   => 'The admission team is preparing the answers. Meanwhile, read the requirements and the registration schedule.',
        'moreTitle'   => 'Is your question not answered here?',
        'moreText'    => 'Contact the admission team. We are glad to help.',
        'noContact'   => 'The admission team’s contact details have not been filled in yet. Please come to the school in person.',
    ],
];
