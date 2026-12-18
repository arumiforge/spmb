<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * How the form was filled (`registrations.method`, D-119): by the family itself or helped by staff. Information only.
 */
enum RegistrationMethod: string
{
    use HasValues;

    case Mandiri = 'mandiri';
    case Dibantu = 'dibantu';

    public function label(): string
    {
        return match ($this) {
            self::Mandiri => 'Mandiri',
            self::Dibantu => 'Dibantu',
        };
    }
}
