<?php

declare(strict_types=1);

use App\Auth\Roles\RoleSynchronizer;
use App\Auth\Roles\SchoolRole;
use App\Auth\Roles\TwoFactorRoles;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SignInSession as S;
use Tests\Support\SupportFixtures;

/**
 * What happens right after the password (D-207): a temporary password must be changed, required two-step
 * verification must be set up (recovery codes shown once), and a deactivated account is signed out.
 */
beforeEach(function (): void {
    $this->withoutVite();
    S::boot($this);
});

/** A school account with role `$role` (roles synchronised first). */
function guardedStaff(array $attributes, SchoolRole $role, ?callable $state = null): User
{
    school('a');
    resolve(RoleSynchronizer::class)->sync();
    $factory = User::factory();
    $user = ($state === null ? $factory : $state($factory))->create($attributes);
    $user->assignRole($role->value);
    School::forgetCurrent();

    return $user;
}

it('makes a temporary password be changed before anything else', function (string $kind): void {
    $host = S::HOSTS[$kind];
    $user = S::account($kind, ['email' => 'baru@contoh.test'], static fn ($factory) => $kind === 'platform'
        ? $factory->mustChangePassword()->twoFactor(S::secret())
        : $factory->mustChangePassword());

    if ($kind === 'platform') {
        S::post($this, $host, '/masuk', ['login' => 'baru@contoh.test', 'password' => 'password']);
        S::post($this, $host, '/masuk/verifikasi', ['code' => 'kode000001-test000001']);
    } else {
        S::post($this, $host, '/masuk', ['login' => 'baru@contoh.test', 'password' => 'password']);
    }

    S::get($this, $host, $kind === 'platform' ? '/profil' : '/dasbor')->assertRedirect('http://'.$host.'/ganti-kata-sandi');

    S::get($this, $host, '/ganti-kata-sandi')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Auth/GantiKataSandi')
            ->where('urls.submit', 'http://'.$host.'/ganti-kata-sandi')
            ->etc());

    S::post($this, $host, '/ganti-kata-sandi', ['password' => 'password', 'password_confirmation' => 'password']);
    expect(S::errors($this, $host, '/ganti-kata-sandi'))->toMatchArray(['password' => __('Akun.newSameAsTemporary')]);

    S::post($this, $host, '/ganti-kata-sandi', ['password' => 'rahasia-baru-1', 'password_confirmation' => 'lain']);
    expect(S::errors($this, $host, '/ganti-kata-sandi'))->toHaveKey('password');

    S::post($this, $host, '/ganti-kata-sandi', ['password' => 'rahasia-baru-1', 'password_confirmation' => 'rahasia-baru-1'])
        ->assertRedirect($kind === 'platform' ? 'http://localhost' : 'http://a.test/dasbor');

    S::get($this, $host, $kind === 'platform' ? '/' : '/dasbor')->assertOk();

    if ($kind === 'school') {
        school('a');
    }

    $fresh = $user->fresh();
    expect($fresh?->password_change_required)->toBeFalse()
        ->and(Hash::check('rahasia-baru-1', (string) $fresh?->password))->toBeTrue();
})->with(['school', 'platform']);

it('lets signing out through while the password still has to change', function (): void {
    S::account('school', ['email' => 'keluar-dulu@contoh.test'], static fn ($factory) => $factory->mustChangePassword());

    S::post($this, 'a.test', '/masuk', ['login' => 'keluar-dulu@contoh.test', 'password' => 'password']);
    S::post($this, 'a.test', '/keluar')->assertRedirect('http://a.test/masuk');
});

it('makes required two-step verification be set up and shows the recovery codes once', function (string $kind): void {
    $host = S::HOSTS[$kind];
    $kind === 'platform'
        ? S::account('platform', ['email' => 'wajib@contoh.test'])
        : guardedStaff(['email' => 'wajib@contoh.test'], SchoolRole::SuperAdmin);
    $home = $kind === 'platform' ? '/' : '/dasbor';

    S::post($this, $host, '/masuk', ['login' => 'wajib@contoh.test', 'password' => 'password']);
    S::get($this, $host, $home)->assertRedirect('http://'.$host.'/atur-verifikasi');

    $page = S::page($this, $host, '/atur-verifikasi');
    $props = is_array($page['props'] ?? null) ? $page['props'] : [];

    expect($page['component'] ?? null)->toBe('Auth/AturVerifikasi')
        ->and($props['required'] ?? null)->toBeTrue()
        ->and((string) ($props['qrSvg'] ?? ''))->toContain('<svg');

    $secret = str_replace(' ', '', (string) ($props['secret'] ?? ''));

    S::post($this, $host, '/atur-verifikasi', ['code' => '000000']);
    expect(S::errors($this, $host, '/atur-verifikasi'))->toMatchArray(['code' => __('Akun.tfWrongCode')]);

    S::post($this, $host, '/atur-verifikasi', ['code' => S::code($secret)])
        ->assertRedirect('http://'.$host.'/atur-verifikasi/kode-cadangan');

    S::get($this, $host, '/atur-verifikasi/kode-cadangan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Auth/KodeCadangan')
            ->has('codes', 8)
            ->etc());

    S::get($this, $host, '/atur-verifikasi/kode-cadangan')->assertRedirect();
    S::get($this, $host, $home)->assertOk();
})->with(['school', 'platform']);

it('does not require two-step verification for a role the school did not list', function (): void {
    guardedStaff(['email' => 'panitia@contoh.test'], SchoolRole::Panitia);

    S::post($this, 'a.test', '/masuk', ['login' => 'panitia@contoh.test', 'password' => 'password']);
    S::get($this, 'a.test', '/dasbor')->assertOk();
});

it('follows the school setting for the roles that need two-step verification', function (): void {
    schoolSetting('a', 'security.two_factor_required_roles', ['Panitia']);
    guardedStaff(['email' => 'panitia-wajib@contoh.test'], SchoolRole::Panitia);

    S::post($this, 'a.test', '/masuk', ['login' => 'panitia-wajib@contoh.test', 'password' => 'password']);
    S::get($this, 'a.test', '/dasbor')->assertRedirect('http://a.test/atur-verifikasi');
});

it('signs out an account deactivated while signed in', function (string $kind): void {
    $host = S::HOSTS[$kind];
    $secret = S::secret();
    $user = S::account($kind, ['email' => 'aktif@contoh.test'], static fn ($factory) => $factory->twoFactor($secret));

    S::post($this, $host, '/masuk', ['login' => 'aktif@contoh.test', 'password' => 'password']);
    S::post($this, $host, '/masuk/verifikasi', ['code' => S::code($secret)]);
    S::get($this, $host, $kind === 'platform' ? '/' : '/dasbor')->assertOk();

    $kind === 'platform'
        ? PlatformUser::query()->whereKey($user->id)->update(['deactivated_at' => now()])
        : school('a')->execute(static fn (): int => User::query()->whereKey($user->id)->update(['deactivated_at' => now()]));

    S::get($this, $host, $kind === 'platform' ? '/profil' : '/dasbor')->assertRedirect('http://'.$host.'/masuk');

    expect(S::flash($this, $host))->toMatchArray(['error' => __('Akun.loginDeactivated')]);

    S::get($this, $host, $kind === 'platform' ? '/profil' : '/dasbor')->assertRedirect('http://'.$host.'/masuk');
})->with(['school', 'platform']);

it('lets a hidden support user past the password and two-step checks', function (): void {
    $grant = SupportFixtures::grant('a', SchoolRole::AdminSekolah);
    SupportFixtures::enter(SupportFixtures::handoverUrl($grant, SupportFixtures::platformAdmin()))->assertRedirect();

    // A support session (D-209) of a role that must use two-step verification, flagged for a password change.
    school('a');
    resolve(TwoFactorRoles::class)->save([SchoolRole::AdminSekolah]);
    User::query()->whereNotNull('support_platform_user_id')->sole()->forceFill(['password_change_required' => true])->saveQuietly();
    School::forgetCurrent();

    $this->get('http://a.test/dasbor')->assertOk();
});
