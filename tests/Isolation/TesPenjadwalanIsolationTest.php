<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Scheduling\AllocateTestSeats;
use App\Modules\Tes\Scheduling\LastRun;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * The bulk session generator and automatic scheduling (R14) reach the school of the host only: rooms, waves,
 * sessions, applicants, the last run and the queued job all stay in one school's database and cache.
 */

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-03 03:00:00', 'UTC'));
});

/**
 * One school with a current year, a wave, a room, one open session and one waiting applicant.
 *
 * @return array{wave: RegistrationWave, room: TestRoom, session: TestSession, applicant: Registration}
 */
function penjadwalanSchool(string $slug, string $roomName): array
{
    school($slug);
    $year = AcademicYear::factory()->current()->create();
    $wave = RegistrationWave::factory()->number(1)->create(['academic_year_id' => $year->id]);
    $room = TestRoom::factory()->capacity(10)->create(['name' => $roomName, 'sort_order' => 1]);
    $session = TestSession::factory()->forYearOf($wave)->on('2027-01-04')->quota(5)->create(['room_id' => $room->id]);
    $applicant = Applicants::registration([], ['registered_at' => CarbonImmutable::parse('2027-01-01 00:00:00', 'UTC')], $wave);

    return ['wave' => $wave, 'room' => $room, 'session' => $session, 'applicant' => $applicant];
}

it('keeps the bulk session generator to the school of the host', function (): void {
    $b = penjadwalanSchool('b', 'Ruang Milik B');
    $bSessions = TestSession::query()->count();
    $a = penjadwalanSchool('a', 'Ruang Milik A');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $foreignRoom = max($a['room']->id, $b['room']->id) + 1000;
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->get('http://a.test/admin/tes/sesi/buat-banyak')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('rooms', 1)
            ->where('rooms.0.name', 'Ruang Milik A'));

    $choice = ['date_from' => '2027-01-05', 'date_to' => '2027-01-05', 'weekdays' => [2], 'slots' => [['start' => '08:00', 'end' => '10:00']], 'label' => 'Sesi'];

    $refused = $this->post('http://a.test/admin/tes/sesi/buat-banyak/pratinjau', [...$choice, 'rooms' => [$foreignRoom]]);
    expect($refused->baseRequest->session()->has('errors'))->toBeTrue();

    $this->post('http://a.test/admin/tes/sesi/buat-banyak', [...$choice, 'rooms' => [$a['room']->id]])->assertRedirect();

    school('a');
    expect(TestSession::query()->count())->toBe(2);
    school('b');
    expect(TestSession::query()->count())->toBe($bSessions);
});

it('previews and schedules the applicants of the host school only', function (): void {
    penjadwalanSchool('b', 'Ruang Milik B');
    $a = penjadwalanSchool('a', 'Ruang Milik A');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->get('http://a.test/admin/tes/penjadwalan?lihat=1&mulai=2027-01-04')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('waves', 1)
            ->where('preview.placed', 1)
            ->where('preview.waves.0.free_seats', 5));

    $this->post('http://a.test/admin/tes/penjadwalan', ['mulai' => '2027-01-04'])->assertRedirect();

    school('a');
    expect(TestAssignment::query()->pluck('session_id', 'registration_id')->all())->toBe([$a['applicant']->id => $a['session']->id])
        ->and(LastRun::get())->toMatchArray(['state' => 'done', 'placed' => 1]);
    school('b');
    expect(TestAssignment::query()->count())->toBe(0)
        ->and(LastRun::get())->toBeNull();
});

it('runs a queued scheduling job for the school that dispatched it (Valkey queue)', function (): void {
    penjadwalanSchool('b', 'Ruang Milik B');
    $a = penjadwalanSchool('a', 'Ruang Milik A');
    $schoolB = school('b');
    $schoolA = school('a');

    dispatch(new AllocateTestSeats($a['wave']->academic_year_id, null, '2027-01-04'))->onConnection('redis')->onQueue('isolation-tes-penjadwalan');

    $schoolB->makeCurrent();
    expect(Queue::connection('redis')->size('isolation-tes-penjadwalan'))->toBe(1);

    Artisan::call('queue:work', ['connection' => 'redis', '--queue' => 'isolation-tes-penjadwalan', '--once' => true, '--stop-when-empty' => true]);

    expect(School::current()?->slug)->toBe('b')
        ->and(TestAssignment::query()->count())->toBe(0)
        ->and(LastRun::get())->toBeNull();

    $schoolA->makeCurrent();
    expect(TestAssignment::query()->pluck('session_id', 'registration_id')->all())->toBe([$a['applicant']->id => $a['session']->id])
        ->and(LastRun::get())->toMatchArray(['state' => 'done', 'placed' => 1]);
});

it('ignores a scheduling job run while another school is current', function (): void {
    penjadwalanSchool('b', 'Ruang Milik B');
    $a = penjadwalanSchool('a', 'Ruang Milik A');
    $job = new AllocateTestSeats($a['wave']->academic_year_id, null, '2027-01-04');

    school('b');
    dispatch_sync($job);

    expect(TestAssignment::query()->count())->toBe(0);
    school('a');
    expect(TestAssignment::query()->count())->toBe(0);
});
