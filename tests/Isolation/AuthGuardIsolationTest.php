<?php

declare(strict_types=1);

use App\Auth\AuthContext;
use App\Auth\Roles\RoleSynchronizer;
use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\AuthProbeRoutes;

/**
 * Sign-in sessions and role caches never cross schools or the central host (D-206, D-208). Sessions use the Valkey
 * driver here (prefixed per school, like production) and the session cookie is replayed on purpose on another host.
 */
beforeEach(function (): void {
    config(['session.driver' => 'redis']);
    AuthProbeRoutes::register();
});

/**
 * A request like a new one in an Octane worker, which forgets the resolved guards first (FlushAuthenticationState):
 * only the session cookie carries over.
 */
function whoamiOn(string $host): TestResponse
{
    resolve('auth')->forgetGuards();

    return test()->get('http://'.$host.AuthProbeRoutes::WHOAMI)->assertOk();
}

/**
 * Signs in on `$host` and keeps the session cookie for the next requests.
 */
function signInOn(string $host, int $id): void
{
    $response = test()->get('http://'.$host.AuthProbeRoutes::login($id))->assertOk()->assertJsonPath('id', $id);
    $cookie = $response->getCookie((string) config('session.cookie'));

    expect($cookie)->not->toBeNull();
    test()->withCookie((string) config('session.cookie'), (string) $cookie?->getValue());
}

it('does not carry a school session to another school', function (): void {
    $userA = school('a')->execute(static fn (): User => User::factory()->create());
    $userB = school('b')->execute(static fn (): User => User::factory()->create());
    School::forgetCurrent();

    expect($userA->id)->toBe($userB->id);

    signInOn('a.test', $userA->id);

    whoamiOn('a.test')->assertJsonPath('id', $userA->id)->assertJsonPath('guard', AuthContext::SCHOOL_GUARD);

    whoamiOn('b.test')->assertJsonPath('id', null)->assertJsonPath('web', false)->assertJsonPath('platform', false);
});

it('does not accept a platform session on a school host', function (): void {
    $admin = PlatformUser::factory()->twoFactor()->create();
    school('a')->execute(static fn (): User => User::factory()->create());
    School::forgetCurrent();

    signInOn('localhost', $admin->id);

    whoamiOn('localhost')
        ->assertJsonPath('id', $admin->id)
        ->assertJsonPath('class', PlatformUser::class)
        ->assertJsonPath('guard', AuthContext::PLATFORM_GUARD);

    whoamiOn('a.test')->assertJsonPath('id', null)->assertJsonPath('web', false)->assertJsonPath('platform', false);
});

it('does not accept a school session on the central host', function (): void {
    $user = school('a')->execute(static fn (): User => User::factory()->create());
    School::forgetCurrent();
    PlatformUser::factory()->create(['id' => $user->id]);

    signInOn('a.test', $user->id);

    whoamiOn('localhost')
        ->assertJsonPath('guard', AuthContext::PLATFORM_GUARD)
        ->assertJsonPath('id', null)
        ->assertJsonPath('web', false)
        ->assertJsonPath('platform', false);
});

it('never shows the roles and permission cache of one school in another', function (): void {
    $registrar = resolve(PermissionRegistrar::class);

    $a = school('a');
    resolve(RoleSynchronizer::class)->sync();
    $userA = User::factory()->create();
    $userA->assignRole(SchoolRole::SuperAdmin->value);

    expect($userA->can('pengguna.kelola-admin'))->toBeTrue()
        ->and($registrar->getPermissions())->not->toBeEmpty();

    school('b');
    $userB = User::factory()->create();

    expect($userB->id)->toBe($userA->id)
        ->and($registrar->getPermissions())->toBeEmpty()
        ->and($userB->can('pengguna.kelola-admin'))->toBeFalse()
        ->and($userB->getRoleNames()->all())->toBe([]);

    $a->makeCurrent();

    expect(User::query()->findOrFail($userA->id)->can('pengguna.kelola-admin'))->toBeTrue();
});
