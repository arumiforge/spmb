<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Numbering;

use App\Modules\Pendaftaran\Availability\ClosedReason;
use RuntimeException;

/**
 * The next counter value no longer fits the digits of `registration.number.format` (D-146, D-242): online
 * registration closes with the reason "nomor habis" (ClosedReason::NumbersExhausted) until staff change the format.
 */
final class RegistrationNumbersExhausted extends RuntimeException
{
    public function __construct(public readonly string $scope, public readonly int $maximum)
    {
        parent::__construct("Registration numbers of scope [{$scope}] are exhausted (maximum {$maximum}).");
    }

    public function closedReason(): ClosedReason
    {
        return ClosedReason::NumbersExhausted;
    }
}
