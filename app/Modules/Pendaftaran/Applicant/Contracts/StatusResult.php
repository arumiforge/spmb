<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Contracts;

use App\Modules\Pendaftaran\Models\Registration;

/**
 * The applicant's selection result for the status page (D-124, D-156). Bound by the Pengumuman module, which checks
 * its own module switch and the visibility rule at each request; the page never decides itself what may be shown.
 *
 * Shape of the answer (texts already in the request's language):
 * - `code`: the outcome's fixed code; `label`: its name for people; `placed`: whether it gives a place in a class;
 * - `className`: the class of the place, null for an outcome without one;
 * - `note`: the committee's words for this applicant; `nextNote`: what the school tells every applicant with a result
 *   (setting `results.note`);
 * - `announcement`: the public announcement it belongs to, `publishedOn` as a date for people.
 * null: nothing to show, whatever the reason (module off, not decided, not announced, cancelled). The page then says
 * the same as before, so nobody can tell that a result is waiting.
 */
interface StatusResult
{
    /**
     * @return array{code: string, label: string, placed: bool, className: string|null, note: string|null, nextNote: string|null, announcement: array{title: string, url: string, publishedOn: string}}|null
     */
    public function forApplicant(Registration $registration): ?array;
}
