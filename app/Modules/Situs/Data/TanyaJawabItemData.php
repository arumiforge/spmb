<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One published question of the "Tanya jawab" page in the page language (Indonesian when not translated). */
#[TypeScript]
final class TanyaJawabItemData extends Data
{
    public function __construct(
        public int $id,
        /** Anchor of the question on the page, e.g. `pertanyaan-12`. */
        public string $anchor,
        public string $question,
        /** Plain text; blank lines separate paragraphs. */
        public string $answer,
    ) {}
}
