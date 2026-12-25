<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Publik;

use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;
use App\Modules\Situs\Contracts\AnnouncementPages;
use App\Platform\Modules\ModuleManager;
use Illuminate\Http\Request;

/**
 * Tells the public menu, footer, sitemap and robots tag whether /pengumuman has something to show: Pengumuman is on
 * and at least one announcement is visible now. One EXISTS query on the (status, publish_at) index per request; the
 * answer is kept on the request only, so a publish time that passes counts on the next page view (Octane).
 */
final readonly class VisibleAnnouncements implements AnnouncementPages
{
    private const string ANSWER = 'spmb.pengumuman.open';

    public function __construct(private ModuleManager $modules, private Request $request) {}

    public function open(): bool
    {
        $known = $this->request->attributes->get(self::ANSWER);

        if (is_bool($known)) {
            return $known;
        }

        $open = $this->modules->isEnabled(PengumumanServiceProvider::KEY) && Announcement::query()->visible()->exists();
        $this->request->attributes->set(self::ANSWER, $open);

        return $open;
    }
}
