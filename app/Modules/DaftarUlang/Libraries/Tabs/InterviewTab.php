<?php

declare(strict_types=1);

namespace Modules\DaftarUlang\Libraries\Tabs;

use CodeIgniter\Shield\Entities\User;
use Modules\DaftarUlang\Libraries\WorkspaceTab;

/**
 * Interview tab of the workspace (D-126, D-161), visible only with wawancara.view or wawancara.edit (granted per
 * user, in no role). Package a2 fills props() and blockers(); the header status (interview_status) is shown to
 * everyone who opens the workspace, never any answer.
 */
final class InterviewTab implements WorkspaceTab
{
    public function key(): string
    {
        return 'wawancara';
    }

    public function component(): string
    {
        return 'wawancara';
    }

    public function label(): string
    {
        return 'Wawancara';
    }

    public function order(): int
    {
        return 30;
    }

    public function visible(User $user): bool
    {
        return service('modules')->isEnabled('DaftarUlang') && ($user->can('wawancara.view') || $user->can('wawancara.edit'));
    }

    public function status(array $registration): ?array
    {
        return ['label' => 'Wawancara', 'group' => 'interview', 'status' => (string) ($registration['interview_status'] ?? 'belum')];
    }

    public function props(array $registration, User $user): array
    {
        return [];
    }

    public function blockers(array $registration): array
    {
        return in_array($registration['interview_status'] ?? 'belum', ['selesai', 'pengecualian_disetujui'], true)
            ? []
            : ['Wawancara orang tua belum selesai.'];
    }
}
