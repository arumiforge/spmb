<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\TestStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\SchoolTime;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Enums\ScheduleChangeKind;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestScheduleChange;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use App\Modules\Tes\Seats\StaffSeatChanges;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * Attendance on a test seat (R15a, D-061, D-151, D-268): SeatService::record() and markRemainingAbsent(), one audit
 * event per child, undo, and StaffSeatChanges::arrive() for someone who turns up at another session.
 */

beforeEach(function (): void {
    school('a');
});

/**
 * @return array{0: RegistrationWave, 1: list<Registration>, 2: TestSession}
 */
function attendees(int $count, int $daysAhead = 0): array
{
    $first = Applicants::registration();
    $list = [$first];

    for ($i = 1; $i < $count; $i++) {
        $list[] = Applicants::registration([], [], $first->wave, $first->classType);
    }

    $session = TestSession::factory()->forYearOf($first->wave)->on(today()->addDays($daysAhead)->toDateString())->create();

    foreach ($list as $registration) {
        resolve(SeatService::class)->place($registration, $session, null);
    }

    return [$first->wave, $list, $session];
}

function attendanceError(Closure $action): string
{
    try {
        $action();
    } catch (ValidationException $exception) {
        return (string) ($exception->errors()[SeatService::ERROR_KEY][0] ?? '');
    }

    throw new RuntimeException('Expected the attendance to be refused.');
}

function attendanceLogs(Registration $registration): array
{
    return AuditLog::query()
        ->where('auditable_id', (string) $registration->id)
        ->where('event', AuditEvent::TestAttendance)
        ->orderBy('id')
        ->get()
        ->map(static fn (AuditLog $log): string => ($log->old_values['status'] ?? '?').'>'.($log->new_values['status'] ?? '?'))
        ->all();
}

function seatStatus(Registration $registration): ?AssignmentStatus
{
    return TestAssignment::query()->where('registration_id', $registration->id)->first()?->status;
}

it('records present with the time, the staff member and exactly one audit event', function (): void {
    [, [$registration], $session] = attendees(1);
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    $before = AuditLog::query()->where('auditable_id', (string) $registration->id)->count();

    expect(resolve(SeatService::class)->record($registration, AssignmentStatus::Present, $staff->id, $session))->toBeTrue();

    $seat = TestAssignment::query()->sole();
    expect($seat->status)->toBe(AssignmentStatus::Present)
        ->and($seat->attended_at)->not->toBeNull()
        ->and($seat->recorded_by)->toBe($staff->id)
        ->and($registration->test_status)->toBe(TestStatus::Present)
        ->and($registration->refresh()->test_status)->toBe(TestStatus::Present)
        ->and(attendanceLogs($registration))->toBe(['pending>present'])
        ->and(AuditLog::query()->where('auditable_id', (string) $registration->id)->count())->toBe($before + 1);

    $history = RegistrationHistory::query()->where('area', 'test_status')->latest('id')->first();
    expect($history?->from_value)->toBe('scheduled')
        ->and($history?->to_value)->toBe('present')
        ->and($history?->changed_by)->toBe($staff->id);
});

it('changes and logs nothing when the status is the same', function (AssignmentStatus $status): void {
    [, [$registration], $session] = attendees(1);
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    $seats = resolve(SeatService::class);
    $seats->record($registration, $status, $staff->id, $session);
    $logs = AuditLog::query()->count();
    $row = TestAssignment::query()->sole()->getAttributes();

    $this->travel(5)->minutes();

    expect($seats->record($registration, $status, $staff->id, $session))->toBeFalse()
        ->and(AuditLog::query()->count())->toBe($logs)
        ->and(TestAssignment::query()->sole()->getAttributes())->toBe($row);
})->with([AssignmentStatus::Pending, AssignmentStatus::Present, AssignmentStatus::Absent, AssignmentStatus::Finished]);

it('undoes any mark back to "Belum tes", also days later', function (AssignmentStatus $status, TestStatus $marked): void {
    [, [$registration], $session] = attendees(1);
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    $seats = resolve(SeatService::class);
    $seats->record($registration, $status, $staff->id, $session);
    expect($registration->refresh()->test_status)->toBe($marked);

    $this->travel(3)->days();

    expect($seats->record($registration, AssignmentStatus::Pending, $staff->id, $session))->toBeTrue();

    $seat = TestAssignment::query()->sole();
    expect($seat->status)->toBe(AssignmentStatus::Pending)
        ->and($seat->attended_at)->toBeNull()
        ->and($seat->recorded_by)->toBeNull()
        ->and($registration->refresh()->test_status)->toBe(TestStatus::Scheduled)
        ->and(attendanceLogs($registration))->toBe(['pending>'.$status->value, $status->value.'>pending']);
})->with([
    [AssignmentStatus::Present, TestStatus::Present],
    [AssignmentStatus::Absent, TestStatus::Absent],
    [AssignmentStatus::Finished, TestStatus::Finished],
]);

it('keeps the time of arrival when the test is finished and clears it for absent', function (): void {
    [, [$registration], $session] = attendees(1);
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    $seats = resolve(SeatService::class);

    $seats->record($registration, AssignmentStatus::Present, $staff->id, $session);
    $arrived = TestAssignment::query()->sole()->attended_at;
    $this->travel(90)->minutes();
    $seats->record($registration, AssignmentStatus::Finished, $staff->id, $session);
    expect(TestAssignment::query()->sole()->attended_at?->equalTo($arrived))->toBeTrue();

    $seats->record($registration, AssignmentStatus::Absent, $staff->id, $session);
    expect(TestAssignment::query()->sole()->attended_at)->toBeNull();
});

it('refuses attendance without a seat, in another session, and for a cancelled or deleted registration', function (): void {
    [$wave, [$registration, $cancelled, $deleted], $session] = attendees(3);
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    $seats = resolve(SeatService::class);
    $other = TestSession::factory()->forYearOf($wave)->create();
    $unseated = Applicants::registration([], [], $wave, $registration->classType);
    Registration::query()->whereKey($cancelled->id)->toBase()->update(['status' => 'cancelled']);
    Registration::query()->whereKey($deleted->id)->toBase()->update(['deleted_at' => now()]);

    $record = static fn (Registration $who, ?TestSession $at = null): string => attendanceError(
        static fn (): bool => $seats->record($who, AssignmentStatus::Present, $staff->id, $at),
    );

    expect($record($unseated))->toContain('belum punya jadwal')
        ->and($record($registration, $other))->toContain('ada di sesi lain')
        ->and($record($cancelled, $session))->toContain('sudah dibatalkan')
        ->and($record($deleted, $session))->toContain('tidak ditemukan')
        ->and(AuditLog::query()->where('event', AuditEvent::TestAttendance)->exists())->toBeFalse();
});

it('returns the test status to scheduled when someone marked absent is moved', function (): void {
    [$wave, [$registration], $session] = attendees(1);
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah);
    $seats = resolve(SeatService::class);
    $later = TestSession::factory()->forYearOf($wave)->on(today()->addDays(4)->toDateString())->create();
    $seats->record($registration, AssignmentStatus::Absent, $staff->id, $session);

    $seats->move($registration, $later, $staff->id, 'Sakit pada hari tes');

    expect(seatStatus($registration))->toBe(AssignmentStatus::Rescheduled)
        ->and($registration->refresh()->test_status)->toBe(TestStatus::Scheduled);
});

it('marks the rest absent only after the session has ended in school time', function (): void {
    $zone = resolve(SchoolTime::class)->zone();
    $this->travelTo(Date::parse('2027-03-10 07:00', $zone));
    [$wave, [$present, $waiting, $moved, $cancelled], $session] = attendees(4);
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    $seats = resolve(SeatService::class);
    $elsewhere = TestSession::factory()->forYearOf($wave)->on('2027-03-11')->create();
    $seats->move($moved, $elsewhere, $staff->id, 'Bentrok');
    $seats->move($moved, $session, $staff->id, 'Kembali');
    $seats->record($present, AssignmentStatus::Present, $staff->id, $session);
    Registration::query()->whereKey($cancelled->id)->toBase()->update(['status' => 'cancelled']);

    $this->travelTo(Date::parse('2027-03-10 09:59', $zone));
    expect($session->isRunning())->toBeTrue()
        ->and($session->hasEnded())->toBeFalse()
        ->and(attendanceError(fn () => $seats->markRemainingAbsent($session, $staff->id)))->toContain('belum selesai');

    $this->travelTo(Date::parse('2027-03-10 10:00', $zone));
    expect($session->isRunning())->toBeFalse()
        ->and($seats->markRemainingAbsent($session, $staff->id))->toBe(2)
        ->and($seats->markRemainingAbsent($session, $staff->id))->toBe(0)
        ->and(seatStatus($present))->toBe(AssignmentStatus::Present)
        ->and(seatStatus($waiting))->toBe(AssignmentStatus::Absent)
        ->and(seatStatus($cancelled))->toBe(AssignmentStatus::Pending)
        ->and($waiting->refresh()->test_status)->toBe(TestStatus::Absent)
        ->and(attendanceLogs($waiting))->toBe(['pending>absent'])
        ->and(attendanceLogs($moved))->toBe(['rescheduled>absent']);
});

it('moves someone from another session here and records them present', function (): void {
    [$wave, [$registration]] = attendees(1);
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    $here = TestSession::factory()->forYearOf($wave)->on(today()->addDay()->toDateString())->create();

    resolve(StaffSeatChanges::class)->arrive($registration, $here->id, $staff, allowFull: false);

    $change = TestScheduleChange::query()->latest('id')->first();
    expect(TestAssignment::query()->sole()->session_id)->toBe($here->id)
        ->and(seatStatus($registration))->toBe(AssignmentStatus::Present)
        ->and($change?->kind)->toBe(ScheduleChangeKind::Moved)
        ->and($change?->reason)->toBe('Hadir di sesi lain')
        ->and(attendanceLogs($registration))->toBe(['rescheduled>present'])
        ->and($registration->refresh()->test_status)->toBe(TestStatus::Present);
});

it('gives someone without a schedule a seat here and records them present', function (): void {
    $registration = Applicants::registration();
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    $here = TestSession::factory()->forYearOf($registration->wave)->on(today()->toDateString())->create();

    resolve(StaffSeatChanges::class)->arrive($registration, $here->id, $staff, allowFull: false);

    expect(seatStatus($registration))->toBe(AssignmentStatus::Present)
        ->and(TestScheduleChange::query()->sole()->reason)->toBe('Hadir di sesi lain');
});

it('needs the tick and tes.atur for a full session, and tes.atur for an earlier date', function (): void {
    [$wave, [$registration], $current] = attendees(1, daysAhead: 2);
    $officer = StaffAccounts::make(SchoolRole::PetugasTes);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $changes = resolve(StaffSeatChanges::class);
    $full = TestSession::factory()->forYearOf($wave)->on(today()->addDays(2)->toDateString(), '13:00', '15:00')->quota(1)->create();
    resolve(SeatService::class)->place(Applicants::registration([], [], $wave, $registration->classType), $full, null);
    $earlier = TestSession::factory()->forYearOf($wave)->on(today()->toDateString())->create();

    $arrive = static fn (TestSession $to, $staff, bool $tick): string => attendanceError(
        static fn () => $changes->arrive($registration, $to->id, $staff, $tick),
    );

    expect($arrive($full, $officer, true))->toContain('sudah penuh')
        ->and($arrive($full, $admin, false))->toContain('sudah penuh')
        ->and($arrive($earlier, $officer, false))->toContain('lebih awal')
        ->and(TestAssignment::query()->where('registration_id', $registration->id)->sole()->session_id)->toBe($current->id)
        ->and(seatStatus($registration))->toBe(AssignmentStatus::Pending);

    $changes->arrive($registration, $full->id, $admin, true);

    expect(seatStatus($registration))->toBe(AssignmentStatus::Present);
});

it('refuses to bring over someone already recorded present elsewhere', function (): void {
    [$wave, [$registration], $session] = attendees(1);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    resolve(SeatService::class)->record($registration, AssignmentStatus::Present, $admin->id, $session);
    $other = TestSession::factory()->forYearOf($wave)->create();

    expect(attendanceError(fn () => resolve(StaffSeatChanges::class)->arrive($registration, $other->id, $admin, true)))
        ->toContain('tidak bisa diubah')
        ->and(TestAssignment::query()->sole()->session_id)->toBe($session->id);
});
