<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * Whether the selection result was published (`registrations.result_status`).
 */
enum ResultStatus: string
{
    use HasValues;

    case None = 'none';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Belum diumumkan',
            self::Published => 'Sudah diumumkan',
        };
    }
}
