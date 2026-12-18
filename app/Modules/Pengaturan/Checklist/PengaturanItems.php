<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Checklist;

use App\Modules\Pengaturan\Checklist\Items\AcademicYearItem;
use App\Modules\Pengaturan\Checklist\Items\ClassesItem;
use App\Modules\Pengaturan\Checklist\Items\DocumentsItem;
use App\Modules\Pengaturan\Checklist\Items\FormItem;
use App\Modules\Pengaturan\Checklist\Items\IdentityItem;
use App\Modules\Pengaturan\Checklist\Items\LogoItem;
use App\Modules\Pengaturan\Checklist\Items\TeamItem;
use App\Modules\Pengaturan\Checklist\Items\WaveItem;

/** The checklist items of stage R8 (D-227), in the order a school usually completes them. */
final class PengaturanItems
{
    /** @var list<class-string<ChecklistItem>> */
    public const array ITEMS = [
        IdentityItem::class, LogoItem::class, AcademicYearItem::class, ClassesItem::class, WaveItem::class,
        DocumentsItem::class, FormItem::class, TeamItem::class,
    ];

    public static function register(SetupChecklist $checklist): void
    {
        foreach (self::ITEMS as $item) {
            $checklist->register(new $item);
        }
    }
}
