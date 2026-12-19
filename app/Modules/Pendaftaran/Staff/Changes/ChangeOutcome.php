<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

/**
 * What a staff change did: the areas that changed and the warnings to show with the success message, e.g. that the
 * wave or class is now over its quota (D-255). Staff are warned, never refused.
 */
final readonly class ChangeOutcome
{
    /**
     * @param  list<string>  $areas  the areas that changed (`class`, `wave`, `status`)
     * @param  list<string>  $warnings  translated sentences
     */
    public function __construct(
        public array $areas = [],
        public array $warnings = [],
    ) {}

    public function changed(): bool
    {
        return $this->areas !== [];
    }

    /** The warnings as one message, or null without any. */
    public function warning(): ?string
    {
        return $this->warnings === [] ? null : implode(' ', $this->warnings);
    }
}
