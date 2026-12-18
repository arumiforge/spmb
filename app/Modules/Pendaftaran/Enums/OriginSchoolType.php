<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * Kind of the origin school (`registrations.origin_school_type`).
 */
enum OriginSchoolType: string
{
    use HasValues;

    case Sd = 'SD';
    case Mi = 'MI';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Sd => 'SD',
            self::Mi => 'MI',
            self::Other => 'Lainnya',
        };
    }
}
