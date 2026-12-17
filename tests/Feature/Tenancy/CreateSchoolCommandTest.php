<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Tenancy\Models\IsolationProbe;
use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Support\Facades\DB;

it('creates a school with its database, migrations and domains', function (): void {
    $databases = resolve(SchoolDatabaseManager::class);
    $database = $databases->databaseNameFor('cmd-baru');
    $databases->drop($database);

    try {
        $this->artisan('spmb:school:create', [
            'slug' => 'cmd-baru',
            'name' => 'Sekolah Baru',
            '--domain' => ['Baru.Test', 'www.baru.test'],
        ])
            ->expectsOutputToContain('School [cmd-baru] created')
            ->expectsOutputToContain('Invite Super Admin: TODO R5')
            ->assertSuccessful();

        $school = School::query()->where('slug', 'cmd-baru')->firstOrFail();

        expect($school->database_name)->toBe($database)
            ->and($school->isActive())->toBeTrue()
            ->and($school->domains()->orderBy('host')->pluck('is_primary', 'host')->all())
            ->toBe(['baru.test' => true, 'www.baru.test' => false])
            ->and($databases->exists($database))->toBeTrue();

        $school->makeCurrent();

        expect(DB::connection('tenant')->table('migrations')->count())->toBeGreaterThan(0)
            ->and(IsolationProbe::query()->count())->toBe(0);
    } finally {
        School::forgetCurrent();
        $databases->drop($database);
    }
});

it('refuses an invalid slug', function (): void {
    $this->artisan('spmb:school:create', ['slug' => 'Bad_Slug', 'name' => 'X'])
        ->expectsOutputToContain('Invalid slug')
        ->assertFailed();
});

it('refuses a slug that already exists', function (): void {
    school('a', makeCurrent: false);

    $this->artisan('spmb:school:create', ['slug' => 'a', 'name' => 'Lagi'])
        ->expectsOutputToContain('already exists')
        ->assertFailed();
});

it('refuses a host that already belongs to a school', function (): void {
    school('a', makeCurrent: false);

    $this->artisan('spmb:school:create', ['slug' => 'lain', 'name' => 'Lain', '--domain' => ['a.test']])
        ->expectsOutputToContain('already belongs')
        ->assertFailed();
});
