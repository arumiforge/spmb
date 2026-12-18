<?php

declare(strict_types=1);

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
