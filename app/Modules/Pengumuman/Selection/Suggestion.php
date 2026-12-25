<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Selection;

/** What a selection strategy proposes for one applicant, with the reason staff read. */
final readonly class Suggestion
{
    public function __construct(public int $outcomeId, public string $reason) {}
}
