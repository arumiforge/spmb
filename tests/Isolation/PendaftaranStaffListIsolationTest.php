<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Staff\Export\RegistrationExportController;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Audit\Models\AuditLog;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia;
use OpenSpout\Reader\CSV\Reader;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/**
 * Data Pendaftar (`/admin/pendaftar`, its export and the dashboard summary) never crosses schools: each school sees,
 * downloads and counts only its own registrations, and a Platform Admin session gets nothing (D-165, D-250, D-252).
 */
dataset('pendaftar list routes', [
    'list' => ['GET', '/admin/pendaftar'],
    'export' => ['GET', '/admin/pendaftar/ekspor'],
]);

/**
 * Two registrations in school A, one in school B; returns the admin of school B.
 */
function twoSchoolsWithRegistrations(): User
{
    school('a');
    $wave = RegistrationWave::factory()->for(AcademicYear::factory()->current(), 'academicYear')->create();
    $class = ClassType::factory()->create();
    Applicants::registration(student: ['full_name' => 'Hanya Di A', 'nisn' => '0141010101'], registration: ['registration_number' => 'A-ONLY-1', 'document_status' => DocumentProgress::Pending], wave: $wave, classType: $class);
    Applicants::registration(student: ['full_name' => 'Juga Di A'], registration: ['registration_number' => 'A-ONLY-2', 'possible_duplicate' => true], wave: $wave, classType: $class);

    school('b');
    Applicants::registration(student: ['full_name' => 'Murid B'], registration: ['registration_number' => 'B-ONLY-1']);
    $adminB = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    return $adminB;
}

it('lists and searches only the school\'s own registrations', function (): void {
    $adminB = twoSchoolsWithRegistrations();

    $this->actingAs($adminB, 'web')->get('http://b.test/admin/pendaftar')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('registrations.meta.total', 1)
            ->where('registrations.data.0.number', 'B-ONLY-1'));

    $this->actingAs($adminB, 'web')->get('http://b.test/admin/pendaftar?q=0141010101')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('registrations.meta.total', 0));
});

it('exports only the school\'s own registrations and logs the export in that school', function (): void {
    $adminB = twoSchoolsWithRegistrations();

    $content = $this->actingAs($adminB, 'web')->get('http://b.test/admin/pendaftar/ekspor?format=csv')
        ->assertOk()
        ->streamedContent();

    $path = tempnam(sys_get_temp_dir(), 'ekspor');
    file_put_contents($path, $content);
    $reader = new Reader;
    $reader->open($path);
    $rows = [];
    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }
    }
    $reader->close();
    File::delete($path);

    expect($rows)->toHaveCount(2)
        ->and(json_encode($rows))->toContain('B-ONLY-1')->not->toContain('A-ONLY');

    school('b');
    expect(AuditLog::query()->where('auditable_type', RegistrationExportController::AUDITABLE_TYPE)->count())->toBe(1);
    school('a');
    expect(AuditLog::query()->where('auditable_type', RegistrationExportController::AUDITABLE_TYPE)->count())->toBe(0);
});

it('counts only the school\'s own registrations on the dashboard', function (): void {
    $adminB = twoSchoolsWithRegistrations();

    $this->actingAs($adminB, 'web')->get('http://b.test/dasbor')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('registrations.total', 1)
            ->where('registrations.documentsPending.count', 0)
            ->where('registrations.duplicates.count', 0));
});

it('gives a Platform Admin session nothing on a school host', function (string $method, string $path): void {
    twoSchoolsWithRegistrations();
    $admin = PlatformUser::factory()->create();

    $this->actingAs($admin, 'platform')->json($method, 'http://a.test'.$path)->assertUnauthorized();
})->with('pendaftar list routes');

it('serves no Data Pendaftar on the central host', function (string $method, string $path): void {
    $admin = PlatformUser::factory()->create();

    $response = $this->actingAs($admin, 'platform')->json($method, 'http://localhost'.$path);

    expect($response->status())->toBeIn([401, 403, 404]);
})->with('pendaftar list routes');
