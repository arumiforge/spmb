<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * Whose the main WhatsApp number is (`registrations.contact_phone_owner`, D-120).
 */
enum ContactPhoneOwner: string
{
    use HasValues;

    case Father = 'father';
    case Mother = 'mother';
    case Guardian = 'guardian';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Father => 'Ayah',
            self::Mother => 'Ibu',
            self::Guardian => 'Wali',
            self::Other => 'Lainnya',
        };
    }
}
