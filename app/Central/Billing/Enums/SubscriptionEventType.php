<?php

declare(strict_types=1);

namespace App\Central\Billing\Enums;

use App\Support\Enums\HasValues;

/**
 * What happened to a subscription (central `subscription_events.type`, append-only history, D-230).
 */
enum SubscriptionEventType: string
{
    use HasValues;

    /** First subscription of a school (trial or paid start). */
    case Started = 'started';
    /** The end date moved (confirmed payment or manual extension). */
    case Extended = 'extended';
    /** The plan changed. */
    case PlanChanged = 'plan_changed';
    /** The status changed (by the daily tick or by hand). */
    case StatusChanged = 'status_changed';
    /** The tick would have moved past grace but an open registration wave holds it (D-168). */
    case Held = 'held';
    /** The hold ended (the wave closed or the setting was switched off). */
    case HoldReleased = 'hold_released';

    public function label(): string
    {
        return match ($this) {
            self::Started => 'Langganan dimulai',
            self::Extended => 'Masa berlaku diperpanjang',
            self::PlanChanged => 'Paket diganti',
            self::StatusChanged => 'Status berubah',
            self::Held => 'Ditahan karena gelombang pendaftaran dibuka',
            self::HoldReleased => 'Penahanan selesai',
        };
    }
}
