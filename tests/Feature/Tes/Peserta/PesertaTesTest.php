<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Participants\ParticipantList;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * "Peserta Tes" (R14, D-059, D-151): the seats of the current year headed per session, the applicants still without a
 * seat, every filter, and who may open the page and its links.
 */

beforeEach(function (): void {
    school('a');
    $this->travelTo(CarbonImmutable::parse('2027-01-03 03:00:00', 'UTC'));
    $year = AcademicYear::factory()->current()->create();
    $this->wave1 = RegistrationWave::factory()->number(1)->create(['academic_year_id' => $year->id, 'name' => 'Gelombang Satu']);
    $this->wave2 = RegistrationWave::factory()->number(2)->create(['academic_year_id' => $year->id, 'name' => 'Gelombang Dua']);
    $this->classA = ClassType::factory()->create(['name' => 'Kelas Pagi']);
    $this->classB = ClassType::factory()->create(['name' => 'Kelas Siang']);
    $this->roomOne = TestRoom::factory()->create(['name' => 'Ruang Satu', 'location' => 'Lantai 1', 'sort_order' => 1]);
    $this->roomTwo = TestRoom::factory()->create(['name' => 'Ruang Dua', 'location' => null, 'sort_order' => 2]);
    // Created out of order on purpose: the page sorts by date, start time, then room.
    $this->late = TestSession::factory()->forYearOf($this->wave1)->on('2027-01-05', '08:00', '10:00')->create(['room_id' => $this->roomOne->id, 'label' => null]);
    $this->second = TestSession::factory()->forYearOf($this->wave1)->on('2027-01-04', '08:00', '10:00')->create(['room_id' => $this->roomTwo->id, 'label' => 'Sesi B']);
    $this->first = TestSession::factory()->forYearOf($this->wave1)->on('2027-01-04', '08:00', '10:00')->create(['room_id' => $this->roomOne->id, 'label' => 'Sesi A']);
});

/**
 * @param  array<string, mixed>  $registration
 */
function participant(string $name, RegistrationWave $wave, ?ClassType $class = null, ?TestSession $session = null, ?int $seat = null, AssignmentStatus $status = AssignmentStatus::Pending, array $registration = []): Registration
{
    $applicant = Applicants::registration(['full_name' => $name], $registration, $wave, $class);

    if ($session instanceof TestSession) {
        TestAssignment::factory()->status($status)->create([
            'registration_id' => $applicant->id,
            'session_id' => $session->id,
            'seat_number' => $seat,
        ]);
    }

    return $applicant;
}

function openParticipants(string $query = '', SchoolRole $role = SchoolRole::Panitia): TestResponse
{
    school('a');
    $staff = StaffAccounts::make($role);
    School::forgetCurrent();

    return test()->actingAs($staff, 'web')->get('http://a.test/admin/tes/peserta'.$query);
}

/**
 * The names on the page, in order, from either list.
 *
 * @return list<string>
 */
function shownNames(string $query = ''): array
{
    /** @var array{groups: list<array{participants: list<array{name: string}>}>, waiting: list<array{name: string}>} $props */
    $props = openParticipants($query)->assertOk()->inertiaProps();
    $names = array_column($props['waiting'], 'name');

    foreach ($props['groups'] as $group) {
        array_push($names, ...array_column($group['participants'], 'name'));
    }

    return $names;
}

describe('participants per session', function (): void {
    it('heads the seats per session in order of date, time, room and seat', function (): void {
        participant('Dewi Contoh', $this->wave1, $this->classA, $this->late, 1);
        participant('Citra Contoh', $this->wave2, $this->classB, $this->second, 1, AssignmentStatus::Present);
        participant('Bima Contoh', $this->wave1, $this->classA, $this->first, 2);
        $ani = participant('Ani Contoh', $this->wave1, $this->classA, $this->first, 1);

        openParticipants()->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Tes/Peserta')
            ->where('hasYear', true)
            ->where('showsWaiting', false)
            ->where('narrowed', false)
            ->has('waiting', 0)
            ->has('groups', 3)
            ->where('groups.0.id', $this->first->id)
            ->where('groups.0.day', 'Senin, 4 Januari 2027')
            ->where('groups.0.startsAt', '08:00')
            ->where('groups.0.endsAt', '10:00')
            ->where('groups.0.label', 'Sesi A')
            ->where('groups.0.room', 'Ruang Satu')
            ->where('groups.0.location', 'Lantai 1')
            ->where('groups.0.count', 2)
            ->where('groups.0.participants.0.name', 'Ani Contoh')
            ->where('groups.0.participants.0.number', $ani->registration_number)
            ->where('groups.0.participants.0.className', 'Kelas Pagi')
            ->where('groups.0.participants.0.waveName', 'Gelombang Satu')
            ->where('groups.0.participants.0.seatNumber', 1)
            ->where('groups.0.participants.0.status', ['value' => 'pending', 'label' => 'Belum tes'])
            ->where('groups.0.participants.1.name', 'Bima Contoh')
            ->where('groups.1.id', $this->second->id)
            ->where('groups.1.location', null)
            ->where('groups.1.participants.0.status', ['value' => 'present', 'label' => 'Hadir'])
            ->where('groups.2.id', $this->late->id)
            ->where('groups.2.label', null)
            ->where('pagination.total', 4)
            ->where('pagination.lastPage', 1));
    });

    it('leaves out cancelled and deleted registrations, and other years', function (): void {
        participant('Tetap Contoh', $this->wave1, $this->classA, $this->first, 1);
        participant('Batal Contoh', $this->wave1, $this->classA, $this->first, 2, registration: ['status' => RegistrationStatus::Cancelled]);
        participant('Hapus Contoh', $this->wave1, $this->classA, $this->first, 3)->delete();
        participant('Batal Tanpa Kursi', $this->wave1, $this->classA, registration: ['status' => RegistrationStatus::Cancelled]);
        participant('Hapus Tanpa Kursi', $this->wave1, $this->classA)->delete();
        $oldWave = RegistrationWave::factory()->for(AcademicYear::factory()->create(), 'academicYear')->create();
        $oldSession = TestSession::factory()->forYearOf($oldWave)->on('2027-01-04', '13:00', '14:00')->create(['room_id' => $this->roomOne->id]);
        participant('Tahun Lain', $oldWave, $this->classA, $oldSession, 1);
        participant('Tahun Lain Tanpa Kursi', $oldWave, $this->classA);

        expect(shownNames())->toBe(['Tetap Contoh'])
            ->and(shownNames('?jadwal=belum'))->toBe([]);

        openParticipants()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('groups.0.count', 1)
            ->has('options.sessions', 3)
            ->has('options.waves', 2));
    });

    it('splits a session over pages and keeps its full count and the filters', function (): void {
        for ($seat = 1; $seat <= ParticipantList::PER_PAGE + 1; $seat++) {
            participant(sprintf('Murid %02d', $seat), $this->wave1, $this->classA, $this->first, $seat);
        }

        $query = '?gelombang='.$this->wave1->id;

        openParticipants($query)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('groups', 1)
            ->has('groups.0.participants', ParticipantList::PER_PAGE)
            ->where('groups.0.count', ParticipantList::PER_PAGE + 1)
            ->where('pagination.lastPage', 2)
            ->where('pagination.previous', null)
            ->where('pagination.next', fn (string $url): bool => str_contains($url, 'gelombang='.$this->wave1->id) && str_contains($url, 'page=2')));

        openParticipants($query.'&page=2')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('groups.0.participants', 1)
            ->where('groups.0.count', ParticipantList::PER_PAGE + 1)
            ->where('pagination.next', null));
    });

    it('uses the same number of queries for one or many participants', function (): void {
        $count = function (): int {
            school('a');
            $staff = StaffAccounts::make(SchoolRole::Panitia);
            School::forgetCurrent();
            $this->actingAs($staff, 'web')->get('http://a.test/admin/tes/peserta')->assertOk();
            $queries = 0;
            $counting = true;
            DB::listen(static function (QueryExecuted $query) use (&$queries, &$counting): void {
                $queries += $counting && $query->connectionName === 'tenant' ? 1 : 0;
            });
            $this->get('http://a.test/admin/tes/peserta')->assertOk();
            $counting = false;

            return $queries;
        };

        participant('Satu Contoh', $this->wave1, $this->classA, $this->first, 1);
        $one = $count();
        school('a');

        foreach ([$this->first, $this->second, $this->late] as $session) {
            for ($seat = 2; $seat <= 5; $seat++) {
                participant('Murid Contoh', $this->wave2, $seat % 2 === 0 ? $this->classA : $this->classB, $session, $seat);
            }
        }

        expect($one)->toBeGreaterThan(0)->and($count())->toBe($one);
    });

    it('sends no identity numbers', function (): void {
        $student = ['full_name' => 'Rahasia Contoh', 'nik' => '3300000000009991', 'nisn' => '0140009992', 'kk_number' => '3300000000009993'];
        $applicant = Applicants::registration($student, [], $this->wave1, $this->classA);
        TestAssignment::factory()->create(['registration_id' => $applicant->id, 'session_id' => $this->first->id, 'seat_number' => 1]);
        Applicants::registration($student, [], $this->wave1, $this->classA);

        foreach (['', '?jadwal=belum'] as $query) {
            openParticipants($query)->assertOk()->assertSee('Rahasia Contoh')
                ->assertDontSee('3300000000009991')->assertDontSee('0140009992')->assertDontSee('3300000000009993');
        }

        expect(shownNames('?cari=3300000000009991'))->toBe([])
            ->and(shownNames('?cari=0140009992'))->toBe([]);
    });
});

describe('filters', function (): void {
    beforeEach(function (): void {
        $this->ani = participant('Ani Contoh', $this->wave1, $this->classA, $this->first, 1);
        participant('Bima Contoh', $this->wave2, $this->classB, $this->second, 1, AssignmentStatus::Absent);
        participant('Citra Contoh', $this->wave1, $this->classB, $this->late, 1, AssignmentStatus::Finished);
        participant('Dodi Contoh', $this->wave1, $this->classA);
        participant('Eka Contoh', $this->wave2, $this->classB);
    });

    it('narrows by session, date, room, wave, class and seat status', function (): void {
        expect(shownNames('?sesi='.$this->second->id))->toBe(['Bima Contoh'])
            ->and(shownNames('?tanggal=2027-01-04'))->toBe(['Ani Contoh', 'Bima Contoh'])
            ->and(shownNames('?ruang='.$this->roomOne->id))->toBe(['Ani Contoh', 'Citra Contoh'])
            ->and(shownNames('?gelombang='.$this->wave1->id))->toBe(['Ani Contoh', 'Citra Contoh'])
            ->and(shownNames('?kelas='.$this->classB->id))->toBe(['Bima Contoh', 'Citra Contoh'])
            ->and(shownNames('?status=absent'))->toBe(['Bima Contoh'])
            ->and(shownNames('?kelas='.$this->classB->id.'&ruang='.$this->roomOne->id))->toBe(['Citra Contoh']);
    });

    it('searches the name and the registration number, and takes wildcards literally', function (): void {
        expect(shownNames('?cari=ani'))->toBe(['Ani Contoh'])
            ->and(shownNames('?cari='.mb_strtolower($this->ani->registration_number)))->toBe(['Ani Contoh'])
            ->and(shownNames('?cari=%25'))->toBe([])
            ->and(shownNames('?jadwal=belum&cari=eka'))->toBe(['Eka Contoh']);
    });

    it('drops values it cannot read', function (string $query): void {
        openParticipants($query)->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('narrowed', false)
            ->where('pagination.total', 3));
    })->with(['?sesi=abc', '?sesi=99999999999999999999', '?tanggal=2027-99-99', '?status=lain', '?cari[]=ani', '?jadwal=apa', '?ruang=-1']);

    it('tells a filter without a match from an empty list', function (): void {
        openParticipants('?cari=tidakada')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('groups', 0)
            ->where('narrowed', true)
            ->where('filters.search', 'tidakada')
            ->where('pagination.total', 0));
    });

    it('offers the choices of the current year', function (): void {
        openParticipants()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('options.sessions.0', ['value' => (string) $this->first->id, 'label' => 'Senin, 4 Januari 2027 · 08:00–10:00 · Ruang Satu · Sesi A'])
            ->where('options.dates', [
                ['value' => '2027-01-04', 'label' => 'Senin, 4 Januari 2027'],
                ['value' => '2027-01-05', 'label' => 'Selasa, 5 Januari 2027'],
            ])
            ->where('options.rooms.0.label', 'Ruang Satu')
            ->where('options.rooms.1.label', 'Ruang Dua')
            ->where('options.waves.1.label', 'Gelombang Dua')
            ->has('options.statuses', 5));
    });

    it('lists the applicants without a seat by wave and ignores the seat filters there', function (): void {
        expect(shownNames('?jadwal=belum'))->toBe(['Dodi Contoh', 'Eka Contoh'])
            ->and(shownNames('?jadwal=belum&gelombang='.$this->wave2->id))->toBe(['Eka Contoh'])
            ->and(shownNames('?jadwal=belum&kelas='.$this->classA->id))->toBe(['Dodi Contoh']);

        openParticipants('?jadwal=belum&status=absent&sesi='.$this->first->id)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('showsWaiting', true)
            ->where('narrowed', false)
            ->has('groups', 0)
            ->has('waiting', 2)
            ->has('options.sessions', 0));
    });
});

it('marks who automatic scheduling would take now, following the settings', function (): void {
    participant('Daftar Contoh', $this->wave1, $this->classA, registration: ['status' => RegistrationStatus::Registered, 'registered_at' => '2027-01-01 01:00:00']);
    participant('Lolos Contoh', $this->wave1, $this->classA, registration: ['status' => RegistrationStatus::Verified, 'registered_at' => '2027-01-01 02:00:00']);
    $eligible = function (): array {
        /** @var list<array{name: string, eligible: bool}> $waiting */
        $waiting = openParticipants('?jadwal=belum')->assertOk()->inertiaProps('waiting');

        return array_column($waiting, 'eligible', 'name');
    };

    resolve(SchoolSettings::class)->set('tes.require_complete_documents', false);
    resolve(SchoolSettings::class)->set('tes.eligible_statuses', ['verified']);
    expect($eligible())->toBe(['Daftar Contoh' => false, 'Lolos Contoh' => true]);

    school('a');
    resolve(SchoolSettings::class)->set('tes.eligible_statuses', ['registered', 'verified']);
    expect($eligible())->toBe(['Daftar Contoh' => true, 'Lolos Contoh' => true]);

    school('a');
    resolve(SchoolSettings::class)->set('tes.require_complete_documents', true);
    expect($eligible())->toBe(['Daftar Contoh' => false, 'Lolos Contoh' => false]);
});

describe('links and access', function (): void {
    it('links the applicant data only for staff who may read it', function (): void {
        $ani = participant('Ani Contoh', $this->wave1, $this->classA, $this->first, 1);
        // The schedule page is another part of R14; until its route exists the link is left out.
        $schedule = Route::has('tes.jadwal-pendaftar') ? "/admin/pendaftar/{$ani->id}/tes" : null;

        openParticipants(role: SchoolRole::Panitia)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('groups.0.participants.0.urls.detail', route('pendaftar.show', $ani->id, absolute: false))
            ->where('groups.0.participants.0.urls.schedule', $schedule));

        openParticipants(role: SchoolRole::PetugasTes)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('groups.0.participants.0.name', 'Ani Contoh')
            ->where('groups.0.participants.0.urls.detail', null)
            ->where('groups.0.participants.0.urls.schedule', $schedule));
    });

    it('links the schedule page of a row once its route exists', function (): void {
        if (! Route::has('tes.jadwal-pendaftar')) {
            Route::get('/admin/pendaftar/{registration}/tes', static fn (): string => '')->name('tes.jadwal-pendaftar');
            Route::getRoutes()->refreshNameLookups();
        }

        $ani = participant('Ani Contoh', $this->wave1, $this->classA, $this->first, 1);
        $dodi = participant('Dodi Contoh', $this->wave1, $this->classA);

        openParticipants()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('groups.0.participants.0.urls.schedule', "/admin/pendaftar/{$ani->id}/tes"));
        openParticipants('?jadwal=belum')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('waiting.0.urls.schedule', "/admin/pendaftar/{$dodi->id}/tes"));
    });

    it('links automatic scheduling only for staff who may manage the test', function (SchoolRole $role, ?string $url): void {
        openParticipants(role: $role)->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('urls.scheduling', $url));
    })->with([
        'admin sekolah' => [SchoolRole::AdminSekolah, '/admin/tes/penjadwalan'],
        'petugas tes' => [SchoolRole::PetugasTes, null],
    ]);

    it('keeps search, wave and class when switching lists', function (): void {
        openParticipants('?cari=ani&kelas='.$this->classA->id.'&status=absent')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('urls.waiting', '/admin/tes/peserta?jadwal=belum&cari=ani&kelas='.$this->classA->id)
            ->where('urls.seated', '/admin/tes/peserta?cari=ani&kelas='.$this->classA->id));
    });

    it('is open to the test staff only', function (SchoolRole $role, int $status): void {
        openParticipants(role: $role)->assertStatus($status);
    })->with([
        'super admin' => [SchoolRole::SuperAdmin, 200],
        'admin sekolah' => [SchoolRole::AdminSekolah, 200],
        'panitia' => [SchoolRole::Panitia, 200],
        'petugas tes' => [SchoolRole::PetugasTes, 200],
        'bendahara' => [SchoolRole::Bendahara, 403],
        'pimpinan' => [SchoolRole::Pimpinan, 403],
        'petugas perlengkapan' => [SchoolRole::PetugasPerlengkapan, 403],
    ]);

    it('sends guests to the sign-in page', function (): void {
        School::forgetCurrent();

        $this->get('http://a.test/admin/tes/peserta')->assertRedirect();
    });

    it('is not there while the module is off', function (): void {
        resolve(ModuleManager::class)->disable('tes');

        openParticipants()->assertNotFound();
    });

    it('says so when no school year is active', function (): void {
        AcademicYear::query()->update(['is_current' => false]);

        openParticipants()->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('hasYear', false)
            ->where('options', null)
            ->where('pagination', null)
            ->has('groups', 0));
    });

    it('opens without participants', function (): void {
        openParticipants()->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('hasYear', true)
            ->has('groups', 0)
            ->where('narrowed', false)
            ->where('pagination.total', 0));
    });
});
