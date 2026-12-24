<?php

declare(strict_types=1);

namespace App\Modules\Tes\Participants;

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Support\Security\BlindIndex;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * The two lists of "Peserta Tes" for one academic year of the current school (tenant connection): applicants with a
 * seat, in session order, and applicants still without one, in the order automatic scheduling takes them. Cancelled
 * and deleted registrations never appear. The search looks in the registration number and the name only; no identity
 * number is selected or searched.
 */
final class ParticipantQuery
{
    /**
     * Seats by date, start time, room, session and seat number.
     *
     * @return Builder<TestAssignment>
     */
    public static function seated(int $academicYearId, ParticipantFilters $filters): Builder
    {
        $query = TestAssignment::query()
            ->select('test_assignments.*')
            ->join('registrations', 'registrations.id', '=', 'test_assignments.registration_id')
            ->join('students', 'students.id', '=', 'registrations.student_id')
            ->join('test_sessions', 'test_sessions.id', '=', 'test_assignments.session_id')
            ->join('test_rooms', 'test_rooms.id', '=', 'test_sessions.room_id')
            ->when($filters->sessionId !== null, static fn (Builder $inner) => $inner->where('test_assignments.session_id', $filters->sessionId))
            ->when($filters->date !== null, static fn (Builder $inner) => $inner->where('test_sessions.test_date', $filters->date))
            ->when($filters->roomId !== null, static fn (Builder $inner) => $inner->where('test_sessions.room_id', $filters->roomId))
            ->when($filters->status instanceof AssignmentStatus, static fn (Builder $inner) => $inner->where('test_assignments.status', $filters->status?->value))
            ->oldest('test_sessions.test_date')
            ->oldest('test_sessions.starts_at')
            ->orderBy('test_rooms.sort_order')
            ->orderBy('test_rooms.name')
            ->orderBy('test_sessions.id')
            ->orderByRaw('test_assignments.seat_number asc nulls last')
            ->orderBy('test_assignments.id');

        self::applicants($query, $academicYearId, $filters);

        return $query;
    }

    /**
     * Applicants without a seat by wave, then registration time (the order of automatic scheduling, D-060).
     *
     * @return Builder<Registration>
     */
    public static function waiting(int $academicYearId, ParticipantFilters $filters): Builder
    {
        $query = Registration::query()
            ->select([
                'registrations.id', 'registrations.student_id', 'registrations.registration_number',
                'registrations.wave_id', 'registrations.class_type_id',
            ])
            ->join('students', 'students.id', '=', 'registrations.student_id')
            ->join('registration_waves', 'registration_waves.id', '=', 'registrations.wave_id')
            ->whereNotExists(static fn (QueryBuilder $inner) => $inner->selectRaw('1')
                ->from('test_assignments')
                ->whereColumn('test_assignments.registration_id', 'registrations.id'))
            ->orderBy('registration_waves.number')
            ->oldest('registrations.registered_at')
            ->orderBy('registrations.id');

        self::applicants($query, $academicYearId, $filters);

        return $query;
    }

    /**
     * The applicants both lists may show, and the filters they share.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query  joined to `registrations` and `students`
     */
    private static function applicants(Builder $query, int $academicYearId, ParticipantFilters $filters): void
    {
        $query
            ->where('registrations.academic_year_id', $academicYearId)
            ->whereNull('registrations.deleted_at')
            ->where('registrations.status', '<>', RegistrationStatus::Cancelled->value)
            ->whereNull('students.deleted_at')
            ->when($filters->waveId !== null, static fn (Builder $inner) => $inner->where('registrations.wave_id', $filters->waveId))
            ->when($filters->classTypeId !== null, static fn (Builder $inner) => $inner->where('registrations.class_type_id', $filters->classTypeId));

        if ($filters->search === '') {
            return;
        }

        $number = '%'.addcslashes(mb_strtolower($filters->search), '%_\\').'%';
        $name = BlindIndex::normalisedName($filters->search);

        $query->where(static function (Builder $where) use ($number, $name): void {
            $where->whereRaw('lower(registrations.registration_number) like ?', [$number]);

            if ($name !== '') {
                $where->orWhere('students.name_key', 'like', '%'.addcslashes($name, '%_\\').'%');
            }
        });
    }
}
