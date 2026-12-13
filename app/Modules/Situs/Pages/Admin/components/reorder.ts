import { router } from '@inertiajs/react';
import type { UniqueIdentifier } from '@dnd-kit/core';

/**
 * Saves a new order in one request: every id in the new order to the list's `urutkan` address. The page keeps
 * its state (open menus, scroll) and shows the server's order and flash message when the answer comes.
 */
export function saveOrder(url: string, ids: UniqueIdentifier[]): void {
    router.post(url, { ids: ids.map(String) }, { preserveScroll: true, preserveState: true });
}
