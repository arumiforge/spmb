<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One entry of the shared prop `languages` (App\Http\Frontend\Locales). */
#[TypeScript]
final class LanguageData extends Data
{
    public function __construct(
        #[LiteralTypeScriptType("'id' | 'en' | 'ar'")]
        public string $code,
        public string $name,
        public string $label,
        #[LiteralTypeScriptType("'ltr' | 'rtl'")]
        public string $dir,
        /** The current page in this language. */
        public string $url,
    ) {}
}
