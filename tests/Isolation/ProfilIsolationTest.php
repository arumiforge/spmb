<?php

declare(strict_types=1);

use App\Auth\Passkeys\SchoolPasskey;
use App\Central\Models\PlatformPasskey;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SignInSession as S;
use Tests\TestCase;

/**
 * The own-account page `/profil` (app/Modules/Profil) keeps every host apart: a school session changes nothing on
 * another school or on the central host, a Platform Admin session changes nothing on a school host, and the page
 * lists only the passkeys of the host's own table, even when account ids are the same. The session cookie is
 * replayed on purpose. PUT is sent as POST with `_method` (method spoofing), as a browser form would.
 */
beforeEach(function (): void {
    $this->withoutVite();
    S::boot($this);
});

/** Every Profil change of the signed-in account, sent to `$host`; each must end on the sign-in page there. */
function profilChangesRefused(TestCase $test, string $host): void
{
    $masuk = 'http://'.$host.'/masuk';

    S::get($test, $host, '/profil')->assertRedirect($masuk);
    S::post($test, $host, '/profil', ['_method' => 'PUT', 'name' => 'Diubah Orang Lain'])->assertRedirect($masuk);
    S::post($test, $host, '/profil/kata-sandi', [
        '_method' => 'PUT', 'current_password' => 'password', 'password' => 'diubah-orang-1', 'password_confirmation' => 'diubah-orang-1',
    ])->assertRedirect($masuk);
    S::post($test, $host, '/profil/verifikasi/kode-cadangan', ['password' => 'password'])->assertRedirect($masuk);
    S::send($test, 'DELETE', $host, '/profil/verifikasi', ['password' => 'password'])->assertRedirect($masuk);
}

it('does not carry a school session to another school or to the central host', function (): void {
    $staff = S::account('school', ['email' => 'staf-a@contoh.test', 'name' => 'Staf A']);
    $other = school('b')->execute(static fn (): User => User::factory()->create(['name' => 'Staf B']));
    School::forgetCurrent();

    S::post($this, 'a.test', '/masuk', ['login' => 'staf-a@contoh.test', 'password' => 'password'])->assertRedirect();
    S::get($this, 'a.test', '/profil')->assertOk();

    profilChangesRefused($this, 'b.test');
    profilChangesRefused($this, 'localhost');

    // On its own host the name changes for school A's account only, not for school B's account with the same id.
    S::post($this, 'a.test', '/profil', ['_method' => 'PUT', 'name' => 'Staf A Baru'])->assertRedirect('/profil');

    expect(school('a')->execute(static fn (): ?string => User::query()->find($staff->id)?->name))->toBe('Staf A Baru')
        ->and(school('b')->execute(static fn (): ?string => User::query()->find($other->id)?->name))->toBe('Staf B');
    School::forgetCurrent();

    expect(PlatformUser::query()->where('name', 'Diubah Orang Lain')->exists())->toBeFalse();
});

it('does not carry a Platform Admin session to a school host', function (): void {
    $secret = S::secret();
    $admin = S::account('platform', ['email' => 'admin@contoh.test', 'name' => 'Admin'], static fn ($factory) => $factory->twoFactor($secret));
    $staff = S::account('school', ['name' => 'Staf A']);

    S::post($this, 'localhost', '/masuk', ['login' => 'admin@contoh.test', 'password' => 'password']);
    S::post($this, 'localhost', '/masuk/verifikasi', ['code' => S::code($secret)])->assertRedirect();
    S::get($this, 'localhost', '/profil')->assertOk();

    profilChangesRefused($this, 'a.test');

    expect($admin->fresh()?->name)->toBe('Admin')
        ->and(school('a')->execute(static fn (): ?string => User::query()->find($staff->id)?->name))->toBe('Staf A');
});

it('lists only the passkeys of the host it is opened on', function (): void {
    $staff = S::account('school', ['email' => 'staf-a@contoh.test']);
    $passkey = static fn (string $name): array => [
        'user_id' => $staff->id, 'name' => $name, 'credential_id' => bin2hex(random_bytes(8)), 'credential' => ['test' => true],
    ];
    school('a')->execute(static fn () => SchoolPasskey::query()->forceCreate($passkey('Kunci Sekolah A')));
    school('b')->execute(static function () use ($staff, $passkey): void {
        User::factory()->create(['id' => $staff->id]);
        SchoolPasskey::query()->forceCreate($passkey('Kunci Sekolah B'));
    });
    School::forgetCurrent();
    PlatformUser::factory()->create(['id' => $staff->id]);
    PlatformPasskey::query()->forceCreate($passkey('Kunci Platform'));

    S::post($this, 'a.test', '/masuk', ['login' => 'staf-a@contoh.test', 'password' => 'password'])->assertRedirect();

    S::get($this, 'a.test', '/profil')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->has('passkeys', 1)
            ->where('passkeys.0.name', 'Kunci Sekolah A')
            ->etc());
});
