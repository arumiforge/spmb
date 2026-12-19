<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pendaftaran\Enums\DocumentProgress;
use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/../../Form/Support.php';

const LIST_URL = 'http://a.test/admin/pendaftar';

/**
 * A wave of the current year and a class, so every registration of a test lands in the same year.
 *
 * @return array{0: RegistrationWave, 1: ClassType}
 */
function listPlace(): array
{
    return [listWave(), listClass()];
}

/** A new wave of the current year (or of `$year`), numbered after the preset's waves. */
function listWave(?AcademicYear $year = null): RegistrationWave
{
    $year ??= AcademicYear::current() ?? AcademicYear::factory()->current()->create();
    $number = (int) RegistrationWave::query()->where('academic_year_id', $year->id)->max('number') + 1;

    return RegistrationWave::factory()->for($year, 'academicYear')->number($number)->create();
}

/** A new class with a code the preset does not use. */
function listClass(): ClassType
{
    return ClassType::factory()->create(['code' => (int) ClassType::query()->max('code') + 1]);
}

/**
 * The registration numbers of the list for `$query`, in order.
 *
 * @return list<string>
 */
function listNumbers(mixed $test, string $query = ''): array
{
    $numbers = [];
    $test->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')
        ->get(LIST_URL.($query === '' ? '' : '?'.$query))
        ->assertOk()
        ->assertInertia(function (AssertableInertia $page) use (&$numbers): void {
            $numbers = array_column($page->toArray()['props']['registrations']['data'], 'number');
        });
    school('a');

    return $numbers;
}

it('lists the registrations of the current year for panitia, newest first', function (string $preset): void {
    formSchool('a', $preset);
    [$wave, $class] = listPlace();
    Applicants::registration(student: ['full_name' => 'Ani Lama'], registration: ['registration_number' => 'A-1', 'registered_at' => now()->subDays(2)], wave: $wave, classType: $class);
    Applicants::registration(student: ['full_name' => 'Budi Baru'], registration: ['registration_number' => 'A-2', 'registered_at' => now()], wave: $wave, classType: $class);
    $old = listWave(AcademicYear::factory()->create(['is_current' => false]));
    Applicants::registration(registration: ['registration_number' => 'OLD-1'], wave: $old, classType: $class);

    $this->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')->get(LIST_URL)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Pendaftaran/Staf/Pendaftar/Index')
            ->where('title', 'Data pendaftar')
            ->where('canExport', false)
            ->where('registrations.meta.total', 2)
            ->where('registrations.meta.defaultSort', '-daftar')
            ->where('registrations.data.0.number', 'A-2')
            ->where('registrations.data.0.name', 'Budi Baru')
            ->where('registrations.data.0.wave', $wave->name)
            ->where('registrations.data.0.classType', $class->name)
            ->where('registrations.data.0.status.value', 'registered')
            ->where('registrations.data.0.possibleDuplicate', false)
            ->where('registrations.data.1.number', 'A-1')
            ->missing('registrations.data.0.nik')
            ->missing('registrations.data.0.nisn'));
})->with(['umum', 'demo']);

it('searches by registration number, name and a full NISN, never by NIK or family card number', function (): void {
    formSchool('a', 'umum');
    [$wave, $class] = listPlace();
    Applicants::registration(student: ['full_name' => 'Citra Lestari', 'nisn' => '0141111111', 'nik' => '3301111111111111', 'kk_number' => '3302222222222222'], registration: ['registration_number' => 'CARI-7'], wave: $wave, classType: $class);
    Applicants::registration(student: ['full_name' => 'Dodi', 'nisn' => '0149999999'], registration: ['registration_number' => 'LAIN-8'], wave: $wave, classType: $class);

    expect(listNumbers($this, 'q=cari-7'))->toBe(['CARI-7'])
        ->and(listNumbers($this, 'q=lestari'))->toBe(['CARI-7'])
        ->and(listNumbers($this, 'q=0141111111'))->toBe(['CARI-7'])
        ->and(listNumbers($this, 'q=01411'))->toBe([])
        ->and(listNumbers($this, 'q=3301111111111111'))->toBe([])
        ->and(listNumbers($this, 'q=3302222222222222'))->toBe([]);
});

it('filters by wave, class, status, documents and possible duplicates', function (): void {
    formSchool('a', 'umum');
    [$wave, $class] = listPlace();
    $other = listWave();
    $otherClass = listClass();
    Applicants::registration(registration: ['registration_number' => 'W-1'], wave: $wave, classType: $class);
    Applicants::registration(registration: ['registration_number' => 'W-2'], wave: $other, classType: $class);
    Applicants::registration(registration: ['registration_number' => 'K-1', 'status' => RegistrationStatus::Verified], wave: $wave, classType: $otherClass);
    Applicants::registration(registration: ['registration_number' => 'B-1', 'document_status' => DocumentProgress::Pending, 'possible_duplicate' => true], wave: $wave, classType: $class);

    expect(listNumbers($this, 'filter[gelombang]='.$other->id))->toBe(['W-2'])
        ->and(listNumbers($this, 'filter[kelas]='.$otherClass->id))->toBe(['K-1'])
        ->and(listNumbers($this, 'filter[status]=verified'))->toBe(['K-1'])
        ->and(listNumbers($this, 'filter[berkas]=pending'))->toBe(['B-1'])
        ->and(listNumbers($this, 'filter[ganda]=1'))->toBe(['B-1'])
        ->and(listNumbers($this, 'filter[status]=nonsense&filter[kelas]=abc'))->toHaveCount(4);
});

it('shows another academic year when chosen', function (): void {
    formSchool('a', 'umum');
    [$wave, $class] = listPlace();
    Applicants::registration(registration: ['registration_number' => 'NOW-1'], wave: $wave, classType: $class);
    $pastYear = AcademicYear::factory()->create(['is_current' => false]);
    Applicants::registration(registration: ['registration_number' => 'PAST-1'], wave: listWave($pastYear), classType: $class);

    expect(listNumbers($this))->toBe(['NOW-1'])
        ->and(listNumbers($this, 'filter[tahun]='.$pastYear->id))->toBe(['PAST-1']);
});

it('sorts by name, number and registration time', function (): void {
    formSchool('a', 'umum');
    [$wave, $class] = listPlace();
    Applicants::registration(student: ['full_name' => 'Zaki'], registration: ['registration_number' => 'N-1', 'registered_at' => now()->subDay()], wave: $wave, classType: $class);
    Applicants::registration(student: ['full_name' => 'Ahmad'], registration: ['registration_number' => 'N-3', 'registered_at' => now()->subDays(3)], wave: $wave, classType: $class);
    Applicants::registration(student: ['full_name' => 'Maya'], registration: ['registration_number' => 'N-2', 'registered_at' => now()], wave: $wave, classType: $class);

    expect(listNumbers($this))->toBe(['N-2', 'N-1', 'N-3'])
        ->and(listNumbers($this, 'sort=daftar'))->toBe(['N-3', 'N-1', 'N-2'])
        ->and(listNumbers($this, 'sort=nama'))->toBe(['N-3', 'N-2', 'N-1'])
        ->and(listNumbers($this, 'sort=-nomor'))->toBe(['N-3', 'N-2', 'N-1'])
        ->and(listNumbers($this, 'sort=nik'))->toBe(['N-2', 'N-1', 'N-3']);
});

it('uses the school page size setting', function (): void {
    formSchool('a', 'umum');
    schoolSetting('a', 'staff.list_page_size', 10);
    [$wave, $class] = listPlace();

    foreach (range(1, 11) as $n) {
        Applicants::registration(registration: ['registration_number' => 'P-'.$n], wave: $wave, classType: $class);
    }

    $this->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')->get(LIST_URL)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('registrations.meta.perPage', 10)
            ->where('registrations.meta.defaultPerPage', 10)
            ->where('registrations.meta.lastPage', 2)
            ->count('registrations.data', 10));
});

it('offers the export only to staff who may export', function (): void {
    school('a');

    $this->actingAs(StaffAccounts::make(SchoolRole::AdminSekolah), 'web')->get(LIST_URL)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('canExport', true)
            ->where('exportUrl', '/admin/pendaftar/ekspor'));
});

it('refuses staff without pendaftar.view and sends guests to sign in', function (): void {
    school('a');
    $this->get(LIST_URL)->assertRedirect();

    school('a');
    $this->actingAs(StaffAccounts::make(SchoolRole::PetugasTes), 'web')->get(LIST_URL)->assertForbidden();
});
