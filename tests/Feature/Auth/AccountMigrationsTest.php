<?php

declare(strict_types=1);

use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\TestEnvironment;

/**
 * @param  list<string>  $files
 */
function runAccountMigrations(array $files, string $direction): void
{
    $files = $direction === 'down' ? array_reverse($files) : $files;

    foreach ($files as $file) {
        /** @var Migration $migration */
        $migration = require $file;
        $migration->{$direction}();
    }
}

it('rolls the tenant account migrations back and forth', function (): void {
    $databases = resolve(SchoolDatabaseManager::class);
    $name = TestEnvironment::worker().'_s_accounts';
    $databases->drop($name);
    $databases->create($name);

    $files = glob(database_path('migrations/tenant/2027_01_05_01*.php')) ?: [];
    expect($files)->toHaveCount(3);

    config(['database.connections.accounts_check' => array_merge(config('database.connections.tenant'), ['database' => $name])]);
    $default = DB::getDefaultConnection();
    DB::setDefaultConnection('accounts_check');

    try {
        runAccountMigrations($files, 'down');

        expect(Schema::hasTable('roles'))->toBeFalse()
            ->and(Schema::hasTable('passkeys'))->toBeFalse()
            ->and(Schema::hasColumn('users', 'username'))->toBeFalse()
            ->and(Schema::hasColumn('users', 'two_factor_secret'))->toBeFalse()
            ->and(Schema::hasTable('users'))->toBeTrue();

        runAccountMigrations($files, 'up');

        expect(Schema::hasTable('model_has_roles'))->toBeTrue()
            ->and(Schema::hasTable('passkeys'))->toBeTrue()
            ->and(Schema::hasColumns('users', ['username', 'password_change_required', 'deactivated_at', 'support_platform_user_id']))->toBeTrue();
    } finally {
        DB::setDefaultConnection($default);
        DB::purge('accounts_check');
        $databases->drop($name);
    }
});

it('rolls the central account migrations back and forth', function (): void {
    $files = glob(database_path('migrations/central/2027_01_05_01*.php')) ?: [];
    expect($files)->toHaveCount(4);

    runAccountMigrations($files, 'down');

    expect(Schema::connection('central')->hasTable('platform_users'))->toBeFalse()
        ->and(Schema::connection('central')->hasTable('support_sessions'))->toBeFalse();

    runAccountMigrations($files, 'up');

    expect(Schema::connection('central')->hasTable('platform_users'))->toBeTrue()
        ->and(Schema::connection('central')->hasTable('platform_password_reset_tokens'))->toBeTrue()
        ->and(Schema::connection('central')->hasTable('platform_passkeys'))->toBeTrue()
        ->and(Schema::connection('central')->hasTable('support_grants'))->toBeTrue()
        ->and(Schema::connection('central')->hasTable('support_sessions'))->toBeTrue();
});
