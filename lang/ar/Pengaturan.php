<?php

declare(strict_types=1);

/**
 * Pengaturan: words shared by every settings page (D-224). Each area has its own file (PengaturanSekolah,
 * PengaturanPendaftaran, PengaturanSistem) and the dashboard's setup checklist has PengaturanChecklist; English keys,
 * friendly values (spmb-copy); id, en and ar carry the same keys.
 */
return [
    'crumb' => 'الإعدادات',
    'save' => 'حفظ',
    'saved' => 'تم حفظ التغييرات.',

    // Shared settings components (app/Modules/Pengaturan/components).
    'readOnly' => 'يُضبط على الخادم، لذا لا يمكن تغييره هنا.',
    'invalid' => 'لم يتم الحفظ بعد. يرجى مراجعة الحقول المحددة.',
    'unsaved' => 'لديك تغييرات غير محفوظة.',
    'image' => [
        'required' => 'يرجى اختيار صورة أولًا.',
        'type' => 'يجب أن تكون الصورة بصيغة PNG أو JPG أو WebP.',
        'size' => 'أقصى حجم للصورة :size ميغابايت.',
        'saved' => 'تم حفظ الصورة.',
        'removed' => 'تم حذف الصورة.',
        'empty' => 'لا توجد صورة بعد',
        'hint' => 'PNG أو JPG أو WebP، بحد أقصى {size} ميغابايت.',
        'upload' => 'رفع صورة',
        'replace' => 'تغيير الصورة',
        'remove' => 'حذف',
        'removeTitle' => 'حذف هذه الصورة؟',
        'removeBody' => 'ستختفي الصورة من كل الصفحات. يمكنك رفعها مرة أخرى في أي وقت.',
        'uploading' => 'جارٍ الرفع…',
    ],
    'secret' => [
        'filled' => 'تم الإدخال',
        'empty' => 'لم يُدخل بعد',
        'replace' => 'تغيير',
        'clear' => 'مسح',
        'cancel' => 'إلغاء',
        'willClear' => 'سيُمسح عند الحفظ.',
        'placeholder' => 'اكتب القيمة الجديدة',
        'hidden' => 'القيمة مخفية حفاظًا على الأمان.',
    ],
    'color' => [
        'pick' => 'اختر لونًا',
        'contrastGood' => 'النص الأبيض سهل القراءة على هذا اللون.',
        'contrastLow' => 'النص الأبيض صعب القراءة على هذا اللون. جرّب لونًا أغمق.',
        'preview' => 'زر تجريبي',
    ],
    'translation' => [
        'id' => 'الإندونيسية',
        'en' => 'الإنجليزية',
        'ar' => 'العربية',
        'optional' => 'اختياري',
    ],
];
