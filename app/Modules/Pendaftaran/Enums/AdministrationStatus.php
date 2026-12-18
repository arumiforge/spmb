<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * Administration area status (`registrations.administration_status`).
 */
enum AdministrationStatus: string
{
    use HasValues;

    case BelumLengkap = 'belum_lengkap';
    case Lengkap = 'lengkap';
    case Ditutup = 'ditutup';

    public function label(): string
    {
        return match ($this) {
            self::BelumLengkap => 'Belum lengkap',
            self::Lengkap => 'Lengkap',
            self::Ditutup => 'Ditutup',
        };
    }
}
