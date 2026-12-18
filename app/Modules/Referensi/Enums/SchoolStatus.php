<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Enums;

/**
 * Public or private school (D-211).
 */
enum SchoolStatus: string
{
    case Negeri = 'negeri';
    case Swasta = 'swasta';

    public function label(): string
    {
        return match ($this) {
            self::Negeri => 'Negeri',
            self::Swasta => 'Swasta',
        };
    }
}
