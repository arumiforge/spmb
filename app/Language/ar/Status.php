<?php

/** Status labels on the public website in Arabic (D-109); see app/Language/id/Status.php. */
return [
    'applicant' => [
        'registered' => 'مسجَّل',
        'verified'   => 'تمت المراجعة',
        'cancelled'  => 'ملغى',
    ],
    'documents' => [
        'incomplete' => 'غير مكتملة',
        'pending'    => 'بانتظار المراجعة',
        'to_follow'  => 'بعضها يُسلَّم لاحقًا',
        'complete'   => 'مكتملة',
    ],
    'document' => [
        'belum'            => 'لم تُسلَّم بعد',
        'diunggah'         => 'بانتظار المراجعة',
        'diterima'         => 'مقبولة',
        'ditolak'          => 'مرفوضة',
        'perlu_diperbaiki' => 'تحتاج إلى تصحيح',
    ],
    'method' => [
        'mandiri' => 'سجّل بنفسه',
        'dibantu' => 'بمساعدة المدرسة',
    ],
    'test' => [
        'unscheduled' => 'لم يُحدَّد موعده بعد',
        'scheduled'   => 'تمت الجدولة',
        'pending'     => 'لم يُؤدَّ بعد',
        'present'     => 'حاضر',
        'absent'      => 'غائب',
        'finished'    => 'انتهى الاختبار',
        'rescheduled' => 'أُعيدت جدولته',
    ],
    // Test scores (D-123, overhaul stage 12): test_results.status and test_summaries.status.
    'score' => [
        'draft'     => 'مسودة',
        'approved'  => 'معتمدة',
        'published' => 'منشورة',
    ],
    'announcement' => [
        'draft'     => 'مسودة',
        'approved'  => 'مجدول',
        'published' => 'منشور',
    ],
    'admission' => [
        'draft'     => 'مسودة',
        'approved'  => 'معتمدة',
        'published' => 'منشورة',
    ],
    'gender' => [
        'L' => 'ذكر',
        'P' => 'أنثى',
    ],
];
