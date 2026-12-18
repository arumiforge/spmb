<?php

declare(strict_types=1);

namespace App\Central\Billing\Access;

use App\Modules\Pendaftaran\Contracts\RegistrationGate;

/**
 * The public registration form's subscription check (D-232, D-240): registrations are accepted while
 * SchoolAccess::mayAcceptRegistrations() says so (no subscription, trial, active, grace). Stateless; SchoolAccess
 * keeps nothing between requests. Without a reason of its own the form shows its translated "gate" text.
 */
final class SubscriptionRegistrationGate implements RegistrationGate
{
    public function allows(): bool
    {
        return SchoolAccess::mayAcceptRegistrations();
    }

    public function reason(): ?string
    {
        return null;
    }
}
