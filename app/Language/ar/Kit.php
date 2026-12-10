<?php

/**
 * Arabic texts of the shared React kits (resources/js/components/spmb/kit-text.ts holds the Indonesian
 * defaults). Public pages that use a kit declare `Kit` in their language files (D-143).
 */
return [
    'table' => [
        'search'             => 'بحث…',
        'searchLabel'        => 'البحث في البيانات',
        'filterAll'          => 'الكل',
        'clearFilters'       => 'مسح عوامل التصفية',
        'perPage'            => 'عدد الصفوف في الصفحة',
        'range'              => '{from}–{to} من {total}',
        'loading'            => 'جارٍ تحميل البيانات…',
        'previous'           => 'السابق',
        'next'               => 'التالي',
        'page'               => 'الصفحة {page}',
        'pagination'         => 'تغيير الصفحة',
        'sortBy'             => 'الترتيب حسب {column}',
        'emptyTitle'         => 'لا توجد بيانات بعد',
        'emptyDescription'   => 'ستظهر البيانات هنا بعد إضافتها.',
        'noMatchTitle'       => 'لا توجد نتائج مطابقة',
        'noMatchDescription' => 'جرّب كلمة أخرى أو امسح عوامل التصفية.',
    ],
    'file' => [
        'choose'    => 'اختر ملفًا',
        'drop'      => 'اسحب الملف إلى هنا أو انقر للاختيار',
        'hintTypes' => 'أنواع الملفات: {types}.',
        'hintSize'  => 'الحجم الأقصى {size}.',
        'hintCount' => 'الحد الأقصى {count} ملفات.',
        'wrongType' => 'لا يمكن استخدام الملف "{name}". اختر ملفًا من نوع {types}.',
        'tooBig'    => 'الملف "{name}" كبير جدًا ({size}). الحجم الأقصى {max}.',
        'tooMany'   => 'الحد الأقصى {count} ملفات. احذف أحدها أولًا إذا أردت الاستبدال.',
        'remove'    => 'حذف {name}',
        'uploading' => 'جارٍ الرفع {percent}%',
        'list'      => 'الملفات المختارة',
        'or'        => 'أو',
    ],
    'confirm' => [
        'title'   => 'متابعة؟',
        'confirm' => 'نعم، تابع',
        'cancel'  => 'إلغاء',
        'failed'  => 'لم تنجح العملية. حاول مرة أخرى بعد قليل.',
    ],
    'form' => [
        'required'  => 'مطلوب',
        'submit'    => 'حفظ',
        'saving'    => 'جارٍ الحفظ…',
        'select'    => 'اختر واحدًا',
        'fixErrors' => 'بعض الإجابات تحتاج إلى تصحيح. راجع الخانات المحددة.',
    ],
];
