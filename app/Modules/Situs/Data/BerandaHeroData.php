<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The top of the home page: the school's name, its tagline and motto in the page language (Indonesian when not
 * translated), the first photo of `school.branding.hero_photos`, else the square logo on a brand-coloured panel.
 */
#[TypeScript]
final class BerandaHeroData extends Data
{
    public function __construct(
        public string $name,
        public ?string $tagline,
        public ?string $motto,
        public ?BerandaPhotoData $photo,
        public ?string $logo,
    ) {}
}
