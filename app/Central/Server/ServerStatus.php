<?php

declare(strict_types=1);

namespace App\Central\Server;

use App\Central\Models\School;
use Illuminate\Contracts\Queue\Factory as QueueFactory;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Log;
use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use Throwable;

/**
 * Read-only facts for the "Kondisi server" page (D-203): versions, the health checks with their latency, queues,
 * backups, disk and migrations. Never runs a shell command and never changes anything. Per school it reads only
 * the `migrations` table and shows the school's name with ok/behind, no school data.
 *
 * @phpstan-type Migrations array{status: 'ok'|'behind'|'unknown', pending: int|null}
 */
final readonly class ServerStatus
{
    public function __construct(
        private HealthChecks $checks,
        private DatabaseManager $database,
        private Migrator $migrator,
        private QueueFactory $queue,
        private MasterSupervisorRepository $masters,
    ) {}

    /**
     * @return array{php: string, laravel: string, postgresql: string|null, valkey: string|null, release: string|null, environment: string}
     */
    public function versions(): array
    {
        $postgresql = $this->checks->scalar('central', 'show server_version');
        $release = config('sentry.release');

        return [
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'postgresql' => is_string($postgresql) ? strtok($postgresql, ' ') ?: null : null,
            'valkey' => $this->valkeyVersion(),
            'release' => is_string($release) && $release !== '' ? $release : null,
            'environment' => (string) app()->environment(),
        ];
    }

    /**
     * @return list<array{key: string, status: 'ok'|'fail'|'skip', milliseconds: int}>
     */
    public function services(): array
    {
        $services = [];

        foreach ($this->checks->run() as $key => $result) {
            $services[] = ['key' => $key, 'status' => $result->status, 'milliseconds' => $result->milliseconds];
        }

        return $services;
    }

    /**
     * Horizon's state and the waiting and failed jobs per queue.
     *
     * @return array{horizon: 'running'|'paused'|'inactive'|'unknown', queues: list<array{name: string, pending: int|null, failed: int|null}>}
     */
    public function queues(): array
    {
        $failed = $this->failedPerQueue();
        $queues = [];

        foreach ($this->queueNames() as $name) {
            $queues[] = ['name' => $name, 'pending' => $this->pending($name), 'failed' => $failed === null ? null : ($failed[$name] ?? 0)];
        }

        return ['horizon' => $this->horizonStatus(), 'queues' => $queues];
    }

    /**
     * Whether backups are configured (never the values). Nightly dumps and restore drills come with stage S4.
     *
     * @return array{pgbackrest: bool, r2: bool}
     */
    public function backups(): array
    {
        return [
            'pgbackrest' => filled(config('monitoring.backup.pgbackrest_stanza')),
            'r2' => filled(config('monitoring.backup.r2_bucket')),
        ];
    }

    /**
     * @return array{free: int|null, total: int|null}
     */
    public function disk(): array
    {
        $path = storage_path();
        $free = @disk_free_space($path);
        $total = @disk_total_space($path);

        return [
            'free' => $free === false ? null : (int) $free,
            'total' => $total === false ? null : (int) $total,
        ];
    }

    /**
     * Pending migrations of the central and reference databases, and per school whether it is up to date.
     *
     * @return array{central: Migrations, reference: Migrations, schools: list<array{name: string, status: 'ok'|'behind'|'unknown', pending: int|null}>}
     */
    public function migrations(): array
    {
        $tenantFiles = $this->migrationFiles([database_path('migrations/tenant')]);
        $schools = [];

        foreach (School::query()->orderBy('name')->get() as $school) {
            $ran = $this->safely('school migrations', fn (): array => $this->strings($school->execute(
                fn (): array => $this->database->connection('tenant')->table($this->migrationsTable())->pluck('migration')->all(),
            )));

            $schools[] = ['name' => $school->name, ...$this->compare($tenantFiles, $ran)];
        }

        return [
            'central' => $this->compare($this->migrationFiles($this->centralPaths()), $this->ran('central')),
            'reference' => $this->compare($this->migrationFiles([database_path('migrations/reference')]), $this->ran('reference')),
            'schools' => $schools,
        ];
    }

    private function valkeyVersion(): ?string
    {
        $info = $this->checks->valkeyCommand('default', 'info', ['server']);

        if (is_array($info)) {
            $server = is_array($info['Server'] ?? null) ? $info['Server'] : $info;
            $version = $server['valkey_version'] ?? $server['redis_version'] ?? null;

            return is_scalar($version) ? (string) $version : null;
        }

        if (is_string($info) && preg_match('/^(?:valkey|redis)_version:(\S+)/m', $info, $match) === 1) {
            return $match[1];
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function queueNames(): array
    {
        $names = [];

        foreach ((array) config('horizon.defaults') as $supervisor) {
            foreach ((array) (is_array($supervisor) ? ($supervisor['queue'] ?? []) : []) as $queue) {
                if (is_string($queue) && ! in_array($queue, $names, true)) {
                    $names[] = $queue;
                }
            }
        }

        return $names;
    }

    private function pending(string $queue): ?int
    {
        return $this->safely('queue size', fn (): int => $this->queue->connection('redis')->size($queue));
    }

    /**
     * @return array<string, int>|null
     */
    private function failedPerQueue(): ?array
    {
        $connection = config('queue.failed.database');
        $table = config('queue.failed.table', 'failed_jobs');

        return $this->safely('failed jobs', function () use ($connection, $table): array {
            $counts = [];
            $rows = $this->database->connection(is_string($connection) ? $connection : null)
                ->table(is_string($table) ? $table : 'failed_jobs')
                ->selectRaw('queue, count(*) as total')
                ->groupBy('queue')
                ->get();

            foreach ($rows as $row) {
                /** @var object{queue: string, total: int|string} $row */
                $counts[(string) $row->queue] = (int) $row->total;
            }

            return $counts;
        });
    }

    /**
     * @return 'running'|'paused'|'inactive'|'unknown'
     */
    private function horizonStatus(): string
    {
        $status = $this->safely('horizon status', function (): string {
            $masters = (array) $this->masters->all();

            if ($masters === []) {
                return 'inactive';
            }

            foreach ($masters as $master) {
                if (is_object($master) && ($master->status ?? null) === 'paused') {
                    return 'paused';
                }
            }

            return 'running';
        });

        return $status ?? 'unknown';
    }

    /**
     * @return list<string>
     */
    private function centralPaths(): array
    {
        $paths = [database_path('migrations/central')];

        foreach ($this->migrator->paths() as $path) {
            if (! in_array($path, [database_path('migrations/reference'), database_path('migrations/tenant')], true)) {
                $paths[] = $path;
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * @param  list<string>  $paths
     * @return list<string>
     */
    private function migrationFiles(array $paths): array
    {
        return array_keys($this->migrator->getMigrationFiles($paths));
    }

    /**
     * @return list<string>|null
     */
    private function ran(string $connection): ?array
    {
        return $this->safely($connection.' migrations', fn (): array => $this->strings($this->database->connection($connection)->table($this->migrationsTable())->pluck('migration')->all()));
    }

    private function migrationsTable(): string
    {
        $table = config('database.migrations.table', 'migrations');

        return is_string($table) ? $table : 'migrations';
    }

    /**
     * @return list<string>
     */
    private function strings(mixed $values): array
    {
        return is_array($values) ? array_values(array_filter($values, is_string(...))) : [];
    }

    /**
     * @param  list<string>  $files
     * @param  list<string>|null  $ran
     * @return Migrations
     */
    private function compare(array $files, ?array $ran): array
    {
        if ($ran === null) {
            return ['status' => 'unknown', 'pending' => null];
        }

        $pending = count(array_diff($files, $ran));

        return ['status' => $pending === 0 ? 'ok' : 'behind', 'pending' => $pending];
    }

    /**
     * Runs one read; a failure is logged as a warning (no message to the page) and becomes null.
     *
     * @template T
     *
     * @param  callable(): T  $read
     * @return T|null
     */
    private function safely(string $what, callable $read): mixed
    {
        try {
            return $read();
        } catch (Throwable $exception) {
            Log::warning('Kondisi server: '.$what.' could not be read.', ['exception' => $exception::class]);

            return null;
        }
    }
}
