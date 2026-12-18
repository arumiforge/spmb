<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Checklist;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Contracts\Auth\Access\Authorizable;

/**
 * Registry of the setup checklist items (D-227). Modules add their items in their provider's `boot()`:
 *
 *     resolve(SetupChecklist::class)->register(new MyItem);
 *
 * Items keep the order they were registered in; registering a key again replaces the item in its place. Filled at
 * boot and only read afterwards (the items themselves hold no request state): safe as a process singleton under
 * Octane.
 */
#[Singleton]
final class SetupChecklist
{
    /** Users who see the checklist at all: the ones who can set up the school. */
    public const array VIEW_PERMISSIONS = ['pengaturan.sekolah', 'pengaturan.pendaftaran'];

    /** @var array<string, ChecklistItem> */
    private array $items = [];

    public function register(ChecklistItem $item): void
    {
        $this->items[$item->key()] = $item;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->items);
    }

    /**
     * Every registered item, in order.
     *
     * @return list<ChecklistItem>
     */
    public function items(): array
    {
        return array_values($this->items);
    }

    /** Whether the user may see the checklist on the dashboard. */
    public function shownTo(Authorizable $user): bool
    {
        return array_any(self::VIEW_PERMISSIONS, fn (string $permission) => $user->can($permission));
    }

    /**
     * The items the user may complete (holds the item's permission) and that apply to the current school; none when
     * the user may not see the checklist.
     *
     * @return list<ChecklistItem>
     */
    public function itemsFor(Authorizable $user): array
    {
        if (! $this->shownTo($user)) {
            return [];
        }

        return array_values(array_filter(
            $this->items,
            static fn (ChecklistItem $item): bool => $user->can($item->permission()) && $item->available(),
        ));
    }
}
