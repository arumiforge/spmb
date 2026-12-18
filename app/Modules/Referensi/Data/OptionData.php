<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** A choice of a select on the origin-school page (level, status). */
#[TypeScript]
final class OptionData extends Data
{
    public function __construct(
        public string $value,
        public string $label,
    ) {}
}
