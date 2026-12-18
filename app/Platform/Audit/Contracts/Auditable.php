<?php

declare(strict_types=1);

namespace App\Platform\Audit\Contracts;

/**
 * A model whose changes are written to the audit log (D-184). Changes of sensitive attributes (encrypted identity
 * numbers, …) are logged as changed without their values; excluded attributes (income, D-126/D-161; timestamps) are
 * not logged at all.
 */
interface Auditable
{
    /**
     * Attributes logged as "diubah" without old or new value. Encrypted-cast attributes are always treated as
     * sensitive, listed here or not.
     *
     * @return list<string>
     */
    public function auditSensitiveAttributes(): array;

    /**
     * Attributes never logged.
     *
     * @return list<string>
     */
    public function auditExcludedAttributes(): array;
}
