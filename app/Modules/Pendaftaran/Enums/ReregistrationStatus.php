<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * Re-registration area status (`registrations.reregistration_status`).
 */
enum ReregistrationStatus: string
{
    use HasValues;

    case Belum = 'belum';
    case DalamProses = 'dalam_proses';
    case Sudah = 'sudah';
    case MengundurkanDiri = 'mengundurkan_diri';
    case Batal = 'batal';

    public function label(): string
    {
        return match ($this) {
            self::Belum => 'Belum',
            self::DalamProses => 'Dalam proses',
            self::Sudah => 'Sudah',
            self::MengundurkanDiri => 'Mengundurkan diri',
            self::Batal => 'Batal',
        };
    }
}
