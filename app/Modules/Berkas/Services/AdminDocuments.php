<?php

declare(strict_types=1);

namespace Modules\Berkas\Services;

use CodeIgniter\Shield\Entities\User;

/**
 * Documents of one registration for staff pages (overhaul stage 8): the `documents` prop of the
 * registration detail page, typed as `AdminDocument` in app/Modules/Pendaftaran/Pages/Admin/types.ts.
 *
 * Contract stub written by the coordinator; the Berkas part of the stage fills it in.
 */
final class AdminDocuments
{
    /**
     * @param array<string, mixed> $registration registrations row joined with its student (RegistrationModel::withStudent)
     * @param User                 $user         the signed-in staff user (decides the links)
     *
     * @return list<array<string, mixed>>
     */
    public static function forRegistration(array $registration, User $user): array
    {
        return [];
    }
}
