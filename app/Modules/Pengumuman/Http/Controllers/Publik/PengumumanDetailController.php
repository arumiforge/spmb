<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Http\Controllers\Publik;

use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Publik\AnnouncementPresenter;
use App\Modules\Situs\Support\PageSeo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One public announcement (`pengumuman.publik.baca`, /pengumuman/<slug>). 404 while it is a draft, waits for its
 * publish time or was deleted, so its address tells nothing beforehand.
 */
final class PengumumanDetailController
{
    public function __invoke(Request $request, string $slug, AnnouncementPresenter $presenter): Response
    {
        $announcement = Announcement::query()->visible()->where('slug', $slug)->firstOrFail();

        PageSeo::describe($request, $presenter->title($announcement), $presenter->excerpt($announcement));

        return Inertia::render('Pengumuman/Publik/Baca', [
            'article' => $presenter->article($announcement),
        ]);
    }
}
