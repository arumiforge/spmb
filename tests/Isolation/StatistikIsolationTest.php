<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/**
 * Statistik (`/admin/statistik` and its CSV downloads) counts only the school's own registrations; a year id of
 * another school is never read, and a Platform Admin session gets nothing (D-165, D-262).
 */
dataset('statistik routes', [
    'page' => ['GET', '/admin/statistik'],
    'download' => ['GET', '/admin/statistik/unduh/gelombang'],
]);

/**
 * Five registrations in school A ("Gelombang Sekolah A"), three in school B; returns the admin of school B and the
 * id of school A's year.
 *
 * @return array{0: User, 1: int}
 */
function statistikTwoSchools(): array
{
    school('a')->makeCurrent();
    $yearA = AcademicYear::factory()->current()->create();
    $waveA = RegistrationWave::factory()->for($yearA, 'academicYear')->create(['name' => 'Gelombang Sekolah A']);
    $classA = ClassType::factory()->create();

    foreach (range(1, 5) as $index) {
        Applicants::registration(wave: $waveA, classType: $classA);
    }

    school('b')->makeCurrent();
    $waveB = RegistrationWave::factory()->for(AcademicYear::factory()->current(), 'academicYear')->create();
    $classB = ClassType::factory()->create();

    foreach (range(1, 3) as $index) {
        Applicants::registration(wave: $waveB, classType: $classB);
    }

    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    return [$adminB, $yearA->id];
}

it('counts only the school\'s own registrations', function (): void {
    [$adminB] = statistikTwoSchools();

    $this->actingAs($adminB, 'web')->get('http://b.test/admin/statistik')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('tiles.0', ['key' => 'total', 'value' => 3])
            ->where('sections.0.rows', fn ($rows): bool => collect($rows)->pluck('label')->doesntContain('Gelombang Sekolah A')));

    $csv = (string) $this->actingAs($adminB, 'web')->get('http://b.test/admin/statistik/unduh/gelombang')->assertOk()->getContent();

    expect($csv)->not->toContain('Gelombang Sekolah A')->toContain(',3');
});

it('never reads a year of another school', function (): void {
    [$adminB, $yearA] = statistikTwoSchools();

    $this->actingAs($adminB, 'web')->get('http://b.test/admin/statistik?tahun='.$yearA)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('tiles.0', ['key' => 'total', 'value' => 3]));

    $csv = (string) $this->actingAs($adminB, 'web')->get('http://b.test/admin/statistik/unduh/gelombang?tahun='.$yearA)
        ->assertOk()->getContent();

    expect($csv)->not->toContain('Gelombang Sekolah A');
});

it('gives a Platform Admin session nothing on a school host', function (string $method, string $path): void {
    statistikTwoSchools();
    $admin = PlatformUser::factory()->create();

    $this->actingAs($admin, 'platform')->json($method, 'http://a.test'.$path)->assertUnauthorized();
})->with('statistik routes');

it('serves no statistics on the central host', function (string $method, string $path): void {
    $admin = PlatformUser::factory()->create();

    $response = $this->actingAs($admin, 'platform')->json($method, 'http://localhost'.$path);

    expect($response->status())->toBeIn([401, 403, 404]);
})->with('statistik routes');
