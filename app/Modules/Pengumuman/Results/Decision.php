<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Results;

/** What staff decide for one or many applicants: an outcome, a class when it is a placed one, and a note. */
final readonly class Decision
{
    /**
     * @param  int|null  $classTypeId  null with a placed outcome: everyone gets the class they chose
     * @param  string|null  $note  shown to the applicant with the result
     */
    public function __construct(public int $outcomeId, public ?int $classTypeId = null, public ?string $note = null) {}
}
