<?php

declare(strict_types=1);

namespace App\Modules\Pendaftaran\Staff\Listing;

use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Support\Security\BlindIndex;
use Illuminate\Database\Eloquent\Builder;

/**
 * The one query behind Data Pendaftar, its export and the counts of the dashboard (D-250). Registrations of the
 * current school's database (tenant connection) joined to their student for the name. The search looks in the
 * registration number, the normalised name (`students.name_key`) and, for a NISN, only its blind index: NIK and KK
 * numbers are never searched, and no number is compared in clear text.
 */
final class RegistrationQuery
{
    /** A NISN has ten digits; only then is the blind index asked. */
    private const int NISN_DIGITS = 10;

    /**
     * @return Builder<Registration>
     */
    public static function for(RegistrationFilters $filters): Builder
    {
        $query = self::base($filters);
        self::search($query, $filters->search);
        self::sort($query, $filters->sort);

        return $query;
    }

    /**
     * The filters without search and sort (also used for the dashboard counts).
     *
     * @return Builder<Registration>
     */
    public static function base(RegistrationFilters $filters): Builder
    {
        $query = Registration::query()
            ->select('registrations.*')
            ->join('students', 'students.id', '=', 'registrations.student_id')
            ->whereNull('students.deleted_at');

        if ($filters->yearId !== null) {
            $query->where('registrations.academic_year_id', $filters->yearId);
        }

        if ($filters->waveId !== null) {
            $query->where('registrations.wave_id', $filters->waveId);
        }

        if ($filters->classTypeId !== null) {
            $query->where('registrations.class_type_id', $filters->classTypeId);
        }

        if ($filters->status instanceof RegistrationStatus) {
            $query->where('registrations.status', $filters->status->value);
        }

        if ($filters->documents instanceof DocumentProgress) {
            $query->where('registrations.document_status', $filters->documents->value);
        }

        if ($filters->duplicatesOnly) {
            $query->where('registrations.possible_duplicate', true);
        }

        return $query;
    }

    /**
     * @param  Builder<Registration>  $query
     */
    private static function search(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $number = '%'.addcslashes(mb_strtolower($search), '%_\\').'%';
        $name = BlindIndex::normalisedName($search);
        $digits = BlindIndex::digits($search);
        $nisn = $digits === preg_replace('/\s+/', '', $search) && strlen($digits) === self::NISN_DIGITS
            ? BlindIndex::for($digits)
            : null;

        $query->where(static function (Builder $where) use ($number, $name, $nisn): void {
            $where->whereRaw('lower(registrations.registration_number) like ?', [$number]);

            if ($name !== '') {
                $where->orWhere('students.name_key', 'like', '%'.addcslashes($name, '%_\\').'%');
            }

            if ($nisn !== null) {
                $where->orWhere('students.nisn_bidx', $nisn);
            }
        });
    }

    /**
     * @param  Builder<Registration>  $query
     */
    private static function sort(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = match (ltrim($sort, '-')) {
            'nama' => 'students.name_key',
            'nomor' => 'registrations.registration_number',
            default => 'registrations.registered_at',
        };

        $query->orderBy($column, $direction)->orderBy('registrations.id', $direction);
    }
}
