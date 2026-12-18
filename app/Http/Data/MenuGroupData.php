<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One group of the staff menu (shared prop `menu`). */
#[TypeScript]
final class MenuGroupData extends Data
{
    /**
     * @param  list<MenuItemData>  $items
     */
    public function __construct(
        public string $label,
        public array $items,
    ) {}
}
