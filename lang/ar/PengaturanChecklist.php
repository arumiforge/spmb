<?php

declare(strict_types=1);

/**
 * PengaturanChecklist: the setup checklist on the school dashboard (D-203, D-227). Item texts are read on the server
 * (`items.<key>.label|hint`); the card texts in the browser, where `{name}` placeholders are filled. id, en and ar
 * carry the same keys.
 */
return [
    'title' => 'تجهيز المدرسة',
    'intro' => 'أكمل الخطوات التالية لتصبح المدرسة جاهزة لاستقبال التسجيل.',
    'progress' => '{done} من {total} مكتملة',
    'progressLabel' => 'تقدم تجهيز المدرسة',
    'action' => 'جهّز الآن',
    'doneBadge' => 'مكتمل',
    'soon' => 'هذه الصفحة متاحة قريبًا',
    'readyTitle' => 'المدرسة جاهزة لاستقبال التسجيل',
    'readyText' => 'اكتملت جميع خطوات التجهيز. يمكنك تعديلها في أي وقت من قائمة الإعدادات.',
    'hide' => 'إخفاء',

    'items' => [
        'identity' => [
            'label' => 'أكمل هوية المدرسة',
            'hint' => 'أدخل عنوان المدرسة ورقم هاتف أو واتساب أو بريدًا إلكترونيًا للتواصل.',
        ],
        'logo' => [
            'label' => 'ارفع شعار المدرسة',
            'hint' => 'يظهر الشعار في صفحات التسجيل ووثائق المدرسة.',
        ],
        'academic_year' => [
            'label' => 'اختر العام الدراسي',
            'hint' => 'حدد العام الدراسي لتسجيل هذا العام.',
        ],
        'classes' => [
            'label' => 'أضف الفصول',
            'hint' => 'وفّر فصلًا واحدًا على الأقل يمكن للطالب الجديد اختياره.',
        ],
        'wave' => [
            'label' => 'جهّز دفعة التسجيل',
            'hint' => 'أنشئ دفعة مفتوحة أو ستُفتح في هذا العام الدراسي.',
        ],
        'documents' => [
            'label' => 'حدد مستندات التسجيل',
            'hint' => 'اختر المستندات التي يرفعها الطالب الجديد.',
        ],
        'form' => [
            'label' => 'انشر استمارة التسجيل',
            'hint' => 'راجع الاستمارة ثم انشرها ليتمكن الطالب الجديد من تعبئتها.',
        ],
        'team' => [
            'label' => 'أضف أعضاء الفريق',
            'hint' => 'أنشئ حسابات لأعضاء لجنة القبول الآخرين لتوزيع العمل.',
        ],
    ],
];
