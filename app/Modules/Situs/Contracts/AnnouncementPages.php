<?php

declare(strict_types=1);

namespace App\Modules\Situs\Contracts;

/**
 * Whether the public announcements page has something to show, for the menu, the footer links, the sitemap and the
 * robots tag (R17). Situs binds NoAnnouncementPages; Pengumuman replaces it with its own answer. Asked on every public
 * page, so the implementation must be cheap and may not keep the answer longer than the request: an announcement
 * appears as soon as its publish time passes.
 */
interface AnnouncementPages
{
    /** Base route name of the list; it matches PengumumanServiceProvider::PUBLIC_LIST. */
    public const string LIST = 'pengumuman.publik';

    public function open(): bool;
}
