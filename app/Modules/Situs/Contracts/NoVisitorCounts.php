<?php

declare(strict_types=1);

namespace App\Modules\Situs\Contracts;

/** No visitor counter (Analitik not installed). */
final class NoVisitorCounts implements VisitorCounts
{
    public function footer(): ?array
    {
        return null;
    }
}
