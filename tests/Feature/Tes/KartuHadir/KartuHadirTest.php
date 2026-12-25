<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Kartu\Contracts\CardAttendance;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Tes\Enums\AssignmentStatus;
use App\Modules\Tes\Models\TestAssignment;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/../../Pendaftaran/Form/Support.php';

/*
 * "Catat Hadir" on a scanned card (`/kartu/{token}`, R15a; D-151, D-268): what staff with `tes.kehadiran` see, what
 * everyone else does not see, and the button's own route. Opening the card records nothing.
 */

const KH_NIK = '3319010101100001';
const KH_NISN = '0101234567';

function kartuHadirRegistration(string $name = 'Budi Contoh'): Registration
{
    return Applicants::registration(['full_name' => $name, 'nik' => KH_NIK, 'nisn' => KH_NISN]);
}

function kartuHadirSeat(Registration $registration, AssignmentStatus $status = AssignmentStatus::Pending): TestAssignment
{
    $session = TestSession::factory()->forYearOf($registration->wave)->on('2027-03-10', '08:00', '10:00')
        ->for(TestRoom::factory()->create(['name' => 'Ruang Melati']), 'room')->create(['wave_id' => null, 'label' => 'Sesi Pagi']);
    $seats = resolve(SeatService::class);
    $seats->place($registration, $session, null);
    if ($status !== AssignmentStatus::Pending) {
        $seats->record($registration, $status, StaffAccounts::make(SchoolRole::PetugasTes)->id);
    }

    return $seats->seatOf($registration);
}

function kartuHadirToken(Registration $registration): string
{
    return resolve(CardTokenService::class)->tokenFor($registration)->token;
}

/** @return array<string, mixed>|null */
function kartuHadirAttendance(string $token, ?User $user, string $prefix = '', int $status = 200): ?array
{
    School::forgetCurrent();
    $request = $user instanceof User ? test()->actingAs($user, 'web') : test();
    $found = null;
    $response = $request->get("http://a.test{$prefix}/kartu/{$token}")->assertStatus($status)
        ->assertInertia(function (Assert $page) use (&$found): Assert {
            $found = $page->toArray()['props']['attendance'];

            return $page->component('Kartu/Periksa');
        });

    expect((string) $response->headers->get('Cache-Control'))->toContain('no-store')
        ->and((string) $response->getContent())->not->toContain(KH_NIK)->not->toContain(KH_NISN);
    school('a');

    return $found;
}

function kartuHadirPost(string $token, ?User $user): TestResponse
{
    School::forgetCurrent();
    $request = $user instanceof User ? test()->actingAs($user, 'web') : test();
    $response = $request->post("http://a.test/admin/tes/kartu/{$token}/hadir");
    school('a');

    return $response;
}

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable('tes');
    Date::setTestNow('2027-03-10 01:05:00');
});

it('shows the session and the button to staff who record attendance, and records nothing by itself', function (SchoolRole $role): void {
    $registration = kartuHadirRegistration();
    kartuHadirSeat($registration);
    $token = kartuHadirToken($registration);
    $staff = StaffAccounts::make($role);
    $logs = AuditLog::query()->count();

    expect(kartuHadirAttendance($token, $staff))->toBe([
        'status' => 'pending',
        'session' => ['date' => 'Rabu, 10 Maret 2027', 'time' => '08.00–10.00', 'room' => 'Ruang Melati', 'label' => 'Sesi Pagi'],
        'arrivedAt' => null,
        'recordUrl' => "/admin/tes/kartu/{$token}/hadir",
        'sessionUrl' => Route::has('tes.kehadiran.sesi')
            ? '/admin/tes/kehadiran/sesi/'.TestSession::query()->sole()->id.'?peserta='.$registration->id : null,
        'scheduleUrl' => null,
    ])
        ->and(resolve(SeatService::class)->seatOf($registration)->status)->toBe(AssignmentStatus::Pending)
        ->and(AuditLog::query()->count())->toBe($logs);
})->with([SchoolRole::PetugasTes, SchoolRole::AdminSekolah]);

it('shows nothing about the test to guests, other roles and on a bad card', function (): void {
    $registration = kartuHadirRegistration();
    kartuHadirSeat($registration);
    $token = kartuHadirToken($registration);

    expect(kartuHadirAttendance($token, null))->toBeNull()
        ->and(kartuHadirAttendance($token, StaffAccounts::make(SchoolRole::Bendahara)))->toBeNull();

    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    expect(kartuHadirAttendance(str_repeat('x', 32), $staff, status: 404))->toBeNull();

    $registration->forceFill(['status' => RegistrationStatus::Cancelled])->save();
    expect(kartuHadirAttendance($token, $staff))->toBeNull();
});

it('keeps the card page working with the test module off or with nothing bound', function (): void {
    $registration = kartuHadirRegistration();
    kartuHadirSeat($registration);
    $token = kartuHadirToken($registration);
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);

    resolve(ModuleManager::class)->disable('tes');
    expect(kartuHadirAttendance($token, $staff))->toBeNull();
    kartuHadirPost($token, $staff)->assertNotFound();

    resolve(ModuleManager::class)->enable('tes');
    app()->offsetUnset(CardAttendance::class);
    expect(kartuHadirAttendance($token, $staff))->toBeNull();
});

it('is not found with the card module off', function (): void {
    $registration = kartuHadirRegistration();
    kartuHadirSeat($registration);
    $token = kartuHadirToken($registration);
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    resolve(ModuleManager::class)->disable('kartu');

    kartuHadirPost($token, $staff)->assertNotFound();
    expect(resolve(SeatService::class)->seatOf($registration)->status)->toBe(AssignmentStatus::Pending);
});

it('says the applicant has no test schedule yet and links to it', function (): void {
    $registration = kartuHadirRegistration();

    expect(kartuHadirAttendance(kartuHadirToken($registration), StaffAccounts::make(SchoolRole::PetugasTes)))->toBe([
        'status' => 'none', 'session' => null, 'arrivedAt' => null, 'recordUrl' => null, 'sessionUrl' => null,
        'scheduleUrl' => "/admin/pendaftar/{$registration->id}/tes",
    ]);
});

it('shows the arrival time, and offers the button again only for someone absent', function (AssignmentStatus $status, ?string $arrived, bool $button): void {
    $registration = kartuHadirRegistration();
    kartuHadirSeat($registration, $status);
    $attendance = kartuHadirAttendance(kartuHadirToken($registration), StaffAccounts::make(SchoolRole::PetugasTes));

    expect($attendance['status'])->toBe($status->value)
        ->and($attendance['arrivedAt'])->toBe($arrived)
        ->and($attendance['recordUrl'] !== null)->toBe($button);
})->with([
    'present' => [AssignmentStatus::Present, '08.05', false],
    'finished' => [AssignmentStatus::Finished, '08.05', false],
    'absent' => [AssignmentStatus::Absent, null, true],
]);

it('adds the day when the arrival was recorded on another day, and follows the language of the page', function (): void {
    schoolSetting('a', 'school.languages', ['id', 'en']);
    Date::setTestNow('2027-03-11 02:00:00');
    $registration = kartuHadirRegistration();
    kartuHadirSeat($registration, AssignmentStatus::Present);
    $token = kartuHadirToken($registration);
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);

    expect(kartuHadirAttendance($token, $staff)['arrivedAt'])->toBe('09.00, Kamis, 11 Maret 2027');
    $english = kartuHadirAttendance($token, $staff, '/en');
    expect($english['arrivedAt'])->toBe('09:00, Thursday, 11 March 2027')
        ->and($english['session']['date'])->toBe('Wednesday, 10 March 2027');
});

it('records the applicant as present and goes back to the card, on both presets', function (string $preset): void {
    formSchool('a', $preset);
    resolve(ModuleManager::class)->enable('tes');
    $registration = Applicants::registration(['full_name' => 'Budi Contoh'], [], formOpenWave(), ClassType::query()->ordered()->first());
    kartuHadirSeat($registration);
    $token = kartuHadirToken($registration);
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);

    $response = kartuHadirPost($token, $staff)->assertRedirect("http://a.test/kartu/{$token}");
    $seat = resolve(SeatService::class)->seatOf($registration);

    expect(StaffAccounts::flash($response))->toBe(['success' => 'Budi Contoh sudah dicatat hadir.'])
        ->and($seat->status)->toBe(AssignmentStatus::Present)
        ->and($seat->attended_at)->not->toBeNull()
        ->and(json_encode(AuditLog::query()->get()))->not->toContain($token);
})->with(['umum', 'demo']);

it('records someone who was marked absent', function (): void {
    $registration = kartuHadirRegistration();
    kartuHadirSeat($registration, AssignmentStatus::Absent);

    kartuHadirPost(kartuHadirToken($registration), StaffAccounts::make(SchoolRole::PetugasTes))->assertRedirect();
    expect(resolve(SeatService::class)->seatOf($registration)->status)->toBe(AssignmentStatus::Present);
});

it('leaves someone present or finished as they are', function (AssignmentStatus $status, string $word): void {
    $registration = kartuHadirRegistration();
    kartuHadirSeat($registration, $status);

    $response = kartuHadirPost(kartuHadirToken($registration), StaffAccounts::make(SchoolRole::PetugasTes))->assertRedirect();
    expect(StaffAccounts::flash($response))->toBe(['info' => "Budi Contoh sudah tercatat {$word}, jadi tidak ada yang diubah."])
        ->and(resolve(SeatService::class)->seatOf($registration)->status)->toBe($status);
})->with([[AssignmentStatus::Present, 'hadir'], [AssignmentStatus::Finished, 'selesai']]);

it('refuses with a message for no seat and for a cancelled registration', function (): void {
    $staff = StaffAccounts::make(SchoolRole::PetugasTes);
    $registration = kartuHadirRegistration();
    $token = kartuHadirToken($registration);

    $response = kartuHadirPost($token, $staff)->assertRedirect("http://a.test/kartu/{$token}");
    expect(array_keys(StaffAccounts::flash($response)))->toBe(['error']);

    kartuHadirSeat($registration);
    $registration->forceFill(['status' => RegistrationStatus::Cancelled])->save();
    $response = kartuHadirPost($token, $staff)->assertRedirect("http://a.test/kartu/{$token}");
    expect(array_keys(StaffAccounts::flash($response)))->toBe(['error'])
        ->and(TestAssignment::query()->where('status', AssignmentStatus::Present)->count())->toBe(0);
});

it('is only for staff who record attendance, with a card that still counts', function (): void {
    $registration = kartuHadirRegistration();
    kartuHadirSeat($registration);
    $token = kartuHadirToken($registration);

    kartuHadirPost($token, null)->assertRedirect('http://a.test/masuk');
    kartuHadirPost($token, StaffAccounts::make(SchoolRole::Bendahara))->assertForbidden();
    kartuHadirPost(str_repeat('x', 32), StaffAccounts::make(SchoolRole::PetugasTes))->assertNotFound();
    expect(resolve(SeatService::class)->seatOf($registration)->status)->toBe(AssignmentStatus::Pending);
});
