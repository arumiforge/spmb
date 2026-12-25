<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Selection;

use App\Modules\Pengaturan\Models\AcademicYear;
use Illuminate\Container\Attributes\Bind;

/**
 * Proposes results for staff on Hasil Seleksi (D-123, D-275), chosen by the school setting `selection.strategy`.
 * `manual` is the only strategy so far (ManualSelection: no proposals, scores are advice); a school-specific one
 * (D-169 layer 4) would be bound here through a selector reading that setting. A strategy never writes a result: only
 * staff decide, through Results\ResultDecisions.
 */
#[Bind(ManualSelection::class)]
interface SelectionStrategy
{
    /**
     * @param  list<int>  $registrationIds  registrations of the year
     * @return array<int, Suggestion> by registration id; an applicant without a proposal is left out
     */
    public function suggestions(AcademicYear $year, array $registrationIds): array;
}
