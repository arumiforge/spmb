<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Data;

use App\Modules\Pengaturan\Checklist\ChecklistItem;
use Illuminate\Support\Facades\Route;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/** One step of the setup checklist on the dashboard (D-227); `url` is null while the page does not exist yet. */
#[TypeScript]
final class ChecklistItemData extends Data
{
    public function __construct(
        public string $key,
        public string $label,
        public string $hint,
        public bool $done,
        public ?string $url,
    ) {}

    public static function fromItem(ChecklistItem $item): self
    {
        $route = $item->route();

        return new self(
            key: $item->key(),
            label: $item->label(),
            hint: $item->hint(),
            done: $item->done(),
            url: Route::has($route) ? route($route, absolute: false) : null,
        );
    }
}
