<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Platform\Presets\PresetApplier;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Tenancy\SchoolDatabaseManager;
use Tests\Support\Presets\PresetFiles;

function commandSetting(School $school, string $key): mixed
{
    return $school->execute(static fn (): mixed => resolve(SchoolSettings::class)->get($key));
}

it('applies a preset to the named schools and prints a summary', function (): void {
    $school = school('a', makeCurrent: false);
    $other = school('b', makeCurrent: false);

    $this->artisan('spmb:preset:apply', ['preset' => 'demo', '--school' => ['a']])
        ->expectsOutputToContain('Preset [demo] (database/presets/demo/preset.json), mode: add missing only.')
        ->expectsOutputToContain('Overwritten')
        ->assertSuccessful();

    expect(commandSetting($school, 'school.identity.short_name'))->toBe('Sekolah Demo')
        ->and(commandSetting($school, PresetApplier::WEBHOOK_SECRET))->toBeString()
        ->and(commandSetting($other, PresetApplier::WEBHOOK_SECRET))->toBeNull();
});

it('applies to every school with --all and lets the file win with --overwrite', function (): void {
    $schools = [school('a', makeCurrent: false), school('b', makeCurrent: false)];
    $schools[0]->execute(static fn () => resolve(SchoolSettings::class)->set('school.identity.short_name', 'Milik Sekolah'));

    $this->artisan('spmb:preset:apply', ['preset' => 'demo', '--all' => true])->assertSuccessful();

    expect(commandSetting($schools[0], 'school.identity.short_name'))->toBe('Milik Sekolah')
        ->and(commandSetting($schools[1], 'school.identity.short_name'))->toBe('Sekolah Demo');

    $this->artisan('spmb:preset:apply', ['preset' => 'demo', '--all' => true, '--overwrite' => true, '-v' => true])
        ->expectsOutputToContain('mode: overwrite.')
        ->expectsOutputToContain('overwritten: school.identity.short_name')
        ->assertSuccessful();

    expect(commandSetting($schools[0], 'school.identity.short_name'))->toBe('Sekolah Demo');
});

it('writes nothing with --dry-run', function (): void {
    $school = school('a', makeCurrent: false);

    $this->artisan('spmb:preset:apply', ['preset' => 'umum', '--school' => ['a'], '--dry-run' => true])
        ->expectsOutputToContain('dry run: nothing is written')
        ->assertSuccessful();

    expect($school->execute(static fn (): bool => resolve(SchoolSettings::class)->has('school.timezone')))->toBeFalse();
});

it('needs exactly one way to name the schools', function (array $options): void {
    $this->artisan('spmb:preset:apply', ['preset' => 'umum', ...$options])
        ->expectsOutputToContain('--school=<slug>, or use --all (not both)')
        ->assertFailed();
})->with([
    'neither' => [[]],
    'both' => [['--school' => ['a'], '--all' => true]],
]);

it('refuses unknown schools before applying anything', function (): void {
    $school = school('a', makeCurrent: false);

    $this->artisan('spmb:preset:apply', ['preset' => 'umum', '--school' => ['a', 'tidak-ada']])
        ->expectsOutputToContain('Unknown school slug(s): tidak-ada.')
        ->assertFailed();

    expect($school->execute(static fn (): bool => resolve(SchoolSettings::class)->has('school.timezone')))->toBeFalse();
});

it('names the file and the key of an invalid preset', function (): void {
    school('a', makeCurrent: false);
    $path = PresetFiles::write(['version' => 1, 'settings' => ['school.tidak_ada' => 1]]);

    $this->artisan('spmb:preset:apply', ['preset' => $path, '--school' => ['a']])
        ->expectsOutputToContain("Preset file [{$path}], key [settings.school.tidak_ada]: unknown setting")
        ->assertFailed();
});

it('creates a school with a preset', function (): void {
    $databases = resolve(SchoolDatabaseManager::class);
    $database = $databases->databaseNameFor('cmd-preset');
    $databases->drop($database);

    try {
        $this->artisan('spmb:school:create', ['slug' => 'cmd-preset', 'name' => 'Sekolah Uji', '--preset' => 'umum'])
            ->expectsOutputToContain('School [cmd-preset] created')
            ->expectsOutputToContain('Preset [umum]')
            ->assertSuccessful();

        $school = School::query()->where('slug', 'cmd-preset')->firstOrFail();

        expect(commandSetting($school, 'registration.number.format'))->toBe('PMB-{YEAR}-{0000}')
            ->and(commandSetting($school, PresetApplier::WEBHOOK_SECRET))->toBeString();
    } finally {
        School::forgetCurrent();
        $databases->drop($database);
    }
});

it('refuses an invalid preset before creating the school', function (): void {
    $this->artisan('spmb:school:create', ['slug' => 'cmd-preset', 'name' => 'Sekolah Uji', '--preset' => 'tidak-ada'])
        ->expectsOutputToContain('Preset [tidak-ada] not found')
        ->assertFailed();

    expect(School::query()->where('slug', 'cmd-preset')->exists())->toBeFalse();
});
