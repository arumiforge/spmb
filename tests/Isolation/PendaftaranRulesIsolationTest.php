<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Availability\ClosedReason;
use App\Modules\Pendaftaran\Availability\RegistrationAvailability;
use App\Modules\Pendaftaran\Duplicates\DuplicateDetector;
use App\Modules\Pendaftaran\Enums\RegistrationChannel;
use App\Modules\Pendaftaran\Models\Registration;
use App\Modules\Pendaftaran\Models\RegistrationCounter;
use App\Modules\Pendaftaran\Models\Student;
use App\Modules\Pendaftaran\Numbering\RegistrationNumberStrategy;
use App\Modules\Pengaturan\Enums\QuotaMode;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use Illuminate\Support\Facades\DB;
use Tests\Support\Applicants;

/**
 * The registration rules of stage R11 (number counters, the duplicate hint and the closing rules with wave quotas)
 * only read and change the rows of the current school: school B's counters, applicants and quota use never show up
 * in school A's results, and the same NIK gives a different blind index in each school.
 */

/**
 * @param  array<string, mixed>  $wave
 * @return array{wave: RegistrationWave, class: ClassType}
 */
function rulesSchoolRows(array $wave = []): array
{
    $year = AcademicYear::factory()->forStartYear(2027)->current()->create();
    $class = ClassType::factory()->create(['code' => 1]);

    return [
        'wave' => RegistrationWave::factory()->number(1)->for($year, 'academicYear')->create($wave),
        'class' => $class,
    ];
}

/**
 * @param  array{wave: RegistrationWave, class: ClassType}  $rows
 */
function rulesApplicant(array $rows, string $nik): Registration
{
    return Applicants::registration(
        ['nik' => $nik, 'nisn' => null, 'full_name' => 'Ahmad Fauzi', 'birth_date' => '2014-05-01'],
        ['channel' => RegistrationChannel::Public],
        $rows['wave'],
        $rows['class'],
    );
}

function rulesNumber(RegistrationWave $wave, ClassType $class): string
{
    return DB::connection('tenant')->transaction(
        fn (): string => resolve(RegistrationNumberStrategy::class)->allocate($wave, $class)->number,
    );
}

it('keeps a number counter per school', function (): void {
    school('b');
    $b = rulesSchoolRows();
    foreach (range(1, 3) as $ignored) {
        rulesNumber($b['wave'], $b['class']);
    }

    school('a');
    $a = rulesSchoolRows();

    expect(rulesNumber($a['wave'], $a['class']))->toBe('PMB-2027-0001')
        ->and(RegistrationCounter::query()->sole()->last_number)->toBe(1);

    school('b');
    expect(RegistrationCounter::query()->sole()->last_number)->toBe(3)
        ->and(rulesNumber($b['wave'], $b['class']))->toBe('PMB-2027-0004');
});

it('gives the same NIK a different blind index in each school', function (): void {
    school('b');
    rulesApplicant(rulesSchoolRows(), '3300000000000077');
    $indexB = Student::query()->sole()->nik_bidx;

    school('a');
    rulesApplicant(rulesSchoolRows(), '3300000000000077');
    $indexA = Student::query()->sole()->nik_bidx;

    expect($indexA)->not->toBeNull()->not->toBe($indexB);
});

it('never finds another school\'s applicant as a duplicate', function (): void {
    school('b');
    rulesApplicant(rulesSchoolRows(), '3300000000000077');

    school('a');
    $a = rulesSchoolRows();
    $applicant = ['nik' => '3300000000000077', 'full_name' => 'Ahmad Fauzi', 'birth_date' => '2014-05-01'];
    $year = $a['wave']->academicYear;

    expect(resolve(DuplicateDetector::class)->find($applicant, $year)->isPossibleDuplicate())->toBeFalse();

    $registrationA = rulesApplicant($a, '3300000000000077');

    expect(resolve(DuplicateDetector::class)->find($applicant, $year)->registrationIds)->toBe([$registrationA->id]);
});

it('counts wave quotas from the current school only', function (): void {
    school('b');
    $b = rulesSchoolRows(['quota_mode' => QuotaMode::Close, 'quota' => 1]);
    rulesApplicant($b, '3300000000000077');
    expect(resolve(RegistrationAvailability::class)->check()->reason)->toBe(ClosedReason::WaveFull);

    school('a');
    $a = rulesSchoolRows(['quota_mode' => QuotaMode::Close, 'quota' => 1]);
    $result = resolve(RegistrationAvailability::class)->check();

    expect($result->open)->toBeTrue()
        ->and($result->wave?->is($a['wave']))->toBeTrue()
        ->and(resolve(RegistrationAvailability::class)->isFull($a['wave']))->toBeFalse();
});
