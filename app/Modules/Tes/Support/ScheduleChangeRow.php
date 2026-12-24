<?php

declare(strict_types=1);

namespace App\Modules\Tes\Support;

use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Models\TestScheduleChange;
use App\Modules\Tes\Models\TestSession;
use Closure;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Route;

/**
 * One row of the schedule change log for a page: when (school time zone), who, what kind, from which session to which,
 * why and by whom. Load the changes with `with(ScheduleChangeRow::relations())`, so a list needs a fixed number of
 * queries and only the applicant's name and number are read. A deleted registration, student or session still reads.
 */
final readonly class ScheduleChangeRow
{
    /** The page of one applicant's test seat; the name is a link once that page exists. */
    public const string APPLICANT_ROUTE = 'tes.jadwal-pendaftar';

    public function __construct(private SchoolTime $time) {}

    /**
     * @return array<string, Closure(Relation<*, *, *>): mixed>
     */
    public static function relations(): array
    {
        $session = static fn (Relation $query): mixed => $query->with('room');

        return [
            'registration' => static fn (Relation $query): mixed => $query
                ->select(['id', 'student_id', 'registration_number', 'deleted_at'])
                ->with(['student' => static fn (Relation $student): mixed => $student
                    ->withoutGlobalScope(SoftDeletingScope::class)
                    ->select(['id', 'full_name'])]),
            'fromSession' => $session,
            'toSession' => $session,
            'changer' => static fn (Relation $query): mixed => $query->select(['id', 'name']),
        ];
    }

    /**
     * `from` and `to` are null when the applicant had, or has, no seat. `by` is null when the system did it.
     *
     * @return array{
     *     id: int,
     *     day: string,
     *     time: string,
     *     applicant: array{name: string, number: string, deleted: bool, url: string|null},
     *     kind: string,
     *     kindLabel: string,
     *     from: array{day: string|null, time: string|null, room: string|null, deleted: bool}|null,
     *     to: array{day: string|null, time: string|null, room: string|null, deleted: bool}|null,
     *     reason: string|null,
     *     by: string|null,
     * }
     */
    public function of(TestScheduleChange $change): array
    {
        $at = $change->created_at->toImmutable()->setTimezone($this->time->zone());

        return [
            'id' => $change->id,
            'day' => DayLabel::of($at),
            'time' => $at->format('H:i'),
            'applicant' => $this->applicant($change->registration),
            'kind' => $change->kind->value,
            'kindLabel' => $change->kind->label(),
            'from' => $this->session($change->from_session_id, $change->fromSession),
            'to' => $this->session($change->to_session_id, $change->toSession),
            'reason' => $change->reason,
            'by' => $change->changer?->name,
        ];
    }

    /**
     * @return array{name: string, number: string, deleted: bool, url: string|null}
     */
    private function applicant(Registration $registration): array
    {
        $deleted = $registration->trashed();

        return [
            'name' => $registration->student->full_name,
            'number' => $registration->registration_number,
            'deleted' => $deleted,
            'url' => ! $deleted && Route::has(self::APPLICANT_ROUTE)
                ? route(self::APPLICANT_ROUTE, ['registration' => $registration->id], absolute: false)
                : null,
        ];
    }

    /**
     * The table keeps only the session's id, so a session that is gone for good has no day, time or room.
     *
     * @return array{day: string|null, time: string|null, room: string|null, deleted: bool}|null
     */
    private function session(?int $id, ?TestSession $session): ?array
    {
        if ($id === null) {
            return null;
        }

        if (! $session instanceof TestSession) {
            return ['day' => null, 'time' => null, 'room' => null, 'deleted' => true];
        }

        return [
            'day' => DayLabel::of($session->test_date),
            'time' => "{$session->starts_at}–{$session->ends_at}",
            'room' => $session->room->name,
            'deleted' => $session->trashed(),
        ];
    }
}
