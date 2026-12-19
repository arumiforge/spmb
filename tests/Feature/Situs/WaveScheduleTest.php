<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\Flow;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Situs\Data\BerandaKeyDateData;
use App\Modules\Situs\Data\WaveData;
use App\Modules\Situs\Data\WaveStageData;
use App\Modules\Situs\Support\WaveSchedule;
use App\Platform\Modules\ModuleManager;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-10 03:00:00', 'UTC'));
});

/** @return array<string, string> stage key => state */
function stageStates(array $stages): array
{
    return array_column(array_map(static fn (WaveStageData $stage): array => [$stage->key, $stage->state], $stages), 1, 0);
}

it('lists the active waves of the current year with their state, in order', function (): void {
    school('a');
    $year = AcademicYear::factory()->current()->forStartYear(2027)->create();
    $other = AcademicYear::factory()->forStartYear(2026)->create();
    RegistrationWave::factory()->for($year)->number(3)->between('2027-03-01 01:00:00', '2027-03-31 16:59:00')->create();
    RegistrationWave::factory()->for($year)->number(1)->between('2026-11-01 01:00:00', '2026-11-30 16:59:00')->create();
    RegistrationWave::factory()->for($year)->number(2)->between('2027-01-01 01:00:00', '2027-01-31 16:59:00')->create();
    RegistrationWave::factory()->for($year)->number(4)->create(['is_active' => false]);
    RegistrationWave::factory()->for($other)->number(1)->create();

    $waves = resolve(WaveSchedule::class)->waves(locale: 'id');

    expect(array_map(static fn (WaveData $wave): string => $wave->name, $waves))->toBe(['Gelombang 1', 'Gelombang 2', 'Gelombang 3'])
        ->and(array_map(static fn (WaveData $wave): string => $wave->state, $waves))->toBe(['finished', 'open', 'upcoming']);
});

it('returns nothing without a current academic year', function (): void {
    school('a');

    expect(resolve(WaveSchedule::class)->waves())->toBe([])
        ->and(resolve(WaveSchedule::class)->year())->toBeNull();
});

it('formats dates in the school time zone and the page language', function (string $zone, string $locale, string $date, string $time): void {
    schoolSetting('a', 'school.timezone', $zone);
    school('a');

    $moment = resolve(WaveSchedule::class)->moment(CarbonImmutable::parse('2027-01-31 16:30:00', 'UTC'), $locale);

    expect($moment->date)->toBe($date)
        ->and($moment->time)->toBe($time);
})->with([
    'WIB, Indonesian' => ['Asia/Jakarta', 'id', 'Minggu, 31 Januari 2027', '23.30 WIB'],
    'WITA, Indonesian' => ['Asia/Makassar', 'id', 'Senin, 1 Februari 2027', '00.30 WITA'],
    'WIT, English' => ['Asia/Jayapura', 'en', 'Monday, 1 February 2027', '01:30 WIT'],
    'WIB, Arabic' => ['Asia/Jakarta', 'ar', 'الأحد، 31 يناير 2027', '23:30 WIB'],
]);

it('marks each stage past, current, upcoming or unscheduled', function (): void {
    school('a');
    $year = AcademicYear::factory()->current()->forStartYear(2027)->create();
    RegistrationWave::factory()->for($year)->between('2027-01-01 01:00:00', '2027-01-31 16:59:00')->create([
        'announcement_at' => '2027-02-05 02:00:00',
        'test_schedule_pending' => true,
    ]);

    $stages = resolve(WaveSchedule::class)->waves(locale: 'id')[0]->stages;

    expect(stageStates($stages))->toBe([
        'registration' => 'current',
        'test' => 'unscheduled',
        'announcement' => 'upcoming',
        'reregistration' => 'unscheduled',
    ]);

    $this->travelTo(CarbonImmutable::parse('2027-02-05 15:00:00', 'UTC'));
    expect(stageStates(resolve(WaveSchedule::class)->waves(locale: 'id')[0]->stages))
        ->toMatchArray(['registration' => 'past', 'announcement' => 'current']);

    $this->travelTo(CarbonImmutable::parse('2027-02-05 17:30:00', 'UTC'));
    expect(stageStates(resolve(WaveSchedule::class)->waves(locale: 'id')[0]->stages))
        ->toMatchArray(['announcement' => 'past']);
});

it('leaves out the stages the school switched off in its flow', function (): void {
    school('a');
    $definition = StandardFlow::definition();

    foreach ($definition['stages'] as $index => $stage) {
        if (in_array($stage['key'], ['test', 'reregistration'], true)) {
            $definition['stages'][$index]['enabled'] = false;
        }
    }

    Flow::factory()->create(['definition' => $definition]);
    $year = AcademicYear::factory()->current()->forStartYear(2027)->create();
    RegistrationWave::factory()->for($year)->create(['test_schedule_pending' => true]);

    expect(array_keys(stageStates(resolve(WaveSchedule::class)->waves()[0]->stages)))
        ->toBe(['registration', 'announcement']);
});

it('shows the quota only when it is set', function (?int $quota, ?int $shown): void {
    school('a');
    $year = AcademicYear::factory()->current()->forStartYear(2027)->create();
    RegistrationWave::factory()->for($year)->create(['quota' => $quota]);

    expect(resolve(WaveSchedule::class)->waves()[0]->quota)->toBe($shown);
})->with([[null, null], [0, null], [90, 90]]);

it('lists the coming dates soonest first, without past ones', function (): void {
    school('a');
    $year = AcademicYear::factory()->current()->forStartYear(2027)->create();
    RegistrationWave::factory()->for($year)->number(1)->between('2027-01-01 01:00:00', '2027-01-31 16:59:00')
        ->create(['announcement_at' => '2027-02-05 02:00:00', 'reregistration_starts_at' => '2027-02-08 01:00:00']);
    RegistrationWave::factory()->for($year)->number(2)->between('2027-02-01 01:00:00', '2027-02-28 16:59:00')->create();
    $schedule = resolve(WaveSchedule::class);

    $dates = $schedule->keyDates($schedule->waves(locale: 'id'), limit: 10);

    expect(array_map(static fn (BerandaKeyDateData $date): string => $date->key.':'.$date->wave, $dates))->toBe([
        'closes:Gelombang 1',
        'opens:Gelombang 2',
        'announcement:Gelombang 1',
        'reregistration:Gelombang 1',
        'closes:Gelombang 2',
    ])->and($schedule->keyDates($schedule->waves()))->toHaveCount(WaveSchedule::KEY_DATES);
});

it('links to the requirements and the schedule only while Situs is on', function (): void {
    school('a');
    $schedule = resolve(WaveSchedule::class);

    expect($schedule->links('ar')->toArray())->toBe(['register' => '/ar/daftar', 'requirements' => '/ar/persyaratan', 'schedule' => '/ar/jadwal']);

    resolve(ModuleManager::class)->disable('situs');

    expect($schedule->links('id')->toArray())->toBe(['register' => '/daftar', 'requirements' => null, 'schedule' => null]);
});
