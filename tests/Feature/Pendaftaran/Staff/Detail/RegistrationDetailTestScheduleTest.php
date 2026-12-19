<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Staff\Detail\RegistrationPresenter;
use App\Modules\Tes\Providers\TesServiceProvider;
use App\Platform\Modules\ModuleManager;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * The "Jadwal tes" link on the staff registration page (D-062): it leads to the test module's page of the applicant's
 * seat, only once that page exists, while the test module is on and for staff with `tes.kehadiran`.
 */

/** Stands in for the test module's page until that module registers it. */
function detailTestScheduleRoute(): void
{
    Route::middleware('web')->get('/admin/pendaftar/{registration}/tes', static fn (): string => 'ok')
        ->name(RegistrationPresenter::TEST_SCHEDULE_ROUTE);
    Route::getRoutes()->refreshNameLookups();
}

function detailTestScheduleLink(SchoolRole $role): mixed
{
    $registration = Applicants::registration();
    $link = null;

    test()->actingAs(StaffAccounts::make($role), 'web')->get("http://a.test/admin/pendaftar/{$registration->id}")
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$link): Assert {
            $link = $page->toArray()['props']['links']['testSchedule'];

            return $page->component('Pendaftaran/Staf/Pendaftar/Detail', false);
        });

    return $link === null ? null : str_replace((string) $registration->id, '{id}', (string) $link);
}

beforeEach(function (): void {
    school('a');
});

it('shows no link while the test module has no schedule page', function (): void {
    expect(Route::has(RegistrationPresenter::TEST_SCHEDULE_ROUTE))->toBeFalse()
        ->and(detailTestScheduleLink(SchoolRole::AdminSekolah))->toBeNull();
});

it('links to the schedule page for staff who record attendance', function (SchoolRole $role): void {
    detailTestScheduleRoute();

    expect(detailTestScheduleLink($role))->toBe('http://a.test/admin/pendaftar/{id}/tes');
})->with([SchoolRole::AdminSekolah, SchoolRole::Panitia]);

it('shows no link to staff without the attendance permission', function (): void {
    detailTestScheduleRoute();

    expect(detailTestScheduleLink(SchoolRole::Pimpinan))->toBeNull();
});

it('shows no link while the test module is off', function (): void {
    detailTestScheduleRoute();
    resolve(ModuleManager::class)->disable(TesServiceProvider::KEY);

    expect(detailTestScheduleLink(SchoolRole::AdminSekolah))->toBeNull();
});
