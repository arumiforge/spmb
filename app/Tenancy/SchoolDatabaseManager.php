<?php

declare(strict_types=1);

namespace App\Tenancy;

use Closure;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Finder\Finder;

/**
 * Creates and drops school databases on the PostgreSQL cluster (D-165, rewrite plan §2.2).
 *
 * A school database is a clone of the template database (`database.tenant_template`), which holds the migrated
 * tenant schema and no school data. The template carries a hash of the tenant migration files as its database
 * comment; when the files change, the template is rebuilt from scratch. Cluster-level statements run on the
 * `maintenance` connection (the `postgres` database), serialised per template with a PostgreSQL advisory lock so
 * parallel test workers and concurrent provisioning never clone a template that is being migrated.
 */
final class SchoolDatabaseManager
{
    public const string MAINTENANCE_CONNECTION = 'maintenance';

    public const string PROVISIONING_CONNECTION = 'school_provisioning';

    /**
     * Every database the app creates is UTF-8 with the built-in C.UTF-8 locale (D-187), whatever the cluster
     * default is: a SQL_ASCII database rejects non-ASCII text inside jsonb (SQLSTATE 22P05).
     */
    public const string CREATE_OPTIONS = "ENCODING 'UTF8' LOCALE_PROVIDER builtin BUILTIN_LOCALE 'C.UTF-8' TEMPLATE template0";

    private const string COMMENT_PREFIX = 'spmb-tenant-migrations:';

    private const string NAME_PATTERN = '/^[a-z0-9_]{1,63}$/';

    private const string SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    public const int SLUG_MAX_LENGTH = 40;

    private string $template;

    private string $migrationsPath;

    public function __construct(private readonly ConsoleKernel $artisan)
    {
        $template = config('database.tenant_template');
        $this->template = self::validateName(is_string($template) ? $template : '');
        $this->migrationsPath = database_path('migrations/tenant');
    }

    /**
     * A copy of this manager that uses another template database and migration folder (tests, tooling).
     */
    public function withTemplate(string $template, ?string $migrationsPath = null): self
    {
        $copy = clone $this;
        $copy->template = self::validateName($template);
        $copy->migrationsPath = $migrationsPath ?? $this->migrationsPath;

        return $copy;
    }

    public function template(): string
    {
        return $this->template;
    }

    public static function isValidSlug(string $slug): bool
    {
        return strlen($slug) <= self::SLUG_MAX_LENGTH && preg_match(self::SLUG_PATTERN, $slug) === 1;
    }

    /**
     * Database name of a school: `database.tenant_prefix` + slug with `-` as `_` (e.g. spmb_s_demo_satu).
     */
    public function databaseNameFor(string $slug): string
    {
        if (! self::isValidSlug($slug)) {
            throw new InvalidArgumentException("Invalid school slug [{$slug}].");
        }

        $prefix = config('database.tenant_prefix');

        return self::validateName((is_string($prefix) ? $prefix : '').str_replace('-', '_', $slug));
    }

    public static function validateName(string $name): string
    {
        if (preg_match(self::NAME_PATTERN, $name) !== 1) {
            throw new InvalidArgumentException("Invalid database name [{$name}]: use 1-63 of a-z, 0-9 and _.");
        }

        return $name;
    }

    public function exists(string $name): bool
    {
        return $this->maintenance()
            ->table('pg_database')
            ->where('datname', self::validateName($name))
            ->exists();
    }

    /**
     * Clones the template into a new school database. The template must exist (see ensureTemplate()).
     */
    public function create(string $name): void
    {
        $name = self::validateName($name);

        $this->withLock(function () use ($name): void {
            if (! $this->exists($this->template)) {
                throw new RuntimeException("Template database [{$this->template}] does not exist; run ensureTemplate() first.");
            }

            $this->disconnectFrom($this->template);
            $this->maintenance()->statement(sprintf('CREATE DATABASE %s TEMPLATE %s', $this->quote($name), $this->quote($this->template)));
        });
    }

    /**
     * Creates an empty database (no schema). Used for central and reference databases in tests and tooling.
     */
    public function createEmpty(string $name): void
    {
        $name = self::validateName($name);

        $this->withLock(function () use ($name): void {
            if (! $this->exists($name)) {
                $this->maintenance()->statement(sprintf('CREATE DATABASE %s %s', $this->quote($name), self::CREATE_OPTIONS));
            }
        });
    }

    public function drop(string $name): void
    {
        $name = self::validateName($name);

        $this->disconnectFrom($name);
        if ($this->exists($name)) {
            // A database flagged as a template (e.g. by the cloud setup script) cannot be dropped until unflagged.
            $this->maintenance()->statement(sprintf('ALTER DATABASE %s IS_TEMPLATE false', $this->quote($name)));
        }

        $this->maintenance()->statement(sprintf('DROP DATABASE IF EXISTS %s WITH (FORCE)', $this->quote($name)));
    }

    /**
     * Runs pending tenant migrations on one school database.
     */
    public function migrate(string $name): void
    {
        $name = self::validateName($name);

        try {
            $this->usingProvisioningConnection($name, function (): void {
                $this->runMigrations();
            });
        } finally {
            $this->disconnectFrom($name);
        }
    }

    /**
     * Makes sure the template exists and matches the tenant migration files. Rebuilds it when the hash of the
     * files differs from the one stored as the template's comment. Returns true when it was (re)built.
     */
    public function ensureTemplate(): bool
    {
        return $this->withLock(function (): bool {
            $hash = $this->migrationsHash();

            if ($this->exists($this->template) && $this->templateHash() === $hash) {
                return false;
            }

            $this->drop($this->template);
            $this->maintenance()->statement(sprintf('CREATE DATABASE %s %s', $this->quote($this->template), self::CREATE_OPTIONS));

            try {
                $this->usingProvisioningConnection($this->template, function (): void {
                    $this->runMigrations();
                });
            } finally {
                $this->disconnectFrom($this->template);
            }

            $this->maintenance()->statement(sprintf(
                'COMMENT ON DATABASE %s IS %s',
                $this->quote($this->template),
                $this->maintenance()->getPdo()->quote(self::COMMENT_PREFIX.$hash),
            ));

            return true;
        });
    }

    /**
     * The hash stored on the template, or null when the template is missing or has none.
     */
    public function templateHash(): ?string
    {
        $row = $this->maintenance()->selectOne(
            "SELECT shobj_description(oid, 'pg_database') AS comment FROM pg_database WHERE datname = ?",
            [$this->template],
        );

        $comment = is_object($row) && isset($row->comment) && is_string($row->comment) ? $row->comment : null;

        if ($comment === null || ! str_starts_with($comment, self::COMMENT_PREFIX)) {
            return null;
        }

        return substr($comment, strlen(self::COMMENT_PREFIX));
    }

    /**
     * SHA-256 over the names and contents of the tenant migration files.
     */
    public function migrationsHash(): string
    {
        $context = hash_init('sha256');

        foreach (Finder::create()->files()->name('*.php')->in($this->migrationsPath)->sortByName() as $file) {
            hash_update($context, $file->getRelativePathname()."\0".$file->getContents()."\0");
        }

        return hash_final($context);
    }

    /**
     * Runs a callback while holding the advisory lock of this template (re-entrant within the same session).
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function withLock(Closure $callback): mixed
    {
        $key = crc32('spmb-provisioning:'.$this->template);
        $connection = $this->maintenance();
        $connection->statement('SELECT pg_advisory_lock(?)', [$key]);

        try {
            return $callback();
        } finally {
            $connection->statement('SELECT pg_advisory_unlock(?)', [$key]);
        }
    }

    public function maintenance(): Connection
    {
        return DB::connection(self::MAINTENANCE_CONNECTION);
    }

    private function runMigrations(): void
    {
        $status = $this->artisan->call('migrate', [
            '--database' => self::PROVISIONING_CONNECTION,
            '--path' => $this->migrationsPath,
            '--realpath' => true,
            '--force' => true,
        ]);

        if ($status !== 0) {
            throw new RuntimeException('Tenant migrations failed: '.$this->artisan->output());
        }
    }

    /**
     * @param  Closure(): void  $callback
     */
    private function usingProvisioningConnection(string $database, Closure $callback): void
    {
        /** @var array<string, mixed> $tenant */
        $tenant = config('database.connections.tenant');
        config(['database.connections.'.self::PROVISIONING_CONNECTION => array_merge($tenant, ['database' => $database])]);
        DB::purge(self::PROVISIONING_CONNECTION);

        try {
            $callback();
        } finally {
            DB::purge(self::PROVISIONING_CONNECTION);
        }
    }

    /**
     * Closes this process's connections to a database (PostgreSQL refuses to clone or drop a database in use).
     */
    private function disconnectFrom(string $database): void
    {
        /** @var array<string, array<string, mixed>> $connections */
        $connections = config('database.connections', []);

        foreach ($connections as $name => $config) {
            if (($config['database'] ?? null) === $database && $name !== self::MAINTENANCE_CONNECTION) {
                DB::purge($name);
            }
        }
    }

    private function quote(string $name): string
    {
        return '"'.str_replace('"', '""', $name).'"';
    }
}
