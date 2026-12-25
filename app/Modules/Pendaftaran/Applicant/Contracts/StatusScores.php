<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Contracts;

use App\Modules\Pendaftaran\Models\Registration;

/**
 * The applicant's test scores for the status page (D-155, D-273). Bound by the Tes module. The page asks only while
 * the applicant's result is shown; the module adds its own conditions: the school shows scores (flow option
 * `announcement.show_scores`, off by default) and every active component of the applicant is announced.
 *
 * `rows`: one line per active component, values written as Indonesian numbers ("85,5") in every language; `total`:
 * the sum of the numbers; `weighted`: the final score, null when no component has a weight. Notes are never part of
 * it. null: nothing to show.
 */
interface StatusScores
{
    /**
     * @return array{rows: list<array{name: string, value: string}>, total: string|null, weighted: string|null}|null
     */
    public function forApplicant(Registration $registration): ?array;
}
