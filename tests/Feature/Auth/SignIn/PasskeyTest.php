<?php

declare(strict_types=1);

use App\Auth\Passkeys\SchoolPasskey;
use App\Central\Models\PlatformPasskey;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use Tests\Support\SignInSession as S;
use Tests\TestCase;

/**
 * Passkey endpoints on both hosts (D-207): sign-in options for a discoverable passkey with user verification,
 * refusal of a broken answer, and adding or removing the signed-in account's own passkeys. The full ceremony with
 * a virtual authenticator is in tests/Browser/specs/auth-passkey.spec.ts.
 */
beforeEach(function (): void {
    $this->withoutVite();
    S::boot($this);
});

/** Signs in an account of `$kind` all the way (two-step code for Platform Admins). */
function passkeyOwner(TestCase $test, string $kind, string $email): User|PlatformUser
{
    $secret = S::secret();
    $user = S::account($kind, ['email' => $email], static fn ($factory) => $factory->twoFactor($secret));

    S::post($test, S::HOSTS[$kind], '/masuk', ['login' => $email, 'password' => 'password']);
    S::post($test, S::HOSTS[$kind], '/masuk/verifikasi', ['code' => S::code($secret)]);

    return $user;
}

/** A stored passkey row of `$user` (the credential itself is not used by these tests). */
function storedPasskey(string $kind, User|PlatformUser $user, string $name): int
{
    $attributes = ['user_id' => $user->id, 'name' => $name, 'credential_id' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='), 'credential' => ['test' => true]];

    if ($kind === 'platform') {
        return (int) PlatformPasskey::query()->forceCreate($attributes)->getKey();
    }

    $id = school('a')->execute(static fn (): int => (int) SchoolPasskey::query()->forceCreate($attributes)->getKey());
    School::forgetCurrent();

    return $id;
}

function passkeyCount(string $kind): int
{
    return $kind === 'platform'
        ? PlatformPasskey::query()->count()
        : school('a')->execute(static fn (): int => SchoolPasskey::query()->count());
}

it('offers sign-in options for a discoverable passkey on the host', function (string $kind): void {
    school('a', makeCurrent: false);

    S::json($this, S::HOSTS[$kind], '/masuk/passkey/opsi')
        ->assertOk()
        ->assertJsonPath('options.rpId', S::HOSTS[$kind])
        ->assertJsonPath('options.userVerification', 'required')
        ->assertJsonMissingPath('options.allowCredentials.0')
        ->assertJsonStructure(['options' => ['challenge']]);
})->with(['school', 'platform']);

it('refuses a broken passkey answer in plain words', function (string $kind): void {
    school('a', makeCurrent: false);

    S::json($this, S::HOSTS[$kind], '/masuk/passkey/opsi')->assertOk();

    S::json($this, S::HOSTS[$kind], '/masuk/passkey', ['credential' => ['id' => 'x']])->assertUnprocessable()
        ->assertJsonPath('errors.credential.0', __('Akun.passkeyFailed'));
})->with(['school', 'platform']);

it('keeps adding a passkey for signed-in accounts', function (string $kind): void {
    school('a', makeCurrent: false);

    S::json($this, S::HOSTS[$kind], '/profil/passkey/opsi')->assertUnauthorized();
})->with(['school', 'platform']);

it('offers registration options for the signed-in account', function (string $kind): void {
    $user = passkeyOwner($this, $kind, 'kunci@contoh.test');
    storedPasskey($kind, $user, 'Ponsel lama');

    S::json($this, S::HOSTS[$kind], '/profil/passkey/opsi')
        ->assertOk()
        ->assertJsonPath('options.rp.id', S::HOSTS[$kind])
        ->assertJsonPath('options.user.name', 'kunci@contoh.test')
        ->assertJsonPath('options.authenticatorSelection.residentKey', 'required')
        ->assertJsonPath('options.authenticatorSelection.userVerification', 'required')
        ->assertJsonCount(1, 'options.excludeCredentials');

    S::json($this, S::HOSTS[$kind], '/profil/passkey', ['name' => '', 'credential' => []])->assertUnprocessable()
        ->assertJsonPath('errors.name.0', __('Akun.passkeyNameRequired'));
})->with(['school', 'platform']);

it('removes only the account\'s own passkey', function (string $kind): void {
    $user = passkeyOwner($this, $kind, 'pemilik@contoh.test');
    $own = storedPasskey($kind, $user, 'Laptop');
    $other = $kind === 'platform'
        ? PlatformUser::factory()->create()
        : school('a')->execute(static fn (): User => User::factory()->create());
    School::forgetCurrent();
    $foreign = storedPasskey($kind, $other, 'Milik orang lain');

    S::send($this, 'DELETE', S::HOSTS[$kind], '/profil/passkey/'.$foreign)->assertNotFound();
    S::send($this, 'DELETE', S::HOSTS[$kind], '/profil/passkey/bukan-angka')->assertNotFound();
    expect(passkeyCount($kind))->toBe(2);

    S::send($this, 'DELETE', S::HOSTS[$kind], '/profil/passkey/'.$own)->assertRedirect();
    expect(passkeyCount($kind))->toBe(1);
})->with(['school', 'platform']);
