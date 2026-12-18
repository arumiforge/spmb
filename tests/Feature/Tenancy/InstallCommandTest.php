<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Console\Commands\InstallCommand;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Support\Facades\DB;
use Tests\Support\TestEnvironment;

it('installs into an empty central database and can run again', function (): void {
    $this->withoutCentralTransaction();

    $databases = resolve(SchoolDatabaseManager::class);
    $scratch = TestEnvironment::worker().'_install';
    $original = config('database.connections.central.database');
    $schoolDatabases = array_map(
        $databases->databaseNameFor(...),
        array_keys(InstallCommand::DEMO_SCHOOLS),
    );

    foreach ([$scratch, ...$schoolDatabases] as $database) {
        $databases->drop($database);
    }

    $databases->createEmpty($scratch);
    config(['database.connections.central.database' => $scratch]);
    DB::purge('central');

    try {
        $this->artisan('spmb:install', ['--demo' => true])->assertSuccessful();
        $this->artisan('spmb:install', ['--demo' => true])->assertSuccessful();

        expect(School::query()->orderBy('slug')->pluck('slug')->all())->toBe(['demo-dua', 'demo-satu'])
            ->and(School::query()->where('slug', 'demo-satu')->firstOrFail()->domains()->pluck('host')->all())->toBe(['satu.localhost'])
            ->and(School::query()->where('slug', 'demo-dua')->firstOrFail()->domains()->pluck('host')->all())->toBe(['dua.localhost']);

        foreach ($schoolDatabases as $database) {
            expect($databases->exists($database))->toBeTrue();
        }

        $this->get('http://satu.localhost/_probe')->assertOk()->assertJsonPath('school', 'demo-satu');

        foreach (array_keys(InstallCommand::DEMO_SCHOOLS) as $slug) {
            $demo = School::query()->where('slug', $slug)->firstOrFail();

            expect($demo->execute(static fn (): mixed => resolve(SchoolSettings::class)->get('school.identity.short_name')))
                ->toBe('Sekolah Demo');
        }
    } finally {
        School::forgetCurrent();
        config(['database.connections.central.database' => $original]);
        DB::purge('central');

        foreach ([$scratch, ...$schoolDatabases] as $database) {
            $databases->drop($database);
        }
    }
});
