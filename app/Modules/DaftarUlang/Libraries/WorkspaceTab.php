<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Libraries;

use CodeIgniter\Shield\Entities\User;

/**
 * One extension tab of the re-registration workspace (D-160). The workspace itself shows the summary and the
 * paper originals; every other area is a tab class listed in Config/WorkspaceTabs.php: the interview (stage 15),
 * payments (stage 16) and equipment (stage 17, until then a PlaceholderTab with the area status).
 *
 * The React side renders `props()` with the component named by `component()` in
 * Pages/workspace/registry.tsx. A tab that is not visible to the user is not sent at all; its `status()` and
 * `blockers()` are still shown (they must never contain data the user may not read, such as income).
 */
interface WorkspaceTab
{
    /**
     * Address hash and React key, Indonesian slug: "wawancara", "pembayaran", "perlengkapan".
     */
    public function key(): string;

    /**
     * Name in the registry of Pages/workspace/registry.tsx.
     */
    public function component(): string;

    /**
     * Tab label (Indonesian).
     */
    public function label(): string;

    /**
     * Lower comes first; core tabs use 10 (Ringkasan) and 20 (Berkas Asli).
     */
    public function order(): int;

    /**
     * Module on and the user may open the tab.
     */
    public function visible(User $user): bool;

    /**
     * Area status shown in the workspace header: ['label' => 'Wawancara', 'group' => 'interview', 'status' => 'belum']
     * (group and status per app/Language/id/Status.php), or null for none.
     *
     * @param array<string, mixed> $registration registrations row
     *
     * @return array{label: string, group: string, status: string}|null
     */
    public function status(array $registration): ?array;

    /**
     * Props for the React component (only called when visible()).
     *
     * @param array<string, mixed> $registration registrations row
     *
     * @return array<string, mixed>
     */
    public function props(array $registration, User $user): array;

    /**
     * Conditions this area still misses before re-registration may be confirmed as "sudah" (friendly Indonesian
     * sentences; empty = ready). Staff with daftar-ulang.setujui may confirm anyway with a reason (exception).
     *
     * @param array<string, mixed> $registration registrations row
     *
     * @return list<string>
     */
    public function blockers(array $registration): array;
}
