<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * Equipment area status (`registrations.equipment_status`).
 */
enum EquipmentStatus: string
{
    use HasValues;

    case Belum = 'belum';
    case Sebagian = 'sebagian';
    case Lengkap = 'lengkap';

    public function label(): string
    {
        return match ($this) {
            self::Belum => 'Belum',
            self::Sebagian => 'Sebagian',
            self::Lengkap => 'Lengkap',
        };
    }
}
