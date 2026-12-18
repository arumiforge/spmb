<?php

declare(strict_types=1);

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Audit\Models\CentralAuditLog;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SignInSession as S;

/**
 * Sign-in with email or username on both hosts (D-206): school staff on a school host, Platform Admins on a
 * central host, through the same pages.
 */
beforeEach(function (): void {
    $this->withoutVite();
    S::boot($this);
});

/** Where a signed-in account of `$kind` lands. */
function signInHome(string $kind): string
{
    return $kind === 'platform' ? 'http://localhost' : 'http://a.test/dasbor';
}

/** Where a signed-in account of `$kind` is sent next: Platform Admins first set up two-step verification. */
function signInLanding(string $kind): string
{
    return $kind === 'platform' ? 'http://localhost/atur-verifikasi' : 'http://a.test/dasbor';
}

/** The sign-in audit rows of the account. */
function signInAuditRows(string $kind, AuditEvent $event): int
{
    if ($kind === 'platform') {
        return CentralAuditLog::query()->where('event', $event)->count();
    }

    return school('a')->execute(static fn (): int => AuditLog::query()->where('event', $event)->count());
}

it('shows the sign-in page on both hosts', function (string $kind): void {
    school('a', makeCurrent: false);

    S::get($this, S::HOSTS[$kind], '/masuk')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Auth/Masuk', shouldExist: false)
            ->where('isPlatform', $kind === 'platform')
            ->where('urls.submit', 'http://'.S::HOSTS[$kind].'/masuk')
            ->has('t.Akun')
            ->etc());
})->with(['school', 'platform']);

it('signs in with the email in any letter case and records it', function (string $kind): void {
    $user = S::account($kind, ['email' => 'petugas@contoh.test']);

    S::post($this, S::HOSTS[$kind], '/masuk', ['login' => ' Petugas@Contoh.TEST ', 'password' => 'password'])
        ->assertRedirect(signInHome($kind));

    S::get($this, S::HOSTS[$kind], $kind === 'platform' ? '/atur-verifikasi' : '/dasbor')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('auth.user.id', $user->id)
            ->where('auth.user.isPlatform', $kind === 'platform')
            ->where('auth.user.email', 'petugas@contoh.test')
            ->missing('auth.user.password')
            ->etc());

    if ($kind === 'school') {
        school('a');
    }

    expect($user->fresh()?->last_login_at)->not->toBeNull()
        ->and(signInAuditRows($kind, AuditEvent::SignedIn))->toBe(1);
})->with(['school', 'platform']);

it('signs in with the username', function (string $kind): void {
    S::account($kind, ['username' => 'budi.santoso']);

    S::post($this, S::HOSTS[$kind], '/masuk', ['login' => 'Budi.Santoso', 'password' => 'password'])
        ->assertRedirect(signInHome($kind));
})->with(['school', 'platform']);

it('refuses a wrong password and an unknown account with the same message', function (string $kind): void {
    S::account($kind, ['email' => 'petugas@contoh.test']);
    $failed = __('Akun.loginFailed');

    S::post($this, S::HOSTS[$kind], '/masuk', ['login' => 'petugas@contoh.test', 'password' => 'salah'])
        ->assertRedirect('http://'.S::HOSTS[$kind].'/masuk');
    expect(S::errors($this, S::HOSTS[$kind]))->toMatchArray(['login' => $failed]);

    S::post($this, S::HOSTS[$kind], '/masuk', ['login' => 'tidak.ada@contoh.test', 'password' => 'password']);
    expect(S::errors($this, S::HOSTS[$kind]))->toMatchArray(['login' => $failed]);

    S::get($this, S::HOSTS[$kind], $kind === 'platform' ? '/' : '/dasbor')
        ->assertRedirect('http://'.S::HOSTS[$kind].'/masuk');
})->with(['school', 'platform']);

it('asks for both fields in plain words', function (string $kind): void {
    school('a', makeCurrent: false);

    S::post($this, S::HOSTS[$kind], '/masuk', ['login' => '', 'password' => '']);
    expect(S::errors($this, S::HOSTS[$kind]))->toMatchArray(['login' => __('Akun.loginFieldRequired'), 'password' => __('Akun.passwordRequired')]);
})->with(['school', 'platform']);

it('tells a deactivated account only after the right password', function (string $kind): void {
    S::account($kind, ['email' => 'lama@contoh.test'], static fn ($factory) => $factory->deactivated());

    S::post($this, S::HOSTS[$kind], '/masuk', ['login' => 'lama@contoh.test', 'password' => 'salah']);
    expect(S::errors($this, S::HOSTS[$kind]))->toMatchArray(['login' => __('Akun.loginFailed')]);

    S::post($this, S::HOSTS[$kind], '/masuk', ['login' => 'lama@contoh.test', 'password' => 'password']);
    expect(S::errors($this, S::HOSTS[$kind]))->toMatchArray(['login' => __('Akun.loginDeactivated')]);

    expect(signInAuditRows($kind, AuditEvent::SignedIn))->toBe(0);
})->with(['school', 'platform']);

it('pauses sign-in for the field and address after five wrong tries', function (string $kind): void {
    S::account($kind, ['email' => 'coba-'.$kind.'-'.uniqid().'@contoh.test']);
    $login = $kind === 'platform' ? PlatformUser::query()->latest('id')->value('email') : school('a')->execute(
        static fn (): mixed => User::query()->latest('id')->value('email'),
    );
    School::forgetCurrent();

    foreach (range(1, 5) as $try) {
        S::post($this, S::HOSTS[$kind], '/masuk', ['login' => $login, 'password' => 'salah']);
        expect(S::errors($this, S::HOSTS[$kind]))->toMatchArray(['login' => __('Akun.loginFailed')]);
    }

    S::post($this, S::HOSTS[$kind], '/masuk', ['login' => $login, 'password' => 'password']);

    expect(S::errors($this, S::HOSTS[$kind])['login'] ?? '')->toStartWith('Terlalu sering mencoba.');
})->with(['school', 'platform']);

it('signs out, ends the session and records it', function (string $kind): void {
    S::account($kind, ['email' => 'keluar@contoh.test']);

    S::post($this, S::HOSTS[$kind], '/masuk', ['login' => 'keluar@contoh.test', 'password' => 'password'])
        ->assertRedirect(signInHome($kind));

    S::post($this, S::HOSTS[$kind], '/keluar')->assertRedirect('http://'.S::HOSTS[$kind].'/masuk');

    S::get($this, S::HOSTS[$kind], $kind === 'platform' ? '/' : '/dasbor')
        ->assertRedirect('http://'.S::HOSTS[$kind].'/masuk');

    expect(signInAuditRows($kind, AuditEvent::SignedOut))->toBe(1);
})->with(['school', 'platform']);

it('sends a signed-in account from the sign-in page to its home', function (string $kind): void {
    S::account($kind, ['email' => 'sudah@contoh.test']);

    S::post($this, S::HOSTS[$kind], '/masuk', ['login' => 'sudah@contoh.test', 'password' => 'password']);

    S::get($this, S::HOSTS[$kind], '/masuk')->assertRedirect(signInLanding($kind));
})->with(['school', 'platform']);

it('does not find school staff on the central host or Platform Admins on a school host', function (): void {
    S::account('school', ['email' => 'staf@contoh.test']);
    S::account('platform', ['email' => 'admin@contoh.test']);

    S::post($this, 'localhost', '/masuk', ['login' => 'staf@contoh.test', 'password' => 'password']);
    expect(S::errors($this, 'localhost'))->toMatchArray(['login' => __('Akun.loginFailed')]);

    S::post($this, 'a.test', '/masuk', ['login' => 'admin@contoh.test', 'password' => 'password']);
    expect(S::errors($this, 'a.test'))->toMatchArray(['login' => __('Akun.loginFailed')]);
});

it('never signs in a hidden support user with a password', function (): void {
    S::account('school', ['email' => 'bantuan@contoh.test', 'password' => 'password'], static fn ($factory) => $factory->support());

    S::post($this, 'a.test', '/masuk', ['login' => 'support-1@support.invalid', 'password' => 'password']);
    expect(S::errors($this, 'a.test'))->toMatchArray(['login' => __('Akun.loginFailed')]);
});

it('shows the staff welcome page in the admin shell with the menu', function (): void {
    S::account('school', ['email' => 'dasbor@contoh.test', 'name' => 'Budi Santoso']);

    S::post($this, 'a.test', '/masuk', ['login' => 'dasbor@contoh.test', 'password' => 'password']);

    S::get($this, 'a.test', '/dasbor')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Dasbor', shouldExist: false)
            ->where('name', 'Budi Santoso')
            ->where('menu.0.items.0.url', 'http://a.test/dasbor')
            ->where('menu.0.items.0.active', true)
            ->where('urls.logout', '/keluar')
            ->etc());
});
