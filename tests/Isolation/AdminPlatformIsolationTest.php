<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use Tests\Support\StaffAccounts;

/**
 * Platform Admin management (`/admin-platform` @central): none of its routes is served on a school's host, a
 * school's staff session never reaches it, and the list holds Platform Admin accounts only (no school accounts).
 */
dataset('admin platform routes', [
    'list' => ['get', ''],
    'add page' => ['get', '/tambah'],
    'store' => ['post', ''],
    'edit page' => ['get', '/{id}/ubah'],
    'update' => ['put', '/{id}'],
    'deactivate' => ['post', '/{id}/nonaktifkan'],
    'activate' => ['post', '/{id}/aktifkan'],
    'reset password' => ['post', '/{id}/kata-sandi'],
    'switch off two-step verification' => ['delete', '/{id}/verifikasi-dua-langkah'],
]);

it('is not served on a school host, for a Platform Admin or a school\'s staff', function (string $method, string $path): void {
    $actor = PlatformUser::factory()->twoFactor()->create();
    $target = PlatformUser::factory()->twoFactor()->create();
    $path = '/admin-platform'.str_replace('{id}', (string) $target->id, $path);

    // The staff session first: once a Platform Admin is signed in, the test client keeps that guard's user.
    school('a');
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    $this->actingAs($staff, 'web')->json($method, 'http://a.test'.$path)->assertNotFound();
    $this->actingAs($staff, 'web')->json($method, 'http://localhost'.$path)->assertUnauthorized();

    foreach (['a', 'b'] as $key) {
        $this->actingAs($actor, 'platform')->json($method, 'http://'.$key.'.test'.$path)->assertNotFound();
    }

    expect($target->fresh()?->isActive())->toBeTrue()
        ->and($target->fresh()?->two_factor_secret)->not->toBeNull()
        ->and(PlatformUser::query()->count())->toBe(2);
})->with('admin platform routes');

it('lists Platform Admin accounts only, never a school\'s accounts', function (): void {
    school('a');
    StaffAccounts::make(SchoolRole::SuperAdmin, attributes: ['name' => 'Staf Sekolah A']);
    School::forgetCurrent();

    $this->withoutVite();
    $this->actingAs(PlatformUser::factory()->twoFactor()->create(['name' => 'Admin Platform Contoh']), 'platform')
        ->get('http://localhost/admin-platform?q=staf')
        ->assertOk()
        ->assertDontSee('Staf Sekolah A');

    expect(School::current())->toBeNull();
});
