<?php

declare(strict_types=1);

namespace App\Platform\Plans;

/**
 * Shape of a plan limit value: a maximum count (`null` = no limit), a list of allowed codes (`null` = all) or an
 * on/off flag.
 */
enum PlanLimitKind
{
    case Count;
    case List;
    case Flag;
}
