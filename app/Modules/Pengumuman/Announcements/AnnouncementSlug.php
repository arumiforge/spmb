<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Announcements;

use App\Modules\Pengumuman\Models\Announcement;
use Illuminate\Support\Str;

/** The address of an announcement, made from its Indonesian title; a deleted announcement keeps its address (D-156). */
final class AnnouncementSlug
{
    public const int MAX = 120;

    public static function for(string $title, ?int $exceptId = null): string
    {
        $base = trim(mb_substr(Str::slug($title), 0, self::MAX - 5), '-');

        if ($base === '' || ctype_digit($base)) {
            $base = rtrim('pengumuman-'.$base, '-');
        }

        $slug = $base;

        for ($n = 2; self::taken($slug, $exceptId); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }

    private static function taken(string $slug, ?int $exceptId): bool
    {
        return Announcement::query()->withTrashed()->where('slug', $slug)
            ->when($exceptId !== null, static fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }
}
