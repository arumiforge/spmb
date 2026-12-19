<?php

declare(strict_types=1);

/**
 * Data Pendaftar: the staff list of registrations and its export (stage R13, D-250, D-252). Mirrors lang/id.
 */
return [
    'title' => 'المتقدمون',
    'description' => 'كل من سجّل. ابحث وصفِّ ثم افتح البيانات.',

    'columns' => [
        'number' => 'رقم التسجيل',
        'name' => 'الاسم',
        'wave' => 'الدفعة',
        'classType' => 'الفصل',
        'originSchool' => 'المدرسة السابقة',
        'registeredAt' => 'وقت التسجيل',
        'status' => 'حالة التسجيل',
        'documents' => 'حالة الملفات',
    ],

    'search' => 'ابحث برقم التسجيل أو الاسم أو NISN',
    'duplicate' => 'قد يكون مكررًا',
    'duplicateHint' => 'تشبه بياناته متقدمًا آخر. تحقق قبل التأكيد.',
    'openLabel' => 'افتح بيانات {0}',
    'noOriginSchool' => 'لم تُملأ بعد',

    'filters' => [
        'year' => 'العام الدراسي',
        'currentYear' => 'العام الدراسي الحالي',
        'wave' => 'الدفعة',
        'allWaves' => 'كل الدفعات',
        'classType' => 'الفصل',
        'allClasses' => 'كل الفصول',
        'status' => 'حالة التسجيل',
        'allStatuses' => 'كل الحالات',
        'documents' => 'حالة الملفات',
        'allDocuments' => 'كل حالات الملفات',
        'duplicates' => 'المكرر',
        'allRows' => 'كل المتقدمين',
        'duplicatesOnly' => 'المكرر المحتمل فقط',
    ],

    'export' => [
        'excel' => 'تنزيل Excel',
        'csv' => 'تنزيل CSV',
        'hint' => 'يحتوي الملف على المتقدمين حسب التصفية الحالية.',
    ],

    'add' => 'إضافة متقدم',
    'empty' => [
        'title' => 'لا يوجد متقدمون بعد',
        'description' => 'يظهر المتقدمون هنا بعد أن يسجّل أحد.',
    ],
];
