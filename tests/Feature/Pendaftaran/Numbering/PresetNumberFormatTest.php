<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Models\RegistrationCounter;
use App\Modules\Pendaftaran\Numbering\NumberAllocation;
use App\Modules\Pendaftaran\Numbering\RegistrationNumberStrategy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\ClassType;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Pengaturan\Support\NumberPattern;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Form/Support.php';

/**
 * Registration numbers with each preset's own format and scope (R11, D-107, D-108): the first number of a year, the
 * counter going on across waves and classes of that year, and starting again in the next year.
 */

/** A wave of the academic year starting in `$startYear`, made when the preset has none. */
function presetNumberWave(int $startYear): RegistrationWave
{
    $year = AcademicYear::query()->where('code', sprintf('%d/%d', $startYear, $startYear + 1))->first()
        ?? AcademicYear::factory()->forStartYear($startYear)->create(['is_current' => ! AcademicYear::current() instanceof AcademicYear]);

    return RegistrationWave::query()->where('academic_year_id', $year->id)->orderBy('number')->first()
        ?? RegistrationWave::factory()->for($year, 'academicYear')->number(1)->create();
}

function presetNumber(RegistrationWave $wave, ClassType $class): NumberAllocation
{
    return DB::connection('tenant')->transaction(
        static fn (): NumberAllocation => resolve(RegistrationNumberStrategy::class)->allocate($wave, $class),
    );
}

it('numbers registrations in the preset format, per academic year', function (string $preset, string $first, string $second, string $nextYear): void {
    formSchool('a', $preset);

    $settings = resolve(SchoolSettings::class);
    $format = (string) $settings->get('registration.number.format');
    $classes = ClassType::query()->ordered()->get();
    $wave = presetNumberWave(2027);
    $later = RegistrationWave::factory()->for($wave->academicYear, 'academicYear')
        ->number((int) RegistrationWave::query()->where('academic_year_id', $wave->academic_year_id)->max('number') + 1)
        ->create();

    expect($settings->get('registration.number.scope'))->toBe('academic_year')
        ->and($classes)->not->toBeEmpty();

    $one = presetNumber($wave, $classes->first());
    $two = presetNumber($later, $classes->last());
    $three = presetNumber(presetNumberWave(2028), $classes->first());

    expect($one->number)->toBe($first)
        ->and($one->number)->toBe(NumberPattern::format($format, 2027, $wave->number, (int) $classes->first()->code, 1))
        ->and($two->number)->toBe($second)
        ->and($two->counter)->toBe(2)
        ->and($two->scope)->toBe($one->scope)
        ->and($one->scope)->toBe('year:'.$wave->academic_year_id)
        ->and($three->number)->toBe($nextYear)
        ->and($three->counter)->toBe(1)
        ->and($three->scope)->not->toBe($one->scope)
        ->and(RegistrationCounter::query()->count())->toBe(2);
})->with([
    'umum' => ['umum', 'PMB-2027-0001', 'PMB-2027-0002', 'PMB-2028-0001'],
    'demo' => ['demo', 'DEMO-2027-0001', 'DEMO-2027-0002', 'DEMO-2028-0001'],
]);

it('keeps one counter for every year when the scope is the whole school', function (string $preset): void {
    formSchool('a', $preset);
    resolve(SchoolSettings::class)->set('registration.number.scope', 'all');

    $class = ClassType::query()->ordered()->firstOrFail();
    $first = presetNumber(presetNumberWave(2027), $class);
    $next = presetNumber(presetNumberWave(2028), $class);

    expect($first->scope)->toBe('all')
        ->and($next->counter)->toBe(2)
        ->and($next->number)->toEndWith('-2028-0002');
})->with(['umum', 'demo']);
