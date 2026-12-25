<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Http\Controllers\Publik;

use App\Modules\Pengumuman\Data\AnnouncementListData;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Publik\AnnouncementPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public list of announcements (`pengumuman.publik`, /pengumuman): the visible ones, newest publish time first, ten
 * a page (`?halaman=`). A page after the last one is 404; an empty list has its own friendly text.
 */
final class PengumumanController
{
    public const int PER_PAGE = 10;

    public function __invoke(Request $request, AnnouncementPresenter $presenter): Response
    {
        $page = max(1, $request->integer('halaman', 1));
        $announcements = Announcement::query()
            ->visible()
            ->orderByDesc('publish_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, pageName: 'halaman', page: $page)
            ->withPath($request->getPathInfo());

        abort_if($page > $announcements->lastPage(), 404);

        $items = [];

        foreach ($announcements->items() as $announcement) {
            $items[] = $presenter->item($announcement);
        }

        return Inertia::render('Pengumuman/Publik/Daftar', [
            'list' => new AnnouncementListData(
                items: $items,
                page: $page,
                lastPage: $announcements->lastPage(),
                previousUrl: $announcements->previousPageUrl(),
                nextUrl: $announcements->nextPageUrl(),
                checkStatusUrl: AnnouncementPresenter::checkStatusUrl(),
            ),
        ]);
    }
}
