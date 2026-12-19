<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;

/**
 * Appends one `registration_history` row for a staff change (D-240, D-251): the area, the value before and after
 * (names and status codes, never identity numbers), the reason and who made it. The model changes themselves are
 * audited by AuditsChanges.
 */
final class RegistrationHistoryWriter
{
    public function write(Registration $registration, string $area, ?string $from, ?string $to, string $reason, ?int $by): RegistrationHistory
    {
        return RegistrationHistory::query()->create([
            'registration_id' => $registration->id,
            'area' => $area,
            'from_value' => $from,
            'to_value' => $to,
            'reason' => $reason,
            'changed_by' => $by,
        ]);
    }
}
