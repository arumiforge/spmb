<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassStatement;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

/**
 * The registration setup pages (`/pengaturan/tahun-ajaran`, `/pengaturan/kelas` with its statements,
 * `/pengaturan/gelombang`) only list and change the rows of the host's school: another school's row ids are not
 * found, cannot be ordered, and never show up in the lists.
 */

/**
 * Rows of school B, made after a few spare rows so that their ids are higher than any row school A makes in a test.
 *
 * @return array{year: AcademicYear, class: ClassType, statement: ClassStatement, wave: RegistrationWave}
 */
function schoolBRegistrationRows(): array
{
    school('b');

    foreach (range(1, 5) as $spare) {
        $spareYear = AcademicYear::factory()->forStartYear(2050 + $spare)->create();
        $spareClass = ClassType::factory()->create(['code' => $spare]);
        ClassStatement::factory()->forClass($spareClass)->create();
        RegistrationWave::factory()->create(['academic_year_id' => $spareYear->id]);
    }

    $year = AcademicYear::factory()->forStartYear(2060)->create(['name' => 'Tahun milik B']);
    $class = ClassType::factory()->create(['code' => 9, 'name' => 'Kelas milik B']);

    return [
        'year' => $year,
        'class' => $class,
        'statement' => ClassStatement::factory()->forClass($class)->create(['code' => 'milik-b']),
        'wave' => RegistrationWave::factory()->create(['academic_year_id' => $year->id, 'name' => 'Gelombang milik B']),
    ];
}

it('does not find another school\'s rows by id', function (string $method, string $path, array $data): void {
    $rows = schoolBRegistrationRows();
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    $url = 'http://a.test/'.strtr($path, [
        '{year}' => (string) $rows['year']->id,
        '{class}' => (string) $rows['class']->id,
        '{statement}' => (string) $rows['statement']->id,
        '{wave}' => (string) $rows['wave']->id,
    ]);

    $this->actingAs($admin, 'web')->call($method, $url, $data)->assertNotFound();

    school('b');
    expect(AcademicYear::query()->find($rows['year']->id)?->status)->toBe($rows['year']->status)
        ->and(AcademicYear::query()->find($rows['year']->id)?->is_current)->toBeFalse()
        ->and(ClassType::query()->find($rows['class']->id)?->is_active)->toBeTrue()
        ->and(ClassStatement::query()->find($rows['statement']->id)?->is_active)->toBeTrue()
        ->and(RegistrationWave::query()->find($rows['wave']->id)?->is_active)->toBeTrue();
})->with([
    'change year' => ['PUT', 'pengaturan/tahun-ajaran/{year}', ['code' => '2060/2061', 'status' => 'archived']],
    'current year' => ['PUT', 'pengaturan/tahun-ajaran/{year}/berjalan', []],
    'year status' => ['PUT', 'pengaturan/tahun-ajaran/{year}/status', ['status' => 'archived']],
    'delete year' => ['DELETE', 'pengaturan/tahun-ajaran/{year}', []],
    'change class' => ['PUT', 'pengaturan/kelas/{class}', ['code' => 9, 'name' => ['id' => 'Diubah A']]],
    'switch class' => ['PUT', 'pengaturan/kelas/{class}/aktif', ['active' => false]],
    'delete class' => ['DELETE', 'pengaturan/kelas/{class}', []],
    'change statement' => ['PUT', 'pengaturan/kelas/pernyataan/{statement}', ['code' => 'milik-b', 'text' => ['id' => 'Diubah A']]],
    'switch statement' => ['PUT', 'pengaturan/kelas/pernyataan/{statement}/aktif', ['active' => false]],
    'delete statement' => ['DELETE', 'pengaturan/kelas/pernyataan/{statement}', []],
    'change wave' => ['PUT', 'pengaturan/gelombang/{wave}', ['number' => 1]],
    'switch wave' => ['PUT', 'pengaturan/gelombang/{wave}/aktif', ['active' => false]],
    'delete wave' => ['DELETE', 'pengaturan/gelombang/{wave}', []],
]);

it('does not let a school order or attach to another school\'s rows', function (): void {
    $rows = schoolBRegistrationRows();
    school('a');
    $class = ClassType::factory()->create(['code' => 1, 'sort_order' => 1]);
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $response = $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/kelas/urutan', ['ids' => [$class->id, $rows['class']->id]]);
    expect(StaffAccounts::flash($response)['error'] ?? null)->toContain('Daftarnya baru saja berubah');

    $response = $this->actingAs($admin, 'web')->put('http://a.test/pengaturan/kelas/pernyataan/urutan', ['class_type_id' => null, 'ids' => [$rows['statement']->id]]);
    expect(StaffAccounts::flash($response)['error'] ?? null)->toContain('Daftarnya baru saja berubah');

    $this->actingAs($admin, 'web')->putJson('http://a.test/pengaturan/kelas/pernyataan/urutan', ['class_type_id' => $rows['class']->id, 'ids' => []])
        ->assertJsonValidationErrors('class_type_id');
    $this->actingAs($admin, 'web')->postJson('http://a.test/pengaturan/kelas/pernyataan', [
        'class_type_id' => $rows['class']->id,
        'code' => 'coba',
        'text' => ['id' => 'Pernyataan A'],
    ])->assertJsonValidationErrors('class_type_id');
    $this->actingAs($admin, 'web')->postJson('http://a.test/pengaturan/gelombang', [
        'academic_year_id' => $rows['year']->id,
        'number' => 1,
        'name' => ['id' => 'Gelombang A'],
        'opens_at' => '2061-01-01T08:00',
        'closes_at' => '2061-01-31T08:00',
        'quota_mode' => 'none',
    ])->assertJsonValidationErrors('academic_year_id');

    school('a');
    expect(ClassStatement::query()->count())->toBe(0)
        ->and(RegistrationWave::query()->count())->toBe(0);
    school('b');
    expect(ClassType::query()->find($rows['class']->id)?->sort_order)->toBe($rows['class']->sort_order);
});

it('lists only the school\'s own rows', function (): void {
    $rows = schoolBRegistrationRows();
    school('a');
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);

    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/tahun-ajaran')
        ->assertOk()->assertDontSee('Tahun milik B')
        ->assertInertia(fn (Assert $page): Assert => $page->has('years', 0));
    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/kelas')
        ->assertOk()->assertDontSee('Kelas milik B')
        ->assertInertia(fn (Assert $page): Assert => $page->has('classes', 0)->has('statements', 0));
    $this->actingAs($admin, 'web')->get('http://a.test/pengaturan/gelombang?tahun='.$rows['year']->id)
        ->assertOk()->assertDontSee('Gelombang milik B')
        ->assertInertia(fn (Assert $page): Assert => $page->where('selectedYearId', null)->has('waves', 0));
});
