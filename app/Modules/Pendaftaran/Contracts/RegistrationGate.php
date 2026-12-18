<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Contracts;

/**
 * Whether the school's subscription lets the public form accept registrations (D-240, D-243). The closing rules ask
 * it after `registration.online_open` and before the wave checks. Bound to OpenRegistrationGate (always allowed) until
 * the subscription module binds its own class.
 */
interface RegistrationGate
{
    public function allows(): bool;

    /**
     * Why registrations are refused (plain Indonesian for the closed page), or null when allowed.
     */
    public function reason(): ?string;
}
