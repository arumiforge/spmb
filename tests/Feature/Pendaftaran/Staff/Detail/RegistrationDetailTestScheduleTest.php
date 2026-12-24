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
 * seat, while the test module is on and for staff with `tes.kehadiran`.
 */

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

it('uses the schedule page of the test module', function (): void {
    expect(Route::has(RegistrationPresenter::TEST_SCHEDULE_ROUTE))->toBeTrue()
        ->and(route(RegistrationPresenter::TEST_SCHEDULE_ROUTE, 7, absolute: false))->toBe('/admin/pendaftar/7/tes');
});

it('links to the schedule page for staff who record attendance', function (SchoolRole $role): void {
    expect(detailTestScheduleLink($role))->toBe('http://a.test/admin/pendaftar/{id}/tes');
})->with([SchoolRole::AdminSekolah, SchoolRole::Panitia]);

it('shows no link to staff without the attendance permission', function (): void {
    expect(detailTestScheduleLink(SchoolRole::Pimpinan))->toBeNull();
});

it('shows no link while the test module is off', function (): void {
    resolve(ModuleManager::class)->disable(TesServiceProvider::KEY);

    expect(detailTestScheduleLink(SchoolRole::AdminSekolah))->toBeNull();
});
