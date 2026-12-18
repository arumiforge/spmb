<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Enums;

/**
 * Level of an origin school (D-211). The national list holds only SD and MI; a school's own list may add the
 * others (special schools, equivalency programmes, anything else typed by staff).
 */
enum SchoolLevel: string
{
    case Sd = 'sd';
    case Mi = 'mi';
    case Sdlb = 'sdlb';
    case PaketA = 'paket_a';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Sd => 'SD',
            self::Mi => 'MI',
            self::Sdlb => 'SDLB',
            self::PaketA => 'Paket A',
            self::Lainnya => 'Lainnya',
        };
    }
}
