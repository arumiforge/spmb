<?php

declare(strict_types=1);

use App\Auth\Passkeys\SchoolPasskey;
use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformPasskey;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use App\Platform\Audit\Models\AuditLog;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\SignInSession as S;
use Tests\Support\StaffAccounts;
use Tests\Support\SupportFixtures;
use Tests\TestCase;

/*
 * The own-account page `/profil` (app/Modules/Profil) on a school host (guard `web`) and on the central host
 * (guard `platform`): the page, the name and the password. Two-step verification is in TwoFactorTest.php.
 */

beforeEach(function (): void {
    $this->withoutVite();
});

function profilPlatformAdmin(array $attributes = []): PlatformUser
{
    School::forgetCurrent();

    return PlatformUser::factory()->twoFactor()->create($attributes);
}

it('shows a staff member their own account on the school host', function (): void {
    school('a');
    $user = StaffAccounts::make(SchoolRole::Panitia, attributes: ['name' => 'Ani Wijaya']);
    school('a')->execute(static fn () => SchoolPasskey::query()->forceCreate([
        'user_id' => $user->id, 'name' => 'Laptop kantor', 'credential_id' => 'cred-a', 'credential' => ['test' => true],
    ]));

    $this->actingAs($user, 'web')->get('http://a.test/profil')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Profil/Index')
            ->where('title', __('Profil.title'))
            ->where('auth.user.name', 'Ani Wijaya')
            ->where('canChangeSecurity', true)
            ->where('twoFactor', ['enabled' => false, 'required' => false, 'recoveryLeft' => 0])
            ->has('passkeys', 1)
            ->where('passkeys.0.name', 'Laptop kantor')
            ->where('passkeys.0.lastUsedAt', null)
            ->where('actions.password', '/profil/kata-sandi')
            ->where('actions.passkeyOptions', '/profil/passkey/opsi')
            ->where('t.Profil.title', __('Profil.title'))
            ->etc());
});

it('shows a Platform Admin their own account on the central host', function (): void {
    $admin = profilPlatformAdmin(['name' => 'Rina Platform']);
    PlatformPasskey::query()->forceCreate([
        'user_id' => $admin->id, 'name' => 'Ponsel', 'credential_id' => 'cred-p', 'credential' => ['test' => true],
    ]);

    $this->actingAs($admin, 'platform')->get('http://localhost/profil')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Profil/Index')
            ->where('auth.user.isPlatform', true)
            ->where('twoFactor.enabled', true)
            ->where('twoFactor.required', true)
            ->where('twoFactor.recoveryLeft', count(UserFactory::recoveryCodes()))
            ->has('passkeys', 1)
            ->where('passkeys.0.name', 'Ponsel')
            ->etc());
});

it('sends guests to the sign-in page on both hosts', function (string $url): void {
    school('a');
    School::forgetCurrent();

    $this->get($url)->assertRedirect();
    $this->put($url, ['name' => 'Siapa'])->assertRedirect();
})->with(['school host' => 'http://a.test/profil', 'central host' => 'http://localhost/profil']);

it('links the account menu to the page and its password section', function (): void {
    school('a');

    $this->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')->get('http://a.test/profil')
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('urls.profile', '/profil')
            ->where('urls.password', '/profil#kata-sandi')
            ->etc());
});

it('saves the own name and audits the change', function (): void {
    school('a');
    $user = StaffAccounts::make(SchoolRole::Panitia, attributes: ['name' => 'Ani']);

    $response = $this->actingAs($user, 'web')->put('http://a.test/profil', ['name' => 'Ani Wijaya'])
        ->assertRedirect('/profil');

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe(__('Profil.nameSaved'));

    school('a');
    expect($user->fresh()?->name)->toBe('Ani Wijaya')
        ->and(AuditLog::query()->where('auditable_id', (string) $user->id)->where('event', 'updated')->exists())->toBeTrue();
});

it('saves the own name of a Platform Admin', function (): void {
    $admin = profilPlatformAdmin(['name' => 'Rina']);

    $this->actingAs($admin, 'platform')->put('http://localhost/profil', ['name' => 'Rina Platform'])
        ->assertRedirect('/profil');

    expect($admin->fresh()?->name)->toBe('Rina Platform');
});

it('refuses an empty or too long name', function (string $name, string $key): void {
    school('a');

    $this->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')->putJson('http://a.test/profil', ['name' => $name])
        ->assertJsonValidationErrors(['name' => __('Profil.'.$key)]);
})->with([
    'empty' => ['', 'nameRequired'],
    'too long' => [str_repeat('a', 256), 'nameTooLong'],
]);

it('changes the own password with the current one on both hosts', function (string $kind): void {
    if ($kind === 'school') {
        school('a');
        $user = StaffAccounts::make(SchoolRole::Panitia);
        [$guard, $host] = ['web', 'http://a.test'];
    } else {
        $user = profilPlatformAdmin();
        [$guard, $host] = ['platform', 'http://localhost'];
    }

    $response = $this->actingAs($user, $guard)->put($host.'/profil/kata-sandi', [
        'current_password' => 'password',
        'password' => 'kata-sandi-baru-99',
        'password_confirmation' => 'kata-sandi-baru-99',
    ])->assertRedirect('/profil');

    expect(StaffAccounts::flash($response)['success'] ?? null)->toBe(__('Profil.passwordSaved'));

    if ($kind === 'school') {
        school('a');
    }

    $fresh = $user->fresh();
    expect($fresh)->not->toBeNull()
        ->and(Hash::check('kata-sandi-baru-99', (string) $fresh?->password))->toBeTrue()
        ->and($fresh?->password_change_required)->toBeFalse();
})->with(['school', 'platform']);

it('refuses a wrong current password, the same password or a different repeat', function (array $data, string $field, string $key): void {
    school('a');
    $user = StaffAccounts::make(SchoolRole::Panitia);

    $this->actingAs($user, 'web')->putJson('http://a.test/profil/kata-sandi', $data)
        ->assertJsonValidationErrors([$field => __('Profil.'.$key)]);

    school('a');
    expect(Hash::check('password', (string) $user->fresh()?->password))->toBeTrue();
})->with([
    'wrong current' => [['current_password' => 'salah-sekali', 'password' => 'baru-sekali-1', 'password_confirmation' => 'baru-sekali-1'], 'current_password', 'passwordWrong'],
    'same as current' => [['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'], 'password', 'newSameAsCurrent'],
    'repeat differs' => [['current_password' => 'password', 'password' => 'baru-sekali-1', 'password_confirmation' => 'baru-sekali-2'], 'password', 'passwordMismatch'],
    'too short' => [['current_password' => 'password', 'password' => 'pendek', 'password_confirmation' => 'pendek'], 'password', 'newTooShort'],
    'no current' => [['password' => 'baru-sekali-1', 'password_confirmation' => 'baru-sekali-1'], 'current_password', 'currentRequired'],
]);

it('shows a support user the account data only and refuses every change', function (): void {
    S::boot($this);
    $grant = SupportFixtures::grant('a', SchoolRole::AdminSekolah);
    SupportFixtures::enter(SupportFixtures::handoverUrl($grant, SupportFixtures::platformAdmin()))->assertRedirect();
    School::forgetCurrent();

    $this->get('http://a.test/profil')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Profil/Index')
            ->where('auth.user.isSupport', true)
            ->where('canChangeSecurity', false)
            ->where('passkeys', [])
            ->etc());

    // Each request starts fresh, as in a browser (see SignInSession::send()).
    $fresh = function (): TestCase {
        resolve('auth')->forgetGuards();
        School::forgetCurrent();

        return $this;
    };

    $fresh()->put('http://a.test/profil', ['name' => 'Bukan Saya'])->assertForbidden();
    $fresh()->put('http://a.test/profil/kata-sandi', [
        'current_password' => 'x', 'password' => 'baru-sekali-1', 'password_confirmation' => 'baru-sekali-1',
    ])->assertForbidden();
    $fresh()->post('http://a.test/profil/verifikasi/kode-cadangan', ['password' => 'x'])->assertForbidden();
    $fresh()->delete('http://a.test/profil/verifikasi', ['password' => 'x'])->assertForbidden();
    $fresh()->withCredentials()->postJson('http://a.test/profil/passkey/opsi')->assertForbidden();
    $fresh()->get('http://a.test/atur-verifikasi')->assertForbidden();
    $fresh()->get('http://a.test/profil')->assertOk();

    school('a');
    expect(User::query()->whereNotNull('support_platform_user_id')->sole()->name)->not->toBe('Bukan Saya');
});
