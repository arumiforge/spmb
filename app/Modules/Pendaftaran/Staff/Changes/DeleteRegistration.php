<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use App\Modules\Pendaftaran\Models\Registration;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a registration with a reason (staff, `pendaftar.delete`, D-251): a soft delete, so it can be brought back
 * from the database; a history row (`deleted`) and an audit row. The student and
 * guardian rows stay (a child may have other registrations). Registrations it matched as a possible duplicate are
 * checked again, since deleted ones never count.
 */
final readonly class DeleteRegistration
{
    public function __construct(
        private RegistrationHistoryWriter $history,
        private DuplicateRefresher $duplicates,
    ) {}

    public function handle(Registration $registration, string $reason, ?int $by): void
    {
        $matched = $this->duplicates->check($registration)->registrationIds;

        DB::connection('tenant')->transaction(function () use ($registration, $reason, $by, $matched): void {
            $this->history->write($registration, 'deleted', $registration->status->value, null, $reason, $by);
            $registration->delete();
            $this->duplicates->refresh($registration, $matched);
        });
    }
}
