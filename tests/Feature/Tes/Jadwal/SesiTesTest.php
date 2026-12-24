<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Modules\Tes\Seats\SeatService;
use App\Platform\Modules\ModuleManager;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * Sesi Tes (`/admin/tes/sesi`, `tes.atur`, R14; D-059, D-061, D-064): single sessions of the current academic year.
 * No session on a holiday or over another session of the room (inactive ones count); the quota never drops below
 * the participants; moving a session with participants needs a confirmation; a session with participants is switched
 * off, not deleted.
 */

const SESI_URL = 'http://a.test/admin/tes/sesi';

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable('tes');
    $this->wave = RegistrationWave::factory()->for(AcademicYear::factory()->current(), 'academicYear')->create();
    $this->room = TestRoom::factory()->create(['name' => 'Lab', 'capacity' => 24]);
    $this->admin = StaffAccounts::make(SchoolRole::AdminSekolah);
});

/** A session of the current year with one participant. */
function sesiWithParticipant(RegistrationWave $wave, TestRoom $room): TestSession
{
    $registration = Applicants::registration(wave: $wave);
    $session = TestSession::factory()->forYearOf($wave)->on('2027-03-10', '08:00', '10:00')->quota(10)
        ->create(['room_id' => $room->id]);
    resolve(SeatService::class)->place($registration, $session, null);

    return $session;
}

function sesiPost(User $admin, array $values): TestResponse
{
    School::forgetCurrent();

    return test()->actingAs($admin, 'web')->postJson(SESI_URL, $values);
}

it('lists the sessions of the current year with filters', function (): void {
    $other = TestRoom::factory()->create();
    TestSession::factory()->forWave($this->wave)->on('2027-03-10', '08:00', '10:00')->quota(20)
        ->create(['room_id' => $this->room->id, 'label' => 'Sesi 1']);
    TestSession::factory()->forYearOf($this->wave)->on('2027-03-11', '08:00', '10:00')->inactive()
        ->create(['room_id' => $other->id]);
    TestSession::factory()->on('2027-03-12', '08:00', '10:00')->create(); // another academic year
    School::forgetCurrent();

    $this->actingAs($this->admin, 'web')->get(SESI_URL)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Tes/Sesi')
            ->where('hasYear', true)
            ->has('sessions', 2)
            ->where('sessions.0.name', 'Sesi 1')
            ->where('sessions.0.quota', 20)
            ->where('sessions.0.filled', 0)
            ->where('sessions.0.waveName', $this->wave->name)
            ->has('waves', 1));

    $this->actingAs($this->admin, 'web')->get(SESI_URL.'?ruang='.$other->id)
        ->assertInertia(static fn (Assert $page): Assert => $page->has('sessions', 1)->where('sessions.0.isActive', false));
    $this->actingAs($this->admin, 'web')->get(SESI_URL.'?status=aktif&gelombang='.$this->wave->id)
        ->assertInertia(static fn (Assert $page): Assert => $page->has('sessions', 1)->where('sessions.0.name', 'Sesi 1'));
    $this->actingAs($this->admin, 'web')->get(SESI_URL.'?gelombang=tanpa&dari=2027-03-11&sampai=2027-03-11')
        ->assertInertia(static fn (Assert $page): Assert => $page->has('sessions', 1)->where('filters.wave', 'tanpa'));
});

it('ignores a date that does not exist', function (): void {
    $this->actingAs($this->admin, 'web')->get(SESI_URL.'?dari=2027-99-99&sampai=2027-02-30')
        ->assertOk()
        ->assertInertia(static fn (Assert $page): Assert => $page->where('filters.from', '')->where('filters.to', ''));
});

it('adds a session with the room capacity as quota', function (): void {
    $response = sesiPost($this->admin, [
        'test_date' => '2027-03-10',
        'starts_at' => '08:00',
        'ends_at' => '10:00',
        'room_id' => $this->room->id,
        'wave_id' => $this->wave->id,
        'label' => 'Sesi Pagi',
    ])->assertRedirect('/admin/tes/sesi');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBeString();

    school('a');
    $session = TestSession::query()->sole();
    expect($session->quota)->toBe(24)
        ->and($session->academic_year_id)->toBe($this->wave->academic_year_id)
        ->and($session->wave_id)->toBe($this->wave->id)
        ->and($session->starts_at)->toBe('08:00')
        ->and($session->label)->toBe('Sesi Pagi')
        ->and($session->is_active)->toBeTrue();
});

it('refuses a session on a holiday', function (): void {
    TestHoliday::factory()->create(['date' => '2027-03-10', 'note' => 'Libur']);

    sesiPost($this->admin, ['test_date' => '2027-03-10', 'starts_at' => '08:00', 'ends_at' => '10:00', 'room_id' => $this->room->id])
        ->assertJsonValidationErrors(['test_date']);
});

it('refuses an overlap in the same room, inactive sessions included', function (): void {
    TestSession::factory()->forYearOf($this->wave)->on('2027-03-10', '08:00', '10:00')->inactive()
        ->create(['room_id' => $this->room->id]);
    $otherRoom = TestRoom::factory()->create();
    $values = ['test_date' => '2027-03-10', 'starts_at' => '09:00', 'ends_at' => '11:00', 'room_id' => $this->room->id];

    sesiPost($this->admin, $values)->assertJsonValidationErrors(['starts_at']);
    sesiPost($this->admin, ['starts_at' => '10:00'] + $values)->assertRedirect();
    sesiPost($this->admin, ['room_id' => $otherRoom->id] + $values)->assertRedirect();

    expect(school('a')->execute(static fn (): int => TestSession::query()->count()))->toBe(3);
});

it('refuses wrong times, an inactive room and a wave of another year', function (): void {
    $inactive = TestRoom::factory()->create(['is_active' => false]);
    $otherWave = RegistrationWave::factory()->create();
    $values = ['test_date' => '2027-03-10', 'starts_at' => '08:00', 'ends_at' => '10:00', 'room_id' => $this->room->id];

    sesiPost($this->admin, ['ends_at' => '07:00'] + $values)->assertJsonValidationErrors(['ends_at']);
    sesiPost($this->admin, ['room_id' => $inactive->id] + $values)->assertJsonValidationErrors(['room_id']);
    sesiPost($this->admin, ['wave_id' => $otherWave->id] + $values)->assertJsonValidationErrors(['wave_id']);
    sesiPost($this->admin, ['quota' => 0] + $values)->assertJsonValidationErrors(['quota']);

    expect(school('a')->execute(static fn (): int => TestSession::query()->count()))->toBe(0);
});

it('keeps the quota at or above the participants', function (): void {
    $session = sesiWithParticipant($this->wave, $this->room);
    School::forgetCurrent();
    $values = ['test_date' => '2027-03-10', 'starts_at' => '08:00', 'ends_at' => '10:00', 'room_id' => $this->room->id];

    $this->actingAs($this->admin, 'web')->putJson(SESI_URL.'/'.$session->id, ['quota' => 0] + $values)
        ->assertJsonValidationErrors(['quota']);
    $this->actingAs($this->admin, 'web')->putJson(SESI_URL.'/'.$session->id, ['quota' => 1, 'label' => 'Kecil'] + $values)
        ->assertRedirect();

    expect(school('a')->execute(static fn (): int => $session->refresh()->quota))->toBe(1);
});

it('asks for a confirmation before moving a session with participants', function (): void {
    $session = sesiWithParticipant($this->wave, $this->room);
    School::forgetCurrent();
    $values = ['test_date' => '2027-03-11', 'starts_at' => '08:00', 'ends_at' => '10:00', 'room_id' => $this->room->id, 'quota' => 10];

    $this->actingAs($this->admin, 'web')->putJson(SESI_URL.'/'.$session->id, $values)
        ->assertJsonValidationErrors(['confirmed']);
    expect(school('a')->execute(static fn (): string => $session->refresh()->test_date->toDateString()))->toBe('2027-03-10');
    School::forgetCurrent();

    $this->actingAs($this->admin, 'web')->putJson(SESI_URL.'/'.$session->id, ['confirmed' => true] + $values)
        ->assertRedirect();
    expect(school('a')->execute(static fn (): string => $session->refresh()->test_date->toDateString()))->toBe('2027-03-11');
});

it('switches a session off and on', function (): void {
    $session = TestSession::factory()->forYearOf($this->wave)->create();
    School::forgetCurrent();

    $this->actingAs($this->admin, 'web')->put(SESI_URL.'/'.$session->id.'/status', ['active' => false])->assertRedirect();
    expect(school('a')->execute(static fn (): bool => $session->refresh()->is_active))->toBeFalse();
    School::forgetCurrent();

    $this->actingAs($this->admin, 'web')->put(SESI_URL.'/'.$session->id.'/status', ['active' => true])->assertRedirect();
    expect(school('a')->execute(static fn (): bool => $session->refresh()->is_active))->toBeTrue();
});

it('deletes only empty sessions', function (): void {
    $used = sesiWithParticipant($this->wave, $this->room);
    $empty = TestSession::factory()->forYearOf($this->wave)->on('2027-03-12')->create();
    School::forgetCurrent();

    $refused = $this->actingAs($this->admin, 'web')->delete(SESI_URL.'/'.$used->id)->assertRedirect('/admin/tes/sesi');
    expect(StaffAccounts::flash($refused)['error'] ?? null)->toBeString();
    $this->actingAs($this->admin, 'web')->delete(SESI_URL.'/'.$empty->id)->assertRedirect('/admin/tes/sesi');

    school('a');
    expect(TestSession::query()->whereKey($used->id)->exists())->toBeTrue()
        ->and(TestSession::query()->whereKey($empty->id)->exists())->toBeFalse();
});

it('explains when there is no current academic year', function (): void {
    AcademicYear::query()->update(['is_current' => false]);
    School::forgetCurrent();

    $this->actingAs($this->admin, 'web')->get(SESI_URL)
        ->assertOk()
        ->assertInertia(static fn (Assert $page): Assert => $page->where('hasYear', false)->has('sessions', 0));
    sesiPost($this->admin, ['test_date' => '2027-03-10', 'starts_at' => '08:00', 'ends_at' => '10:00', 'room_id' => $this->room->id])
        ->assertRedirect();
    expect(school('a')->execute(static fn (): int => TestSession::query()->count()))->toBe(0);
});

it('is only for staff who manage tests', function (SchoolRole $role, int $status): void {
    $user = StaffAccounts::make($role);
    School::forgetCurrent();

    $this->actingAs($user, 'web')->get(SESI_URL)->assertStatus($status);
})->with([
    'admin sekolah' => [SchoolRole::AdminSekolah, 200],
    'panitia' => [SchoolRole::Panitia, 403],
    'petugas tes' => [SchoolRole::PetugasTes, 403],
]);

it('is not there while the module is off', function (): void {
    resolve(ModuleManager::class)->disable('tes');
    School::forgetCurrent();

    $this->actingAs($this->admin, 'web')->get(SESI_URL)->assertNotFound();
});
