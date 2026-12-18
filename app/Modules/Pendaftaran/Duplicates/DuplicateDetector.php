<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Duplicates;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Support\Security\BlindIndex;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

/**
 * Finds registrations of the same academic year that may belong to the same child (D-032, D-045, D-243): the same
 * NIK or NISN (compared by blind index, so the encrypted numbers are never read) or the same normalised name
 * (`students.name_key`) and birth date. Deleted registrations and students do not count; cancelled ones do.
 *
 * Stateless (Octane-safe). The blind index key belongs to the current school, so another school's rows never match.
 */
final class DuplicateDetector
{
    /**
     * The applicant's values as entered; numbers and the name are normalised here.
     *
     * @param  array{nik?: string|null, nisn?: string|null, full_name?: string|null, birth_date?: string|DateTimeInterface|null}  $applicant
     * @param  int|null  $exceptRegistrationId  a registration to leave out (the one being edited)
     */
    public function find(array $applicant, AcademicYear $year, ?int $exceptRegistrationId = null): DuplicateResult
    {
        $nik = BlindIndex::forNullable($applicant['nik'] ?? null);
        $nisn = BlindIndex::forNullable($applicant['nisn'] ?? null);
        $name = BlindIndex::normalisedName((string) ($applicant['full_name'] ?? ''));
        $birthDate = $this->date($applicant['birth_date'] ?? null);
        $byName = $name !== '' && $birthDate !== null;

        if ($nik === null && $nisn === null && ! $byName) {
            return new DuplicateResult;
        }

        $registrations = Registration::query()
            ->where('academic_year_id', $year->id)
            ->when($exceptRegistrationId !== null, fn (Builder $query) => $query->whereKeyNot($exceptRegistrationId))
            ->whereHas('student', function (Builder $query) use ($nik, $nisn, $name, $birthDate, $byName): void {
                $query->where(function (Builder $query) use ($nik, $nisn, $name, $birthDate, $byName): void {
                    if ($nik !== null) {
                        $query->orWhere('nik_bidx', $nik);
                    }

                    if ($nisn !== null) {
                        $query->orWhere('nisn_bidx', $nisn);
                    }

                    if ($byName) {
                        $query->orWhere(fn (Builder $query) => $query->where('name_key', $name)->whereDate('birth_date', $birthDate));
                    }
                });
            })
            ->with('student:id,nik_bidx,nisn_bidx,name_key,birth_date')
            ->orderBy('id')
            ->get(['id', 'student_id']);

        $matches = [];

        foreach ($registrations as $registration) {
            $student = $registration->student;

            if ($nik !== null && $student->nik_bidx === $nik) {
                $matches[DuplicateMatch::Nik->value] = DuplicateMatch::Nik;
            }

            if ($nisn !== null && $student->nisn_bidx === $nisn) {
                $matches[DuplicateMatch::Nisn->value] = DuplicateMatch::Nisn;
            }

            if ($byName && $student->name_key === $name && $student->birth_date->toDateString() === $birthDate) {
                $matches[DuplicateMatch::NameAndBirthDate->value] = DuplicateMatch::NameAndBirthDate;
            }
        }

        return new DuplicateResult(
            array_values($registrations->map(fn (Registration $registration): int => $registration->id)->all()),
            array_values($matches),
        );
    }

    /** The birth date as `Y-m-d`, or null when empty or not a date. */
    private function date(string|DateTimeInterface|null $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }
}
