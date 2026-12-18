<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Checklist;

/**
 * One step of the setup checklist on the school dashboard (D-203, D-227). An item is registered once per process in
 * SetupChecklist and asked again on every request, so it must keep no state between calls: read the current school's
 * data inside the methods (tenant connection, resolve scoped services there) and keep `done()` to a cheap query.
 */
interface ChecklistItem
{
    /** Unique key, e.g. `identity`; also the order key in tests and the client. */
    public function key(): string;

    /** Short Indonesian name of the step, e.g. "Lengkapi identitas sekolah". */
    public function label(): string;

    /** One sentence that says what is missing or why it matters. */
    public function hint(): string;

    /** The permission of the page that completes the item; only users holding it see the item. */
    public function permission(): string;

    /** Route name of the page that completes the item; the link is hidden while the route does not exist. */
    public function route(): string;

    /** Whether the item applies to the current school at all (for example, its module is switched on). */
    public function available(): bool;

    /** Whether the current school has completed the step; computed per request, never stored. */
    public function done(): bool;
}
