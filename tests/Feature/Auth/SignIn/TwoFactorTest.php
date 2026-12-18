<?php

declare(strict_types=1);

use App\Auth\PendingSignIn;
use App\Models\User;
use Database\Factories\UserFactory;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SignInSession as S;
use Tests\TestCase;

/**
 * The second step of a sign-in (D-207) on both hosts: a code from the authenticator app or a recovery code, five
 * wrong codes cancel the sign-in, and a pending sign-in expires.
 */
beforeEach(function (): void {
    $this->withoutVite();
    S::boot($this);
});

/** The page a fully signed-in account of `$kind` can open. */
function twoFactorHome(string $kind): string
{
    return $kind === 'platform' ? '/profil' : '/dasbor';
}

/** Starts a sign-in for an account with two-step verification and returns its authenticator secret. */
function startTwoFactorSignIn(TestCase $test, string $kind, string $email): string
{
    $secret = S::secret();
    S::account($kind, ['email' => $email], static fn ($factory) => $factory->twoFactor($secret));

    S::post($test, S::HOSTS[$kind], '/masuk', ['login' => $email, 'password' => 'password'])
        ->assertRedirect('http://'.S::HOSTS[$kind].'/masuk/verifikasi');

    return $secret;
}

it('asks for the code after the password and signs in with the authenticator code', function (string $kind): void {
    $secret = startTwoFactorSignIn($this, $kind, 'dua@contoh.test');
    $host = S::HOSTS[$kind];

    S::get($this, $host, '/masuk/verifikasi')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Auth/Verifikasi')
            ->where('urls.submit', 'http://'.$host.'/masuk/verifikasi')
            ->where('auth.user', null)
            ->etc());

    // Not signed in before the second step.
    S::get($this, $host, twoFactorHome($kind))->assertRedirect('http://'.$host.'/masuk');

    // Back to the page asked for before signing in.
    S::post($this, $host, '/masuk/verifikasi', ['code' => S::code($secret)])
        ->assertRedirect('http://'.$host.twoFactorHome($kind));

    S::get($this, $host, twoFactorHome($kind))->assertOk();
})->with(['school', 'platform']);

it('signs in with a recovery code in any letter case, once', function (string $kind): void {
    startTwoFactorSignIn($this, $kind, 'cadangan@contoh.test');
    $host = S::HOSTS[$kind];
    $code = UserFactory::recoveryCodes()[0];

    S::post($this, $host, '/masuk/verifikasi', ['code' => ' '.strtolower($code).' '])->assertRedirect();
    S::get($this, $host, twoFactorHome($kind))->assertOk();

    S::post($this, $host, '/keluar');
    S::post($this, $host, '/masuk', ['login' => 'cadangan@contoh.test', 'password' => 'password']);
    S::post($this, $host, '/masuk/verifikasi', ['code' => $code])->assertRedirect('http://'.$host.'/masuk/verifikasi');

    expect(S::errors($this, $host, '/masuk/verifikasi'))->toMatchArray(['code' => __('Akun.verifyWrongCode')]);
})->with(['school', 'platform']);

it('cancels the sign-in after five wrong codes', function (string $kind): void {
    startTwoFactorSignIn($this, $kind, 'salah@contoh.test');
    $host = S::HOSTS[$kind];

    foreach (range(1, PendingSignIn::MAX_WRONG - 1) as $try) {
        S::post($this, $host, '/masuk/verifikasi', ['code' => '000000'])
            ->assertRedirect('http://'.$host.'/masuk/verifikasi');
    }

    S::post($this, $host, '/masuk/verifikasi', ['code' => '000000'])->assertRedirect('http://'.$host.'/masuk');

    expect(S::flash($this, $host))->toMatchArray(['error' => __('Akun.verifyTooManyAttempts')]);

    S::get($this, $host, '/masuk/verifikasi')->assertRedirect('http://'.$host.'/masuk');
    S::get($this, $host, twoFactorHome($kind))->assertRedirect('http://'.$host.'/masuk');
})->with(['school', 'platform']);

it('lets a pending sign-in expire after ten minutes', function (string $kind): void {
    $secret = startTwoFactorSignIn($this, $kind, 'lama@contoh.test');
    $host = S::HOSTS[$kind];

    $this->travel(PendingSignIn::TTL + 60)->seconds();

    S::post($this, $host, '/masuk/verifikasi', ['code' => S::code($secret)])->assertRedirect('http://'.$host.'/masuk');

    expect(S::flash($this, $host))->toMatchArray(['error' => __('Akun.verifyExpired')]);
})->with(['school', 'platform']);

it('drops the pending sign-in when the sign-in page is opened again (cancel)', function (string $kind): void {
    startTwoFactorSignIn($this, $kind, 'batal@contoh.test');
    $host = S::HOSTS[$kind];

    S::get($this, $host, '/masuk')->assertOk();
    S::get($this, $host, '/masuk/verifikasi')->assertRedirect('http://'.$host.'/masuk');
})->with(['school', 'platform']);

it('sends a visitor without a pending sign-in back to the sign-in page', function (string $kind): void {
    school('a', makeCurrent: false);

    S::get($this, S::HOSTS[$kind], '/masuk/verifikasi')->assertRedirect('http://'.S::HOSTS[$kind].'/masuk');
})->with(['school', 'platform']);

it('refuses the code of an account deactivated during the sign-in', function (): void {
    startTwoFactorSignIn($this, 'school', 'berhenti@contoh.test');
    school('a')->execute(static fn (): int => User::query()->where('email', 'berhenti@contoh.test')->update(['deactivated_at' => now()]));

    S::post($this, 'a.test', '/masuk/verifikasi', ['code' => '123456'])->assertRedirect('http://a.test/masuk');
    S::get($this, 'a.test', '/dasbor')->assertRedirect('http://a.test/masuk');
});
