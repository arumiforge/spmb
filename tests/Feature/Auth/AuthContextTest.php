<?php

declare(strict_types=1);

use App\Auth\AuthContext;
use App\Auth\Passkeys\SchoolPasskey;
use App\Central\Models\PlatformPasskey;
use App\Central\Models\PlatformUser;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Laravel\Passkeys\Passkeys;
use Tests\Support\AuthProbeRoutes;

beforeEach(function (): void {
    AuthProbeRoutes::register();
});

it('uses the school guard, broker and passkeys on a school host', function (): void {
    school('a', makeCurrent: false);

    $this->get('http://a.test'.AuthProbeRoutes::WHOAMI)
        ->assertOk()
        ->assertJson([
            'guard' => AuthContext::SCHOOL_GUARD,
            'fortify_guard' => AuthContext::SCHOOL_GUARD,
            'passwords' => AuthContext::SCHOOL_BROKER,
            'passkeys_guard' => AuthContext::SCHOOL_GUARD,
            'relying_party_id' => 'a.test',
            'allowed_origins' => ['http://a.test'],
            'passkey_user_model' => User::class,
            'passkey_model' => SchoolPasskey::class,
        ]);
});

it('uses the platform guard, broker and passkeys on a central host', function (): void {
    $this->get('http://localhost'.AuthProbeRoutes::WHOAMI)
        ->assertOk()
        ->assertJson([
            'guard' => AuthContext::PLATFORM_GUARD,
            'fortify_guard' => AuthContext::PLATFORM_GUARD,
            'passwords' => AuthContext::PLATFORM_BROKER,
            'passkeys_guard' => AuthContext::PLATFORM_GUARD,
            'relying_party_id' => 'localhost',
            'allowed_origins' => ['http://localhost'],
            'passkey_user_model' => PlatformUser::class,
            'passkey_model' => PlatformPasskey::class,
        ]);
});

it('takes the relying party and origin from the request, including scheme and port', function (): void {
    $this->get('https://localhost:8443'.AuthProbeRoutes::WHOAMI)
        ->assertOk()
        ->assertJsonPath('relying_party_id', 'localhost')
        ->assertJsonPath('allowed_origins', ['https://localhost:8443']);
});

it('keeps the school guard as the default for console commands and queue workers', function (): void {
    expect(AuthContext::guard())->toBe(AuthContext::SCHOOL_GUARD)
        ->and(Auth::getDefaultDriver())->toBe(AuthContext::SCHOOL_GUARD)
        ->and(config('fortify.guard'))->toBe(AuthContext::SCHOOL_GUARD)
        ->and(Passkeys::userModel())->toBe(User::class);
});

it('keeps a user set directly on a guard (actingAs) across the guard refresh', function (): void {
    $admin = PlatformUser::factory()->twoFactor()->create();

    $this->actingAs($admin, AuthContext::PLATFORM_GUARD)
        ->get('http://localhost'.AuthProbeRoutes::WHOAMI)
        ->assertOk()
        ->assertJsonPath('id', $admin->id);
});
