<?php

declare(strict_types=1);

/**
 * TesPengaturan: the "Pengaturan Tes" page (D-060, D-062, `tes.atur`). Field labels come from the settings catalogue;
 * this file holds the title, help and messages. id, en and ar carry the same keys.
 */
return [
    'title' => 'إعدادات الاختبار',
    'description' => 'حدّد من يُعطى موعد اختبار، وهل يرى المتقدمون موعدهم، والتعليمات التي يقرؤونها.',
    'whoSection' => 'من يخضع للاختبار',
    'applicantSection' => 'ما يراه المتقدمون',
    'statuses' => [
        'registered' => 'مسجَّل (لم تُراجع الوثائق بعد)',
        'verified' => 'تم التحقق (روجعت الوثائق)',
    ],
    'help' => [
        'eligible_statuses' => 'لا يُعطى موعد الاختبار إلا للمتقدمين بهذه الحالات. اختر حالة واحدة على الأقل.',
        'require_complete_documents' => 'عند التفعيل، لا يُعطى موعد للمتقدمين الذين لم تكتمل وثائقهم.',
        'schedule_visible' => 'عند الإيقاف، لا يرى المتقدمون موعدهم في صفحة الحالة ولا في بطاقة التسجيل.',
        'instructions' => 'تظهر تحت موعد الاختبار، مثل ما يجب إحضاره. اكتب النص الإندونيسي أولًا.',
    ],
    'errors' => [
        'statuses' => 'اختر حالة واحدة على الأقل.',
    ],
];
