<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Enums\SchoolStatus;
use Tests\Support\StaffAccounts;

/**
 * "Sekolah" (`/sekolah` @central): none of its routes is served on a school's host, a school's staff session never
 * reaches it, nothing changes when it is refused, and the pages show central data only (no children's data).
 */
dataset('sekolah routes', [
    'list' => ['get', ''],
    'wizard' => ['get', '/baru'],
    'store' => ['post', ''],
    'school page' => ['get', '/{slug}'],
    'retry' => ['post', '/{slug}/provisioning/ulangi'],
    'reveal password' => ['post', '/{slug}/provisioning/kata-sandi'],
    'suspend' => ['post', '/{slug}/tangguhkan'],
    'activate' => ['post', '/{slug}/aktifkan'],
    'archive' => ['post', '/{slug}/arsipkan'],
]);

it('is not served on a school host, for a Platform Admin or a school\'s staff', function (string $method, string $path): void {
    $actor = PlatformUser::factory()->twoFactor()->create();
    $path = '/sekolah'.str_replace('{slug}', 'b', $path);
    $data = ['name' => 'Contoh Sekolah', 'slug' => 'contoh-sekolah', 'domain' => 'sekolah-baru.test', 'admin_name' => 'Admin', 'admin_email' => 'admin@sekolah-baru.test'];

    school('b', makeCurrent: false);
    // The staff session first: once a Platform Admin is signed in, the test client keeps that guard's user.
    school('a');
    $staff = StaffAccounts::make(SchoolRole::SuperAdmin);
    School::forgetCurrent();

    $this->actingAs($staff, 'web')->json($method, 'http://a.test'.$path, $data)->assertNotFound();
    $this->actingAs($staff, 'web')->json($method, 'http://localhost'.$path, $data)->assertUnauthorized();

    foreach (['a', 'b'] as $key) {
        $this->actingAs($actor, 'platform')->json($method, 'http://'.$key.'.test'.$path, $data)->assertNotFound();
    }

    expect(School::query()->where('slug', 'contoh-sekolah')->exists())->toBeFalse()
        ->and(School::query()->where('slug', 'b')->value('status'))->toBe(SchoolStatus::Active)
        ->and(ProvisioningRun::query()->count())->toBe(0);
})->with('sekolah routes');

it('shows central data only on the list and the school page, never a school\'s accounts', function (): void {
    school('a');
    StaffAccounts::make(SchoolRole::SuperAdmin, attributes: ['name' => 'Staf Sekolah A', 'email' => 'staf@a.test']);
    School::forgetCurrent();

    $this->withoutVite();
    $actor = PlatformUser::factory()->twoFactor()->create();

    $this->actingAs($actor, 'platform')->get('http://localhost/sekolah?q=staf')
        ->assertOk()
        ->assertDontSee('Staf Sekolah A');

    $this->actingAs($actor, 'platform')->get('http://localhost/sekolah/a')
        ->assertOk()
        ->assertDontSee('Staf Sekolah A')
        ->assertDontSee('staf@a.test');

    expect(School::current())->toBeNull();
});
