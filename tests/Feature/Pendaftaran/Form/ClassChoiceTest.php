<?php

declare(strict_types=1);

use App\Modules\Pendaftaran\Form\ClassChoice;
use App\Modules\Pengaturan\Forms\StandardFlow;
use App\Modules\Pengaturan\Models\Flow;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Support\Facades\Date;

require_once __DIR__.'/Support.php';

/**
 * The class choice of the public form (D-115, D-119, D-121): classes, the wave open now in the school's time zone,
 * the method question and the stepper stages.
 */
it('is closed while the school has no academic year or open wave', function (): void {
    formSchool('a', 'umum');
    $props = resolve(ClassChoice::class)->toProps('id');

    expect($props['open'])->toBeFalse()
        ->and($props['academic_year'])->toBeNull()
        ->and($props['waves'])->toBe([])
        ->and(array_column($props['classes'], 'name'))->toBe(['Kelas Reguler']);

    formOpenWave();

    expect(resolve(ClassChoice::class)->toProps('id')['open'])->toBeTrue();
});

it('opens and closes the demo waves at the school\'s local time', function (): void {
    formSchool('a', 'demo');
    $choice = resolve(ClassChoice::class);

    // Wave 1 opens on 2027-01-04 08:00 in the school's time zone (Asia/Jakarta, UTC+7).
    $before = Date::parse('2027-01-04 00:59', 'UTC');
    $after = Date::parse('2027-01-04 01:00', 'UTC');

    expect($choice->openWave($before))->toBeNull()
        ->and($choice->openWave($after)?->number)->toBe(1)
        ->and($choice->toProps('id', $after)['wave'])->toMatchArray(['number' => 1, 'status' => 'open', 'opens_at' => '2027-01-04 08:00'])
        ->and($choice->toProps('en', $before)['waves'][0]['status_label'])->toBe('Not open yet')
        ->and(array_column($choice->toProps('en', $after)['classes'], 'name'))->toContain('Regular class');

    $last = RegistrationWave::query()->ordered()->get()->last();

    expect($choice->openWave($last->closes_at->copy()->addMinute()))->toBeNull()
        ->and($choice->toProps('id', $last->closes_at->copy()->addMinute())['open'])->toBeFalse();
});

it('asks the method only when the school turns the question on', function (): void {
    formSchool('a', 'demo');

    expect(resolve(ClassChoice::class)->toProps('id')['method_question'])->toBeTrue()
        ->and(array_column(resolve(ClassChoice::class)->toProps('id')['methods'], 'value'))->toBe(['mandiri', 'dibantu']);

    resolve(SchoolSettings::class)->set('registration.method_question', false);

    expect(resolve(ClassChoice::class)->asksMethod())->toBeFalse();
});

it('shows the enabled stages of the applicant flow for the stepper', function (): void {
    formSchool('a', 'umum');
    $standard = array_column(resolve(ClassChoice::class)->stages('id'), 'key');

    $stages = StandardFlow::definition()['stages'];

    foreach ($stages as $index => $stage) {
        if ($stage['key'] === 'interview') {
            $stages[$index]['enabled'] = ! $stage['enabled'];
        }
    }

    Flow::query()->updateOrCreate(['key' => StandardFlow::APPLICANT], ['definition' => ['stages' => $stages]]);
    $changed = resolve(ClassChoice::class)->stages('en');

    expect($standard)->toContain('registration')
        ->and(in_array('interview', $standard, true))->not->toBe(in_array('interview', array_column($changed, 'key'), true))
        ->and($changed[0])->toBe(['key' => 'registration', 'label' => 'Fill in the form']);
});
