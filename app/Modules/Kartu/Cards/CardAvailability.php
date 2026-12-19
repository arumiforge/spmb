<?php

declare(strict_types=1);

namespace App\Modules\Kartu\Cards;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * When the applicant may download the card (D-035, D-247): `card.available_when` is `immediately` (default) or
 * `after_check` (the committee marked the registration "Sudah diperiksa", status `verified`). A cancelled
 * registration never has a card. Staff with `kartu.cetak` print regardless of the setting, but not for a cancelled
 * registration (as on `react`).
 */
final readonly class CardAvailability
{
    public const string IMMEDIATELY = 'immediately';

    public const string AFTER_CHECK = 'after_check';

    /** Reasons the applicant gets no card (lang key `Kartu.reasons.<reason>`). */
    public const string REASON_CANCELLED = 'cancelled';

    public const string REASON_NOT_CHECKED = 'not_checked';

    public function __construct(private SchoolSettings $settings) {}

    /** Why the applicant cannot download the card yet, or null when they can. */
    public function reasonFor(Registration $registration): ?string
    {
        if ($registration->status === RegistrationStatus::Cancelled) {
            return self::REASON_CANCELLED;
        }

        if ($this->settings->get('card.available_when') === self::AFTER_CHECK
            && $registration->status !== RegistrationStatus::Verified) {
            return self::REASON_NOT_CHECKED;
        }

        return null;
    }

    public function forApplicant(Registration $registration): bool
    {
        return $this->reasonFor($registration) === null;
    }

    public function forStaff(Registration $registration): bool
    {
        return $registration->status !== RegistrationStatus::Cancelled;
    }
}
