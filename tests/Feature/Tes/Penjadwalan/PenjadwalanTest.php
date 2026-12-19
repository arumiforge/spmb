<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestScheduleChange;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Scheduling\AllocationPlanner;
use App\Modules\Tes\Scheduling\Candidate;
use App\Modules\Tes\Scheduling\LastRun;
use App\Modules\Tes\Scheduling\OpenSession;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * Automatic test scheduling (R14, D-059, D-060, D-151): the pure planner (order, capacity, waves), the preview, the
 * run through the queued job, re-runs that place and move nobody, the eligibility settings, and who may use it.
 */

beforeEach(function (): void {
    school('a');
    // Sunday 3 January 2027, 10:00 in Jakarta; the default start date is Monday 4 January.
    $this->travelTo(CarbonImmutable::parse('2027-01-03 03:00:00', 'UTC'));
    $year = AcademicYear::factory()->current()->create();
    $this->wave1 = RegistrationWave::factory()->number(1)->create(['academic_year_id' => $year->id]);
    $this->wave2 = RegistrationWave::factory()->number(2)->create(['academic_year_id' => $year->id]);
    $this->admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    LastRun::finish(LastRun::DONE);
    cache()->forget('tes:penjadwalan:terakhir');
});

/**
 * @param  array<string, mixed>  $attributes
 */
function waitingApplicant(RegistrationWave $wave, string $registeredAt, array $attributes = []): Registration
{
    return Applicants::registration([], ['registered_at' => CarbonImmutable::parse($registeredAt, 'UTC'), ...$attributes], $wave);
}

/**
 * The seat of each registration: registration id => session id.
 *
 * @return array<int, int>
 */
function seatMap(): array
{
    school('a');

    return TestAssignment::query()->orderBy('registration_id')->pluck('session_id', 'registration_id')->all();
}

describe('planner', function (): void {
    it('goes by wave order, then registration time, then id', function (): void {
        $plan = new AllocationPlanner()->plan([
            new Candidate(10, 2, 2, '2027-01-01 08:00:00.000000'),
            new Candidate(12, 1, 1, '2027-01-02 08:00:00.000000'),
            new Candidate(11, 1, 1, '2027-01-02 08:00:00.000000'),
            new Candidate(13, 1, 1, '2027-01-01 09:00:00.000000'),
        ], [
            new OpenSession(2, null, '2027-01-05', '08:00', 5),
            new OpenSession(1, null, '2027-01-04', '10:00', 2),
        ]);

        expect($plan->placements)->toBe([
            ['registration_id' => 13, 'session_id' => 1],
            ['registration_id' => 11, 'session_id' => 1],
            ['registration_id' => 12, 'session_id' => 2],
            ['registration_id' => 10, 'session_id' => 2],
        ])->and($plan->leftOver)->toBe([]);
    });

    it('never goes past a quota and uses only sessions for the wave or for every wave', function (): void {
        $plan = new AllocationPlanner()->plan([
            new Candidate(1, 1, 1, '2027-01-01 08:00:00.000000'),
            new Candidate(2, 1, 1, '2027-01-01 09:00:00.000000'),
            new Candidate(3, 2, 2, '2027-01-01 08:00:00.000000'),
        ], [
            new OpenSession(7, 2, '2027-01-04', '08:00', 3),
            new OpenSession(8, null, '2027-01-05', '08:00', 1),
            new OpenSession(9, null, '2027-01-06', '08:00', 0),
        ], [1, 2]);

        expect($plan->placements)->toBe([
            ['registration_id' => 1, 'session_id' => 8],
            ['registration_id' => 3, 'session_id' => 7],
        ])->and($plan->leftOver)->toBe([2])
            ->and($plan->waves[1])->toBe(['eligible' => 2, 'placed' => 1, 'left_over' => 1, 'free_seats' => 1])
            ->and($plan->waves[2])->toBe(['eligible' => 1, 'placed' => 1, 'left_over' => 0, 'free_seats' => 4]);
    });
});

it('previews per wave without saving anything', function (): void {
    TestSession::factory()->forYearOf($this->wave1)->on('2027-01-04')->quota(2)->create();
    TestSession::factory()->forWave($this->wave2)->on('2027-01-05')->quota(1)->create();
    waitingApplicant($this->wave1, '2027-01-01 01:00');
    waitingApplicant($this->wave1, '2027-01-01 02:00');
    waitingApplicant($this->wave1, '2027-01-01 03:00');
    waitingApplicant($this->wave2, '2027-01-01 00:00');

    $this->actingAs($this->admin, 'web')->get('http://a.test/admin/tes/penjadwalan?lihat=1&mulai=2027-01-04')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Tes/Penjadwalan')
            ->where('preview.placed', 3)
            ->where('preview.leftOver', 1)
            ->where('preview.waves.0', ['id' => $this->wave1->id, 'name' => 'Gelombang 1', 'eligible' => 3, 'placed' => 2, 'left_over' => 1, 'free_seats' => 2])
            ->where('preview.waves.1', ['id' => $this->wave2->id, 'name' => 'Gelombang 2', 'eligible' => 1, 'placed' => 1, 'left_over' => 0, 'free_seats' => 3])
            ->where('filters.mulai', '2027-01-04'));

    expect(seatMap())->toBe([]);
});

it('shows no preview without lihat and defaults the start date to tomorrow', function (): void {
    $this->actingAs($this->admin, 'web')->get('http://a.test/admin/tes/penjadwalan')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('preview', null)
            ->where('filters', ['gelombang' => null, 'mulai' => '2027-01-04'])
            ->where('lastRun', null));
});

it('places everyone it can, reports the rest, and a second run places and moves nobody', function (): void {
    $shared = TestSession::factory()->forYearOf($this->wave1)->on('2027-01-04')->quota(2)->create();
    $second = TestSession::factory()->forWave($this->wave2)->on('2027-01-05')->quota(1)->create();
    $a = waitingApplicant($this->wave1, '2027-01-01 01:00');
    $b = waitingApplicant($this->wave1, '2027-01-01 02:00');
    waitingApplicant($this->wave1, '2027-01-01 03:00');
    $d = waitingApplicant($this->wave2, '2027-01-01 00:00');

    $response = $this->actingAs($this->admin, 'web')->post('http://a.test/admin/tes/penjadwalan', ['mulai' => '2027-01-04'])
        ->assertRedirect('http://a.test/admin/tes/penjadwalan?mulai=2027-01-04');

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe(__('TesPenjadwalan.alloc.started'))
        ->and(seatMap())->toBe([$a->id => $shared->id, $b->id => $shared->id, $d->id => $second->id]);
    expect(LastRun::get())->toMatchArray(['state' => 'done', 'placed' => 3, 'left_over' => 1]);

    $changes = TestScheduleChange::query()->count();
    $this->post('http://a.test/admin/tes/penjadwalan', ['mulai' => '2027-01-04']);
    school('a');

    expect(seatMap())->toBe([$a->id => $shared->id, $b->id => $shared->id, $d->id => $second->id])
        ->and(TestScheduleChange::query()->count())->toBe($changes)
        ->and(LastRun::get())->toMatchArray(['state' => 'done', 'placed' => 0, 'left_over' => 1]);
});

it('skips inactive, holiday, earlier and full sessions and keeps seats already taken', function (): void {
    TestSession::factory()->forYearOf($this->wave1)->on('2027-01-04')->inactive()->create();
    TestSession::factory()->forYearOf($this->wave1)->on('2027-01-05')->create();
    TestHoliday::factory()->create(['date' => '2027-01-05']);
    TestSession::factory()->forYearOf($this->wave1)->on('2027-01-06')->create();
    $full = TestSession::factory()->forYearOf($this->wave1)->on('2027-01-07')->quota(1)->create();
    $open = TestSession::factory()->forYearOf($this->wave1)->on('2027-01-08')->quota(5)->create();
    $placed = waitingApplicant($this->wave1, '2027-01-01 00:00');
    TestAssignment::query()->create(['registration_id' => $placed->id, 'session_id' => $full->id, 'seat_number' => 1, 'status' => 'pending']);
    $waiting = waitingApplicant($this->wave1, '2027-01-01 01:00');

    $this->actingAs($this->admin, 'web')->post('http://a.test/admin/tes/penjadwalan', ['mulai' => '2027-01-07']);

    expect(seatMap())->toBe([$placed->id => $full->id, $waiting->id => $open->id]);
});

it('runs for one wave only when one is chosen', function (): void {
    $session = TestSession::factory()->forYearOf($this->wave1)->on('2027-01-04')->quota(5)->create();
    waitingApplicant($this->wave1, '2027-01-01 00:00');
    $second = waitingApplicant($this->wave2, '2027-01-01 01:00');

    $this->actingAs($this->admin, 'web')->post('http://a.test/admin/tes/penjadwalan', ['gelombang' => $this->wave2->id, 'mulai' => '2027-01-04']);

    expect(seatMap())->toBe([$second->id => $session->id]);
});

it('follows the eligible statuses and the complete documents setting and never places cancelled or deleted applicants', function (): void {
    $session = TestSession::factory()->forYearOf($this->wave1)->on('2027-01-04')->quota(10)->create();
    $registered = waitingApplicant($this->wave1, '2027-01-01 00:00', ['document_status' => DocumentProgress::Complete]);
    $verified = waitingApplicant($this->wave1, '2027-01-01 01:00', ['status' => RegistrationStatus::Verified]);
    $verifiedComplete = waitingApplicant($this->wave1, '2027-01-01 02:00', ['status' => RegistrationStatus::Verified, 'document_status' => DocumentProgress::Complete]);
    waitingApplicant($this->wave1, '2027-01-01 03:00', ['status' => RegistrationStatus::Cancelled]);
    waitingApplicant($this->wave1, '2027-01-01 04:00')->delete();

    resolve(SchoolSettings::class)->set('tes.eligible_statuses', ['verified']);
    resolve(SchoolSettings::class)->set('tes.require_complete_documents', true);
    $this->actingAs($this->admin, 'web')->post('http://a.test/admin/tes/penjadwalan', ['mulai' => '2027-01-04']);

    expect(seatMap())->toBe([$verifiedComplete->id => $session->id]);

    resolve(SchoolSettings::class)->set('tes.eligible_statuses', ['registered', 'verified']);
    resolve(SchoolSettings::class)->set('tes.require_complete_documents', false);
    $this->post('http://a.test/admin/tes/penjadwalan', ['mulai' => '2027-01-04']);

    expect(seatMap())->toBe([$registered->id => $session->id, $verified->id => $session->id, $verifiedComplete->id => $session->id]);
});

it('refuses a wave of another year', function (): void {
    $other = RegistrationWave::factory()->create();

    $response = $this->actingAs($this->admin, 'web')->post('http://a.test/admin/tes/penjadwalan', ['gelombang' => $other->id]);

    expect($response->baseRequest->session()->has('errors'))->toBeTrue();
});

it('is for staff who manage tests only', function (SchoolRole $role, string $method, string $path): void {
    $this->actingAs(StaffAccounts::make($role), 'web')->call($method, 'http://a.test'.$path)->assertForbidden();
})->with([SchoolRole::Panitia, SchoolRole::PetugasTes])->with([
    ['GET', '/admin/tes/penjadwalan'],
    ['POST', '/admin/tes/penjadwalan'],
    ['GET', '/admin/tes/sesi/buat-banyak'],
    ['POST', '/admin/tes/sesi/buat-banyak/pratinjau'],
    ['POST', '/admin/tes/sesi/buat-banyak'],
]);

it('is gone when the Tes module is off', function (string $method, string $path): void {
    resolve(ModuleManager::class)->disable(TesServiceProvider::KEY);

    $this->actingAs($this->admin, 'web')->call($method, 'http://a.test'.$path)->assertNotFound();
})->with([
    ['GET', '/admin/tes/penjadwalan'],
    ['POST', '/admin/tes/penjadwalan'],
    ['GET', '/admin/tes/sesi/buat-banyak'],
    ['POST', '/admin/tes/sesi/buat-banyak/pratinjau'],
    ['POST', '/admin/tes/sesi/buat-banyak'],
]);
