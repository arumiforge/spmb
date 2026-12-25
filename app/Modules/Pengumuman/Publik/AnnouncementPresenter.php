<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Publik;

use App\Http\Frontend\Locales;
use App\Http\Frontend\PublicRoute;
use App\Modules\Pendaftaran\Access\AccessLink;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Pengumuman\Data\AnnouncementArticleData;
use App\Modules\Pengumuman\Data\AnnouncementItemData;
use App\Modules\Pengumuman\Enums\AnnouncementKind;
use App\Modules\Pengumuman\Models\Announcement;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;
use App\Modules\Pengumuman\Support\AnnouncementText;
use App\Modules\Situs\Support\Seo\SitePages;
use App\Support\Casts\Translations;
use Carbon\CarbonImmutable;

/**
 * A visible announcement as the public pages show it: texts in the page language (Indonesian when not translated),
 * dates in the school's time zone. A result announcement never carries names, results or numbers of applicants; it
 * only points to Cek Status, where each family sees its own result.
 */
final readonly class AnnouncementPresenter
{
    public function __construct(private SchoolTime $time) {}

    public function item(Announcement $announcement): AnnouncementItemData
    {
        $day = $this->day($announcement);

        return new AnnouncementItemData(
            slug: $announcement->slug,
            title: $this->title($announcement),
            excerpt: $this->excerpt($announcement),
            date: $day->translatedFormat('j F Y'),
            isoDate: $day->toDateString(),
            isResult: $announcement->kind === AnnouncementKind::Result,
            url: route(PublicRoute::name(PengumumanServiceProvider::PUBLIC_DETAIL, Locales::current()), $announcement->slug, false),
        );
    }

    public function article(Announcement $announcement): AnnouncementArticleData
    {
        $day = $this->day($announcement);

        return new AnnouncementArticleData(
            title: $this->title($announcement),
            html: AnnouncementText::html($this->body($announcement)),
            date: $day->translatedFormat('j F Y'),
            isoDate: $day->toDateString(),
            isResult: $announcement->kind === AnnouncementKind::Result,
            listUrl: route(PublicRoute::name(PengumumanServiceProvider::PUBLIC_LIST, Locales::current()), [], false),
            checkStatusUrl: self::checkStatusUrl(),
        );
    }

    public function title(Announcement $announcement): string
    {
        return Translations::in($announcement->title, Locales::current()) ?? '';
    }

    public function excerpt(Announcement $announcement): string
    {
        return AnnouncementText::excerpt($this->body($announcement));
    }

    /** Cek Status in the page language, where a family sees the result of its own child. */
    public static function checkStatusUrl(): ?string
    {
        return SitePages::localizedUrl(AccessLink::STATUS_ROUTE);
    }

    private function body(Announcement $announcement): string
    {
        return Translations::in($announcement->body, Locales::current()) ?? '';
    }

    /** The day it became public, in the school's time zone and the page language. */
    private function day(Announcement $announcement): CarbonImmutable
    {
        return CarbonImmutable::parse($announcement->publish_at ?? now())
            ->setTimezone($this->time->zone())
            ->settings(['locale' => Locales::current()]);
    }
}
