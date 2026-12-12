<?php

/**
 * Public strings of the Pendaftaran module in English (D-109): registration form, success page,
 * status check and the applicant's own page. Staff strings fall back to Indonesian.
 */
return [
    // Public menu (Config/PublicMenu.php).
    'navRegister' => 'Register',
    'navCheck'    => 'Check status',

    'edit'   => 'Change',
    'save'   => 'Save',
    'cancel' => 'Cancel',

    'chooseOption'   => '— Choose —',
    'chooseFromList' => 'Choose the {field} from the list.',

    'fields' => [
        'full_name'            => 'Full name',
        'gender'               => 'Sex',
        'birth_place'          => 'Place of birth',
        'birth_date'           => 'Date of birth',
        'nik'                  => 'National ID number (NIK)',
        'nisn'                 => 'National student number (NISN)',
        'kk_number'            => 'Family card number (KK)',
        'religion'             => 'Religion',
        'address'              => 'Address (street, RT/RW)',
        'village'              => 'Village (desa/kelurahan)',
        'district'             => 'District (kecamatan)',
        'regency'              => 'Regency or city',
        'province'             => 'Province',
        'phone'                => 'Future student’s mobile number',
        'father_name'          => 'Father’s name',
        'father_occupation'    => 'Father’s occupation',
        'father_income'        => 'Father’s monthly income',
        'mother_name'          => 'Mother’s name',
        'mother_occupation'    => 'Mother’s occupation',
        'mother_income'        => 'Mother’s monthly income',
        'has_guardian'         => 'Guardian',
        'guardian_name'        => 'Guardian’s name',
        'guardian_relation'    => 'Guardian’s relationship to the future student',
        'guardian_occupation'  => 'Guardian’s occupation',
        'guardian_income'      => 'Guardian’s monthly income',
        'parent_phone'         => 'Parent or guardian’s WhatsApp number',
        'parent_email'         => 'Parent or guardian’s email',
        'previous_school_name' => 'Previous school',
        'previous_school_id'   => 'Previous school',
        'graduation_year'      => 'Year of graduation',
        'wave_id'              => 'Registration round',
        'notes'                => 'Staff notes',
    ],
    'help' => [
        'full_name'            => 'Write it exactly as on the birth certificate.',
        'nik'                  => '16 digits, printed on the family card (Kartu Keluarga).',
        'nisn'                 => '10 digits. You can ask the previous school for it.',
        'kk_number'            => 'The 16 digits at the top of the family card (Kartu Keluarga).',
        'birth_date'           => 'Used together with the registration number to check the status.',
        'parent_phone'         => 'A number that is active on WhatsApp. The admission team will contact you on this number.',
        'previous_school_name' => 'Write the full name of the school, for example SD Negeri 1 Kudus.',
        'graduation_year'      => 'The year (or expected year) the child finishes the previous school.',
    ],

    'noWave' => 'No round',
    'empty'  => '-',
];
