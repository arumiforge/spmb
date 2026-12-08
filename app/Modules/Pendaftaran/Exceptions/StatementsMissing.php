<?php

declare(strict_types=1);

namespace Modules\Pendaftaran\Exceptions;

use RuntimeException;

/**
 * A required statement of the chosen class was not ticked (D-116): the server refuses the
 * registration without issuing a number.
 */
class StatementsMissing extends RuntimeException
{
    /**
     * @param list<string> $codes Codes of the statements that were not ticked
     */
    public function __construct(public readonly array $codes)
    {
        parent::__construct('Required statements not ticked: ' . implode(', ', $codes));
    }
}
