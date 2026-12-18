<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use App\Central\Models\School;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Platform\Settings\Contracts\SettingScope;
use App\Tenancy\Exceptions\NoCurrentSchool;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;

/**
 * Settings of the current school (rewrite plan §5.3), in the `settings` table of the school database. Rows are cached
 * in the default cache store, which the cache prefix task (PrefixCacheTask) keeps per school; the cache is dropped on
 * every write. Using it without a current school throws.
 */
final class DatabaseSchoolSettings extends DatabaseSettings implements SchoolSettings
{
    public const string CACHE_KEY = 'settings:school';

    public function __construct(
        SettingsCatalogue $catalogue,
        SettingCaster $caster,
        EnvironmentOverrides $environment,
        StringEncrypter $encrypter,
        Dispatcher $events,
        Container $container,
        private readonly ConnectionResolverInterface $database,
        private readonly CacheFactory $cache,
        private readonly Config $config,
    ) {
        parent::__construct($catalogue, $caster, $environment, $encrypter, $events, $container);
    }

    public function scope(): SettingScope
    {
        return SettingScope::School;
    }

    protected function owner(): string
    {
        return $this->school()->id;
    }

    protected function table(): Builder
    {
        $this->school();

        return $this->database->connection('tenant')->table('settings');
    }

    protected function loadRows(): array
    {
        $store = $this->cache->store();
        $rows = $this->validRows($store->get(self::CACHE_KEY));

        if ($rows === null) {
            $rows = $this->readRows();
            $store->put(self::CACHE_KEY, $rows, $this->cacheSeconds());
        }

        return $rows;
    }

    protected function rowsChanged(): void
    {
        $this->cache->store()->forget(self::CACHE_KEY);
    }

    protected function schoolId(): string
    {
        return $this->school()->id;
    }

    private function school(): School
    {
        $school = School::current();

        if (! $school instanceof School) {
            throw new NoCurrentSchool('School settings need a current school.');
        }

        return $school;
    }

    private function cacheSeconds(): int
    {
        $seconds = $this->config->get('spmb-settings.cache_seconds', 86400);

        return is_numeric($seconds) ? (int) $seconds : 86400;
    }
}
