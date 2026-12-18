<?php

declare(strict_types=1);

/** Referensi: the school's own list of origin schools. Same keys as lang/id/Referensi.php. */
return [
    'title' => 'Origin schools',
    'intro' => 'Extra origin schools applicants can choose when they register, besides the national list of primary schools.',
    'crumb' => 'Origin schools',

    // List
    'add' => 'Add school',
    'search' => 'Search school name or NPSN',
    'tableLabel' => 'List of origin schools',
    'levelFilter' => 'Level',
    'statusFilter' => 'Status',
    'active' => 'Active',
    'inactive' => 'Inactive',
    'colName' => 'School name',
    'colNpsn' => 'NPSN',
    'colLevel' => 'Level',
    'colPlace' => 'Area',
    'colStatus' => 'Status',
    'colActions' => 'Options',
    'noNpsn' => 'No NPSN',
    'districtShort' => '{0} District',
    'edit' => 'Edit',
    'editFor' => 'Edit {0}',
    'emptyTitle' => 'No extra schools yet',
    'emptyText' => 'Add schools missing from the national list, such as special-needs schools or Paket A.',

    // Form
    'addTitle' => 'Add origin school',
    'editTitle' => 'Edit origin school',
    'formIntro' => 'First check whether the school is already on the national list. Schools on the national list need not be added.',
    'field' => [
        'name' => 'School name',
        'npsn' => 'NPSN',
        'level' => 'Level',
        'status' => 'School status',
        'province' => 'Province',
        'regency' => 'Regency/City',
        'district' => 'District',
        'village' => 'Village',
    ],
    'nameHelp' => 'Write the full name, for example SD Negeri 1 Sukamaju.',
    'npsnHelp' => 'National school number, 8 digits. Leave empty if you do not know it.',
    'villageHelp' => 'May be left empty.',
    'statusUnknown' => 'Not known yet',
    'choose' => [
        'province' => 'Choose a province',
        'regency' => 'Choose a regency or city',
        'district' => 'Choose a district',
        'village' => 'Choose a village',
    ],
    'chooseFirst' => [
        'regency' => 'Choose a province first',
        'district' => 'Choose a regency or city first',
        'village' => 'Choose a district first',
    ],
    'regionLoading' => 'Loading areas…',
    'regionFailed' => 'The list of areas could not be loaded. Check the internet connection and try again.',
    'regionRetry' => 'Try again',
    'save' => 'Save school',
    'cancel' => 'Cancel',

    // Status
    'deactivate' => 'Deactivate',
    'activate' => 'Activate again',
    'deactivateAsk' => 'Deactivate {0}?',
    'deactivateText' => 'This school can no longer be chosen when registering. Applicants who already chose it keep their data.',
    'activateAsk' => 'Activate {0} again?',
    'activateText' => 'Applicants can choose this school again when they register.',

    // Results (flash messages)
    'created' => '{0} was added.',
    'updated' => 'The details of {0} were saved.',
    'deactivated' => '{0} was deactivated and no longer shows when registering.',
    'activated' => '{0} is active again and can be chosen when registering.',

    // Refusals and checks
    'npsnInReference' => 'This NPSN is already on the national list ({0}). Applicants can already choose that school, so it need not be added.',
    'npsnTaken' => 'This NPSN is already used by {0} on your list.',
    'duplicate' => 'A school with this name already exists in {0} District. Check the list, or edit the existing school.',
    'validation' => [
        'nameRequired' => 'Enter the school name.',
        'nameMax' => 'The school name is too long (at most 200 characters).',
        'npsnFormat' => 'The NPSN must be 8 digits.',
        'levelRequired' => 'Choose the school level.',
        'levelInvalid' => 'Choose a level from the list.',
        'statusInvalid' => 'Choose a school status from the list.',
        'provinceRequired' => 'Choose a province.',
        'regencyRequired' => 'Choose a regency or city.',
        'districtRequired' => 'Choose a district.',
        'regionInvalid' => 'This choice is not on the list of areas. Choose again from the list.',
    ],
];
