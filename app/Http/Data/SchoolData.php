<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Shared prop `school`: the white-label values of the current school (App\Http\Frontend\SchoolBranding). */
#[TypeScript]
final class SchoolData extends Data
{
    public function __construct(
        public string $name,
        public string $shortName,
        public string $tagline,
        public ?string $logo,
        /** `#rgb` or `#rrggbb`, also the page's `--brand` CSS variable. */
        public string $primaryColor,
    ) {}
}
