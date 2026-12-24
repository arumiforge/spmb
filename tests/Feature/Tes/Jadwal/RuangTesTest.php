<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Modules\ModuleManager;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/*
 * Ruang Tes (`/admin/tes/ruang`, `tes.atur`, R14; D-059, D-061, D-151): list, add, change, switch off and on, and
 * delete a room only while no session uses it.
 */

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable('tes');
});

function ruangAdmin(): User
{
    return StaffAccounts::make(SchoolRole::AdminSekolah);
}

it('lists the rooms with their sessions', function (): void {
    $room = TestRoom::factory()->create(['name' => 'Lab Komputer', 'capacity' => 24, 'location' => 'Gedung A']);
    TestSession::factory()->count(2)->sequence(
        ['test_date' => '2027-03-10'],
        ['test_date' => '2027-03-11'],
    )->create(['room_id' => $room->id]);
    $admin = ruangAdmin();
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->get('http://a.test/admin/tes/ruang')
        ->assertOk()
        ->assertInertia(static fn (Assert $page): Assert => $page
            ->component('Tes/Ruang')
            ->where('rooms.0.name', 'Lab Komputer')
            ->where('rooms.0.capacity', 24)
            ->where('rooms.0.location', 'Gedung A')
            ->where('rooms.0.sessionsCount', 2)
            ->where('rooms.0.isActive', true));
});

it('adds and changes a room', function (): void {
    $admin = ruangAdmin();
    School::forgetCurrent();

    $response = $this->actingAs($admin, 'web')->post('http://a.test/admin/tes/ruang', [
        'name' => '  Ruang   1 ',
        'capacity' => '30',
        'location' => ' Gedung B ',
    ])->assertRedirect('/admin/tes/ruang');
    expect(StaffAccounts::flash($response)['success'] ?? null)->toBeString();

    school('a');
    $room = TestRoom::query()->sole();
    expect($room->name)->toBe('Ruang 1')
        ->and($room->capacity)->toBe(30)
        ->and($room->location)->toBe('Gedung B')
        ->and($room->is_active)->toBeTrue();
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->put('http://a.test/admin/tes/ruang/'.$room->id, [
        'name' => 'Ruang Satu',
        'capacity' => 25,
        'location' => '',
    ])->assertRedirect('/admin/tes/ruang');

    school('a');
    $room->refresh();
    expect($room->name)->toBe('Ruang Satu')
        ->and($room->capacity)->toBe(25)
        ->and($room->location)->toBeNull();
});

it('refuses a wrong capacity and a name already taken', function (): void {
    TestRoom::factory()->create(['name' => 'Aula']);
    $admin = ruangAdmin();
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->postJson('http://a.test/admin/tes/ruang', ['name' => 'aula', 'capacity' => 1000])
        ->assertJsonValidationErrors(['capacity' => 'Kapasitas harus angka 1 sampai 999.'])
        ->assertJsonMissingValidationErrors(['name']);
    $this->actingAs($admin, 'web')->postJson('http://a.test/admin/tes/ruang', ['name' => 'aula', 'capacity' => 10])
        ->assertJsonValidationErrors(['name']);
    $this->actingAs($admin, 'web')->postJson('http://a.test/admin/tes/ruang', ['name' => '', 'capacity' => 0])
        ->assertJsonValidationErrors(['name', 'capacity']);

    expect(school('a')->execute(static fn (): int => TestRoom::query()->count()))->toBe(1);
});

it('switches a room off and on', function (): void {
    $room = TestRoom::factory()->create();
    $admin = ruangAdmin();
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->put('http://a.test/admin/tes/ruang/'.$room->id.'/status', ['active' => false])
        ->assertRedirect('/admin/tes/ruang');
    expect(school('a')->execute(static fn (): bool => $room->refresh()->is_active))->toBeFalse();
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->put('http://a.test/admin/tes/ruang/'.$room->id.'/status', ['active' => true]);
    expect(school('a')->execute(static fn (): bool => $room->refresh()->is_active))->toBeTrue();
});

it('deletes a room only while no session uses it', function (): void {
    $used = TestRoom::factory()->create();
    TestSession::factory()->inactive()->create(['room_id' => $used->id]);
    $free = TestRoom::factory()->create();
    $admin = ruangAdmin();
    School::forgetCurrent();

    $refused = $this->actingAs($admin, 'web')->delete('http://a.test/admin/tes/ruang/'.$used->id)
        ->assertRedirect('/admin/tes/ruang');
    expect(StaffAccounts::flash($refused)['error'] ?? null)->toBeString();
    $this->actingAs($admin, 'web')->delete('http://a.test/admin/tes/ruang/'.$free->id)
        ->assertRedirect('/admin/tes/ruang');

    school('a');
    expect(TestRoom::query()->whereKey($used->id)->exists())->toBeTrue()
        ->and(TestRoom::query()->whereKey($free->id)->exists())->toBeFalse()
        ->and(TestRoom::withTrashed()->whereKey($free->id)->exists())->toBeTrue();
});

it('is only for staff who manage tests', function (SchoolRole $role, int $status): void {
    $user = StaffAccounts::make($role);
    School::forgetCurrent();

    $this->actingAs($user, 'web')->get('http://a.test/admin/tes/ruang')->assertStatus($status);
})->with([
    'admin sekolah' => [SchoolRole::AdminSekolah, 200],
    'panitia' => [SchoolRole::Panitia, 403],
    'petugas tes' => [SchoolRole::PetugasTes, 403],
]);

it('sends guests to the sign-in page', function (): void {
    School::forgetCurrent();

    $this->get('http://a.test/admin/tes/ruang')->assertRedirect();
});

it('is not there while the module is off', function (): void {
    resolve(ModuleManager::class)->disable('tes');
    $admin = ruangAdmin();
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->get('http://a.test/admin/tes/ruang')->assertNotFound();
});
