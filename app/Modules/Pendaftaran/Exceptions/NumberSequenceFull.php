<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Exceptions;

use RuntimeException;

/**
 * The sequence of the number format has no free number left for this academic year (D-117): with
 * {NNN} the 1000th registration is refused instead of getting a longer or reused number. Staff see the
 * warning from RegistrationNumber::usage() long before (90%).
 */
class NumberSequenceFull extends RuntimeException
{
    public function __construct(public readonly int $max)
    {
        parent::__construct('The registration number sequence is full (' . $max . ' numbers).');
    }
}
