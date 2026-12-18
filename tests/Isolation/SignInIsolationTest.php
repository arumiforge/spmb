<?php

declare(strict_types=1);

use App\Auth\Passkeys\SchoolPasskey;
use App\Central\Models\School;
use App\Models\User;
use Tests\Support\SignInSession as S;

/**
 * The sign-in routes keep every host apart (D-206, D-207): a session, a pending two-step sign-in or a passkey
 * challenge from school A is worthless on school B and on the central host, a Platform Admin session is worthless
 * on a school host, and an account is only found on its own host. The session cookie is replayed on purpose.
 */
beforeEach(function (): void {
    $this->withoutVite();
    S::boot($this);
});

it('does not carry a school sign-in to another school', function (): void {
    S::account('school', ['email' => 'staf-a@contoh.test']);
    school('b')->execute(static fn (): User => User::factory()->create(['email' => 'staf-b@contoh.test']));
    School::forgetCurrent();

    S::post($this, 'a.test', '/masuk', ['login' => 'staf-a@contoh.test', 'password' => 'password'])
        ->assertRedirect('http://a.test/dasbor');
    S::get($this, 'a.test', '/dasbor')->assertOk();

    S::get($this, 'b.test', '/dasbor')->assertRedirect('http://b.test/masuk');
    S::get($this, 'b.test', '/masuk')->assertOk();
    S::get($this, 'b.test', '/ganti-kata-sandi')->assertRedirect('http://b.test/masuk');
    S::get($this, 'b.test', '/atur-verifikasi')->assertRedirect('http://b.test/masuk');
    S::get($this, 'b.test', '/atur-verifikasi/kode-cadangan')->assertRedirect('http://b.test/masuk');
    S::post($this, 'b.test', '/ganti-kata-sandi', ['password' => 'rahasia-baru-1', 'password_confirmation' => 'rahasia-baru-1'])
        ->assertRedirect('http://b.test/masuk');
    S::post($this, 'b.test', '/atur-verifikasi', ['code' => '123456'])->assertRedirect('http://b.test/masuk');
    S::json($this, 'b.test', '/profil/passkey/opsi')->assertUnauthorized();
    S::json($this, 'b.test', '/profil/passkey', ['name' => 'Ponsel'])->assertUnauthorized();
    S::send($this, 'DELETE', 'b.test', '/profil/passkey/1')->assertRedirect('http://b.test/masuk');
    S::post($this, 'b.test', '/keluar')->assertRedirect('http://b.test/masuk');

    // Signing out on school B did not end the session on school A.
    S::get($this, 'a.test', '/dasbor')->assertOk();
});

it('does not finish a pending two-step sign-in of school A on school B', function (): void {
    $secret = S::secret();
    S::account('school', ['email' => 'dua-a@contoh.test'], static fn ($factory) => $factory->twoFactor($secret));
    school('b')->execute(static fn (): User => User::factory()->twoFactor($secret)->create(['email' => 'dua-a@contoh.test']));
    School::forgetCurrent();

    S::post($this, 'a.test', '/masuk', ['login' => 'dua-a@contoh.test', 'password' => 'password'])
        ->assertRedirect('http://a.test/masuk/verifikasi');

    S::get($this, 'b.test', '/masuk/verifikasi')->assertRedirect('http://b.test/masuk');
    S::post($this, 'b.test', '/masuk/verifikasi', ['code' => S::code($secret)])->assertRedirect('http://b.test/masuk');
    S::get($this, 'b.test', '/dasbor')->assertRedirect('http://b.test/masuk');

    // Still pending on school A, and finished there.
    S::post($this, 'a.test', '/masuk/verifikasi', ['code' => S::code($secret)])->assertRedirect('http://a.test/dasbor');
});

it('does not accept a passkey challenge of school A on school B', function (): void {
    school('a', makeCurrent: false);
    school('b', makeCurrent: false);

    S::json($this, 'a.test', '/masuk/passkey/opsi')->assertOk()->assertJsonPath('options.rpId', 'a.test');

    S::json($this, 'b.test', '/masuk/passkey', ['credential' => [
        'id' => 'AAAA', 'rawId' => 'AAAA', 'type' => 'public-key', 'response' => ['clientDataJSON' => 'e30'],
    ]])->assertUnprocessable();

    S::json($this, 'b.test', '/masuk/passkey/opsi')->assertOk()->assertJsonPath('options.rpId', 'b.test');
});

it('does not delete a passkey of the same id in another school', function (): void {
    S::account('school', ['email' => 'kunci-a@contoh.test']);
    $passkey = school('b')->execute(static function (): int {
        $owner = User::factory()->create();

        return (int) SchoolPasskey::query()->forceCreate([
            'user_id' => $owner->id, 'name' => 'Milik sekolah B', 'credential_id' => 'b-'.uniqid(), 'credential' => ['test' => true],
        ])->getKey();
    });
    School::forgetCurrent();

    S::post($this, 'a.test', '/masuk', ['login' => 'kunci-a@contoh.test', 'password' => 'password']);
    S::send($this, 'DELETE', 'a.test', '/profil/passkey/'.$passkey)->assertNotFound();

    expect(school('b')->execute(static fn (): int => SchoolPasskey::query()->count()))->toBe(1);
});

it('does not accept a Platform Admin session on a school host, nor a school session on the central host', function (): void {
    $secret = S::secret();
    S::account('platform', ['email' => 'admin@contoh.test'], static fn ($factory) => $factory->twoFactor($secret));
    S::account('school', ['email' => 'staf@contoh.test']);

    S::post($this, 'localhost', '/masuk', ['login' => 'admin@contoh.test', 'password' => 'password']);
    S::post($this, 'localhost', '/masuk/verifikasi', ['code' => S::code($secret)])->assertRedirect('http://localhost');
    S::get($this, 'localhost', '/')->assertOk();

    S::get($this, 'a.test', '/dasbor')->assertRedirect('http://a.test/masuk');
    S::json($this, 'a.test', '/profil/passkey/opsi')->assertUnauthorized();

    S::post($this, 'a.test', '/masuk', ['login' => 'admin@contoh.test', 'password' => 'password']);
    expect(S::errors($this, 'a.test'))->toMatchArray(['login' => __('Akun.loginFailed')]);
});

it('keeps school staff away from the central pages', function (): void {
    S::account('school', ['email' => 'staf@contoh.test']);

    S::post($this, 'a.test', '/masuk', ['login' => 'staf@contoh.test', 'password' => 'password']);

    // The central front page is public; school staff get the portal landing, never the Platform Admin home.
    S::get($this, 'localhost', '/')->assertOk()->assertSeeHtml('Platform\\/Landing');
    S::get($this, 'localhost', '/profil')->assertRedirect('http://localhost/masuk');
    S::get($this, 'localhost', '/ganti-kata-sandi')->assertRedirect('http://localhost/masuk');
    S::get($this, 'localhost', '/atur-verifikasi')->assertRedirect('http://localhost/masuk');
    S::get($this, 'localhost', '/atur-verifikasi/kode-cadangan')->assertRedirect('http://localhost/masuk');
    S::get($this, 'localhost', '/masuk/verifikasi')->assertRedirect('http://localhost/masuk');
    S::json($this, 'localhost', '/profil/passkey/opsi')->assertUnauthorized();

    S::post($this, 'localhost', '/masuk', ['login' => 'staf@contoh.test', 'password' => 'password']);
    expect(S::errors($this, 'localhost'))->toMatchArray(['login' => __('Akun.loginFailed')]);
});

it('offers no sign-in pages on an unknown host', function (): void {
    $this->get('http://tidak-dikenal.test/masuk')->assertNotFound();
    $this->get('http://tidak-dikenal.test/dasbor')->assertNotFound();
});
