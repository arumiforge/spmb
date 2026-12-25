<?php

declare(strict_types=1);

namespace App\Modules\Tes\Scores;

/** What one save of the score sheet changed. */
final readonly class ScoreEntrySaved
{
    public function __construct(public int $values, public int $notes, public int $registrations) {}
}
