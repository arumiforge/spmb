<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Support\Facades\DB;
use Tests\Support\StaffAccounts;

/**
 * Platform settings (`/pengaturan-platform` @central): none of its routes is served on a school's host, a school's
 * staff session never reaches it, and a save writes the central `platform_settings` only, never a school's
 * `settings`, with no school made current.
 */
dataset('platform settings routes', [
    'page' => ['get', '/pengaturan-platform', []],
    'save a group' => ['put', '/pengaturan-platform/identity', ['values' => ['name' => 'Usaha Lain']]],
]);

it('is not served on a school host, for a Platform Admin or a school\'s staff', function (string $method, string $path, array $data): void {
    $admin = PlatformUser::factory()->twoFactor()->create();

    // The staff session first: once a Platform Admin is signed in, the test client keeps that guard's user.
    school('a');
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    $this->actingAs($staff, 'web')->json($method, 'http://a.test'.$path, $data)->assertNotFound();
    $this->actingAs($staff, 'web')->json($method, 'http://localhost'.$path, $data)->assertUnauthorized();

    foreach (['a', 'b'] as $key) {
        $this->actingAs($admin, 'platform')->json($method, 'http://'.$key.'.test'.$path, $data)->assertNotFound();
    }

    expect(DB::connection('central')->table('platform_settings')->count())->toBe(0);
})->with('platform settings routes');

it('saves to the central table only, never to a school\'s settings', function (): void {
    $school = school('a');
    $before = DB::connection('tenant')->table('settings')->count();
    School::forgetCurrent();

    $this->actingAs(PlatformUser::factory()->twoFactor()->create(), 'platform')
        ->put('http://localhost/pengaturan-platform/identity', ['values' => ['name' => 'Usaha Contoh']])
        ->assertSessionHasNoErrors();

    expect(School::current())->toBeNull()
        ->and(resolve(PlatformSettings::class)->get('platform.identity.name'))->toBe('Usaha Contoh')
        ->and(DB::connection('central')->table('central_audit_logs')->where('auditable_id', 'platform.identity.name')->value('school_id'))->toBeNull();

    $school->makeCurrent();
    expect(DB::connection('tenant')->table('settings')->count())->toBe($before)
        ->and(DB::connection('tenant')->table('audit_logs')->where('auditable_id', 'platform.identity.name')->exists())->toBeFalse();
    School::forgetCurrent();
});
