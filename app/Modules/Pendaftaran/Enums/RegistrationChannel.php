<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * Where a registration came from (`registrations.channel`): the public form or the staff backup form.
 */
enum RegistrationChannel: string
{
    use HasValues;

    case Public = 'public';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Formulir online',
            self::Admin => 'Formulir petugas',
        };
    }
}
