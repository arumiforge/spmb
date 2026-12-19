<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Applicant\Access;

use App\Modules\Pendaftaran\Models\Registration;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finds the registration for Cek Status (D-245): the registration number (spaces dropped, any dash written as `-`,
 * letters compared in upper case as issued, or as typed) and the student's date of birth (`YYYY-MM-DD`). Cancelled
 * registrations are found too; deleted ones are not. Null for anything that does not match, so the caller can answer
 * with one generic message. Stateless; reads the current school's tenant connection.
 */
final class ApplicantLookup
{
    /** Longest number accepted (the column holds 30 characters). */
    public const int MAX_NUMBER_LENGTH = 30;

    public function find(mixed $number, mixed $birthDate): ?Registration
    {
        $number = self::normaliseNumber($number);
        $date = self::date($birthDate);

        if ($number === null || $date === null) {
            return null;
        }

        return Registration::query()
            ->whereIn('registration_number', array_values(array_unique([mb_strtoupper($number), $number])))
            ->whereHas('student', static fn (Builder $student): Builder => $student->whereDate('birth_date', $date))
            ->first();
    }

    /** The number as typed without spaces and with plain dashes, or null when empty or too long. */
    public static function normaliseNumber(mixed $number): ?string
    {
        if (! is_string($number)) {
            return null;
        }

        $number = (string) preg_replace('/\s+/u', '', $number);
        $number = (string) preg_replace('/[\x{2010}-\x{2015}\x{2212}\x{FE63}\x{FF0D}]/u', '-', $number);

        return $number === '' || mb_strlen($number) > self::MAX_NUMBER_LENGTH ? null : $number;
    }

    /** A real calendar date `YYYY-MM-DD`, or null. */
    public static function date(mixed $value): ?string
    {
        if (! is_string($value) || preg_match('/\A\d{4}-\d{2}-\d{2}\z/', trim($value)) !== 1) {
            return null;
        }

        $value = trim($value);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value ? $value : null;
    }
}
