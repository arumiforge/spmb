<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Enums\ScheduleChangeKind;
use App\Modules\Tes\Http\Controllers\Riwayat\RiwayatJadwalController;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestScheduleChange;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * Riwayat Jadwal (`/admin/tes/riwayat-jadwal`, `tes.kehadiran`, R14; D-059): the read-only log of test seat changes,
 * newest first, with filters. Deleted sessions and registrations still read; a change without a staff member was done
 * by the system.
 */

const RIWAYAT_URL = 'http://a.test/admin/tes/riwayat-jadwal';

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable('tes');
    $this->wave = RegistrationWave::factory()->for(AcademicYear::factory()->current(), 'academicYear')->create();
    $this->staff = StaffAccounts::make(SchoolRole::Panitia);
});

/**
 * One row of the log, at a UTC time.
 *
 * @param  array<string, mixed>  $values
 */
function riwayatChange(Registration $registration, string $at = '2027-03-01 02:15', array $values = []): TestScheduleChange
{
    return TestScheduleChange::factory()->for($registration)->create(['created_at' => Date::parse($at, 'UTC')] + $values);
}

function riwayatSession(RegistrationWave $wave, string $date, string $room): TestSession
{
    return TestSession::factory()->forYearOf($wave)->on($date, '08:00', '10:00')
        ->create(['room_id' => TestRoom::factory()->create(['name' => $room])->id]);
}

/**
 * The rows of the page for a query string.
 *
 * @return list<array<string, mixed>>
 */
function riwayatRows(User $staff, string $query = ''): array
{
    School::forgetCurrent();
    $rows = [];

    test()->actingAs($staff, 'web')->get(RIWAYAT_URL.$query)->assertOk()
        ->assertInertia(function (Assert $page) use (&$rows): Assert {
            $rows = $page->toArray()['props']['changes'];

            return $page->component('Tes/RiwayatJadwal');
        });
    school('a');

    return $rows;
}

it('shows who moved from which session to which, when, why and by whom, newest first', function (): void {
    $registration = Applicants::registration(student: ['full_name' => 'Ahmad Contoh'], wave: $this->wave);
    $from = riwayatSession($this->wave, '2027-03-10', 'Ruang Satu');
    $to = riwayatSession($this->wave, '2027-03-11', 'Ruang Dua');
    riwayatChange($registration, '2027-03-01 01:00', ['to_session_id' => $from->id]);
    riwayatChange($registration, '2027-03-01 02:15', [
        'from_session_id' => $from->id,
        'to_session_id' => $to->id,
        'kind' => ScheduleChangeKind::Moved,
        'reason' => 'Sakit',
        'changed_by' => $this->staff->id,
    ]);

    [$moved, $allocated] = riwayatRows($this->staff);

    expect($moved)->toMatchArray([
        'day' => 'Senin, 1 Maret 2027',
        'time' => '09:15',
        'kind' => 'moved',
        'kindLabel' => 'Dipindah',
        'from' => ['day' => 'Rabu, 10 Maret 2027', 'time' => '08:00–10:00', 'room' => 'Ruang Satu', 'deleted' => false],
        'to' => ['day' => 'Kamis, 11 Maret 2027', 'time' => '08:00–10:00', 'room' => 'Ruang Dua', 'deleted' => false],
        'reason' => 'Sakit',
        'by' => $this->staff->name,
    ])
        ->and($moved['applicant']['name'])->toBe('Ahmad Contoh')
        ->and($moved['applicant']['number'])->toBe($registration->registration_number)
        ->and($allocated)->toMatchArray(['kind' => 'allocated', 'from' => null, 'reason' => null, 'by' => null]);
});

it('uses the time zone of the school', function (): void {
    resolve(SchoolSettings::class)->set('school.timezone', 'Asia/Jayapura');
    riwayatChange(Applicants::registration(wave: $this->wave), '2027-03-01 16:30');

    expect(riwayatRows($this->staff)[0])->toMatchArray(['day' => 'Selasa, 2 Maret 2027', 'time' => '01:30'])
        ->and(riwayatRows($this->staff, '?dari=2027-03-02&sampai=2027-03-02'))->toHaveCount(1)
        ->and(riwayatRows($this->staff, '?sampai=2027-03-01'))->toBe([]);
});

it('keeps changes of deleted sessions and registrations readable', function (): void {
    $registration = Applicants::registration(student: ['full_name' => 'Budi Contoh'], wave: $this->wave);
    $gone = riwayatSession($this->wave, '2027-03-10', 'Ruang Satu');
    riwayatChange($registration, values: [
        'from_session_id' => $gone->id + 1000,
        'to_session_id' => $gone->id,
        'kind' => ScheduleChangeKind::Moved,
    ]);
    $gone->room->delete();
    $gone->delete();
    $registration->delete();
    $registration->student->delete();

    $rows = riwayatRows($this->staff, '?q=budi');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['applicant'])->toBe([
            'name' => 'Budi Contoh',
            'number' => $registration->registration_number,
            'deleted' => true,
            'url' => null,
        ])
        ->and($rows[0]['from'])->toBe(['day' => null, 'time' => null, 'room' => null, 'deleted' => true])
        ->and($rows[0]['to'])->toBe(['day' => 'Rabu, 10 Maret 2027', 'time' => '08:00–10:00', 'room' => 'Ruang Satu', 'deleted' => true]);
});

it('links to the applicant\'s test seat only once that page exists', function (): void {
    $registration = Applicants::registration(wave: $this->wave);
    riwayatChange($registration);

    if (! Route::has('tes.jadwal-pendaftar')) {
        expect(riwayatRows($this->staff)[0]['applicant']['url'])->toBeNull();
        Route::middleware('web')->get('/admin/pendaftar/{registration}/tes', static fn (): string => 'ok')->name('tes.jadwal-pendaftar');
        Route::getRoutes()->refreshNameLookups();
    }

    expect(riwayatRows($this->staff)[0]['applicant']['url'])->toBe("/admin/pendaftar/{$registration->id}/tes");
});

it('filters by applicant, kind and day', function (): void {
    $ahmad = Applicants::registration(student: ['full_name' => 'Ahmad Contoh'], wave: $this->wave);
    $budi = Applicants::registration(student: ['full_name' => 'Budi Lain'], wave: $this->wave);
    // 1 March 23:30 and 2 March 00:30 in the school's zone (UTC+7).
    $late = riwayatChange($ahmad, '2027-03-01 16:30', ['kind' => ScheduleChangeKind::Assigned]);
    $early = riwayatChange($budi, '2027-03-01 17:30', ['kind' => ScheduleChangeKind::Removed]);

    $ids = fn (string $query): array => array_column(riwayatRows($this->staff, $query), 'id');

    expect($ids(''))->toBe([$early->id, $late->id])
        ->and($ids('?q=AHMAD'))->toBe([$late->id])
        ->and($ids('?q='.urlencode(mb_strtolower($budi->registration_number))))->toBe([$early->id])
        ->and($ids('?q=%25'))->toBe([])
        ->and($ids('?jenis=removed'))->toBe([$early->id])
        ->and($ids('?dari=2027-03-02'))->toBe([$early->id])
        ->and($ids('?sampai=2027-03-01'))->toBe([$late->id])
        ->and($ids('?dari=2027-03-01&sampai=2027-03-02'))->toBe([$early->id, $late->id])
        ->and($ids('?q=ahmad&jenis=removed'))->toBe([])
        // Values that make no sense are ignored.
        ->and($ids('?q[]=x&jenis=lain&dari=2027-02-31&sampai=besok'))->toBe([$early->id, $late->id]);
});

it('shows an empty log', function (): void {
    expect(riwayatRows($this->staff))->toBe([]);
});

it('pages long logs, keeps the filters in the links and needs the same number of queries for one row or many', function (): void {
    $session = riwayatSession($this->wave, '2027-03-10', 'Ruang Satu');
    $values = ['from_session_id' => $session->id, 'to_session_id' => $session->id, 'kind' => ScheduleChangeKind::Moved, 'changed_by' => $this->staff->id];
    $count = function (): int {
        $queries = 0;
        DB::listen(static function ($query) use (&$queries): void {
            $queries += str_contains((string) $query->sql, 'test_') || str_contains((string) $query->sql, 'registrations') || str_contains((string) $query->sql, 'students') ? 1 : 0;
        });
        riwayatRows($this->staff);

        return $queries;
    };

    riwayatChange(Applicants::registration(wave: $this->wave), values: $values);
    $one = $count();

    foreach (range(1, 3) as $ignored) {
        riwayatChange(Applicants::registration(wave: $this->wave), values: $values);
    }

    expect($count())->toBe($one);

    $registration = Applicants::registration(wave: $this->wave);
    foreach (range(1, RiwayatJadwalController::PER_PAGE) as $ignored) {
        riwayatChange($registration, values: $values);
    }
    School::forgetCurrent();

    $this->actingAs($this->staff, 'web')->get(RIWAYAT_URL.'?jenis=moved')->assertOk()
        ->assertInertia(static fn (Assert $page): Assert => $page
            ->has('changes', RiwayatJadwalController::PER_PAGE)
            ->where('pagination.lastPage', 2)
            ->where('pagination.next', static fn (string $url): bool => str_contains($url, 'jenis=moved') && str_contains($url, 'page=2')));
});

it('never reads or sends identity numbers', function (): void {
    riwayatChange(Applicants::registration(student: ['nik' => '3301010101140001'], wave: $this->wave));
    $students = [];
    DB::listen(static function ($query) use (&$students): void {
        if (str_contains((string) $query->sql, 'from "students"')) {
            $students[] = (string) $query->sql;
        }
    });
    School::forgetCurrent();

    $this->actingAs($this->staff, 'web')->get(RIWAYAT_URL)->assertOk()->assertDontSee('3301010101140001');

    expect($students)->toHaveCount(1)
        ->and($students[0])->toStartWith('select "id", "full_name" from "students"');
});

it('opens for staff who record attendance only', function (): void {
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $head = StaffAccounts::make(SchoolRole::Pimpinan);
    School::forgetCurrent();

    $this->get(RIWAYAT_URL)->assertRedirect();
    $this->actingAs($head, 'web')->get(RIWAYAT_URL)->assertForbidden();
    $this->actingAs($admin, 'web')->get(RIWAYAT_URL)->assertOk();
});

it('is not there while the test module is off', function (): void {
    resolve(ModuleManager::class)->disable('tes');
    School::forgetCurrent();

    $this->actingAs($this->staff, 'web')->get(RIWAYAT_URL)->assertNotFound();
});
