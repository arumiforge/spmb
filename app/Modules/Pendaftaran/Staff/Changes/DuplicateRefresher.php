<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Changes;

use App\Modules\Pendaftaran\Duplicates\DuplicateDetector;
use App\Modules\Pendaftaran\Duplicates\DuplicateResult;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;

/**
 * Keeps `registrations.possible_duplicate` right after a staff change (D-045, D-251): the changed registration is
 * checked again (DuplicateDetector, by blind index and normalised name), and so are the registrations it matched
 * before or matches now, because a corrected NIK can end a match on both sides. Never blocks a change.
 */
final readonly class DuplicateRefresher
{
    public function __construct(private DuplicateDetector $detector) {}

    /** The registrations of the same year that may be the same child. */
    public function check(Registration $registration): DuplicateResult
    {
        $registration->loadMissing('student');
        $student = $registration->student;
        $year = AcademicYear::query()->find($registration->academic_year_id);

        if (! $year instanceof AcademicYear) {
            return new DuplicateResult;
        }

        return $this->detector->find([
            'nik' => $student->nik,
            'nisn' => $student->nisn,
            'full_name' => $student->full_name,
            'birth_date' => $student->birth_date,
        ], $year, $registration->id);
    }

    /**
     * Sets the flag of `$registration` (unless it is deleted) and of the other registrations given.
     *
     * @param  list<int>  $others  registrations it matched before the change
     */
    public function refresh(Registration $registration, array $others = []): void
    {
        $ids = $others;

        if (! $registration->trashed()) {
            $result = $this->check($registration);
            $this->flag($registration, $result->isPossibleDuplicate());
            $ids = [...$ids, ...$result->registrationIds];
        }

        $ids = array_values(array_unique(array_diff($ids, [$registration->id])));

        foreach (Registration::query()->whereKey($ids)->with('student')->get() as $other) {
            $this->flag($other, $this->check($other)->isPossibleDuplicate());
        }
    }

    private function flag(Registration $registration, bool $duplicate): void
    {
        if ($registration->possible_duplicate !== $duplicate) {
            $registration->possible_duplicate = $duplicate;
            $registration->save();
        }
    }
}
