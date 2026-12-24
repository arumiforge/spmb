<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Enums\TestStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Enums\ScheduleChangeKind;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestScheduleChange;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Exceptions\AppendOnlyViolation;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * Test seats (R14, D-059…D-064, D-151): SeatService is the one place that changes seats; capacity, holiday, inactive,
 * year and wave refusals, the lowest free seat number, moves, removals, the change log, the audit events and the
 * registration's test status.
 */

beforeEach(function (): void {
    school('a');
});

/**
 * @return array{0: RegistrationWave, 1: list<Registration>}
 */
function seatApplicants(int $count): array
{
    $first = Applicants::registration();
    $list = [$first];

    for ($i = 1; $i < $count; $i++) {
        $list[] = Applicants::registration([], [], $first->wave, $first->classType);
    }

    return [$first->wave, $list];
}

function seatError(Closure $action): string
{
    try {
        $action();
    } catch (ValidationException $exception) {
        return (string) ($exception->errors()[SeatService::ERROR_KEY][0] ?? '');
    }

    throw new RuntimeException('Expected the seat change to be refused.');
}

function seatEvents(Registration $registration): array
{
    return AuditLog::query()
        ->where('auditable_id', (string) $registration->id)
        ->whereIn('event', array_map(static fn (AuditEvent $event): string => $event->value, AuditEvent::TEST_EVENTS))
        ->orderBy('id')
        ->get()
        ->map(static fn (AuditLog $log): string => $log->event instanceof AuditEvent ? $log->event->value : (string) $log->event)
        ->all();
}

it('places a seat, logs it and marks the registration scheduled', function (): void {
    [$wave, [$registration]] = seatApplicants(1);
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah);
    $session = TestSession::factory()->forYearOf($wave)->create();

    $seat = resolve(SeatService::class)->place($registration, $session, $staff->id);

    expect($seat->seat_number)->toBe(1)
        ->and($seat->status)->toBe(AssignmentStatus::Pending)
        ->and($seat->assigned_by)->toBe($staff->id)
        ->and($registration->test_status)->toBe(TestStatus::Scheduled)
        ->and($registration->isDirty())->toBeFalse()
        ->and($registration->refresh()->test_status)->toBe(TestStatus::Scheduled)
        ->and(seatEvents($registration))->toBe(['test_assigned']);

    $change = TestScheduleChange::query()->sole();
    expect($change->kind)->toBe(ScheduleChangeKind::Assigned)
        ->and($change->from_session_id)->toBeNull()
        ->and($change->to_session_id)->toBe($session->id)
        ->and($change->changed_by)->toBe($staff->id);

    $history = RegistrationHistory::query()->where('area', 'test_status')->sole();
    expect($history->from_value)->toBe('unscheduled')->and($history->to_value)->toBe('scheduled');

    $statusAudit = AuditLog::query()
        ->where('auditable_id', (string) $registration->id)
        ->where('event', AuditEvent::Updated->value)
        ->latest('id')
        ->first();
    expect(json_encode($statusAudit?->new_values, JSON_THROW_ON_ERROR))->toContain('scheduled');
});

it('leaves assigned_by empty for the automatic allocation', function (): void {
    [$wave, [$registration]] = seatApplicants(1);
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah);
    $session = TestSession::factory()->forYearOf($wave)->create();

    $seat = resolve(SeatService::class)->place($registration, $session, $staff->id, ScheduleChangeKind::Allocated);

    expect($seat->assigned_by)->toBeNull()
        ->and(TestScheduleChange::query()->sole()->kind)->toBe(ScheduleChangeKind::Allocated)
        ->and(seatEvents($registration))->toBe(['test_allocated']);
});

it('never fills a session past its quota unless the tick allows it', function (): void {
    [$wave, $registrations] = seatApplicants(3);
    $session = TestSession::factory()->forYearOf($wave)->quota(2)->create();
    $seats = resolve(SeatService::class);

    $seats->place($registrations[0], $session, null);
    $seats->place($registrations[1], $session, null);

    expect(seatError(fn () => $seats->place($registrations[2], $session, null)))->toContain('sudah penuh')
        ->and($session->freeSeats())->toBe(0)
        ->and($session->isFull())->toBeTrue()
        ->and(TestAssignment::query()->count())->toBe(2);

    $extra = $seats->place($registrations[2], $session, null, allowFull: true);

    expect($extra->seat_number)->toBe(3)
        ->and($session->freeSeats())->toBe(0)
        ->and(TestSession::query()->withCount('assignments')->sole()->assignments_count)->toBe(3);
});

it('locks the session row before it counts the seats', function (): void {
    [$wave, [$registration]] = seatApplicants(1);
    $session = TestSession::factory()->forYearOf($wave)->create();
    $locks = [];

    DB::connection('tenant')->listen(static function (QueryExecuted $query) use (&$locks): void {
        if (str_contains($query->sql, 'for update')) {
            $locks[] = $query->sql;
        }
    });

    resolve(SeatService::class)->place($registration, $session, null);

    expect(collect($locks)->contains(static fn (string $sql): bool => str_contains($sql, '"test_sessions"')))->toBeTrue()
        ->and(collect($locks)->contains(static fn (string $sql): bool => str_contains($sql, '"registrations"')))->toBeTrue();
});

it('refuses inactive sessions, holidays, other years and other waves', function (): void {
    [$wave, [$registration]] = seatApplicants(1);
    $seats = resolve(SeatService::class);

    $inactive = TestSession::factory()->forYearOf($wave)->inactive()->create();
    $holiday = TestSession::factory()->forYearOf($wave)->on(now()->addDays(3)->toDateString())->create();
    TestHoliday::factory()->on(now()->addDays(3)->toDateString())->create();
    $otherYear = TestSession::factory()->create();
    $otherWave = TestSession::factory()->forWave(RegistrationWave::factory()->number(2)->create(['academic_year_id' => $wave->academic_year_id]))->create();

    expect(seatError(fn () => $seats->place($registration, $inactive, null)))->toContain('tidak menerima peserta baru')
        ->and(seatError(fn () => $seats->place($registration, $holiday, null)))->toContain('hari libur')
        ->and(seatError(fn () => $seats->place($registration, $otherYear, null)))->toContain('tahun ajaran lain')
        ->and(seatError(fn () => $seats->place($registration, $otherWave, null)))->toContain('gelombang lain')
        ->and(TestAssignment::query()->count())->toBe(0)
        ->and(TestScheduleChange::query()->count())->toBe(0)
        ->and($registration->refresh()->test_status)->toBe(TestStatus::Unscheduled);

    $own = TestSession::factory()->forWave($wave)->create();
    expect($seats->place($registration, $own, null)->session_id)->toBe($own->id);
});

it('refuses a second seat, cancelled registrations and deleted sessions', function (): void {
    [$wave, [$placed, $cancelled]] = seatApplicants(2);
    $seats = resolve(SeatService::class);
    $session = TestSession::factory()->forYearOf($wave)->create();
    $gone = TestSession::factory()->forYearOf($wave)->create();
    $gone->delete();

    $seats->place($placed, $session, null);
    $cancelled->forceFill(['status' => RegistrationStatus::Cancelled])->saveQuietly();

    expect(seatError(fn () => $seats->place($placed, $session, null)))->toContain('sudah punya jadwal')
        ->and(seatError(fn () => $seats->place($cancelled, $session, null)))->toContain('sudah dibatalkan')
        ->and(seatError(fn () => $seats->place($placed->replicate(), $gone, null)))->toContain('tidak ditemukan');
});

it('gives the lowest free seat number, filling gaps', function (): void {
    [$wave, $registrations] = seatApplicants(4);
    $seats = resolve(SeatService::class);
    $session = TestSession::factory()->forYearOf($wave)->create();

    foreach (array_slice($registrations, 0, 3) as $registration) {
        $seats->place($registration, $session, null);
    }

    $seats->remove($registrations[1], null, 'Salah jadwal');

    expect($seats->place($registrations[3], $session, null)->seat_number)->toBe(2)
        ->and(TestAssignment::query()->orderBy('seat_number')->pluck('seat_number')->all())->toBe([1, 2, 3]);
});

it('moves a seat keeping one row, with the change log and audit', function (): void {
    [$wave, [$registration]] = seatApplicants(1);
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah);
    $seats = resolve(SeatService::class);
    $from = TestSession::factory()->forYearOf($wave)->on(now()->addDays(5)->toDateString())->create();
    $to = TestSession::factory()->forYearOf($wave)->on(now()->addDays(2)->toDateString())->create();

    $seat = $seats->place($registration, $from, null, ScheduleChangeKind::Allocated);

    expect($seats->isEarlier($seat, $to))->toBeTrue()
        ->and($seats->isEarlier($seat, $from))->toBeFalse()
        ->and(seatError(fn () => $seats->move($registration, $from, $staff->id, 'Sama')))->toContain('sudah berada di sesi ini');

    $moved = $seats->move($registration, $to, $staff->id, 'Bentrok acara keluarga');

    expect($moved->id)->toBe($seat->id)
        ->and($moved->session_id)->toBe($to->id)
        ->and($moved->status)->toBe(AssignmentStatus::Rescheduled)
        ->and($moved->assigned_by)->toBe($staff->id)
        ->and(TestAssignment::query()->where('registration_id', $registration->id)->count())->toBe(1)
        ->and($from->freeSeats())->toBe(20)
        ->and($to->freeSeats())->toBe(19)
        ->and($seats->seatOf($registration)?->session_id)->toBe($to->id)
        ->and(seatEvents($registration))->toBe(['test_allocated', 'test_moved'])
        ->and($registration->refresh()->test_status)->toBe(TestStatus::Scheduled);

    $change = TestScheduleChange::query()->orderByDesc('id')->first();
    expect($change?->kind)->toBe(ScheduleChangeKind::Moved)
        ->and($change?->from_session_id)->toBe($from->id)
        ->and($change?->to_session_id)->toBe($to->id)
        ->and($change?->reason)->toBe('Bentrok acara keluarga');

    $audit = AuditLog::query()->where('event', AuditEvent::TestMoved->value)->sole();
    expect($audit->old_values['session_id'] ?? null)->toBe($from->id)
        ->and($audit->new_values['session_id'] ?? null)->toBe($to->id);
});

it('checks the target of a move like a new seat', function (): void {
    [$wave, [$registration, $other]] = seatApplicants(2);
    $seats = resolve(SeatService::class);
    $from = TestSession::factory()->forYearOf($wave)->create();
    $full = TestSession::factory()->forYearOf($wave)->quota(1)->create();
    $seats->place($other, $full, null);
    $seats->place($registration, $from, null);

    expect(seatError(fn () => $seats->move($registration, $full, null, 'Pindah')))->toContain('sudah penuh')
        ->and($seats->move($registration, $full, null, 'Pindah', allowFull: true)->seat_number)->toBe(2);
});

it('removes a seat, frees it and marks the registration unscheduled', function (): void {
    [$wave, [$registration]] = seatApplicants(1);
    $seats = resolve(SeatService::class);
    $session = TestSession::factory()->forYearOf($wave)->create();
    $seats->place($registration, $session, null);

    $seats->remove($registration, null, 'Tidak jadi ikut tes');

    expect(TestAssignment::query()->count())->toBe(0)
        ->and($session->freeSeats())->toBe(20)
        ->and($registration->test_status)->toBe(TestStatus::Unscheduled)
        ->and($registration->refresh()->test_status)->toBe(TestStatus::Unscheduled)
        ->and(seatEvents($registration))->toBe(['test_assigned', 'test_removed'])
        ->and(TestScheduleChange::query()->orderBy('id')->pluck('kind')->map->value->all())->toBe(['assigned', 'removed'])
        ->and(seatError(fn () => $seats->remove($registration, null, 'Lagi')))->toContain('belum punya jadwal');
});

it('refuses to move or remove a seat marked present or finished', function (AssignmentStatus $status): void {
    [$wave, [$registration]] = seatApplicants(1);
    $seats = resolve(SeatService::class);
    $session = TestSession::factory()->forYearOf($wave)->create();
    $other = TestSession::factory()->forYearOf($wave)->create();
    $seats->place($registration, $session, null)->forceFill(['status' => $status])->save();

    expect(seatError(fn () => $seats->move($registration, $other, null, 'Pindah')))->toContain('tidak bisa diubah')
        ->and(seatError(fn () => $seats->remove($registration, null, 'Hapus')))->toContain('tidak bisa diubah')
        ->and(TestAssignment::query()->sole()->session_id)->toBe($session->id);
})->with([AssignmentStatus::Present, AssignmentStatus::Finished]);

it('keeps the change log append-only', function (): void {
    [$wave, [$registration]] = seatApplicants(1);
    resolve(SeatService::class)->place($registration, TestSession::factory()->forYearOf($wave)->create(), null);
    $change = TestScheduleChange::query()->sole();

    expect(fn () => $change->forceFill(['reason' => 'ubah'])->save())->toThrow(AppendOnlyViolation::class)
        ->and(fn () => $change->delete())->toThrow(AppendOnlyViolation::class)
        ->and(fn () => TestScheduleChange::query()->update(['reason' => 'x']))->toThrow(AppendOnlyViolation::class)
        ->and(fn () => TestScheduleChange::query()->delete())->toThrow(AppendOnlyViolation::class);
});

it('keeps one school\'s seats out of another school', function (): void {
    [$wave, [$registration]] = seatApplicants(1);
    resolve(SeatService::class)->place($registration, TestSession::factory()->forYearOf($wave)->create(), null);

    school('b');

    expect(TestAssignment::query()->count())->toBe(0)
        ->and(TestSession::query()->count())->toBe(0)
        ->and(TestScheduleChange::query()->count())->toBe(0);

    school('a');

    expect(TestAssignment::query()->count())->toBe(1);
});
