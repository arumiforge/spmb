<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestResultVersion;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Audit\Exceptions\AppendOnlyViolation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * The Tes tables (R14, data dictionary C.6): the database guards behind SeatService and the pages — status and kind
 * checks, positive capacity, quota and times, one seat per registration and per seat number, delete rules.
 */

beforeEach(function (): void {
    school('a');
});

it('guards capacity, quota and session times', function (): void {
    $session = TestSession::factory()->create();

    expect(fn () => TestRoom::factory()->capacity(0)->create())->toThrow(QueryException::class)
        ->and(fn () => TestSession::factory()->quota(-1)->create())->toThrow(QueryException::class)
        ->and(fn () => TestSession::factory()->on('2027-02-01', '10:00', '09:00')->create())->toThrow(QueryException::class)
        ->and(fn () => TestHoliday::factory()->on('2027-02-01')->count(2)->create())->toThrow(QueryException::class)
        ->and($session->refresh()->starts_at)->toBe('08:00')
        ->and($session->ends_at)->toBe('10:00');
});

it('checks the status and kind codes', function (): void {
    $registration = Applicants::registration();
    $session = TestSession::factory()->create();
    $db = DB::connection('tenant');

    expect(fn () => $db->table('test_assignments')->insert([
        'registration_id' => $registration->id, 'session_id' => $session->id, 'status' => 'unknown',
    ]))->toThrow(QueryException::class)
        ->and(fn () => $db->table('test_schedule_changes')->insert([
            'registration_id' => $registration->id, 'kind' => 'unknown',
        ]))->toThrow(QueryException::class);
});

it('keeps one seat per registration and per seat number', function (): void {
    $first = Applicants::registration();
    $second = Applicants::registration([], [], $first->wave, $first->classType);
    $session = TestSession::factory()->create();
    TestAssignment::factory()->for($first)->for($session, 'session')->create(['seat_number' => 1]);

    expect(fn () => TestAssignment::factory()->for($first)->create(['seat_number' => 1]))->toThrow(QueryException::class)
        ->and(fn () => TestAssignment::factory()->for($second)->for($session, 'session')->create(['seat_number' => 1]))->toThrow(QueryException::class);
});

it('keeps sessions with seats and rooms with sessions', function (): void {
    $registration = Applicants::registration();
    $session = TestSession::factory()->create();
    TestAssignment::factory()->for($registration)->for($session, 'session')->create();

    expect(fn () => $session->forceDelete())->toThrow(QueryException::class)
        ->and(fn () => $session->room->forceDelete())->toThrow(QueryException::class);

    $registration->forceDelete();

    expect(TestAssignment::query()->count())->toBe(0);
});

it('checks the shape of components and the value and status of results', function (): void {
    $registration = Applicants::registration();
    $component = TestComponent::factory()->forYear($registration->academic_year_id)->create();
    $db = DB::connection('tenant');
    $row = ['academic_year_id' => $registration->academic_year_id, 'name' => 'Contoh', 'sort_order' => 1];

    foreach ([
        ['code' => 'a', 'kind' => 'score', 'min_score' => 10, 'max_score' => 10],
        ['code' => 'b', 'kind' => 'score', 'min_score' => 0, 'max_score' => 10, 'weight' => 0],
        ['code' => 'c', 'kind' => 'score', 'min_score' => 0, 'max_score' => 10, 'grade_options' => '["A","B"]'],
        ['code' => 'd', 'kind' => 'grade'],
        ['code' => 'e', 'kind' => 'grade', 'grade_options' => '["A","B"]', 'weight' => 1],
        ['code' => 'f', 'kind' => 'lain'],
        ['code' => $component->code, 'kind' => 'score', 'min_score' => 0, 'max_score' => 10],
    ] as $wrong) {
        expect(fn () => $db->table('test_components')->insert($row + $wrong))->toThrow(QueryException::class);
    }

    $result = ['registration_id' => $registration->id, 'component_id' => $component->id];

    foreach ([
        ['score' => 80, 'grade' => 'A'],
        ['score' => null, 'status' => 'approved', 'approved_at' => now()],
        ['score' => 80, 'status' => 'lain'],
        ['score' => 80, 'version' => 0],
    ] as $wrong) {
        expect(fn () => $db->table('test_results')->insert($result + $wrong))->toThrow(QueryException::class);
    }

    TestResult::factory()->for($registration)->for($component, 'component')->create();
    expect(fn () => TestResult::factory()->for($registration)->for($component, 'component')->create())->toThrow(QueryException::class)
        ->and(fn () => $component->delete())->toThrow(QueryException::class);
});

it('never changes a version of a result', function (): void {
    $registration = Applicants::registration();
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah);
    $result = TestResult::factory()->for($registration)->for(TestComponent::factory()->forYear($registration->academic_year_id), 'component')->create();
    TestResultVersion::record($result, $staff->id);
    $version = TestResultVersion::query()->sole();

    expect(fn () => $version->forceFill(['score' => '1'])->save())->toThrow(AppendOnlyViolation::class)
        ->and(fn () => $version->delete())->toThrow(AppendOnlyViolation::class)
        ->and(fn () => TestResultVersion::query()->update(['score' => 1]))->toThrow(AppendOnlyViolation::class);
});
