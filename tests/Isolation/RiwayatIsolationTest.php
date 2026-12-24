<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pendaftaran\Models\RegistrationHistory;
use App\Platform\Audit\Models\AuditLog;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/**
 * Riwayat (`/admin/riwayat` and `/admin/riwayat/pendaftaran`) reads only the school's own audit log and registration
 * history; an entry id of another school opens nothing, and a Platform Admin session gets nothing (D-165, D-261).
 */
dataset('riwayat routes', ['changes' => '/admin/riwayat', 'registrations' => '/admin/riwayat/pendaftaran']);

/**
 * One applicant with a history in each school; returns the admin of school B and the newest audit row of school A.
 *
 * @return array{0: User, 1: int}
 */
function riwayatTwoSchools(): array
{
    $admin = null;
    $entryA = 0;

    foreach (['a' => 'Murid Sekolah Satu', 'b' => 'Murid Sekolah Dua'] as $key => $name) {
        school($key)->makeCurrent();
        $wave = null;
        // School A has more rows, so its newest id does not exist in school B.
        foreach ($key === 'a' ? range(1, 5) : [1] as $index) {
            $registration = Applicants::registration(['full_name' => $name], wave: $wave);
            $wave = $registration->wave;
            RegistrationHistory::query()->create([
                'registration_id' => $registration->id, 'area' => 'status', 'from_value' => null,
                'to_value' => 'registered', 'reason' => 'Catatan '.$name, 'changed_by' => null,
            ]);
        }
        $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
        $entryA = $key === 'a' ? (int) AuditLog::query()->max('id') : $entryA;
    }

    School::forgetCurrent();

    return [$admin, $entryA];
}

it('shows only the school\'s own history', function (string $path): void {
    [$adminB] = riwayatTwoSchools();

    $this->actingAs($adminB, 'web')->get('http://b.test'.$path)
        ->assertOk()->assertSee('Murid Sekolah Dua')->assertDontSee('Murid Sekolah Satu');
})->with('riwayat routes');

it('finds and opens nothing of another school', function (): void {
    [$adminB, $entryA] = riwayatTwoSchools();
    $this->actingAs($adminB, 'web');

    $opened = $this->get('http://b.test/admin/riwayat?catatan='.$entryA)->assertOk()->inertiaPage()['props']['opened'];
    expect($opened)->toBeNull();

    foreach (['/admin/riwayat', '/admin/riwayat/pendaftaran'] as $path) {
        $props = $this->get('http://b.test'.$path.'?q=sekolah+satu')->assertOk()->inertiaPage()['props'];
        expect($props['entries']['data'])->toBe([]);
    }
});

it('gives a Platform Admin session nothing', function (string $path): void {
    riwayatTwoSchools();

    $this->actingAs(PlatformUser::factory()->create(), 'platform')->getJson('http://a.test'.$path)->assertUnauthorized();
})->with('riwayat routes');

it('is not served on the central host', function (string $path): void {
    $status = $this->getJson('http://localhost'.$path)->status();

    expect($status)->toBeIn([401, 403, 404]);
})->with('riwayat routes');
