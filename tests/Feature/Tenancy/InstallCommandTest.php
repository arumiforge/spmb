<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Console\Commands\InstallCommand;
use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Support\Facades\DB;
use Tests\Support\TestEnvironment;

it('installs into an empty central database and can run again', function (): void {
    $this->withoutCentralTransaction();

    $databases = app(SchoolDatabaseManager::class);
    $scratch = TestEnvironment::worker().'_install';
    $original = config('database.connections.central.database');
    $schoolDatabases = array_map(
        static fn (string $slug): string => $databases->databaseNameFor($slug),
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
    } finally {
        School::forgetCurrent();
        config(['database.connections.central.database' => $original]);
        DB::purge('central');

        foreach ([$scratch, ...$schoolDatabases] as $database) {
            $databases->drop($database);
        }
    }
});
