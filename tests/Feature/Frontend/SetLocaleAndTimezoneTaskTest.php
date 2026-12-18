<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Tenancy\Tasks\SetLocaleAndTimezoneTask;

it('switches to Indonesian for a school and restores the platform values afterwards', function (): void {
    config(['app.locale' => 'en', 'app.display_timezone' => 'UTC']);
    app()->setLocale('en');
    $task = new SetLocaleAndTimezoneTask;

    $task->makeCurrent(school('a', makeCurrent: false));

    expect(app()->getLocale())->toBe('id')
        ->and(config('app.display_timezone'))->toBe('Asia/Jakarta');

    $task->forgetCurrent();

    expect(app()->getLocale())->toBe('en')
        ->and(config('app.display_timezone'))->toBe('UTC');
});

it('makes a school page Indonesian whatever the platform language', function (): void {
    $this->withoutVite();
    school('a', makeCurrent: false);

    $this->get('http://a.test/demo/dasbor')->assertOk()->assertSee('<html lang="id"', false);
});

it('shows dates in the school\'s own time zone while it is current', function (): void {
    config(['app.display_timezone' => 'UTC']);
    schoolSetting('a', 'school.timezone', 'Asia/Makassar');
    $b = school('b', makeCurrent: false);

    school('a');
    expect(config('app.display_timezone'))->toBe('Asia/Makassar')
        ->and(app()->getLocale())->toBe('id');

    $b->makeCurrent();
    expect(config('app.display_timezone'))->toBe('Asia/Jakarta');

    School::forgetCurrent();
    expect(config('app.display_timezone'))->toBe('UTC');
});
