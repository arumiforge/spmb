<?php

/**
 * Public strings of the Pendaftaran module in Arabic (D-109): registration form, success page,
 * status check and the applicant's own page. Staff strings fall back to Indonesian.
 */
return [
    // Public menu (Config/PublicMenu.php).
    'navRegister' => 'التسجيل',
    'navCheck'    => 'التحقق من الحالة',

    'edit'   => 'تعديل',
    'save'   => 'حفظ',
    'cancel' => 'إلغاء',

    'chooseOption'   => '— اختر —',
    'chooseFromList' => 'اختر {field} من القائمة.',

    'fields' => [
        'full_name'            => 'الاسم الكامل',
        'gender'               => 'الجنس',
        'birth_place'          => 'مكان الميلاد',
        'birth_date'           => 'تاريخ الميلاد',
        'nik'                  => 'رقم الهوية الوطنية (NIK)',
        'nisn'                 => 'الرقم الوطني للطالب (NISN)',
        'kk_number'            => 'رقم بطاقة العائلة (KK)',
        'religion'             => 'الديانة',
        'address'              => 'العنوان (الشارع، RT/RW)',
        'village'              => 'القرية أو الحي (Desa/Kelurahan)',
        'district'             => 'الناحية (Kecamatan)',
        'regency'              => 'المحافظة أو المدينة (Kabupaten/Kota)',
        'province'             => 'الإقليم (Provinsi)',
        'phone'                => 'رقم هاتف الطالب الجديد',
        'father_name'          => 'اسم الأب',
        'father_occupation'    => 'مهنة الأب',
        'father_income'        => 'دخل الأب الشهري',
        'mother_name'          => 'اسم الأم',
        'mother_occupation'    => 'مهنة الأم',
        'mother_income'        => 'دخل الأم الشهري',
        'has_guardian'         => 'وليّ الأمر',
        'guardian_name'        => 'اسم وليّ الأمر',
        'guardian_relation'    => 'صلة وليّ الأمر بالطالب الجديد',
        'guardian_occupation'  => 'مهنة وليّ الأمر',
        'guardian_income'      => 'دخل وليّ الأمر الشهري',
        'parent_phone'         => 'رقم واتساب الوالدين أو وليّ الأمر',
        'parent_email'         => 'البريد الإلكتروني للوالدين أو وليّ الأمر',
        'previous_school_name' => 'المدرسة السابقة',
        'previous_school_id'   => 'المدرسة السابقة',
        'graduation_year'      => 'سنة التخرج',
        'wave_id'              => 'دفعة التسجيل',
        'notes'                => 'ملاحظات الموظفين',
    ],
    'help' => [
        'full_name'            => 'اكتبه كما ورد في شهادة الميلاد.',
        'nik'                  => '16 رقمًا، مدوّن في بطاقة العائلة (Kartu Keluarga).',
        'nisn'                 => '10 أرقام، يمكن طلبه من المدرسة السابقة.',
        'kk_number'            => 'الأرقام الستة عشر في أعلى بطاقة العائلة (Kartu Keluarga).',
        'birth_date'           => 'يُستخدم مع رقم التسجيل للتحقق من الحالة.',
        'parent_phone'         => 'رقم مفعَّل على واتساب، وستتواصل معك لجنة القبول عبره.',
        'previous_school_name' => 'اكتب الاسم الكامل للمدرسة، مثل SD Negeri 1 Kudus.',
        'graduation_year'      => 'سنة التخرج من المدرسة السابقة أو السنة المتوقعة للتخرج.',
    ],

    'noWave' => 'بلا دفعة',
    'empty'  => '-',
];
