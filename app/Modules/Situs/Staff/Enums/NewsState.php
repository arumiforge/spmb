<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Enums;

use App\Modules\Situs\Models\SiteNewsItem;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** What a news item does on the website today (D-103, D-264); "today" is the date in the school's time zone. */
#[TypeScript]
enum NewsState: string
{
    case Showing = 'showing';
    case Scheduled = 'scheduled';
    case Past = 'past';
    case Hidden = 'hidden';

    /** @param  string  $today  Y-m-d in the school's time zone */
    public static function of(SiteNewsItem $item, string $today): self
    {
        return match (true) {
            ! $item->is_active => self::Hidden,
            $item->ends_on !== null && $item->ends_on->format('Y-m-d') < $today => self::Past,
            $item->starts_on !== null && $item->starts_on->format('Y-m-d') > $today => self::Scheduled,
            default => self::Showing,
        };
    }
}
