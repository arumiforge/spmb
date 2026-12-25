<?php

declare(strict_types=1);

namespace App\Modules\Situs\Contracts;

/** No announcements page (Pengumuman not installed). */
final class NoAnnouncementPages implements AnnouncementPages
{
    public function open(): bool
    {
        return false;
    }
}
