<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * "Peserta Tes" (R14) shows the participants, the waiting applicants and the filter choices of the host's school only.
 */

/** One school with a current year, a room, `$sessions` sessions, a seated and a waiting applicant. */
function pesertaSchool(string $slug, string $owner, int $sessions): TestSession
{
    school($slug);
    $year = AcademicYear::factory()->current()->create();
    $wave = RegistrationWave::factory()->number(1)->create(['academic_year_id' => $year->id, 'name' => 'Gelombang '.$owner]);
    $room = TestRoom::factory()->create(['name' => 'Ruang '.$owner]);

    for ($day = 1; $day <= $sessions; $day++) {
        $last = TestSession::factory()->forYearOf($wave)->on('2027-01-0'.$day)->create(['room_id' => $room->id]);
    }

    $seated = Applicants::registration(['full_name' => 'Peserta '.$owner], [], $wave);
    TestAssignment::factory()->create(['registration_id' => $seated->id, 'session_id' => $last->id, 'seat_number' => 1]);
    Applicants::registration(['full_name' => 'Menunggu '.$owner], [], $wave);

    return $last;
}

it('lists the participants and waiting applicants of the host school only', function (): void {
    // School B has one session more, so its last session id does not exist in school A.
    $foreign = pesertaSchool('b', 'Milik B', 2);
    $own = pesertaSchool('a', 'Milik A', 1);
    expect($foreign->id)->not->toBe($own->id);
    $staff = StaffAccounts::make(SchoolRole::Panitia);
    School::forgetCurrent();

    $this->actingAs($staff, 'web')->get('http://a.test/admin/tes/peserta')
        ->assertOk()
        ->assertDontSee('Milik B')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('groups', 1)
            ->has('groups.0.participants', 1)
            ->where('groups.0.room', 'Ruang Milik A')
            ->where('groups.0.participants.0.name', 'Peserta Milik A')
            ->has('options.sessions', 1)
            ->has('options.rooms', 1)
            ->has('options.waves', 1));

    $this->get('http://a.test/admin/tes/peserta?jadwal=belum')
        ->assertOk()
        ->assertDontSee('Milik B')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('waiting', 1)
            ->where('waiting.0.name', 'Menunggu Milik A'));

    $this->get('http://a.test/admin/tes/peserta?sesi='.$foreign->id)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('groups', 0)
            ->where('pagination.total', 0));
});

it('does not open for a session of another school', function (): void {
    pesertaSchool('a', 'Milik A', 1);
    school('b');
    $foreignStaff = StaffAccounts::make(SchoolRole::Panitia);
    School::forgetCurrent();

    $this->actingAs($foreignStaff, 'web')->get('http://b.test/admin/tes/peserta')
        ->assertOk()
        ->assertDontSee('Milik A')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('hasYear', false)->has('groups', 0));
});
