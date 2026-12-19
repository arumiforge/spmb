<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One hreflang alternate of a public page: a language code (or `x-default`) and the absolute URL. */
#[TypeScript]
final class SeoAlternateData extends Data
{
    public function __construct(
        public string $hreflang,
        public string $href,
    ) {}
}
