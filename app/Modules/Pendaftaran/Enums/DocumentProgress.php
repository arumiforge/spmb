<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * Summary of a registration's documents (`registrations.document_status`), kept in step by Berkas.
 */
enum DocumentProgress: string
{
    use HasValues;

    case Incomplete = 'incomplete';
    case Pending = 'pending';
    case ToFollow = 'to_follow';
    case Complete = 'complete';

    public function label(): string
    {
        return match ($this) {
            self::Incomplete => 'Belum lengkap',
            self::Pending => 'Menunggu diperiksa',
            self::ToFollow => 'Menyusul',
            self::Complete => 'Lengkap',
        };
    }
}
