<?php

declare(strict_types=1);

use App\Auth\Http\Controllers\TwoFactorSetupController;
use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use Database\Factories\UserFactory;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SignInSession as S;
use Tests\Support\StaffAccounts;

/*
 * Two-step verification on the Profil page: new recovery codes (shown once on the existing "kode cadangan" page,
 * which then returns to /profil) and turning it off, refused when it is required for the account.
 */

beforeEach(function (): void {
    $this->withoutVite();
});

/** A Panitia account with two-step verification on (not required for that role). */
function profilTwoFactorStaff(): User
{
    school('a');
    $user = StaffAccounts::make(SchoolRole::Panitia);
    $user->forceFill(UserFactory::twoFactorColumns('JBSWY3DPEHPK3PXP'))->saveQuietly();

    return $user;
}

function profilTwoFactorAdmin(): PlatformUser
{
    School::forgetCurrent();

    return PlatformUser::factory()->twoFactor()->create();
}

it('makes new recovery codes after the password and shows them once on both hosts', function (string $kind): void {
    // A real browser session (Valkey sessions and the cookie), signed in with password and code.
    S::boot($this);
    $secret = S::secret();
    $host = S::HOSTS[$kind];
    $user = S::account($kind, ['email' => 'kode@contoh.test'], static fn ($factory) => $factory->twoFactor($secret));
    S::post($this, $host, '/masuk', ['login' => 'kode@contoh.test', 'password' => 'password'])->assertRedirect();
    S::post($this, $host, '/masuk/verifikasi', ['code' => S::code($secret)])->assertRedirect();

    S::post($this, $host, '/profil/verifikasi/kode-cadangan', ['password' => 'password'])
        ->assertRedirect('/atur-verifikasi/kode-cadangan');

    if ($kind === 'school') {
        school('a');
    }

    $codes = $user->fresh()?->recoveryCodes() ?? [];
    expect($codes)->toHaveCount(8)
        ->and(array_intersect($codes, UserFactory::recoveryCodes()))->toBe([]);

    S::get($this, $host, '/atur-verifikasi/kode-cadangan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Auth/KodeCadangan')
            ->where('codes', $codes)
            ->where('urls.done', 'http://'.$host.'/profil')
            ->etc());

    // Shown once: the next visit goes home.
    S::get($this, $host, '/atur-verifikasi/kode-cadangan')->assertRedirect();
})->with(['school', 'platform']);

it('never sends the codes page to another site', function (): void {
    $this->actingAs(profilTwoFactorAdmin(), 'platform')
        ->withSession([TwoFactorSetupController::CODES_KEY => '//contoh.test/profil'])
        ->get('http://localhost/atur-verifikasi/kode-cadangan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('urls.done', 'http://localhost')->etc());
});

it('keeps the old recovery codes when the password is wrong', function (): void {
    $user = profilTwoFactorStaff();

    $this->actingAs($user, 'web')
        ->postJson('http://a.test/profil/verifikasi/kode-cadangan', ['password' => 'salah-sekali'])
        ->assertJsonValidationErrors(['password' => __('Profil.passwordWrong')]);
    $this->actingAs($user, 'web')
        ->postJson('http://a.test/profil/verifikasi/kode-cadangan', [])
        ->assertJsonValidationErrors(['password' => __('Profil.confirmRequired')]);

    school('a');
    expect($user->fresh()?->recoveryCodes())->toBe(UserFactory::recoveryCodes());
});

it('turns off optional two-step verification after the password', function (): void {
    $user = profilTwoFactorStaff();

    $response = $this->actingAs($user, 'web')
        ->delete('http://a.test/profil/verifikasi', ['password' => 'password'])
        ->assertRedirect('/profil');

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe(__('Profil.disabled'));

    school('a');
    $fresh = $user->fresh();
    expect($fresh?->two_factor_secret)->toBeNull()
        ->and($fresh?->two_factor_confirmed_at)->toBeNull();
});

it('keeps two-step verification on when the password is wrong', function (): void {
    $user = profilTwoFactorStaff();

    $this->actingAs($user, 'web')
        ->deleteJson('http://a.test/profil/verifikasi', ['password' => 'salah-sekali'])
        ->assertJsonValidationErrors(['password' => __('Profil.passwordWrong')]);

    school('a');
    expect($user->fresh()?->two_factor_secret)->not->toBeNull();
});

it('refuses to turn off a required two-step verification', function (string $kind): void {
    if ($kind === 'school') {
        school('a');
        $user = StaffAccounts::make(SchoolRole::SuperAdmin);
        [$guard, $host] = ['web', 'http://a.test'];
    } else {
        $user = profilTwoFactorAdmin();
        [$guard, $host] = ['platform', 'http://localhost'];
    }

    $this->actingAs($user, $guard)
        ->delete($host.'/profil/verifikasi', ['password' => 'password'])
        ->assertForbidden();

    if ($kind === 'school') {
        school('a');
    }

    expect($user->fresh()?->two_factor_secret)->not->toBeNull();
})->with(['school', 'platform']);

it('refuses recovery codes and turning off when two-step verification is off', function (): void {
    school('a');
    $user = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($user, 'web')
        ->post('http://a.test/profil/verifikasi/kode-cadangan', ['password' => 'password'])
        ->assertForbidden();
    $this->actingAs($user, 'web')
        ->delete('http://a.test/profil/verifikasi', ['password' => 'password'])
        ->assertForbidden();
});

it('lets a staff member with optional two-step verification open the set-up page', function (): void {
    school('a');

    $this->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')
        ->get('http://a.test/atur-verifikasi')
        ->assertOk();
});
