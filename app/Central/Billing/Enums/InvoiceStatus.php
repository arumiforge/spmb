<?php

declare(strict_types=1);

namespace App\Central\Billing\Enums;

use App\Support\Enums\HasValues;

/**
 * Central `subscription_invoices.status` (D-230).
 */
enum InvoiceStatus: string
{
    use HasValues;

    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum dibayar',
            self::Paid => 'Lunas',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
