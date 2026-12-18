<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Data;

use App\Modules\Pengaturan\Checklist\SetupChecklist;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup checklist of the school dashboard (D-203, D-227): the items the signed-in user may complete, with the
 * count done. The client hides the "ready" message once the user dismissed it.
 */
#[TypeScript]
final class ChecklistData extends Data
{
    /**
     * @param  list<ChecklistItemData>  $items
     */
    public function __construct(
        public array $items,
        public int $done,
        public int $total,
    ) {}

    /** The user's checklist, or null when the user may not see it or no item applies to them. */
    public static function for(SetupChecklist $checklist, Authorizable $user): ?self
    {
        $items = array_map(ChecklistItemData::fromItem(...), $checklist->itemsFor($user));

        if ($items === []) {
            return null;
        }

        return new self(
            items: $items,
            done: count(array_filter($items, static fn (ChecklistItemData $item): bool => $item->done)),
            total: count($items),
        );
    }
}
