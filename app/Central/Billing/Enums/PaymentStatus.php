<?php

declare(strict_types=1);

namespace App\Central\Billing\Enums;

use App\Support\Enums\HasValues;

/**
 * Central `subscription_payments.status` (D-230): a school's proof or a payment the Platform Admin records waits as
 * `pending` until confirmed (extends the subscription) or rejected with a reason.
 */
enum PaymentStatus: string
{
    use HasValues;

    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu pemeriksaan',
            self::Confirmed => 'Diterima',
            self::Rejected => 'Ditolak',
        };
    }
}
