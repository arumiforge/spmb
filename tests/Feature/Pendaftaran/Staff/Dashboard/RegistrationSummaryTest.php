<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Berkas\Enums\StudentDocumentStatus;
use App\Modules\Berkas\Models\StudentDocument;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\DocumentType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/../../Form/Support.php';

const DASHBOARD_URL = 'http://a.test/dasbor';

it('shows this year\'s registration numbers with links to the filtered list', function (string $preset): void {
    formSchool('a', $preset);
    $year = AcademicYear::current() ?? AcademicYear::factory()->current()->create();
    $wave = RegistrationWave::factory()->for($year, 'academicYear')
        ->number((int) RegistrationWave::query()->where('academic_year_id', $year->id)->max('number') + 1)->create();
    $class = ClassType::factory()->create(['code' => (int) ClassType::query()->max('code') + 1]);
    Applicants::registration(registration: ['registered_at' => now()], wave: $wave, classType: $class);
    $waiting = Applicants::registration(registration: ['registered_at' => now()->subDays(3), 'document_status' => DocumentProgress::Incomplete], wave: $wave, classType: $class);
    StudentDocument::query()->create(['registration_id' => $waiting->id, 'student_id' => $waiting->student_id, 'document_type_id' => DocumentType::query()->firstOrFail()->id, 'status' => StudentDocumentStatus::Diunggah]);
    Applicants::registration(registration: ['registered_at' => now()->subDays(3), 'possible_duplicate' => true, 'status' => RegistrationStatus::Cancelled], wave: $wave, classType: $class);
    $past = AcademicYear::factory()->create(['is_current' => false]);
    Applicants::registration(wave: RegistrationWave::factory()->for($past, 'academicYear')->number(1)->create(), classType: $class);

    $this->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')->get(DASHBOARD_URL)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Dasbor')
            ->where('registrations.total', 2)
            ->where('registrations.today', 1)
            ->where('registrations.documentsPending.count', 1)
            ->where('registrations.documentsPending.url', '/admin/berkas')
            ->where('registrations.duplicates.count', 1)
            ->where('registrations.duplicates.url', '/admin/pendaftar?filter%5Bganda%5D=1')
            ->where('registrations.year', $year->name)
            ->where('registrations.waves', fn ($waves): bool => collect($waves)->contains(fn (array $row): bool => $row['label'] === $wave->name
                && $row['count'] === 3 && $row['url'] === '/admin/pendaftar?filter%5Bgelombang%5D='.$wave->id))
            ->where('registrations.classes', fn ($classes): bool => collect($classes)->contains(fn (array $row): bool => $row['label'] === $class->name && $row['count'] === 3))
            ->where('registrations.statuses', fn ($statuses): bool => collect($statuses)->firstWhere('value', 'cancelled')['count'] === 1
                && collect($statuses)->firstWhere('value', 'registered')['count'] === 2)
            ->where('t.Dasbor.tiles.total', 'Total pendaftar'));
})->with(['umum', 'demo']);

it('sends staff who do not check documents to the filtered list instead of the Berkas queue', function (): void {
    formSchool('a', 'umum');

    $this->actingAs(StaffAccounts::make(SchoolRole::Bendahara), 'web')->get(DASHBOARD_URL)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('registrations.documentsPending.url', '/admin/pendaftar?filter%5Bberkas%5D=pending'));
});

it('leaves the summary out, without querying registrations, for staff without pendaftar.view', function (): void {
    school('a');
    $user = StaffAccounts::make(SchoolRole::PetugasTes);
    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    $this->actingAs($user, 'web')->get(DASHBOARD_URL)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('registrations', null)->missing('t.Dasbor'));

    expect(collect($queries)->filter(fn (string $sql): bool => str_contains($sql, '"registrations"'))->all())->toBe([]);
});
