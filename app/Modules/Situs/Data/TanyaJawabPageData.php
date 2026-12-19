<?php

declare(strict_types=1);

namespace App\Modules\Situs\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** Props of the public page "Tanya jawab" (`situs.tanya-jawab`, D-072, D-235). */
#[TypeScript]
final class TanyaJawabPageData extends Data
{
    /**
     * @param  list<TanyaJawabTopicData>  $topics
     */
    public function __construct(
        public array $topics,
        /** FAQPage JSON-LD, already encoded and safe inside a script tag; null without questions. */
        public ?string $faqJsonLd,
        /** Requirements page in the page language, or null when it does not exist. */
        public ?string $requirementsUrl,
        /** Schedule page in the page language, or null when it does not exist. */
        public ?string $scheduleUrl,
    ) {}
}
