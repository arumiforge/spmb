<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Enums;

/**
 * Level of an administrative region (D-111, D-211); the code has one more dotted part per level
 * (`33`, `33.19`, `33.19.01`, `33.19.01.2001`).
 */
enum RegionLevel: int
{
    case Province = 1;
    case Regency = 2;
    case District = 3;
    case Village = 4;

    public static function ofCode(string $code): self
    {
        return self::from(substr_count($code, '.') + 1);
    }

    public function label(): string
    {
        return match ($this) {
            self::Province => 'Provinsi',
            self::Regency => 'Kabupaten/Kota',
            self::District => 'Kecamatan',
            self::Village => 'Desa/Kelurahan',
        };
    }
}
