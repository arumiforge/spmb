<?php

declare(strict_types=1);

use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Support\Applicants;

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
