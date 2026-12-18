<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One link of the staff menu. */
#[TypeScript]
final class MenuItemData extends Data
{
    public function __construct(
        public string $label,
        public string $url,
        public ?string $icon,
        public bool $active,
    ) {}
}
