<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Contracts;

/**
 * Default RegistrationGate: always allowed (D-240). Stateless.
 */
final class OpenRegistrationGate implements RegistrationGate
{
    public function allows(): bool
    {
        return true;
    }

    public function reason(): ?string
    {
        return null;
    }
}
