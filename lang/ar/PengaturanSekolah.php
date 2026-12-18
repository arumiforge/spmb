<?php

declare(strict_types=1);

/**
 * PengaturanSekolah: school identity, branding, languages and time zone pages (D-224, `pengaturan.sekolah`).
 * Field labels come from the settings catalogue; this file holds titles, help and messages. id, en and ar carry the
 * same keys; `{name}` placeholders are filled in the browser, `:name` ones on the server.
 */
return [
    'identity' => [
        'title' => 'هوية المدرسة',
        'description' => 'اسم المدرسة وعنوانها ووسائل التواصل التي تظهر في الصفحات العامة والبطاقات والرسائل.',
        'sections' => [
            'main' => 'بيانات المدرسة',
            'mainHelp' => 'الاسم والأرقام الرسمية للمدرسة.',
            'contact' => 'العنوان ووسائل التواصل',
            'contactHelp' => 'يستخدمها أولياء الأمور للتواصل مع المدرسة والوصول إليها.',
            'social' => 'وسائل التواصل الاجتماعي',
            'socialHelp' => 'اكتب العنوان الكامل لصفحة المدرسة بدءًا بـ https://. اترك غير المستخدم فارغًا.',
            'motto' => 'الشعار',
            'mottoHelp' => 'يظهر في الصفحة الرئيسية. الترجمة اختيارية.',
            'parent' => 'المؤسسة الأم',
            'parentHelp' => 'المؤسسة أو الجهة التي تتبعها المدرسة، إن وجدت.',
            'mail' => 'البريد الصادر',
            'mailHelp' => 'اسم المرسل وعنوان الرد للرسائل التي يرسلها النظام.',
        ],
        'networks' => [
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'youtube' => 'YouTube',
            'tiktok' => 'TikTok',
        ],
        'mapHelp' => 'انسخ العنوان من مشاركة > تضمين خريطة في خرائط Google.',
        'socialUnknown' => 'لا يمكن استخدام هذه الشبكة بعد.',
        'socialInvalid' => 'اكتب العنوان الكامل بدءًا بـ https://.',
    ],
    'look' => [
        'title' => 'المظهر',
        'description' => 'اللون والشعارات والصور التي تجعل صفحات المدرسة سهلة التمييز.',
        'sections' => [
            'color' => 'لون المدرسة',
            'colorHelp' => 'يُستخدم للأزرار والروابط والأجزاء المهمة.',
            'logos' => 'الشعارات والأيقونات',
            'logosHelp' => 'تُحفظ كل صورة فور رفعها.',
            'hero' => 'صور الغلاف',
            'heroHelp' => 'تظهر بالتناوب في الصفحة الرئيسية. بحد أقصى {max} صور.',
        ],
        'accent' => 'لون الصور الزخرفية',
        'accents' => [
            'follow' => 'اتباع لون المدرسة',
            'hijau' => 'أخضر',
        ],
        'accentUnknown' => 'لون الصور هذا غير متاح بعد.',
        'heroEmpty' => 'لا توجد صور غلاف بعد.',
        'heroAdd' => 'إضافة صورة',
        'heroCount' => '{count} من {max} صور',
        'heroAlt' => 'صورة الغلاف {number}',
    ],
    'images' => [
        'heroFull' => 'يوجد بالفعل :max صور غلاف. احذف صورة قبل إضافة أخرى.',
    ],
    'locale' => [
        'title' => 'اللغة والوقت',
        'description' => 'لغات الصفحات العامة والمنطقة الزمنية لجداول المدرسة.',
        'sections' => [
            'languages' => 'لغات الصفحات العامة',
            'languagesHelp' => 'الإندونيسية مفعّلة دائمًا. يمكن للزوار اختيار اللغات الأخرى التي تفعّلها.',
            'timezone' => 'المنطقة الزمنية',
            'timezoneHelp' => 'كل الجداول والأوقات في النظام تتبع هذه المنطقة الزمنية.',
        ],
        'names' => [
            'id' => 'الإندونيسية',
            'en' => 'الإنجليزية',
            'ar' => 'العربية',
        ],
        'zones' => [
            'Asia/Jakarta' => 'WIB (توقيت غرب إندونيسيا)',
            'Asia/Makassar' => 'WITA (توقيت وسط إندونيسيا)',
            'Asia/Jayapura' => 'WIT (توقيت شرق إندونيسيا)',
        ],
        'locked' => 'مفعّلة دائمًا',
        'notInPlan' => 'غير مشمولة في باقة مدرستك بعد',
    ],
];
