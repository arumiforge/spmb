<?php

declare(strict_types=1);

/**
 * PengaturanSistem: technical settings, PDF engines and module switches (D-224, `sistem.pengaturan`,
 * `sistem.modul`). Super Admin pages, so technical words are allowed. Field labels come from the settings
 * catalogue. id, en and ar carry the same keys; `{name}` placeholders are filled in the browser, `:name` ones on the
 * server.
 */
return [
    'system' => [
        'title' => 'إعدادات النظام',
        'description' => 'الإعدادات التقنية لهذه المدرسة. لا تُعرض الرموز السرية مرة أخرى بعد حفظها.',
    ],
    'groups' => [
        'registration' => [
            'title' => 'التسجيل',
            'description' => 'حماية استمارة التسجيل من الروبوتات.',
        ],
        'documents' => [
            'title' => 'الملفات والصور',
            'description' => 'تُصغَّر الصور المرفوعة تلقائيًا وفق هذه القواعد.',
        ],
        'messages' => [
            'title' => 'رسائل واتساب',
            'description' => 'خدمة الإرسال والرقم وسرعة الإرسال.',
        ],
    ],
    'choices' => [
        'messages' => [
            'driver' => [
                'none' => 'لا تُرسل',
                'fake' => 'وضع التجربة (لا تُرسل الرسائل فعليًا)',
                'fonnte' => 'Fonnte',
            ],
        ],
    ],
    'pdf' => [
        'title' => 'إنشاء PDF',
        'description' => 'اختر محرك PDF لكل مستند والمحركات الاحتياطية عند فشل المحرك الرئيسي.',
        'sections' => [
            'documents' => 'المحرك لكل مستند',
            'documentsHelp' => 'المحرك الذي يُجرَّب أولًا لكل مستند.',
            'fallback' => 'المحركات الاحتياطية',
            'fallbackHelp' => 'تُجرَّب بالترتيب عند فشل المحرك الرئيسي.',
            'engines' => 'المحركات المتاحة',
        ],
        'engines' => [
            'gotenberg' => 'Gotenberg',
            'mpdf' => 'mPDF',
            'browser' => 'متصفح المستخدم',
        ],
        'hints' => [
            'gotenberg' => 'يُنشأ على الخادم، أدق نتيجة.',
            'mpdf' => 'يُنشأ على الخادم، خفيف وسريع.',
            'browser' => 'يُطبع من متصفح المستخدم عبر قائمة الطباعة.',
        ],
        'notInPlan' => 'غير مشمول في باقة مدرستك بعد',
    ],
    'modules' => [
        'title' => 'الميزات',
        'description' => 'فعّل الميزات أو أوقفها حسب حاجة المدرسة. الميزات الأساسية مفعّلة دائمًا.',
        'core' => ':name مفعّلة دائمًا ولا يمكن إيقافها.',
        'enabled' => 'تم تفعيل :name.',
        'disabled' => 'تم إيقاف :name.',
        'notInPlan' => 'ميزة :name غير مشمولة في باقة مدرستك بعد.',
        'coreBadge' => 'مفعّلة دائمًا',
        'on' => 'مفعّلة',
        'off' => 'متوقفة',
        'notInPlanBadge' => 'خارج الباقة',
        'toggle' => 'تفعيل {name}',
        'confirmOffTitle' => 'إيقاف {name}؟',
        'confirmOffBody' => 'ستُخفى قائمة {name} وصفحاتها. تبقى البيانات محفوظة وتعود عند تفعيل الميزة مرة أخرى.',
        'confirmOff' => 'إيقاف',
        'coreSection' => 'الميزات الأساسية',
        'optionalSection' => 'الميزات الاختيارية',
        'empty' => 'لا توجد ميزات اختيارية بعد.',
    ],
];
