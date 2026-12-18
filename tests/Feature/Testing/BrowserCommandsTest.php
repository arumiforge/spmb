<?php

declare(strict_types=1);

use App\Central\Models\School;

/*
 * The testing-only commands of the browser test harness (tests/Browser, D-210).
 */

it('refuses to reset databases that are not browser test databases', function (): void {
    $central = config()->string('database.connections.central.database');

    $this->artisan('spmb:testing:browser-setup')
        ->expectsOutputToContain('Refusing to reset ['.$central.']')
        ->assertFailed();
});

it('refuses to reset outside the testing environment', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $this->artisan('spmb:testing:browser-setup')
        ->expectsOutputToContain('runs only with APP_ENV=testing')
        ->assertFailed();

    $this->artisan('spmb:testing:fixture', ['fixture' => 'demo-schools'])
        ->expectsOutputToContain('runs only with APP_ENV=testing')
        ->assertFailed();
});

it('runs a fixture inside the school it names and prints JSON', function (): void {
    school('a', makeCurrent: false);
    school('b', makeCurrent: false);

    $this->artisan('spmb:testing:fixture', ['fixture' => 'current-school', '--school' => 'a'])
        ->expectsOutputToContain('"slug":"a"')
        ->assertSuccessful();

    expect(School::current())->toBeNull();
});

it('runs a central fixture without a school', function (): void {
    school('a', makeCurrent: false);

    $this->artisan('spmb:testing:fixture', ['fixture' => 'demo-schools'])
        ->expectsOutputToContain('"slug":"a"')
        ->assertSuccessful();
});

it('rejects unknown fixtures, bad names, bad data and unknown schools', function (array $arguments, string $message): void {
    $this->artisan('spmb:testing:fixture', $arguments)
        ->expectsOutputToContain($message)
        ->assertFailed();
})->with([
    'unknown fixture' => [['fixture' => 'tidak-ada'], 'Unknown fixture [tidak-ada]'],
    'bad name' => [['fixture' => '../Evil'], 'Invalid fixture name'],
    'bad data' => [['fixture' => 'demo-schools', '--data' => '{'], 'Invalid --data JSON'],
    'data not an object' => [['fixture' => 'demo-schools', '--data' => '1'], '--data must be a JSON object'],
    'unknown school' => [['fixture' => 'current-school', '--school' => 'tidak-ada'], 'Unknown school [tidak-ada]'],
]);
