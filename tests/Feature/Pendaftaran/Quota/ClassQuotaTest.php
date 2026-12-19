<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Enums\RegistrationStatus;
use App\Modules\Pendaftaran\Form\ClassChoice;
use App\Modules\Pendaftaran\Quota\ClassQuota;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Support\Facades\DB;
use Tests\Support\Applicants;

require_once __DIR__.'/../Form/Support.php';

/**
 * The optional class quota (D-255, R7-2): registrations of the class in one academic year count, except cancelled
 * and deleted ones; a class without a quota is never full; the submit's check runs with the class row locked.
 */
function quotaWave(AcademicYear $year): RegistrationWave
{
    $number = (int) RegistrationWave::withTrashed()->where('academic_year_id', $year->id)->max('number') + 1;

    return RegistrationWave::factory()->number($number)->for($year, 'academicYear')->create();
}

it('is full once the class\'s registrations of the year reach its quota, without cancelled or deleted ones', function (): void {
    school('a');
    $year = AcademicYear::factory()->current()->create();
    $other = AcademicYear::factory()->create();
    $wave = quotaWave($year);
    $limited = ClassType::factory()->create(['quota' => 2]);
    $open = ClassType::factory()->create(['quota' => null]);
    $quota = resolve(ClassQuota::class);

    Applicants::registration(['nik' => null, 'nisn' => null], [], $wave, $limited);
    Applicants::registration(['nik' => null, 'nisn' => null], ['status' => RegistrationStatus::Cancelled], $wave, $limited);
    Applicants::registration(['nik' => null, 'nisn' => null], [], $wave, $limited)->delete();
    Applicants::registration(['nik' => null, 'nisn' => null], [], quotaWave($other), $limited);
    Applicants::registration(['nik' => null, 'nisn' => null], [], $wave, $open);

    expect($quota->isFull($limited, $year))->toBeFalse()
        ->and($quota->fullClassIds($year))->toBe([]);

    Applicants::registration(['nik' => null, 'nisn' => null], [], $wave, $limited);

    expect($quota->isFull($limited, $year))->toBeTrue()
        ->and($quota->isFull($limited, $other->id))->toBeFalse()
        ->and($quota->isFull($open, $year))->toBeFalse()
        ->and($quota->fullClassIds($year))->toBe([$limited->id])
        ->and($quota->fullClassIds($other))->toBe([]);
});

it('checks with the class row locked and only inside a transaction', function (): void {
    school('a');
    $year = AcademicYear::factory()->current()->create();
    $class = ClassType::factory()->create(['quota' => 1]);
    Applicants::registration(['nik' => null, 'nisn' => null], [], quotaWave($year), $class);
    $quota = resolve(ClassQuota::class);

    expect(DB::connection('tenant')->transaction(static fn (): bool => $quota->lockAndCheck($class, $year)))->toBeTrue()
        ->and(static fn () => $quota->lockAndCheck($class, $year))->toThrow(LogicException::class);
});

it('marks full classes in the class choice of the current year', function (): void {
    formSchool('a', 'umum');
    $wave = formOpenWave();
    $class = ClassType::query()->ordered()->firstOrFail();
    $class->update(['quota' => 1]);

    expect(array_column(resolve(ClassChoice::class)->toProps('id')['classes'], 'full'))->toBe([false]);

    Applicants::registration(['nik' => null, 'nisn' => null], [], $wave, $class);

    expect(array_column(resolve(ClassChoice::class)->toProps('id')['classes'], 'full'))->toBe([true])
        ->and(resolve(ClassChoice::class)->fullClassIds())->toBe([$class->id]);
});
