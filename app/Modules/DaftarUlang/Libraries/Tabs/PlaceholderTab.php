<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Libraries\Tabs;

use CodeIgniter\Shield\Entities\User;
use Modules\DaftarUlang\Libraries\WorkspaceTab;

/**
 * Tab for an area a later stage builds (payments: stage 16, equipment: stage 17): shows the area status and a
 * "comes later" note, never blocks confirmation. The stage replaces its entry in Config/WorkspaceTabs.php.
 */
final class PlaceholderTab implements WorkspaceTab
{
    /**
     * @param string $key    tab slug
     * @param string $label  tab label
     * @param string $column registrations status column
     * @param string $group  status group in app/Language/id/Status.php
     */
    public function __construct(
        private readonly string $key,
        private readonly string $label,
        private readonly string $column,
        private readonly string $group,
        private readonly int $order,
        private readonly string $permission = 'daftar-ulang.proses',
    ) {
    }

    public function key(): string
    {
        return $this->key;
    }

    public function component(): string
    {
        return 'placeholder';
    }

    public function label(): string
    {
        return $this->label;
    }

    public function order(): int
    {
        return $this->order;
    }

    public function visible(User $user): bool
    {
        return $user->can($this->permission);
    }

    public function status(array $registration): ?array
    {
        return ['label' => $this->label, 'group' => $this->group, 'status' => (string) ($registration[$this->column] ?? '')];
    }

    public function props(array $registration, User $user): array
    {
        return ['area' => $this->label, 'group' => $this->group, 'status' => (string) ($registration[$this->column] ?? '')];
    }

    public function blockers(array $registration): array
    {
        return [];
    }
}
