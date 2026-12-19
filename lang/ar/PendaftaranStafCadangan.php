<?php

declare(strict_types=1);

/*
 * Backup form (formulir cadangan, R13, D-254): staff enter a registration for a family. Lines used by PHP take
 * `:name`; lines under `ui` are read by the page and take `{name}`. id, en and ar carry the same keys.
 */
return [
    'page' => [
        'title' => 'إضافة متقدم',
        'list' => 'بيانات المتقدمين',
        'description' => ':wave · العام الدراسي :year',
    ],
    'flash' => [
        'saved' => 'تم حفظ التسجيل :number.',
    ],
    'errors' => [
        'check' => 'بعض الإجابات تحتاج إلى تصحيح. انظر الملاحظات الحمراء أدناه.',
    ],
    'closed' => [
        'title' => 'لا يمكن إضافة متقدمين الآن',
    ],
    'ui' => [
        'intro' => 'املأ البيانات كما تخبرك الأسرة. يمكن إرسال الملفات لاحقًا من صفحة الملفات.',
        'method' => [
            'title' => 'طريقة التسجيل',
        ],
        'statements' => [
            'hint' => 'اقرأ هذه الإقرارات على الأسرة، ثم ضع علامة على ما يوافقون عليه.',
            'chooseClass' => 'اختر الصف أولًا لترى الإقرارات التي يجب أن توافق عليها الأسرة.',
        ],
        'closed' => [
            'title' => 'لا يمكن إضافة متقدمين الآن',
            'back' => 'العودة إلى بيانات المتقدمين',
        ],
        'fixErrors' => 'بعض الإجابات تحتاج إلى تصحيح. انظر الملاحظات الحمراء أدناه.',
        'cancel' => 'إلغاء',
        'save' => 'حفظ التسجيل',
        'saving' => 'جارٍ الحفظ...',
    ],
];
