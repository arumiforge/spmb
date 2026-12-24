<?php

declare(strict_types=1);

namespace App\Modules\Situs\Staff\Data;

use App\Modules\Situs\Models\SiteNewsItem;
use App\Modules\Situs\Staff\Enums\NewsState;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One message of the news ticker, as the staff page edits it (D-103, D-264); dates are `Y-m-d`. */
#[TypeScript]
final class SiteNewsItemData extends Data
{
    public function __construct(
        public int $id,
        public string $text,
        public ?string $textEn,
        public ?string $textAr,
        public ?string $url,
        public ?string $startsOn,
        public ?string $endsOn,
        public bool $isActive,
        public NewsState $state,
    ) {}

    /** @param  string  $today  Y-m-d in the school's time zone */
    public static function fromModel(SiteNewsItem $item, string $today): self
    {
        return new self(
            id: $item->id,
            text: $item->text,
            textEn: $item->text_en,
            textAr: $item->text_ar,
            url: $item->url,
            startsOn: $item->starts_on?->format('Y-m-d'),
            endsOn: $item->ends_on?->format('Y-m-d'),
            isActive: $item->is_active,
            state: NewsState::of($item, $today),
        );
    }
}
