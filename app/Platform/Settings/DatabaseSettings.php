<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Settings\Contracts\SettingDefinition;
use App\Platform\Settings\Contracts\Settings;
use App\Platform\Settings\Contracts\SettingSource;
use App\Platform\Settings\Contracts\SettingValue;
use App\Platform\Settings\Events\SettingChanged;
use App\Platform\Settings\Exceptions\SettingIsReadOnly;
use App\Support\Mask;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Query\Builder;

/**
 * Settings kept in a `key → jsonb value` table (D-183). The value of a key is, in order: the environment variable
 * mapped to it (read only), the stored row, the catalogue default. Rows are read once and kept in memory for the
 * current owner (the platform, or one school); the memory is dropped on every write and whenever the owner changes,
 * so an instance that outlives a school switch never answers for the wrong school. Instances are bound `scoped`, so
 * Octane and queue workers start each request and job with an empty memory.
 *
 * Secret values are stored encrypted with the app key (`APP_KEY`, older keys in `APP_PREVIOUS_KEYS` still decrypt)
 * and are only decrypted in memory; caches hold the cipher text.
 *
 * @phpstan-type Row array{value: mixed, encrypted: bool}
 */
abstract class DatabaseSettings implements Settings
{
    private const int JSON_FLAGS = JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    /** Owner the memory below belongs to (`platform` or a school uuid); null when nothing is loaded. */
    private ?string $loadedFor = null;

    /** @var array<string, Row> */
    private array $rows = [];

    /** @var array<string, SettingValue> */
    private array $values = [];

    public function __construct(
        protected readonly SettingsCatalogue $catalogue,
        protected readonly SettingCaster $caster,
        protected readonly EnvironmentOverrides $environment,
        protected readonly StringEncrypter $encrypter,
        protected readonly Dispatcher $events,
        protected readonly Container $container,
    ) {}

    /**
     * The owner of the rows this store reads now: `platform`, or the current school's uuid.
     */
    abstract protected function owner(): string;

    /**
     * Query builder on the settings table of the current owner.
     */
    abstract protected function table(): Builder;

    /**
     * Rows of the current owner, possibly from a cache.
     *
     * @return array<string, Row>
     */
    abstract protected function loadRows(): array;

    /**
     * Called after a write so caches outside this instance are dropped.
     */
    abstract protected function rowsChanged(): void;

    /**
     * The school uuid sent with `SettingChanged`, null for platform settings.
     */
    abstract protected function schoolId(): ?string;

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->value($key)->value ?? $default;
    }

    public function value(string $key): SettingValue
    {
        $definition = $this->definition($key);
        $this->ensureLoaded();

        return $this->values[$key] ??= $this->resolve($definition);
    }

    /**
     * Whether a value is stored for the key (environment variables and catalogue defaults do not count).
     */
    public function has(string $key): bool
    {
        $this->definition($key);
        $this->ensureLoaded();

        return array_key_exists($key, $this->rows);
    }

    public function set(string $key, mixed $value, ?AuditActor $actor = null): void
    {
        $definition = $this->writableDefinition($key);
        $stored = $this->caster->validate($definition, $value);
        $this->ensureLoaded();

        $existed = array_key_exists($key, $this->rows);
        $old = $this->storedValue($definition);

        if ($existed && $this->canonical($old) === $this->canonical($stored)) {
            return;
        }

        $actor ??= $this->actor();
        $now = CarbonImmutable::now();

        $this->table()->upsert(
            [[
                'key' => $key,
                'value' => $this->encode($stored, $definition->isSecret()),
                'encrypted' => $definition->isSecret(),
                'updated_by' => json_encode($actor->toArray(), self::JSON_FLAGS),
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            ['key'],
            ['value', 'encrypted', 'updated_by', 'updated_at'],
        );

        $this->changed($definition, $old, $stored, $actor);
    }

    /**
     * Removes the stored value, so the catalogue default applies again.
     */
    public function forget(string $key, ?AuditActor $actor = null): void
    {
        $definition = $this->writableDefinition($key);
        $this->ensureLoaded();

        if (! array_key_exists($key, $this->rows)) {
            return;
        }

        $old = $this->storedValue($definition);
        $this->table()->where('key', $key)->delete();

        $this->changed($definition, $old, $definition->default, $actor ?? $this->actor());
    }

    /**
     * @return array<string, SettingValue>
     */
    public function all(): array
    {
        $values = [];

        foreach (array_keys($this->catalogue->forScope($this->scope())) as $key) {
            $values[$key] = $this->value($key);
        }

        return $values;
    }

    /**
     * Drops the values kept in memory; the next read loads them again.
     */
    public function flush(): void
    {
        $this->loadedFor = null;
        $this->rows = [];
        $this->values = [];
    }

    /**
     * Whether values are kept in memory now (used by the isolation suite).
     */
    public function isLoaded(): bool
    {
        return $this->loadedFor !== null;
    }

    /**
     * Reads the rows of the current owner straight from the table.
     *
     * @return array<string, Row>
     */
    protected function readRows(): array
    {
        $rows = [];

        foreach ($this->table()->get(['key', 'value', 'encrypted']) as $row) {
            $key = $row->key ?? null;
            $value = $row->value ?? null;

            if (! is_string($key)) {
                continue;
            }

            $rows[$key] = [
                'value' => is_string($value) ? json_decode($value, true, flags: JSON_THROW_ON_ERROR) : null,
                'encrypted' => (bool) $row->encrypted,
            ];
        }

        return $rows;
    }

    /**
     * Checks rows that come back from a cache; anything else means the cache must be read again.
     *
     * @return array<string, Row>|null
     */
    protected function validRows(mixed $rows): ?array
    {
        if (! is_array($rows)) {
            return null;
        }

        foreach ($rows as $key => $row) {
            if (! is_string($key) || ! is_array($row) || ! array_key_exists('value', $row) || ! is_bool($row['encrypted'] ?? null)) {
                return null;
            }
        }

        /** @var array<string, Row> $rows */
        return $rows;
    }

    private function definition(string $key): SettingDefinition
    {
        return $this->catalogue->get($key, $this->scope());
    }

    private function writableDefinition(string $key): SettingDefinition
    {
        $definition = $this->definition($key);

        if ($this->catalogue->isEnvOnly($key) || $this->environment->has($definition)) {
            throw SettingIsReadOnly::for($key);
        }

        return $definition;
    }

    private function ensureLoaded(): void
    {
        $owner = $this->owner();

        if ($this->loadedFor === $owner) {
            return;
        }

        $this->flush();
        $this->rows = $this->loadRows();
        $this->loadedFor = $owner;
    }

    private function resolve(SettingDefinition $definition): SettingValue
    {
        $raw = $this->environment->raw($definition);

        if ($raw !== null && $definition->env !== null) {
            return $this->settingValue($definition, $this->caster->fromEnvironment($definition, $definition->env, $raw), SettingSource::Env);
        }

        if (array_key_exists($definition->key, $this->rows)) {
            return $this->settingValue($definition, $this->storedValue($definition), SettingSource::Stored);
        }

        return $this->settingValue($definition, $definition->default, SettingSource::Default);
    }

    private function settingValue(SettingDefinition $definition, mixed $stored, SettingSource $source): SettingValue
    {
        $value = $this->caster->cast($definition, $stored);

        return new SettingValue($definition, $value, $source, $definition->isSecret() ? Mask::value($stored) : $value);
    }

    /**
     * The stored form of the key (decrypted), or the catalogue default when nothing is stored.
     */
    private function storedValue(SettingDefinition $definition): mixed
    {
        $row = $this->rows[$definition->key] ?? null;

        if ($row === null) {
            return $definition->default;
        }

        if (! $row['encrypted']) {
            return $row['value'];
        }

        return is_string($row['value'])
            ? json_decode($this->encrypter->decryptString($row['value']), true, flags: JSON_THROW_ON_ERROR)
            : null;
    }

    private function encode(mixed $stored, bool $secret): ?string
    {
        if ($stored === null) {
            return null;
        }

        $json = json_encode($stored, self::JSON_FLAGS);

        return $secret ? json_encode($this->encrypter->encryptString($json), self::JSON_FLAGS) : $json;
    }

    private function changed(SettingDefinition $definition, mixed $old, mixed $new, AuditActor $actor): void
    {
        $this->rowsChanged();
        $this->flush();

        $secret = $definition->isSecret();

        $this->events->dispatch(new SettingChanged(
            $this->scope(),
            $definition->key,
            $secret ? Mask::value($old) : $old,
            $secret ? Mask::value($new) : $new,
            $actor,
            $this->schoolId(),
        ));
    }

    /**
     * The value with object keys sorted, because jsonb does not keep key order.
     */
    private function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $value = array_map($this->canonical(...), $value);

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }

    private function actor(): AuditActor
    {
        if (! $this->container->bound(AuditActorResolver::class)) {
            return AuditActor::system();
        }

        $resolver = $this->container->make(AuditActorResolver::class);

        return $resolver instanceof AuditActorResolver ? $resolver->current() : AuditActor::system();
    }
}
