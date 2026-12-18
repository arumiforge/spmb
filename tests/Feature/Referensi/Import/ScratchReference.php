<?php

declare(strict_types=1);

namespace Tests\Feature\Referensi\Import;

use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\TestEnvironment;

/**
 * A throwaway reference database for import tests: created and migrated empty, `reference` and `reference_owner`
 * pointed at it, dropped afterwards. The shared test reference database is never written.
 */
final class ScratchReference
{
    private const array CONNECTIONS = ['reference', 'reference_owner'];

    /** @var array<string, mixed> */
    private array $original = [];

    private readonly string $database;

    public function __construct(string $suffix = 'refimport')
    {
        $this->database = TestEnvironment::worker().'_'.$suffix;
    }

    public function create(): void
    {
        $databases = resolve(SchoolDatabaseManager::class);
        $databases->drop($this->database);
        $databases->createEmpty($this->database);

        foreach (self::CONNECTIONS as $connection) {
            $this->original[$connection] = config("database.connections.{$connection}.database");
            config(["database.connections.{$connection}.database" => $this->database]);
            DB::purge($connection);
        }

        resolve(Kernel::class)->call('migrate', [
            '--database' => 'reference_owner',
            '--path' => database_path('migrations/reference'),
            '--realpath' => true,
            '--force' => true,
        ]);
    }

    public function drop(): void
    {
        foreach (self::CONNECTIONS as $connection) {
            if (array_key_exists($connection, $this->original)) {
                config(["database.connections.{$connection}.database" => $this->original[$connection]]);
            }

            DB::purge($connection);
        }

        resolve(SchoolDatabaseManager::class)->drop($this->database);
    }
}
