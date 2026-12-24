<?php

declare(strict_types=1);

namespace App\Modules\Tes\Participants;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Scheduling\AllocationSource;
use App\Modules\Tes\Scheduling\Candidate;
use App\Modules\Tes\Support\DayLabel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Route;

/**
 * Page data of "Peserta Tes": one page of seats grouped per session, or one page of applicants without a seat, and
 * the choices of the filters. The links depend on what the reader may open.
 */
final readonly class ParticipantList
{
    public const int PER_PAGE = 50;

    public function __construct(private AllocationSource $source) {}

    /**
     * One page of seats, grouped per session in time order. `count` is the session's number of participants under the
     * same filters, also when a page break splits the session.
     *
     * @return array{groups: list<array<string, mixed>>, pagination: array<string, mixed>}
     */
    public function seated(int $academicYearId, ParticipantFilters $filters, bool $canView): array
    {
        $query = ParticipantQuery::seated($academicYearId, $filters);
        $page = $query->clone()
            ->with([
                'registration:id,student_id,registration_number,wave_id,class_type_id',
                'registration.student:id,full_name',
                'registration.wave:id,name',
                'registration.classType:id,name',
                'session.room',
            ])
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        /** @var array<int, non-empty-list<TestAssignment>> $seats */
        $seats = [];

        foreach ($page->items() as $assignment) {
            $seats[$assignment->session_id][] = $assignment;
        }

        $counts = $seats === [] ? [] : $query->clone()->toBase()->reorder()
            ->whereIn('test_assignments.session_id', array_keys($seats))
            ->groupBy('test_assignments.session_id')
            ->select('test_assignments.session_id')
            ->selectRaw('count(*) as participants')
            ->pluck('participants', 'session_id')
            ->all();

        $groups = [];

        foreach ($seats as $sessionId => $assignments) {
            $session = $assignments[0]->session;
            $count = $counts[$sessionId] ?? null;
            $groups[] = [
                'id' => $sessionId,
                'day' => DayLabel::of($session->test_date),
                'startsAt' => $session->starts_at,
                'endsAt' => $session->ends_at,
                'label' => $session->label === '' ? null : $session->label,
                'room' => $session->room->name,
                'location' => $session->room->location === '' ? null : $session->room->location,
                'count' => is_numeric($count) ? (int) $count : count($assignments),
                'participants' => array_map(static fn (TestAssignment $assignment): array => [
                    ...self::applicant($assignment->registration, $canView),
                    'seatNumber' => $assignment->seat_number,
                    'status' => ['value' => $assignment->status->value, 'label' => $assignment->status->label()],
                ], $assignments),
            ];
        }

        return ['groups' => $groups, 'pagination' => $this->pagination($page)];
    }

    /**
     * One page of applicants without a seat. `eligible`: automatic scheduling would take them now
     * (`tes.eligible_statuses`, `tes.require_complete_documents`), read from the same source as the scheduling itself.
     *
     * @return array{waiting: list<array<string, mixed>>, pagination: array<string, mixed>}
     */
    public function waiting(int $academicYearId, ParticipantFilters $filters, bool $canView): array
    {
        $page = ParticipantQuery::waiting($academicYearId, $filters)
            ->with(['student:id,full_name', 'wave:id,name', 'classType:id,name'])
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $eligible = $page->items() === [] ? [] : array_flip(array_map(
            static fn (Candidate $candidate): int => $candidate->registrationId,
            $this->source->candidates($academicYearId, $filters->waveId),
        ));

        return [
            'waiting' => array_values(array_map(static fn (Registration $registration): array => [
                ...self::applicant($registration, $canView),
                'eligible' => isset($eligible[$registration->id]),
            ], $page->items())),
            'pagination' => $this->pagination($page),
        ];
    }

    /**
     * Choices of the filters: the year's sessions with their dates and rooms, the waves, the classes, the seat status.
     *
     * @return array<string, list<array{value: string, label: string}>>
     */
    public function options(int $academicYearId, bool $waiting): array
    {
        $choice = static fn (string $value, string $label): array => ['value' => $value, 'label' => $label];
        /** @var Collection<int, TestSession> $sessions */
        $sessions = $waiting ? new Collection : TestSession::query()
            ->where('academic_year_id', $academicYearId)
            ->with('room')
            ->get()
            // The order of the list itself.
            ->sortBy(static fn (TestSession $session): array => [
                $session->test_date->toDateString(), $session->starts_at, $session->room->sort_order, $session->room->name, $session->id,
            ]);
        $dates = [];
        $rooms = [];

        foreach ($sessions as $session) {
            $date = $session->test_date->toDateString();
            $dates[$date] ??= $choice($date, DayLabel::of($session->test_date));
            $rooms[$session->room_id] ??= $session->room;
        }

        usort($rooms, static fn (TestRoom $a, TestRoom $b): int => [$a->sort_order, $a->name] <=> [$b->sort_order, $b->name]);

        return [
            'sessions' => array_values($sessions->map(static fn (TestSession $session): array => $choice(
                (string) $session->id,
                implode(' · ', array_filter([
                    DayLabel::of($session->test_date),
                    $session->starts_at.'–'.$session->ends_at,
                    $session->room->name,
                    $session->label,
                ], static fn (?string $part): bool => $part !== null && $part !== '')),
            ))->all()),
            'dates' => array_values($dates),
            'rooms' => array_map(static fn (TestRoom $room): array => $choice((string) $room->id, $room->name), $rooms),
            'waves' => array_values(RegistrationWave::query()->where('academic_year_id', $academicYearId)->ordered()->get()
                ->map(static fn (RegistrationWave $wave): array => $choice((string) $wave->id, $wave->name))->all()),
            'classes' => array_values(ClassType::query()->ordered()->get()
                ->map(static fn (ClassType $class): array => $choice((string) $class->id, $class->name))->all()),
            'statuses' => array_map(
                static fn (AssignmentStatus $status): array => $choice($status->value, $status->label()),
                AssignmentStatus::cases(),
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function applicant(Registration $registration, bool $canView): array
    {
        return [
            'id' => $registration->id,
            'name' => $registration->student->full_name,
            'number' => $registration->registration_number,
            'className' => $registration->classType->name,
            'waveName' => $registration->wave->name,
            'urls' => [
                'detail' => $canView && Route::has('pendaftar.show')
                    ? route('pendaftar.show', $registration->id, absolute: false)
                    : null,
                'schedule' => Route::has('tes.jadwal-pendaftar')
                    ? route('tes.jadwal-pendaftar', ['registration' => $registration->id], absolute: false)
                    : null,
            ],
        ];
    }

    /**
     * @template TItem
     *
     * @param  LengthAwarePaginator<int, TItem>  $page
     * @return array{page: int, lastPage: int, total: int, previous: string|null, next: string|null}
     */
    private function pagination(LengthAwarePaginator $page): array
    {
        return [
            'page' => $page->currentPage(),
            'lastPage' => $page->lastPage(),
            'total' => $page->total(),
            'previous' => $page->previousPageUrl(),
            'next' => $page->nextPageUrl(),
        ];
    }
}
