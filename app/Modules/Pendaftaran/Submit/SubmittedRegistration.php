<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Submit;

use App\Modules\Pendaftaran\Models\Registration;

/**
 * A registration created by submit: the row, the private access token (shown once on the finish page, D-241) and
 * whether it may duplicate an earlier one (only a neutral hint is shown, D-045). `classOverQuota` is true when staff
 * added it to a class whose quota was already reached (D-255; the public submit refuses such a class).
 */
final readonly class SubmittedRegistration
{
    public function __construct(
        public Registration $registration,
        public string $accessToken,
        public bool $possibleDuplicate,
        public bool $classOverQuota = false,
    ) {}
}
