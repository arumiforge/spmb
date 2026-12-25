<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pengumuman\Models\ResultOutcome;
use App\Modules\Pengumuman\Providers\PengumumanServiceProvider;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\Support\Results;
use Tests\Support\StaffAccounts;

/*
 * Permissions of every Hasil Seleksi route (R17): `pengumuman.kelola` reads the list, every change and the settings
 * need `pengumuman.setujui` (D-124). The routes come from the router, so a new one is checked without touching this file.
 */

/**
 * @return array<string, int> status by route name, for an empty request
 */
function resultStatuses(?User $user): array
{
    if ($user instanceof User) {
        test()->actingAs($user, 'web');
    }

    Results::applicants(1);
    $outcome = ResultOutcome::factory()->create()->id;
    $statuses = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        assert($route instanceof LaravelRoute);

        if (preg_match('/^(pengaturan\.)?hasil-seleksi(\.|$)/', (string) $route->getName()) === 1) {
            School::forgetCurrent();
            $uri = str_replace('{resultOutcome}', (string) $outcome, $route->uri());
            $statuses[(string) $route->getName()] = test()->call($route->methods()[0], 'http://a.test/'.$uri)->getStatusCode();
            school('a');
        }
    }

    return $statuses;
}

beforeEach(fn (): School => school('a'));

it('lets Admin Sekolah use every route', function (): void {
    expect(resultStatuses(StaffAccounts::make(SchoolRole::AdminSekolah)))->toHaveCount(12)->not->toContain(403);
});

it('lets staff with only `pengumuman.kelola` read the list, nothing more', function (): void {
    $statuses = resultStatuses(StaffAccounts::make([], [PengumumanServiceProvider::MANAGE]));
    expect($statuses['hasil-seleksi'])->toBe(200)
        ->and(array_unique(array_values(array_diff_key($statuses, ['hasil-seleksi' => 0]))))->toBe([403]);
});

it('closes everything to other roles', function (SchoolRole $role): void {
    expect(array_unique(array_values(resultStatuses(StaffAccounts::make($role)))))->toBe([403]);
})->with([SchoolRole::Panitia, SchoolRole::PetugasTes, SchoolRole::Pimpinan]);

it('sends guests to the login page', function (): void {
    expect(array_unique(array_values(resultStatuses(null))))->toBe([302]);
});
