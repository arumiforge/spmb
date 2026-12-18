<?php

declare(strict_types=1);

namespace App\Central\Billing\Enums;

use App\Support\Enums\HasValues;

/**
 * Who entered a payment (central `subscription_payments.source`, D-230): the school's Super Admin with a proof, or
 * the Platform Admin by hand.
 */
enum PaymentSource: string
{
    use HasValues;

    case School = 'school';
    case Platform = 'platform';
}
