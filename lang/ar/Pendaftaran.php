<?php

declare(strict_types=1);

/**
 * Pendaftaran: the public registration form, Arabic. Same keys as lang/id/Pendaftaran.php.
 */
return [
    'title' => 'قبول الطلاب الجدد',
    'formTitle' => 'استمارة التسجيل',
    'finishTitle' => 'تم التسجيل بنجاح',
    'closedTitle' => 'التسجيل لم يُفتح بعد',

    'stages' => [
        'registration' => 'تعبئة الاستمارة',
        'documents' => 'المستندات',
        'test' => 'الاختبار',
        'interview' => 'المقابلة',
        'announcement' => 'إعلان النتائج',
        'reregistration' => 'إعادة التسجيل',
    ],

    'wave_status' => [
        'not_open' => 'لم يُفتح بعد',
        'open' => 'مفتوح الآن',
        'closed' => 'مغلق',
        'finished' => 'انتهى',
    ],

    'methods' => [
        'question' => 'من يعبّئ هذه الاستمارة؟',
        'mandiri' => [
            'label' => 'أعبّئها بنفسي',
            'help' => 'تعبّئ الاستمارة وترفع المستندات بنفسك من البيت.',
        ],
        'dibantu' => [
            'label' => 'بمساعدة موظف المدرسة',
            'help' => 'يساعدك موظف المدرسة في تعبئة الاستمارة. أحضر المستندات عند حضورك إلى المدرسة.',
        ],
    ],

    'drafts' => [
        'closed' => 'عذرًا، التسجيل لم يُفتح بعد أو أُغلق.',
        'class' => 'اختر الفصل الذي تريد الالتحاق به.',
        'method' => 'اختر من يعبّئ هذه الاستمارة.',
        'none' => 'لا توجد استمارة قيد التعبئة. يُرجى البدء من جديد.',
        'expired' => 'انتهى الوقت لعدم وجود نشاط مدة طويلة. يُرجى البدء من جديد.',
        'step' => 'هذا الجزء من الاستمارة غير موجود.',
        'saved' => 'تم حفظ إجاباتك.',
        'check' => 'بعض الإجابات تحتاج إلى مراجعة.',
        'deleted' => 'تم حذف الاستمارة.',
    ],

    'validation' => [
        'rules' => [
            'required' => 'يُرجى تعبئة :attribute.',
            'present' => 'يُرجى تعبئة :attribute.',
            'string' => 'يجب أن يكون :attribute نصًا.',
            'max' => [
                'string' => ':attribute طويل جدًا. الحد الأقصى :max حرفًا.',
                'numeric' => 'يجب ألا يزيد :attribute على :max.',
            ],
            'integer' => 'يجب أن يكون :attribute رقمًا.',
            'between' => [
                'numeric' => 'يجب أن يكون :attribute بين :min و:max.',
            ],
            'digits' => 'يجب أن يتكون :attribute من :digits أرقام.',
            'digits_between' => 'يجب أن يكون :attribute رقمًا لا يزيد على :max أرقام.',
            'regex' => ':attribute غير مكتوب بشكل صحيح.',
            'email' => ':attribute غير مكتوب بشكل صحيح. مثال: name@example.com.',
            'date_format' => 'تاريخ :attribute غير صحيح.',
            'before' => 'يجب أن يكون تاريخ :attribute قبل اليوم.',
            'after' => 'تاريخ :attribute غير صحيح.',
            'in' => 'هذا الاختيار لـ :attribute غير متاح.',
            'boolean' => 'اختر نعم أو لا لـ :attribute.',
            'enum' => 'هذا الاختيار لـ :attribute غير متاح.',
            'array' => ':attribute غير معبأ بشكل صحيح.',
        ],
        'phone' => 'رقم :attribute غير صحيح. اكتب رقم جوال يبدأ بـ 08، مثل 081234567890.',
        'region' => 'اختر :attribute من القائمة.',
        'school' => 'اختر :attribute من القائمة، أو اكتب اسمها بنفسك.',
        'statements' => 'يُرجى التأشير على كل الإقرارات المطلوبة.',
        'statements_attribute' => 'الإقرارات',
    ],
];
