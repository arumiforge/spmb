<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Contracts;

use App\Modules\Pendaftaran\Models\Registration;

/**
 * The card area of the applicant's status page (D-246, D-247). Bound by the Kartu module (which checks its own
 * module switch); when nothing is bound, or forApplicant() returns null, the status page shows no card area.
 */
interface StatusCard
{
    /**
     * @return array{available: bool, url: string|null, reason: string|null}|null  null: no card area (module off);
     *                                                                            reason: why the card is not available yet
     */
    public function forApplicant(Registration $registration): ?array;
}
