<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Enums;

use App\Support\Enums\HasValues;

/**
 * How far an announcement or a selection result is (`announcements.status`, `admission_results.status`, D-156).
 * `published` only marks what is already readable; whether something is visible is Announcement::visible().
 */
enum PublicationStatus: string
{
    use HasValues;

    case Draft = 'draft';
    case Approved = 'approved';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Approved => 'Disetujui',
            self::Published => 'Diumumkan',
        };
    }
}
