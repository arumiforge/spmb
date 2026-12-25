<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Http\Controllers\Nilai\IsiNilaiController;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

/*
 * "Isi Nilai" (`/admin/tes/nilai`, R15b; D-123): the sessions of the current year and how far their scores are.
 */

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable(TesServiceProvider::KEY);
    $this->travelTo(now()->setTime(3, 0));
    $this->staff = StaffAccounts::make([], [TesServiceProvider::SCORE_ENTRY]);
});

function inGet(User $staff, string $query = ''): TestResponse
{
    School::forgetCurrent();
    $response = test()->actingAs($staff, 'web')->get('http://a.test/admin/tes/nilai'.$query);
    school('a');

    return $response;
}

/** @return array<string, mixed> */
function inProps(TestResponse $response): array
{
    $props = [];
    $response->assertOk()->assertInertia(static function (Assert $page) use (&$props): Assert {
        $props = $page->component('Tes/Nilai')->toArray()['props'];

        return $page;
    });

    return $props;
}

it('counts who came and who has every active component', function (): void {
    [$session, [$full, $half, $none, $cancelled]] = Scores::session(4, $this->staff->id);
    $one = Scores::component($session, 'Akademik');
    $two = Scores::gradeComponent($session, 'Baca tulis', 'A', 'B');
    $off = Scores::component($session, 'Lama');
    Scores::enter($session, $full, [$one->id => '80', $two->id => 'A'], $this->staff->id);
    Scores::enter($session, $half, [$one->id => '80', $off->id => '70'], $this->staff->id);
    Scores::enter($session, $cancelled, [$one->id => '80', $two->id => 'A'], $this->staff->id);
    $off->update(['is_active' => false]);
    $cancelled->forceFill(['status' => RegistrationStatus::Cancelled])->saveQuietly();

    $props = inProps(inGet($this->staff));

    expect($props['sessions']['today'])->toHaveCount(1)
        ->and($props['sessions']['today'][0])->toMatchArray(['id' => $session->id, 'complete' => 1, 'url' => '/admin/tes/nilai/sesi/'.$session->id])
        ->and($props['sessions']['today'][0]['counts'])->toMatchArray(['present' => 3, 'seated' => 3])
        ->and($props['hasComponents'])->toBeTrue()
        ->and($none->exists)->toBeTrue();
});

it('does not count applicants who are not recorded present', function (): void {
    [$session, [$budi]] = Scores::session(1, $this->staff->id);
    Scores::enter($session, $budi, [Scores::component($session, 'Akademik')->id => '80'], $this->staff->id);
    DB::connection('tenant')->table('test_assignments')->update(['status' => AssignmentStatus::Absent->value]);

    expect(inProps(inGet($this->staff))['sessions']['today'][0]['complete'])->toBe(0);
});

it('splits the other days, keeps other years out and shows more past sessions on request', function (): void {
    [$session] = Scores::session(1, $this->staff->id);
    $year = ['academic_year_id' => $session->academic_year_id, 'room_id' => $session->room_id];
    TestSession::factory()->on(today()->addDay()->toDateString())->create([...$year, 'label' => 'Besok']);
    foreach (range(1, IsiNilaiController::PAST_STEP + 1) as $day) {
        TestSession::factory()->on(today()->subDays($day)->toDateString())->create([...$year, 'label' => 'Lalu '.$day]);
    }
    TestSession::factory()->on(today()->toDateString())->create(['label' => 'Tahun lain']);

    $props = inProps(inGet($this->staff));
    expect(array_column($props['sessions']['today'], 'id'))->toBe([$session->id])
        ->and(array_column($props['sessions']['upcoming'], 'label'))->toBe(['Besok'])
        ->and($props['sessions']['past'])->toHaveCount(IsiNilaiController::PAST_STEP)
        ->and($props['sessions']['past'][0]['label'])->toBe('Lalu 1')
        ->and($props['links']['morePast'])->toBe('/admin/tes/nilai?lewat=48');

    $more = inProps(inGet($this->staff, '?lewat=48'));
    expect($more['sessions']['past'])->toHaveCount(IsiNilaiController::PAST_STEP + 1)
        ->and($more['links']['morePast'])->toBeNull();
});

it('links to the components only for staff who may set them', function (): void {
    expect(inProps(inGet($this->staff)))->toMatchArray(['hasComponents' => false, 'abilities' => ['components' => false]])
        ->links->components->toBeNull();

    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    [$session] = Scores::session(1, $admin->id);
    TestComponent::factory()->forYear($session->academic_year_id)->create(['is_active' => false]);
    expect(inProps(inGet($admin)))->toMatchArray(['hasComponents' => false, 'abilities' => ['components' => true]])
        ->links->components->toBe('/pengaturan/nilai');
});

it('is closed without the permission', function (): void {
    inGet(StaffAccounts::make([], [TesServiceProvider::ATTEND]))->assertForbidden();
});
