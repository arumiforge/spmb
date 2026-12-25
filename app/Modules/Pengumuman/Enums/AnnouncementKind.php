<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Enums;

use App\Support\Enums\HasValues;

/** What an announcement is for (`announcements.kind`, D-156); only a result announcement carries selection results. */
enum AnnouncementKind: string
{
    use HasValues;

    case General = 'general';
    case Result = 'result';

    public function label(): string
    {
        return match ($this) {
            self::General => 'Umum',
            self::Result => 'Hasil seleksi',
        };
    }
}
