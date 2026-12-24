<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Kartu\Providers\KartuServiceProvider;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Models\Registration;
use App\Platform\Modules\ModuleManager;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * The card actions on the staff registration page (D-247): print and "Buat kartu baru", for staff with `kartu.cetak` while
 * the card module is on, never for a cancelled registration.
 */

/**
 * @return array{print: mixed, renew: mixed}
 */
function detailCardLinks(SchoolRole $role, ?Registration $registration = null): array
{
    $registration ??= Applicants::registration();
    $links = [];

    test()->actingAs(StaffAccounts::make($role), 'web')->get("http://a.test/admin/pendaftar/{$registration->id}")
        ->assertOk()
        ->assertInertia(function (Assert $page) use (&$links): Assert {
            $links = $page->toArray()['props']['links'];

            return $page->component('Pendaftaran/Staf/Pendaftar/Detail', false);
        });

    $neutral = static fn (mixed $link): mixed => is_string($link) ? str_replace("/{$registration->id}/", '/{id}/', $link) : $link;

    return ['print' => $neutral($links['cardPrint']), 'renew' => $neutral($links['cardRenew'])];
}

beforeEach(function (): void {
    school('a');
});

it('offers printing and making a new card to staff who may print cards', function (SchoolRole $role): void {
    expect(detailCardLinks($role))->toBe([
        'print' => 'http://a.test/pendaftar/{id}/kartu',
        'renew' => 'http://a.test/pendaftar/{id}/kartu/baru',
    ]);
})->with([SchoolRole::AdminSekolah, SchoolRole::Panitia]);

it('offers no card to staff without that permission', function (): void {
    expect(detailCardLinks(SchoolRole::Pimpinan))->toBe(['print' => null, 'renew' => null]);
});

it('offers no card while the card module is off', function (): void {
    resolve(ModuleManager::class)->disable(KartuServiceProvider::KEY);

    expect(detailCardLinks(SchoolRole::AdminSekolah))->toBe(['print' => null, 'renew' => null]);
});

it('offers no card for a cancelled registration', function (): void {
    $registration = Applicants::registration(registration: ['status' => RegistrationStatus::Cancelled]);

    expect(detailCardLinks(SchoolRole::AdminSekolah, $registration))->toBe(['print' => null, 'renew' => null]);
});
