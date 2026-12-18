<?php

declare(strict_types=1);

namespace App\Platform\Plans\Exceptions;

use App\Platform\Plans\PlanLimitKey;
use RuntimeException;

/**
 * The school's plan does not allow what was asked. The message is friendly Indonesian and may be shown as it is.
 */
final class PlanLimitExceeded extends RuntimeException
{
    public function __construct(public readonly PlanLimitKey $key, ?string $message = null)
    {
        parent::__construct($message ?? $key->refusal());
    }
}
