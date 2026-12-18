<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Central\Models\School;
use App\Enums\SchoolStatus;
use App\Platform\Settings\DatabaseSchoolSettings;
use App\Tenancy\SchoolDatabaseManager;
use App\Tenancy\Tasks\PrefixStorageTask;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/**
 * Schools for tests: `school('a')` creates (or reuses within the test) school `a` with host `a.test`, database
 * `<prefix>_<n>_s_a` (cloned once per worker, emptied at the first use in each test) and makes it current.
 * Central rows live in the per-test central transaction, so each test gets a fresh school id (and with it a
 * fresh cache prefix and storage folder).
 */
final class TestSchools
{
    /** @var array<string, School> schools prepared in the current test */
    private static array $prepared = [];

    /** @var list<string> */
    private static array $storageRoots = [];

    public static function make(string $key, bool $makeCurrent = true): School
    {
        if (preg_match('/^[a-z][a-z0-9]{0,9}$/', $key) !== 1) {
            throw new InvalidArgumentException("Test school key [{$key}] must be a short lower case word.");
        }

        $school = self::$prepared[$key] ?? self::prepare($key);

        if ($makeCurrent) {
            $school->makeCurrent();
        }

        return $school;
    }

    /**
     * Called by TestCase before and after every test.
     */
    public static function reset(): void
    {
        foreach (self::$storageRoots as $root) {
            File::deleteDirectory($root);
        }

        self::$prepared = [];
        self::$storageRoots = [];
    }

    private static function prepare(string $key): School
    {
        /** @var SchoolDatabaseManager $databases */
        $databases = resolve(SchoolDatabaseManager::class);
        $database = $databases->databaseNameFor($key);

        if (! $databases->exists($database)) {
            $databases->create($database);
        }

        $school = School::query()->create([
            'slug' => $key,
            'name' => 'Sekolah '.strtoupper($key),
            'status' => SchoolStatus::Active,
            'database_name' => $database,
        ]);
        $school->domains()->create(['host' => $key.'.test', 'is_primary' => true]);

        $school->execute(static function (): void {
            $connection = DB::connection('tenant');

            /** @var list<string> $tables */
            $tables = $connection->table('pg_tables')
                ->where('schemaname', 'public')
                ->where('tablename', '!=', 'migrations')
                ->pluck('tablename')
                ->all();

            if ($tables !== []) {
                $connection->statement('TRUNCATE '.implode(', ', array_map(
                    static fn (string $table): string => '"'.$table.'"',
                    $tables,
                )).' RESTART IDENTITY CASCADE');
            }

            // Making the school current reads its settings (time zone) before the tables above were emptied.
            Cache::store()->forget(DatabaseSchoolSettings::CACHE_KEY);
        });

        self::$storageRoots[] = PrefixStorageTask::schoolRoot($school->id);

        return self::$prepared[$key] = $school;
    }
}
