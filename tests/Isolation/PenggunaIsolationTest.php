<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pengguna\Support\TwoFactorRoles;
use Inertia\Testing\AssertableInertia;
use Tests\Support\StaffAccounts;

/**
 * Staff accounts (`/pengguna`) never cross schools: a school sees and changes only its own staff, by list or by id,
 * and a Platform Admin session gets nothing on a school host (D-165, D-206, D-208).
 */
dataset('pengguna account routes', [
    'edit page' => ['GET', '/ubah'],
    'update' => ['PUT', ''],
    'deactivate' => ['POST', '/nonaktifkan'],
    'activate' => ['POST', '/aktifkan'],
    'reset password' => ['POST', '/kata-sandi'],
    'two-step verification' => ['DELETE', '/verifikasi-dua-langkah'],
]);

dataset('pengguna routes', [
    'list' => ['GET', '/pengguna'],
    'create page' => ['GET', '/pengguna/tambah'],
    'store' => ['POST', '/pengguna'],
    'security page' => ['GET', '/pengguna/keamanan'],
    'security update' => ['PUT', '/pengguna/keamanan'],
    'edit page' => ['GET', '/pengguna/1/ubah'],
    'update' => ['PUT', '/pengguna/1'],
    'deactivate' => ['POST', '/pengguna/1/nonaktifkan'],
    'activate' => ['POST', '/pengguna/1/aktifkan'],
    'reset password' => ['POST', '/pengguna/1/kata-sandi'],
    'two-step verification' => ['DELETE', '/pengguna/1/verifikasi-dua-langkah'],
]);

/**
 * School A with an owner and two more staff (ids 1–3); school B with one owner (id 1).
 *
 * @return array{0: User, 1: User}
 */
function twoSchoolsWithStaff(): array
{
    school('a');
    StaffAccounts::make(SchoolRole::SuperAdmin, attributes: ['name' => 'Pemilik A']);
    StaffAccounts::make(SchoolRole::Panitia, attributes: ['name' => 'Panitia A']);
    $onlyInA = StaffAccounts::make(SchoolRole::Bendahara, attributes: ['name' => 'Bendahara A', 'two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'deactivated_at' => now()]);

    school('b');
    $ownerB = StaffAccounts::make(SchoolRole::SuperAdmin, attributes: ['name' => 'Pemilik B']);
    School::forgetCurrent();

    return [$ownerB, $onlyInA];
}

it('lists only the school\'s own staff', function (): void {
    [$ownerB] = twoSchoolsWithStaff();

    $this->actingAs($ownerB, 'web')->get('http://b.test/pengguna')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('users.meta.total', 1)
            ->where('users.data.0.name', 'Pemilik B'));
});

it('does not reach another school\'s account by id', function (string $method, string $path): void {
    [$ownerB, $onlyInA] = twoSchoolsWithStaff();

    $this->actingAs($ownerB, 'web')
        ->call($method, 'http://b.test/pengguna/'.$onlyInA->id.$path, ['name' => 'Diubah B', 'username' => 'diubah'])
        ->assertNotFound();

    school('a');
    $fresh = User::query()->findOrFail($onlyInA->id);

    expect($fresh->name)->toBe('Bendahara A')
        ->and($fresh->isActive())->toBeFalse()
        ->and($fresh->two_factor_secret)->not->toBeNull();
})->with('pengguna account routes');

it('shows the school\'s own account for an id that also exists in another school', function (): void {
    [$ownerB] = twoSchoolsWithStaff();

    $this->actingAs($ownerB, 'web')->get('http://b.test/pengguna/1/ubah')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('account.name', 'Pemilik B'));
});

it('keeps the two-step verification roles of each school apart', function (): void {
    [$ownerB] = twoSchoolsWithStaff();

    $this->actingAs($ownerB, 'web')
        ->put('http://b.test/pengguna/keamanan', ['required' => [SchoolRole::Bendahara->value]])
        ->assertRedirect();

    school('b');
    expect(resolve(TwoFactorRoles::class)->required())->toBe([SchoolRole::SuperAdmin, SchoolRole::Bendahara]);

    school('a');
    expect(resolve(TwoFactorRoles::class)->required())->toBe([SchoolRole::SuperAdmin]);
});

it('gives a Platform Admin session nothing on a school host', function (string $method, string $path): void {
    twoSchoolsWithStaff();
    $admin = PlatformUser::factory()->create();

    $this->actingAs($admin, 'platform')->json($method, 'http://a.test'.$path)->assertUnauthorized();
})->with('pengguna routes');

it('serves no staff pages on the central host', function (string $method, string $path): void {
    $admin = PlatformUser::factory()->create();

    $response = $this->actingAs($admin, 'platform')->json($method, 'http://localhost'.$path);

    expect($response->status())->toBeIn([401, 403, 404]);
})->with('pengguna routes');
