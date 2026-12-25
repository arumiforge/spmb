<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Scores\ScoreApproval;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Modules\ModuleManager;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\Scores;
use Tests\Support\StaffAccounts;

/*
 * Persetujuan Nilai (`/admin/tes/nilai/persetujuan`, R15b; D-123, D-155): the sessions of the current year with people
 * who came or with values, their counts and the filter for drafts waiting.
 */

const PN_LIST_URL = 'http://a.test/admin/tes/nilai/persetujuan';

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable('tes');
    $this->admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    [$this->session, $this->list] = Scores::session(2, $this->admin->id);
    $this->math = Scores::component($this->session, 'Matematika');
    $this->reading = Scores::component($this->session, 'Membaca');
});

/**
 * One more applicant who came, in another session of the same wave.
 *
 * @return array{0: TestSession, 1: Registration}
 */
function pnListSession(Registration $like, int $by, ?AssignmentStatus $status = AssignmentStatus::Present): array
{
    $registration = Applicants::registration([], [], $like->wave, $like->classType);
    $session = TestSession::factory()->forYearOf($like->wave)->on(today()->toDateString(), '13:00', '15:00')->create();
    $seats = resolve(SeatService::class);
    $seats->place($registration, $session, null);

    if ($status instanceof AssignmentStatus) {
        $seats->record($registration, $status, $by, $session);
    }

    return [$session, $registration];
}

it('counts who came and the values per status', function (): void {
    [$budi, $citra] = $this->list;
    $off = Scores::component($this->session, 'Lama');
    Scores::enter($this->session, $budi, [$this->math->id => '80', $this->reading->id => '70', $off->id => '60'], $this->admin->id);
    Scores::enter($this->session, $citra, [$this->math->id => '90'], $this->admin->id);
    resolve(ScoreApproval::class)->approve([Scores::result($citra, $this->math)->id], $this->admin->id);
    $off->forceFill(['is_active' => false])->save();
    School::forgetCurrent();

    $this->actingAs($this->admin, 'web')->get(PN_LIST_URL)->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->component('Tes/NilaiPersetujuan')
            ->where('title', 'Persetujuan Nilai')
            ->where('filter', null)
            ->where('hasComponents', true)
            ->where('totals', ['all' => 1, 'drafts' => 1])
            ->where('links.components', route('pengaturan.tes.nilai', absolute: false))
            ->has('sessions', 1)
            ->where('sessions.0.id', $this->session->id)
            ->where('sessions.0.url', '/admin/tes/nilai/persetujuan/sesi/'.$this->session->id)
            ->where('sessions.0.counts', ['came' => 2, 'draft' => 2, 'approved' => 1, 'published' => 0]));
});

it('leaves out sessions where nobody came, and applicants who are cancelled', function (): void {
    pnListSession($this->list[0], $this->admin->id, null);
    [$cancelled, $gone] = pnListSession($this->list[0], $this->admin->id, AssignmentStatus::Finished);
    Scores::enter($cancelled, $gone, [Scores::component($cancelled, 'Menulis')->id => '50'], $this->admin->id);
    $gone->forceFill(['status' => RegistrationStatus::Cancelled])->save();
    School::forgetCurrent();

    $this->actingAs($this->admin, 'web')->get(PN_LIST_URL)->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->has('sessions', 1)
            ->where('sessions.0.id', $this->session->id)
            ->where('sessions.0.counts.draft', 0));
});

it('keeps only sessions with drafts waiting when asked', function (): void {
    School::forgetCurrent();
    $this->actingAs($this->admin, 'web');
    $this->get(PN_LIST_URL.'?saring=draf')
        ->assertInertia(static fn (Assert $page): Assert => $page->has('sessions', 0)->where('filter', 'draf')->where('totals', ['all' => 1, 'drafts' => 0]));
    $this->get(PN_LIST_URL.'?saring[]=draf')
        ->assertInertia(static fn (Assert $page): Assert => $page->has('sessions', 1)->where('filter', null));

    school('a');
    Scores::enter($this->session, $this->list[0], [$this->math->id => '80'], $this->admin->id);
    School::forgetCurrent();
    $this->get(PN_LIST_URL.'?saring=draf')
        ->assertInertia(static fn (Assert $page): Assert => $page->has('sessions', 1));
});

it('works without a current year or components', function (): void {
    $this->math->forceFill(['is_active' => false])->save();
    $this->reading->forceFill(['is_active' => false])->save();
    School::forgetCurrent();
    $this->actingAs($this->admin, 'web')->get(PN_LIST_URL)->assertOk()
        ->assertInertia(static fn (Assert $page): Assert => $page->where('hasComponents', false)->has('sessions', 1));

    school('b');
    resolve(ModuleManager::class)->enable('tes');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();
    $this->actingAs($admin, 'web')->get('http://b.test/admin/tes/nilai/persetujuan')->assertOk()
        ->assertInertia(static fn (Assert $page): Assert => $page->has('sessions', 0)->where('hasComponents', false));
});

it('is only for those who approve values, while the test module is on', function (SchoolRole $role): void {
    $staff = StaffAccounts::make($role);
    School::forgetCurrent();
    $this->actingAs($staff, 'web')->get(PN_LIST_URL)->assertForbidden();
})->with([SchoolRole::PetugasTes, SchoolRole::Panitia]);

it('is not there while the test module is off', function (): void {
    resolve(ModuleManager::class)->disable('tes');
    School::forgetCurrent();
    $this->actingAs($this->admin, 'web')->get(PN_LIST_URL)->assertNotFound();
});

it('shows no identity numbers', function (): void {
    $nik = '3319012345670009';
    $this->list[0]->student->forceFill(['nik' => $nik])->save();
    School::forgetCurrent();
    $this->actingAs($this->admin, 'web')->get(PN_LIST_URL)->assertOk()->assertDontSee($nik)->assertDontSee('"nik"', false)->assertDontSee('"nisn"', false);
});
