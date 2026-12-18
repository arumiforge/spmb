<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Availability\ClosedReason;
use App\Modules\Pendaftaran\Models\RegistrationCounter;
use App\Modules\Pendaftaran\Numbering\NumberAllocation;
use App\Modules\Pendaftaran\Numbering\PatternNumberStrategy;
use App\Modules\Pendaftaran\Numbering\RegistrationNumbersExhausted;
use App\Modules\Pendaftaran\Numbering\RegistrationNumberStrategy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    school('a');
});

function numberingWave(int $startYear = 2027, int $number = 1): RegistrationWave
{
    $year = AcademicYear::query()->where('code', sprintf('%d/%d', $startYear, $startYear + 1))->first()
        ?? AcademicYear::factory()->forStartYear($startYear)->create(['is_current' => ! AcademicYear::current() instanceof AcademicYear]);

    return RegistrationWave::factory()->number($number)->for($year, 'academicYear')->create();
}

function numberingClass(int $code = 1): ClassType
{
    return ClassType::query()->where('code', $code)->first() ?? ClassType::factory()->create(['code' => $code]);
}

function allocateNumber(RegistrationWave $wave, ClassType $classType): NumberAllocation
{
    return DB::connection('tenant')->transaction(
        fn (): NumberAllocation => resolve(RegistrationNumberStrategy::class)->allocate($wave, $classType),
    );
}

it('binds the pattern strategy', function (): void {
    expect(resolve(RegistrationNumberStrategy::class))->toBeInstanceOf(PatternNumberStrategy::class);
});

it('formats every token of the pattern', function (string $format, string $expected): void {
    resolve(SchoolSettings::class)->set('registration.number.format', $format);

    expect(allocateNumber(numberingWave(2027, 2), numberingClass(3))->number)->toBe($expected);
})->with([
    'default' => ['PMB-{YEAR}-{0000}', 'PMB-2027-0001'],
    'short year' => ['{YY}{000}', '27001'],
    'wave' => ['G{G}-{00}', 'G2-01'],
    'class' => ['K{K}/{000000}', 'K3/000001'],
    'all tokens' => ['{YEAR}.{YY}.{G}.{K}.{NNN}', '2027.27.2.3.001'],
    'letters counter' => ['{K}{G}{NNNN}', '320001'],
    'counter only' => ['{00}', '01'],
]);

it('returns the counter, scope and frozen wave and class values', function (): void {
    $wave = numberingWave(2027, 2);
    $first = allocateNumber($wave, numberingClass(3));
    $second = allocateNumber($wave, numberingClass(4));

    expect($first->counter)->toBe(1)
        ->and($second->counter)->toBe(2)
        ->and($second->number)->toBe('PMB-2027-0002')
        ->and($first->scope)->toBe('year:'.$wave->academic_year_id)
        ->and($first->waveNumber)->toBe(2)
        ->and($first->classCode)->toBe(3)
        ->and($second->classCode)->toBe(4)
        ->and(RegistrationCounter::query()->find('year:'.$wave->academic_year_id)?->last_number)->toBe(2);
});

it('counts each academic year on its own', function (): void {
    resolve(SchoolSettings::class)->set('registration.number.format', '{YY}-{G}{K}-{000}');
    $current = numberingWave(2027);
    $next = numberingWave(2028);
    $class = numberingClass(1);

    allocateNumber($current, $class);
    allocateNumber($current, $class);

    expect(allocateNumber($current, $class)->number)->toBe('27-11-003')
        ->and(allocateNumber($next, $class)->number)->toBe('28-11-001')
        ->and(allocateNumber($next, $class)->scope)->toBe('year:'.$next->academic_year_id);
});

it('keeps one counter across years when numbers never restart', function (): void {
    resolve(SchoolSettings::class)->set('registration.number.scope', 'all');
    resolve(SchoolSettings::class)->set('registration.number.format', '{YEAR}/{0000}');
    $class = numberingClass(1);

    expect(allocateNumber(numberingWave(2027), $class)->number)->toBe('2027/0001')
        ->and(allocateNumber(numberingWave(2028), $class)->number)->toBe('2028/0002')
        ->and(allocateNumber(numberingWave(2028, 2), $class)->scope)->toBe('all')
        ->and(RegistrationCounter::query()->count())->toBe(1);
});

it('uses one counter for every wave and class of a year', function (): void {
    resolve(SchoolSettings::class)->set('registration.number.format', '{G}{K}{000}');
    $first = numberingWave(2027, 1);
    $second = numberingWave(2027, 2);

    expect(allocateNumber($first, numberingClass(1))->number)->toBe('11001')
        ->and(allocateNumber($second, numberingClass(2))->number)->toBe('22002')
        ->and(allocateNumber($first, numberingClass(2))->number)->toBe('12003');
});

it('gives the number back when the submit transaction rolls back', function (): void {
    $wave = numberingWave();
    $class = numberingClass();

    try {
        DB::connection('tenant')->transaction(function () use ($wave, $class): void {
            resolve(RegistrationNumberStrategy::class)->allocate($wave, $class);

            throw new RuntimeException('submit failed');
        });
    } catch (RuntimeException) {
        // the failed submit
    }

    expect(allocateNumber($wave, $class)->number)->toBe('PMB-2027-0001');
});

it('refuses to issue a number outside a transaction', function (): void {
    resolve(RegistrationNumberStrategy::class)->allocate(numberingWave(), numberingClass());
})->throws(LogicException::class);

it('stops at the last number the pattern can print', function (): void {
    resolve(SchoolSettings::class)->set('registration.number.format', 'A-{00}');
    $wave = numberingWave();
    $class = numberingClass();
    $strategy = resolve(RegistrationNumberStrategy::class);
    RegistrationCounter::query()->create(['scope' => 'year:'.$wave->academic_year_id, 'last_number' => 98]);

    expect($strategy->hasNext($wave->academicYear))->toBeTrue()
        ->and(allocateNumber($wave, $class)->number)->toBe('A-99')
        ->and($strategy->hasNext($wave->academicYear))->toBeFalse();

    try {
        allocateNumber($wave, $class);
        $this->fail('The 100th number does not fit two digits.');
    } catch (RegistrationNumbersExhausted $exhausted) {
        expect($exhausted->closedReason())->toBe(ClosedReason::NumbersExhausted)
            ->and($exhausted->maximum)->toBe(99)
            ->and(RegistrationCounter::query()->find('year:'.$wave->academic_year_id)?->last_number)->toBe(99);
    }

    // Staff widen the pattern: numbering goes on.
    resolve(SchoolSettings::class)->set('registration.number.format', 'A-{000}');

    expect($strategy->hasNext($wave->academicYear))->toBeTrue()
        ->and(allocateNumber($wave, $class)->number)->toBe('A-100');
});

it('has a next number while no counter row exists', function (): void {
    expect(resolve(RegistrationNumberStrategy::class)->hasNext(numberingWave()->academicYear))->toBeTrue();
});
