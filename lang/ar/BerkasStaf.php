<?php

declare(strict_types=1);

// Berkas for staff (D-253): the queue, checks, paper receipts, replacements and the receipt PDF.
return [
    'title' => 'مراجعة المستندات',
    'intro' => 'مستندات المتقدمين لهذا العام الدراسي. الأطول انتظارًا للمراجعة يظهر أولًا.',

    'status' => [
        'belum' => 'لم يُسلَّم بعد',
        'diunggah' => 'بانتظار المراجعة',
        'diterima' => 'مقبول',
        'ditolak' => 'مرفوض',
        'perlu_diperbaiki' => 'يحتاج إلى تصحيح',
    ],

    'progress' => [
        'incomplete' => 'غير مكتمل',
        'pending' => 'بانتظار المراجعة',
        'to_follow' => 'يُسلَّم لاحقًا',
        'complete' => 'مكتمل',
    ],

    'queue' => [
        'search' => 'ابحث بالاسم أو رقم التسجيل',
        'type' => 'نوع المستند',
        'allTypes' => 'كل الأنواع',
        'status' => 'حالة المستند',
        'allStatuses' => 'كل الحالات',
        'wave' => 'الدفعة',
        'allWaves' => 'كل الدفعات',
        'number' => 'رقم التسجيل',
        'name' => 'اسم المتقدم',
        'waiting' => 'بانتظار المراجعة',
        'waitingCount' => '{count} مستندات',
        'waitingNone' => 'لا شيء',
        'since' => 'منذ {date}',
        'progress' => 'الاكتمال',
        'open' => 'فتح المستندات',
        'openLabel' => 'فتح مستندات {name}',
        'emptyTitle' => 'لا توجد مستندات مطابقة',
        'emptyDescription' => 'جرّب بحثًا أو تصفية أخرى.',
    ],

    'panel' => [
        'title' => 'مستندات {name}',
        'description' => 'رقم التسجيل {number}',
        'groupUpload' => 'مرفوعة عبر الاستمارة',
        'groupPaper' => 'مستندات ورقية',
        'required' => 'مطلوب',
        'optional' => 'اختياري',
        'mayFollow' => 'يمكن تسليمه لاحقًا',
        'atReregistration' => 'يُسلَّم عند إعادة التسجيل',
        'acceptedEarlier' => 'قُبل في تسجيل سابق',
        'uploadedByStaff' => 'رفعه {name}',
        'checkedLine' => 'رُوجع {date} بواسطة {name}',
        'receivedLine' => 'استُلم {date} بواسطة {name}',
        'noteLine' => 'ملاحظة: {note}',
        'noFile' => 'لا يوجد ملف بعد.',
        'view' => 'عرض',
        'viewLabel' => 'عرض {name}',
        'review' => 'مراجعة',
        'receive' => 'تسجيل الاستلام',
        'replace' => 'استبدال الملف',
        'upload' => 'رفع الملف',
        'receipt' => 'طباعة الإيصال',
        'cancelled' => 'أُلغي هذا التسجيل، لذا لا يمكن تغيير مستنداته.',
        'empty' => 'لا توجد مستندات مطلوبة بعد.',
        'someone' => 'موظف',
        'cancel' => 'إلغاء',
    ],

    'review' => [
        'title' => 'مراجعة {name}',
        'verdict' => 'نتيجة المراجعة',
        'accept' => 'قبول',
        'acceptHelp' => 'المستند صحيح وواضح.',
        'fix' => 'طلب تصحيح',
        'fixHelp' => 'المستند غير واضح أو غير مكتمل. ترسله الأسرة من جديد.',
        'reject' => 'رفض',
        'rejectHelp' => 'المستند خاطئ أو لا يمكن استخدامه.',
        'note' => 'ملاحظة للمتقدم',
        'noteHelp' => 'مطلوبة عند طلب التصحيح أو الرفض. اكتب ما يجب فعله.',
        'save' => 'حفظ النتيجة',
    ],

    'receive' => [
        'title' => 'تسجيل استلام {name}',
        'intro' => 'سجّل أنك استلمت هذا المستند الورقي من الأسرة.',
        'note' => 'ملاحظة (اختيارية)',
        'noteHelp' => 'مثلًا: نسختان مصورتان.',
        'save' => 'حفظ',
    ],

    'replace' => [
        'uploadTitle' => 'رفع {name}',
        'uploadIntro' => 'ارفع الملف المقدَّم من الأسرة. سيظل بحاجة إلى المراجعة.',
        'uploadFile' => 'الملف',
        'title' => 'استبدال {name}',
        'intro' => 'ارفع الملف البديل من الأسرة. سيحتاج إلى مراجعة.',
        'file' => 'الملف البديل',
        'help' => 'الصيغة {types}، بحد أقصى {size}.',
        'save' => 'رفع',
    ],

    'flash' => [
        'diterima' => 'قُبل {name}.',
        'ditolak' => 'رُفض {name}.',
        'perlu_diperbaiki' => 'طُلب تصحيح {name}.',
        'received' => 'سُجّل استلام {name}.',
        'replaced' => 'حُفظ {name} وهو بانتظار المراجعة.',
    ],

    'errors' => [
        'verdict' => 'اختر نتيجة المراجعة.',
        'noteRequired' => 'اكتب السبب ليعرف المتقدم ما يجب تصحيحه.',
        'cancelled' => 'أُلغي هذا التسجيل، لذا لا يمكن تغيير مستنداته.',
        'paperOnly' => 'المستند الورقي يُسجَّل استلامه فقط.',
        'uploadOnly' => 'هذا المستند يُرفع ولا يُسلَّم ورقيًا.',
        'noFile' => 'لا يوجد ملف للمراجعة بعد.',
        'file' => 'اختر ملفًا لرفعه.',
    ],

    'receipt' => [
        'title' => 'إيصال استلام المستندات',
        'filename' => 'document receipt {number}',
        'number' => 'رقم التسجيل',
        'name' => 'اسم المتقدم',
        'wave' => 'الدفعة',
        'document' => 'المستند',
        'date' => 'تاريخ الاستلام',
        'by' => 'استلمه',
        'rowNote' => 'ملاحظة',
        'none' => 'لم تُستلم مستندات ورقية بعد.',
        'printed' => 'طُبع في {date}',
        'signature' => 'الموظف',
    ],
];
