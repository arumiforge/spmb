<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A topic of the "Tanya jawab" page with its published questions in page order. */
#[TypeScript]
final class TanyaJawabTopicData extends Data
{
    /**
     * @param  list<TanyaJawabItemData>  $items
     */
    public function __construct(
        /** Anchor of the topic on the page, e.g. `topik-biaya`. */
        public string $anchor,
        public string $title,
        public array $items,
    ) {}
}
