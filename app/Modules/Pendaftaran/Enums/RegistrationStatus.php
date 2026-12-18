<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * Main status of a registration (`registrations.status`).
 */
enum RegistrationStatus: string
{
    use HasValues;

    case Registered = 'registered';
    case Verified = 'verified';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Terdaftar',
            self::Verified => 'Terverifikasi',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
