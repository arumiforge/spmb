<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Enums\ScheduleChangeKind;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestScheduleChange;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/../../Pendaftaran/Form/Support.php';

/*
 * One applicant's test seat (`/admin/pendaftar/{registration}/tes`, R14; D-059, D-060, D-061, D-064, D-151): the page,
 * first seat, move and removal, what only `tes.atur` may do, the refusals, and who may open it. The clock stands at
 * Wednesday 10 March 2027, 10.00 in the school's time zone.
 */

const JP_TODAY = '2027-03-10';
const JP_REASON = 'Sakit, minta tes susulan';

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable(TesServiceProvider::KEY);
    $this->travelTo(Date::parse(JP_TODAY.' 03:00', 'UTC'));
});

function jpUrl(Registration $registration, string $action = ''): string
{
    return "http://a.test/admin/pendaftar/{$registration->id}/tes".($action === '' ? '' : '/'.$action);
}

function jpSession(Registration $registration, string $date, int $quota = 5, ?string $label = null): TestSession
{
    return TestSession::factory()->forYearOf($registration->wave)->on($date, '08:00', '10:00')->quota($quota)
        ->create(['label' => $label]);
}

function jpPlace(Registration $registration, TestSession $session, AssignmentStatus $status = AssignmentStatus::Pending): TestAssignment
{
    $seat = resolve(SeatService::class)->place($registration, $session, null, ScheduleChangeKind::Allocated, allowFull: true);
    $seat->forceFill(['status' => $status])->save();

    return $seat;
}

/** Another applicant of the same wave and class. */
function jpOther(Registration $registration): Registration
{
    return Applicants::registration([], [], $registration->wave, $registration->classType);
}

/**
 * @param  array<string, mixed>  $data
 */
function jpPost(User $staff, Registration $registration, string $action, array $data = []): TestResponse
{
    School::forgetCurrent();
    $response = test()->actingAs($staff, 'web')->post(jpUrl($registration, $action), $data);
    school('a');

    return $response;
}

function jpPage(User $staff, Registration $registration): TestResponse
{
    School::forgetCurrent();
    $response = test()->actingAs($staff, 'web')->get(jpUrl($registration));
    school('a');

    return $response;
}

function jpSeat(Registration $registration): ?int
{
    return TestAssignment::query()->where('registration_id', $registration->id)->value('session_id');
}

/** @return list<int> ids of the offered sessions, in order */
function jpChoices(TestResponse $response): array
{
    $ids = [];
    $response->assertOk()->assertInertia(function (Assert $page) use (&$ids): Assert {
        $ids = array_column($page->toArray()['props']['choices'], 'id');

        return $page;
    });

    return $ids;
}

/**
 * Field errors of a response, read from its own request: `school('a')` afterwards starts a new session store, so the
 * assertSession… helpers would look at an empty one.
 *
 * @return array<string, string>
 */
function jpErrors(TestResponse $response): array
{
    $response->assertRedirect();
    // Saved as JSON: `['default' => ['messages' => [field => [text]]]]`.
    $messages = $response->baseRequest->session()->get('errors', [])['default']['messages'] ?? [];

    return array_map(static fn (array $texts): string => $texts[0], $messages);
}

function jpError(TestResponse $response, string $text, string $field = 'session'): void
{
    expect(jpErrors($response))->toBe([$field => $text]);
}

function jpSaved(TestResponse $response): void
{
    expect(jpErrors($response))->toBe([])
        ->and(StaffAccounts::flash($response))->toHaveKey('success')->not->toHaveKey('error');
}

function jpToast(TestResponse $response, string $kind, string $text): void
{
    expect(jpErrors($response))->toBe([])
        ->and(StaffAccounts::flash($response))->toBe([$kind => $text]);
}

it('gives, moves and removes a seat on both presets', function (string $preset): void {
    formSchool('a', $preset);
    resolve(ModuleManager::class)->enable(TesServiceProvider::KEY);
    $registration = Applicants::registration(['full_name' => 'Budi Contoh'], [], formOpenWave(), ClassType::query()->ordered()->first());
    $first = jpSession($registration, '2027-03-11');
    $second = jpSession($registration, '2027-03-12');
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah);

    jpToast(
        jpPost($staff, $registration, 'beri', ['session' => $first->id, 'reason' => '']),
        'success',
        'Budi Contoh sudah dijadwalkan pada Kamis, 11 Maret 2027, 08:00–10:00.',
    );
    expect(jpSeat($registration))->toBe($first->id);

    jpToast(
        jpPost($staff, $registration, 'pindah', ['session' => $second->id, 'reason' => '  '.JP_REASON.'  ']),
        'success',
        'Jadwal tes Budi Contoh dipindah ke Jumat, 12 Maret 2027, 08:00–10:00.',
    );
    expect(jpSeat($registration))->toBe($second->id);

    jpToast(
        jpPost($staff, $registration, 'keluarkan', ['reason' => JP_REASON]),
        'success',
        'Budi Contoh sudah dikeluarkan dari jadwal tes.',
    );
    expect(jpSeat($registration))->toBeNull();

    $changes = TestScheduleChange::query()->orderBy('id')->get();
    expect($changes->pluck('kind')->all())->toBe([ScheduleChangeKind::Assigned, ScheduleChangeKind::Moved, ScheduleChangeKind::Removed])
        ->and($changes->pluck('reason')->all())->toBe([null, JP_REASON, JP_REASON])
        ->and($changes->pluck('changed_by')->unique()->all())->toBe([$staff->id]);
})->with(['umum', 'demo']);

it('shows the applicant, the seat, the history and the links', function (): void {
    $registration = Applicants::registration(['full_name' => 'Budi Contoh']);
    $room = TestRoom::factory()->create(['name' => 'Ruang 1', 'location' => 'Lantai 2']);
    $now = TestSession::factory()->forYearOf($registration->wave)->on('2027-03-11', '08:00', '10:00')->quota(2)
        ->create(['room_id' => $room->id, 'label' => 'Sesi A']);
    $next = jpSession($registration, '2027-03-12');
    jpPlace($registration, $next);
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah, attributes: ['name' => 'Ibu Petugas']);
    resolve(SeatService::class)->move($registration, $now, $staff->id, JP_REASON);

    $response = jpPage($staff, $registration)->assertOk()->assertInertia(static fn (Assert $page): Assert => $page
        ->component('Tes/JadwalPendaftar', false)
        ->where('title', 'Jadwal Tes')
        ->where('applicant', [
            'name' => 'Budi Contoh',
            'number' => $registration->registration_number,
            'className' => $registration->classType->name,
            'waveName' => $registration->wave->name,
            'cancelled' => false,
        ])
        ->where('seat', [
            'date' => 'Kamis, 11 Maret 2027', 'time' => '08:00–10:00', 'label' => 'Sesi A', 'room' => 'Ruang 1',
            'location' => 'Lantai 2', 'past' => false, 'seatNumber' => 1, 'status' => 'rescheduled',
            'statusLabel' => AssignmentStatus::Rescheduled->label(), 'movable' => true,
        ])
        ->where('canManage', true)
        ->has('choices', 1)
        ->where('choices.0.id', $next->id)
        ->where('choices.0.free', 5)
        ->where('choices.0.quota', 5)
        ->where('choices.0.full', false)
        ->where('actions', [
            'assign' => null,
            'move' => "/admin/pendaftar/{$registration->id}/tes/pindah",
            'remove' => "/admin/pendaftar/{$registration->id}/tes/keluarkan",
        ])
        ->has('history', 2)
        ->where('history.0.title', ScheduleChangeKind::Moved->label())
        ->where('history.0.by', 'Ibu Petugas')
        ->where('history.0.at', 'Rabu, 10 Maret 2027, 10:00')
        ->where('history.0.reason', JP_REASON)
        ->where('history.0.to', 'Kamis, 11 Maret 2027, 08:00–10:00, Sesi A, Ruang 1')
        ->where('history.1.by', null)
        ->where('history.1.from', null)
        ->where('links', [
            'registration' => "/admin/pendaftar/{$registration->id}",
            'participants' => "/admin/tes/peserta?cari={$registration->registration_number}",
            'changes' => "/admin/tes/riwayat-jadwal?q={$registration->registration_number}",
            'sessions' => '/admin/tes/sesi',
        ]));

    // The link opens the list with exactly this applicant.
    $this->actingAs($staff, 'web')->get('http://a.test'.$response->inertiaProps('links')['participants'])->assertOk()
        ->assertInertia(static fn (Assert $page): Assert => $page
            ->has('groups', 1)
            ->has('groups.0.participants', 1)
            ->where('groups.0.participants.0.name', 'Budi Contoh'));
});

it('shows an applicant without a seat, sessions and history', function (): void {
    $registration = Applicants::registration();

    jpPage(StaffAccounts::make(SchoolRole::PetugasTes), $registration)->assertOk()
        ->assertInertia(static fn (Assert $page): Assert => $page
            ->where('seat', null)
            ->where('choices', [])
            ->where('history', [])
            ->where('canManage', false)
            ->where('actions.assign', "/admin/pendaftar/{$registration->id}/tes/beri")
            ->where('actions.move', null)
            ->where('actions.remove', null)
            ->where('links.registration', null)
            ->where('links.participants', "/admin/tes/peserta?cari={$registration->registration_number}&jadwal=belum")
            ->where('links.sessions', null));
});

it('never sends the family card, identity numbers or income', function (): void {
    $registration = Applicants::registration();

    $body = json_encode(jpPage(StaffAccounts::make(SchoolRole::AdminSekolah), $registration)->inertiaProps(), JSON_THROW_ON_ERROR);

    foreach ([$registration->student->nik, $registration->student->nisn, $registration->student->family_card_number, $registration->contact_phone] as $value) {
        if (is_string($value) && $value !== '') {
            expect($body)->not->toContain($value);
        }
    }
    expect($body)->not->toContain('"nik"')->not->toContain('income');
});

it('offers only sessions this applicant may get', function (): void {
    $registration = Applicants::registration();
    $wave = $registration->wave;
    $later = jpSession($registration, '2027-03-13');
    $sooner = TestSession::factory()->forWave($wave)->on('2027-03-12', '08:00', '10:00')->create();
    $full = jpSession($registration, JP_TODAY, quota: 1);
    jpPlace(jpOther($registration), $full);
    $otherWave = RegistrationWave::factory()->for($wave->academicYear, 'academicYear')->number(7)->create();
    TestSession::factory()->forWave($otherWave)->on('2027-03-12', '11:00', '12:00')->create();
    TestSession::factory()->on('2027-03-12', '13:00', '14:00')->create();
    TestSession::factory()->forYearOf($wave)->on('2027-03-14', '08:00', '10:00')->inactive()->create();
    jpSession($registration, '2027-03-15');
    TestHoliday::factory()->create(['date' => '2027-03-15']);
    $past = jpSession($registration, '2027-03-09');

    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $petugas = StaffAccounts::make(SchoolRole::PetugasTes);

    // First seat: never a past session, also not for staff who manage the schedule.
    expect(jpChoices(jpPage($admin, $registration)))->toBe([$full->id, $sooner->id, $later->id])
        ->and(jpChoices(jpPage($petugas, $registration)))->toBe([$full->id, $sooner->id, $later->id]);

    jpPlace($registration, $sooner);

    // Move: earlier and past dates only for `tes.atur`, the present session for nobody.
    expect(jpChoices(jpPage($admin, $registration)))->toBe([$full->id, $later->id, $past->id])
        ->and(jpChoices(jpPage($petugas, $registration)))->toBe([$later->id]);
});

it('does not query more when there are more sessions and changes', function (): void {
    $registration = Applicants::registration();
    $staff = StaffAccounts::make(SchoolRole::AdminSekolah);
    $count = function () use ($staff, $registration): int {
        jpPage($staff, $registration);
        DB::connection('tenant')->flushQueryLog();
        DB::connection('tenant')->enableQueryLog();
        jpPage($staff, $registration)->assertOk();

        return count(DB::connection('tenant')->getQueryLog());
    };
    $a = jpSession($registration, '2027-03-11');
    $b = jpSession($registration, '2027-03-12');
    jpPlace($registration, $a);
    resolve(SeatService::class)->move($registration, $b, $staff->id, JP_REASON);
    $few = $count();

    foreach (['2027-03-13', '2027-03-14', '2027-03-15'] as $date) {
        resolve(SeatService::class)->move($registration, jpSession($registration, $date), $staff->id, JP_REASON);
    }

    expect($count())->toBe($few);
});

it('fills a full session only for staff with tes.atur and the tick', function (): void {
    $registration = Applicants::registration();
    $full = jpSession($registration, '2027-03-11', quota: 1);
    jpPlace(jpOther($registration), $full);
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    // The tick from someone without `tes.atur` is ignored, and the text does not mention it.
    jpError(jpPost($panitia, $registration, 'beri', ['session' => $full->id, 'allow_full' => true]), 'Sesi ini sudah penuh. Pilih sesi lain.');
    jpError(jpPost($admin, $registration, 'beri', ['session' => $full->id]), trans('TesKursi.errors.sessionFull'));
    expect(jpSeat($registration))->toBeNull();

    jpSaved(jpPost($admin, $registration, 'beri', ['session' => $full->id, 'allow_full' => true]));
    expect(jpSeat($registration))->toBe($full->id);

    $other = jpOther($registration);
    $open = jpSession($registration, '2027-03-10');
    jpPlace($other, $open);
    jpError(jpPost($panitia, $other, 'pindah', ['session' => $full->id, 'reason' => JP_REASON, 'allow_full' => true]), 'Sesi ini sudah penuh. Pilih sesi lain.');
    jpError(jpPost($admin, $other, 'pindah', ['session' => $full->id, 'reason' => JP_REASON]), trans('TesKursi.errors.sessionFull'));
    expect(jpSeat($other))->toBe($open->id);

    jpSaved(jpPost($admin, $other, 'pindah', ['session' => $full->id, 'reason' => JP_REASON, 'allow_full' => true]));
    expect(jpSeat($other))->toBe($full->id);
});

it('gives the last seat to the first of two staff', function (): void {
    $registration = Applicants::registration();
    $second = jpOther($registration);
    $last = jpSession($registration, '2027-03-11', quota: 1);

    jpSaved(jpPost(StaffAccounts::make(SchoolRole::AdminSekolah), $registration, 'beri', ['session' => $last->id]));
    jpError(
        jpPost(StaffAccounts::make(SchoolRole::AdminSekolah), $second, 'beri', ['session' => $last->id]),
        trans('TesKursi.errors.sessionFull'),
    );

    expect(TestAssignment::query()->where('session_id', $last->id)->pluck('registration_id')->all())->toBe([$registration->id])
        ->and(TestScheduleChange::query()->count())->toBe(1);
});

it('moves to an earlier or past date only for staff with tes.atur', function (): void {
    $registration = Applicants::registration();
    $now = jpSession($registration, '2027-03-13');
    $sameDay = TestSession::factory()->forYearOf($registration->wave)->on('2027-03-13', '06:00', '07:00')->create();
    $earlier = jpSession($registration, '2027-03-11');
    $past = jpSession($registration, '2027-03-09');
    jpPlace($registration, $now);
    $panitia = StaffAccounts::make(SchoolRole::Panitia);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    jpError(jpPost($panitia, $registration, 'pindah', ['session' => $earlier->id, 'reason' => JP_REASON]), trans('TesJadwalPendaftar.errors.earlier'));
    jpError(jpPost($panitia, $registration, 'pindah', ['session' => $past->id, 'reason' => JP_REASON]), trans('TesJadwalPendaftar.errors.past'));
    expect(jpSeat($registration))->toBe($now->id);

    // Another hour of the same day is not an earlier date.
    jpSaved(jpPost($panitia, $registration, 'pindah', ['session' => $sameDay->id, 'reason' => JP_REASON]));
    expect(jpSeat($registration))->toBe($sameDay->id);

    jpSaved(jpPost($admin, $registration, 'pindah', ['session' => $earlier->id, 'reason' => JP_REASON]));
    expect(jpSeat($registration))->toBe($earlier->id);
    jpSaved(jpPost($admin, $registration, 'pindah', ['session' => $past->id, 'reason' => JP_REASON]));
    expect(jpSeat($registration))->toBe($past->id);

    // From a past seat, a past session stays closed to them too, also when it is not earlier.
    $yesterday = TestSession::factory()->forYearOf($registration->wave)->on('2027-03-09', '13:00', '14:00')->create();
    jpError(jpPost($panitia, $registration, 'pindah', ['session' => $yesterday->id, 'reason' => JP_REASON]), trans('TesJadwalPendaftar.errors.past'));
});

it('never gives a first seat in a past session', function (SchoolRole $role): void {
    $registration = Applicants::registration();
    $past = jpSession($registration, '2027-03-09');

    jpError(jpPost(StaffAccounts::make($role), $registration, 'beri', ['session' => $past->id]), trans('TesJadwalPendaftar.errors.pastFirstSeat'));
    expect(jpSeat($registration))->toBeNull();
})->with([SchoolRole::AdminSekolah, SchoolRole::PetugasTes]);

it('counts today in the school\'s time zone', function (): void {
    // 23.30 on 9 March in UTC is already 10 March at the school.
    $this->travelTo(Date::parse('2027-03-09 23:30', 'UTC'));
    $registration = Applicants::registration();
    $yesterday = jpSession($registration, '2027-03-09');
    $today = jpSession($registration, JP_TODAY);
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);

    expect(jpChoices(jpPage($staff, $registration)))->toBe([$today->id]);
    jpError(jpPost($staff, $registration, 'beri', ['session' => $yesterday->id]), trans('TesJadwalPendaftar.errors.pastFirstSeat'));
    jpSaved(jpPost($staff, $registration, 'beri', ['session' => $today->id]));
});

it('refuses sessions the applicant may not get', function (Closure $make, string $error): void {
    $registration = Applicants::registration();
    $session = $make($registration);

    jpError(jpPost(StaffAccounts::make(SchoolRole::AdminSekolah), $registration, 'beri', ['session' => $session]), trans($error));
    expect(jpSeat($registration))->toBeNull();
})->with([
    'unknown' => [static fn (): int => 987654, 'TesKursi.errors.sessionMissing'],
    'not a number' => [static fn (): string => 'satu', 'TesJadwalPendaftar.errors.sessionRequired'],
    'empty' => [static fn (): string => '', 'TesJadwalPendaftar.errors.sessionRequired'],
    'switched off' => [static fn (Registration $r): int => TestSession::factory()->forYearOf($r->wave)->on('2027-03-11', '08:00', '10:00')->inactive()->create()->id, 'TesKursi.errors.sessionInactive'],
    'another year' => [static fn (): int => TestSession::factory()->on('2027-03-11', '08:00', '10:00')->create()->id, 'TesKursi.errors.otherYear'],
    'another wave' => [static fn (Registration $r): int => TestSession::factory()->forWave(RegistrationWave::factory()->for($r->wave->academicYear, 'academicYear')->number(7)->create())->on('2027-03-11', '08:00', '10:00')->create()->id, 'TesKursi.errors.otherWave'],
    'holiday' => [static function (Registration $r): int {
        TestHoliday::factory()->create(['date' => '2027-03-11']);

        return jpSession($r, '2027-03-11')->id;
    }, 'TesKursi.errors.holiday'],
]);

it('keeps the present seat when the session is the same', function (): void {
    $registration = Applicants::registration();
    $session = jpSession($registration, '2027-03-11');
    jpPlace($registration, $session);

    jpError(
        jpPost(StaffAccounts::make(SchoolRole::PetugasTes), $registration, 'pindah', ['session' => $session->id, 'reason' => JP_REASON]),
        trans('TesKursi.errors.sameSession'),
    );
});

it('asks for a reason to move and to remove', function (string $action, mixed $reason, string $error): void {
    $registration = Applicants::registration();
    $now = jpSession($registration, '2027-03-11');
    $next = jpSession($registration, '2027-03-12');
    jpPlace($registration, $now);

    jpError(
        jpPost(StaffAccounts::make(SchoolRole::AdminSekolah), $registration, $action, ['session' => $next->id, 'reason' => $reason]),
        trans('TesJadwalPendaftar.errors.'.$error, ['min' => 5, 'max' => 255]),
        'reason',
    );
    expect(jpSeat($registration))->toBe($now->id);
})->with(['pindah', 'keluarkan'])->with([
    'missing' => [null, 'reasonRequired'],
    'only spaces' => ['       ', 'reasonRequired'],
    'too short after trimming' => ['  skt   ', 'reasonShort'],
    'too long' => [str_repeat('a', 256), 'reasonLong'],
]);

it('takes a reason for the first seat only when it is long enough', function (): void {
    $registration = Applicants::registration();
    $session = jpSession($registration, '2027-03-11');
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);

    jpError(
        jpPost($staff, $registration, 'beri', ['session' => $session->id, 'reason' => 'ya']),
        trans('TesJadwalPendaftar.errors.reasonShort', ['min' => 5]),
        'reason',
    );
    jpSaved(jpPost($staff, $registration, 'beri', ['session' => $session->id, 'reason' => 'Datang terlambat']));
    expect(TestScheduleChange::query()->sole()->reason)->toBe('Datang terlambat');
});

it('leaves a recorded attendance alone and offers no action', function (AssignmentStatus $status): void {
    $registration = Applicants::registration();
    $now = jpSession($registration, '2027-03-11');
    $next = jpSession($registration, '2027-03-12');
    jpPlace($registration, $now, $status);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    jpPage($admin, $registration)->assertOk()->assertInertia(static fn (Assert $page): Assert => $page
        ->where('seat.movable', false)
        ->where('choices', [])
        ->where('actions', ['assign' => null, 'move' => null, 'remove' => null]));

    $refusal = trans('TesKursi.errors.notMovable', ['status' => mb_strtolower($status->label())]);
    foreach (['pindah', 'keluarkan'] as $action) {
        jpToast(jpPost($admin, $registration, $action, ['session' => $next->id, 'reason' => JP_REASON]), 'error', $refusal);
    }
    expect(jpSeat($registration))->toBe($now->id);
})->with([AssignmentStatus::Present, AssignmentStatus::Finished]);

it('says so as a toast when the seat came or went in the meantime', function (): void {
    $registration = Applicants::registration();
    $now = jpSession($registration, '2027-03-11');
    $next = jpSession($registration, '2027-03-12');
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);

    jpToast(jpPost($staff, $registration, 'pindah', ['session' => $next->id, 'reason' => JP_REASON]), 'error', trans('TesKursi.errors.notPlaced'));
    jpToast(jpPost($staff, $registration, 'keluarkan', ['reason' => JP_REASON]), 'error', trans('TesKursi.errors.notPlaced'));

    jpPlace($registration, $now);
    jpToast(jpPost($staff, $registration, 'beri', ['session' => $next->id]), 'error', trans('TesKursi.errors.alreadyPlaced'));
    expect(jpSeat($registration))->toBe($now->id);
});

it('is read-only for a cancelled registration', function (): void {
    $registration = Applicants::registration();
    $session = jpSession($registration, '2027-03-11');
    jpPlace($registration, $session);
    Registration::query()->whereKey($registration->id)->update(['status' => RegistrationStatus::Cancelled->value]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    jpPage($admin, $registration)->assertOk()->assertInertia(static fn (Assert $page): Assert => $page
        ->where('applicant.cancelled', true)
        ->where('links.participants', null)
        ->where('seat.date', 'Kamis, 11 Maret 2027')
        ->where('choices', [])
        ->where('actions', ['assign' => null, 'move' => null, 'remove' => null]));

    foreach (['beri', 'pindah', 'keluarkan'] as $action) {
        jpToast(
            jpPost($admin, $registration, $action, ['session' => $session->id, 'reason' => JP_REASON]),
            'error',
            trans('TesKursi.errors.registrationCancelled'),
        );
    }
    expect(jpSeat($registration))->toBe($session->id)
        ->and(TestScheduleChange::query()->count())->toBe(1);
});

it('does not find a deleted registration', function (): void {
    $registration = Applicants::registration();
    $session = jpSession($registration, '2027-03-11');
    $registration->delete();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    jpPage($admin, $registration)->assertNotFound();
    foreach (['beri', 'pindah', 'keluarkan'] as $action) {
        jpPost($admin, $registration, $action, ['session' => $session->id, 'reason' => JP_REASON])->assertNotFound();
    }
});

it('is open to staff who record attendance', function (SchoolRole $role, bool $allowed, bool $manages): void {
    $registration = Applicants::registration();
    $first = jpSession($registration, '2027-03-11');
    $second = jpSession($registration, '2027-03-12');
    $staff = StaffAccounts::make($role);

    $page = jpPage($staff, $registration);
    $responses = [
        jpPost($staff, $registration, 'beri', ['session' => $first->id]),
        jpPost($staff, $registration, 'pindah', ['session' => $second->id, 'reason' => JP_REASON]),
        jpPost($staff, $registration, 'keluarkan', ['reason' => JP_REASON]),
    ];

    if (! $allowed) {
        $page->assertForbidden();
        array_map(static fn (TestResponse $response): TestResponse => $response->assertForbidden(), $responses);
        expect(TestScheduleChange::query()->count())->toBe(0);

        return;
    }

    $page->assertOk()->assertInertia(static fn (Assert $inertia): Assert => $inertia->where('canManage', $manages));
    array_map(jpSaved(...), $responses);
    expect(TestScheduleChange::query()->count())->toBe(3);
})->with([
    'admin sekolah' => [SchoolRole::AdminSekolah, true, true],
    'panitia' => [SchoolRole::Panitia, true, false],
    'petugas tes' => [SchoolRole::PetugasTes, true, false],
    'pimpinan' => [SchoolRole::Pimpinan, false, false],
    'bendahara' => [SchoolRole::Bendahara, false, false],
    'petugas perlengkapan' => [SchoolRole::PetugasPerlengkapan, false, false],
]);

it('sends guests to the login page and is gone when the Tes module is off', function (string $method, string $action): void {
    $registration = Applicants::registration();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();
    $this->call($method, jpUrl($registration, $action))->assertRedirectContains('/masuk');

    school('a');
    resolve(ModuleManager::class)->disable(TesServiceProvider::KEY);
    School::forgetCurrent();
    $this->actingAs($admin, 'web')->call($method, jpUrl($registration, $action))->assertNotFound();
})->with([['GET', ''], ['POST', 'beri'], ['POST', 'pindah'], ['POST', 'keluarkan']]);
