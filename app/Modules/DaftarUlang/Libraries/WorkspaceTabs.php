<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Libraries;

use CodeIgniter\Shield\Entities\User;

/**
 * Registry of the workspace's extension tabs (Config/WorkspaceTabs.php). Stages 16 and 17 add their class there
 * (replacing the PlaceholderTab of their area) and their component in Pages/workspace/registry.tsx.
 */
final class WorkspaceTabs
{
    /**
     * @return list<WorkspaceTab> sorted by order()
     */
    public static function all(): array
    {
        /** @var list<WorkspaceTab> $tabs */
        $tabs = require __DIR__ . '/../Config/WorkspaceTabs.php';
        usort($tabs, static fn (WorkspaceTab $a, WorkspaceTab $b): int => $a->order() <=> $b->order());

        return $tabs;
    }

    /**
     * Tabs for the workspace page: visible ones with their props, plus the header statuses of all of them.
     *
     * @param array<string, mixed> $registration
     *
     * @return array{tabs: list<array{key: string, component: string, label: string, props: array<string, mixed>}>, statuses: list<array{label: string, group: string, status: string}>}
     */
    public static function forWorkspace(array $registration, User $user): array
    {
        $tabs     = [];
        $statuses = [];

        foreach (self::all() as $tab) {
            $status = $tab->status($registration);

            if ($status !== null) {
                $statuses[] = $status;
            }

            if ($tab->visible($user)) {
                $tabs[] = [
                    'key'       => $tab->key(),
                    'component' => $tab->component(),
                    'label'     => $tab->label(),
                    'props'     => $tab->props($registration, $user),
                ];
            }
        }

        return ['tabs' => $tabs, 'statuses' => $statuses];
    }

    /**
     * Blockers of every tab (visible or not) before "sudah".
     *
     * @param array<string, mixed> $registration
     *
     * @return list<string>
     */
    public static function blockers(array $registration): array
    {
        $out = [];

        foreach (self::all() as $tab) {
            array_push($out, ...$tab->blockers($registration));
        }

        return $out;
    }
}
