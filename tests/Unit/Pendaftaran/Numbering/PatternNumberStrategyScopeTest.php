<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Numbering\PatternNumberStrategy;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Platform\Settings\Contracts\SchoolSettings;

function patternStrategy(string $scope = 'academic_year'): PatternNumberStrategy
{
    $settings = Mockery::mock(SchoolSettings::class);
    $settings->allows('get')->with('registration.number.scope')->andReturn($scope);

    return new PatternNumberStrategy($settings);
}

it('knows the largest counter value of a pattern', function (string $format, int $maximum): void {
    expect(patternStrategy()->maximum($format))->toBe($maximum);
})->with([
    'two zeros' => ['A-{00}', 99],
    'four zeros' => ['PMB-{YEAR}-{0000}', 9999],
    'six zeros' => ['{000000}', 999999],
    'letters' => ['{YY}{G}{K}{NNN}', 999],
    'no counter' => ['{YEAR}', 0],
]);

it('names the counter scope from the school setting', function (string $setting, string $scope): void {
    $year = (new AcademicYear)->forceFill(['id' => 7]);

    expect(patternStrategy($setting)->scope($year))->toBe($scope);
})->with([
    'per academic year' => ['academic_year', 'year:7'],
    'never restarts' => ['all', 'all'],
    'unknown value' => ['', 'year:7'],
]);
