<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Services;

use CodeIgniter\Shield\Entities\User;

/**
 * What a staff user may change on a registration (overhaul stage 8): the `changes` prop of the
 * registration detail page, typed as `AdminChanges` in app/Modules/Pendaftaran/Pages/Admin/types.ts.
 *
 * Contract stub written by the coordinator; the backup form part of the stage fills it in.
 */
final class AdminChanges
{
    /**
     * @param array<string, mixed> $registration registrations row joined with its student (RegistrationModel::withStudent)
     *
     * @return array{editUrl: string|null, classChange: array<string, mixed>|null, waveChange: array<string, mixed>|null, statusChange: array<string, mixed>|null, deleteAction: string|null}
     */
    public static function props(array $registration, User $user): array
    {
        return ['editUrl' => null, 'classChange' => null, 'waveChange' => null, 'statusChange' => null, 'deleteAction' => null];
    }
}
