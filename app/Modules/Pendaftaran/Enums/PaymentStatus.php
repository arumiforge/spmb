<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Enums;

use App\Support\Enums\HasValues;

/**
 * Payment area status (`registrations.payment_status`).
 */
enum PaymentStatus: string
{
    use HasValues;

    case BelumBayar = 'belum_bayar';
    case Cicilan = 'cicilan';
    case Lunas = 'lunas';
    case LebihBayar = 'lebih_bayar';
    case BebasBiaya = 'bebas_biaya';

    public function label(): string
    {
        return match ($this) {
            self::BelumBayar => 'Belum bayar',
            self::Cicilan => 'Cicilan',
            self::Lunas => 'Lunas',
            self::LebihBayar => 'Lebih bayar',
            self::BebasBiaya => 'Bebas biaya',
        };
    }
}
