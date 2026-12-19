<?php

declare(strict_types=1);

namespace App\Central\Billing\Enums;

use App\Support\Enums\HasValues;

/**
 * Central `subscription_payments.method` (D-168: manual payments only, no gateway).
 */
enum PaymentMethod: string
{
    use HasValues;

    case Transfer = 'transfer';
    case Cash = 'cash';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Transfer => 'Transfer bank',
            self::Cash => 'Tunai',
            self::Other => 'Lainnya',
        };
    }
}
