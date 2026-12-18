<?php

declare(strict_types=1);

/**
 * Pendaftaran rules: why the public form is closed (D-243), the next opening, the neutral duplicate hint (D-045) and
 * the robot check (Turnstile, D-240). English keys, friendly values (spmb-copy); id, en and ar carry the same keys.
 */
return [
    'closed' => [
        'online_closed' => 'التسجيل عبر الإنترنت مغلق الآن. يُرجى الحضور إلى المدرسة أو التواصل مع لجنة القبول.',
        'gate' => 'لا يمكن استخدام التسجيل عبر الإنترنت الآن. يُرجى التواصل مع لجنة القبول في المدرسة.',
        'no_academic_year' => 'التسجيل غير مفتوح بعد. المدرسة تُعِدّ العام الدراسي الجديد.',
        'no_open_wave' => 'لا توجد مرحلة تسجيل مفتوحة الآن.',
        'wave_full' => 'اكتمل العدد في مرحلة التسجيل هذه.',
        'plan_limit' => 'بلغ التسجيل عبر الإنترنت حدّه لهذا العام. يُرجى التواصل مع لجنة القبول في المدرسة.',
        'numbers_exhausted' => 'نفدت أرقام التسجيل مؤقتًا. اللجنة تعمل على إصلاح ذلك. يُرجى المحاولة لاحقًا.',
    ],
    'nextOpening' => 'تُفتح مرحلة التسجيل التالية في :date الساعة :time :zone.',
    'zone' => [
        'Asia_Jakarta' => 'WIB',
        'Asia_Makassar' => 'WITA',
        'Asia_Jayapura' => 'WIT',
    ],
    'duplicate' => [
        'hint' => 'تبدو هذه البيانات مشابهة لتسجيل موجود. إذا سجّلتم من قبل، فيُرجى التحقق أولًا من صفحة متابعة الحالة.',
    ],
    'turnstile' => [
        'required' => 'يُرجى الانتظار قليلًا حتى ينتهي التحقق الأمني، ثم الإرسال مرة أخرى.',
        'failed' => 'لم ينجح التحقق الأمني. يُرجى إعادة تحميل الصفحة والمحاولة مرة أخرى.',
    ],
];
