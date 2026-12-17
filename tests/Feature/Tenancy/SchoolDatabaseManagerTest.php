<?php

declare(strict_types=1);

use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Support\TestEnvironment;

it('derives the school database name from the slug', function (): void {
    $databases = resolve(SchoolDatabaseManager::class);

    expect($databases->databaseNameFor('demo-satu'))->toBe(TestEnvironment::worker().'_s_demo_satu');
});

it('rejects unsafe slugs and database names', function (string $name): void {
    expect(fn (): string => SchoolDatabaseManager::validateName($name))->toThrow(InvalidArgumentException::class);
})->with(['Upper', 'a-b', 'a"; DROP DATABASE x; --', '', str_repeat('a', 64)]);

it('rejects invalid slugs', function (string $slug): void {
    expect(SchoolDatabaseManager::isValidSlug($slug))->toBeFalse();
})->with(['Demo', 'demo_satu', '-demo', 'demo-', 'demo--satu', str_repeat('a', 41)]);

it('clones the migrated template into a school database and drops it', function (): void {
    $databases = resolve(SchoolDatabaseManager::class);
    $name = TestEnvironment::worker().'_s_manager';
    $databases->drop($name);

    $databases->create($name);

    try {
        expect($databases->exists($name))->toBeTrue();

        config(['database.connections.manager_check' => array_merge(config('database.connections.tenant'), ['database' => $name])]);
        $tables = DB::connection('manager_check')->table('pg_tables')->where('schemaname', 'public')->pluck('tablename')->all();
        DB::purge('manager_check');

        expect($tables)->toContain('users', 'password_reset_tokens', 'isolation_probes', 'migrations');

        $databases->migrate($name);
    } finally {
        $databases->drop($name);
    }

    expect($databases->exists($name))->toBeFalse();
});

it('keeps the template while the migration hash is unchanged', function (): void {
    $databases = resolve(SchoolDatabaseManager::class);

    expect($databases->ensureTemplate())->toBeFalse()
        ->and($databases->templateHash())->toBe($databases->migrationsHash());
});

it('rebuilds a template when the tenant migrations change', function (): void {
    $directory = storage_path('framework/testing/'.TestEnvironment::worker().'_migrations');
    File::deleteDirectory($directory);
    File::copyDirectory(database_path('migrations/tenant'), $directory);

    $template = TestEnvironment::worker().'_tpl_check';
    $databases = resolve(SchoolDatabaseManager::class)->withTemplate($template, $directory);
    $databases->drop($template);

    try {
        expect($databases->ensureTemplate())->toBeTrue()
            ->and($databases->ensureTemplate())->toBeFalse();

        $before = $databases->templateHash();

        File::put($directory.'/2027_01_01_029900_create_extra_table.php', <<<'PHP'
            <?php

            use Illuminate\Database\Migrations\Migration;
            use Illuminate\Database\Schema\Blueprint;
            use Illuminate\Support\Facades\Schema;

            return new class extends Migration
            {
                public function up(): void
                {
                    Schema::create('extra_probe', function (Blueprint $table): void {
                        $table->id();
                    });
                }
            };
            PHP);

        expect($databases->ensureTemplate())->toBeTrue()
            ->and($databases->templateHash())->not->toBe($before)
            ->and($databases->templateHash())->toBe($databases->migrationsHash());
    } finally {
        $databases->drop($template);
        File::deleteDirectory($directory);
    }
});
