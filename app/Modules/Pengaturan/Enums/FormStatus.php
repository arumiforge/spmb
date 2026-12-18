<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Enums;

/** Status of a form version (`form_definitions.status`, D-228): one draft at a time, at most one published. */
enum FormStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Published => 'Dipakai',
            self::Archived => 'Versi lama',
        };
    }
}
