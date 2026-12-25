<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pengumuman\Models\Announcement;
use App\Platform\Modules\ModuleManager;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\Support\StaffAccounts;

/*
 * Permissions of every staff route of announcements (R17): `pengumuman.kelola` writes, `pengumuman.setujui` decides
 * what the public sees. The routes come from the router, so a new one is checked without touching this file.
 */

/** Routes that decide what the public sees. */
const APPROVE_ROUTES = ['pengumuman.setujui', 'pengumuman.terbitkan', 'pengumuman.kembalikan'];

/** @return array<string, LaravelRoute> */
function announcementRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(static fn (LaravelRoute $route): bool => str_starts_with($route->uri(), 'admin/pengumuman'))
        ->keyBy(static fn (LaravelRoute $route): string => (string) $route->getName())
        ->all();
}

/** @return array<string, int> status by route name, each with a fresh draft and an empty form */
function announcementStatuses(object $test): array
{
    $statuses = [];
    foreach (announcementRoutes() as $name => $route) {
        school('a');
        $id = Announcement::factory()->create()->id;
        School::forgetCurrent();
        $uri = str_replace('{announcement}', (string) $id, $route->uri());
        $statuses[$name] = $test->call($route->methods()[0], 'http://a.test/'.$uri)->getStatusCode();
    }

    return $statuses;
}

beforeEach(function (): void {
    school('a');
    resolve(ModuleManager::class)->enable('pengumuman');
});

it('lets a role reach only the announcement routes it may use', function (SchoolRole|array $roles, array $permissions, bool $writes, bool $approves): void {
    $this->actingAs(StaffAccounts::make($roles, $permissions), 'web');
    $statuses = announcementStatuses($this);

    expect($statuses)->toHaveCount(11)->toHaveKeys(APPROVE_ROUTES);
    foreach ($statuses as $name => $status) {
        $allowed = in_array($name, APPROVE_ROUTES, true) ? $approves : $writes;
        $allowed ? expect($status)->toBeIn([200, 302], $name) : expect($status)->toBe(403, $name);
    }
})->with([
    'super admin' => [SchoolRole::SuperAdmin, [], true, true],
    'admin sekolah' => [SchoolRole::AdminSekolah, [], true, true],
    'panitia' => [SchoolRole::Panitia, [], false, false],
    'writer without approval' => [[], ['pengumuman.kelola'], true, false],
    'bendahara' => [SchoolRole::Bendahara, [], false, false],
    'pimpinan' => [SchoolRole::Pimpinan, [], false, false],
    'petugas perlengkapan' => [SchoolRole::PetugasPerlengkapan, [], false, false],
    'petugas tes' => [SchoolRole::PetugasTes, [], false, false],
]);

it('sends guests to the staff login', function (): void {
    foreach (announcementRoutes() as $route) {
        School::forgetCurrent();
        $this->call($route->methods()[0], 'http://a.test/'.str_replace('{announcement}', '1', $route->uri()))->assertRedirectContains('masuk');
    }
});

it('answers 404 on every route while the module is off', function (): void {
    $admin = StaffAccounts::make(SchoolRole::SuperAdmin);
    resolve(ModuleManager::class)->disable('pengumuman');
    $this->actingAs($admin, 'web');

    expect(array_unique(array_values(announcementStatuses($this))))->toBe([404]);
});
