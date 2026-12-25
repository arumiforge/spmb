<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Announcements;

/** What saving an announcement did; Returned: it was approved or public and is a draft again. */
enum AnnouncementChange
{
    case Unchanged;
    case Saved;
    case Returned;
}
