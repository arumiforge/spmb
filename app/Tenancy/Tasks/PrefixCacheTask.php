<?php

declare(strict_types=1);

namespace App\Tenancy\Tasks;

use App\Central\Models\School;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

/**
 * Gives every school its own cache key space (D-165, rewrite plan §2.4). The Valkey connection already prefixes
 * every key with `spmb:<env>:` (config/database.php); this task adds `<school uuid>:` for a school and the configured
 * central prefix (`central:`) without one, so a key ends up as `spmb:<env>:<school uuid>:<key>`. Locks and rate limiters use the same stores.
 * Sessions are cache based: their handler is rebuilt so it picks up the new prefix.
 */
final readonly class PrefixCacheTask implements SwitchTenantTask
{
    /** Default of `cache.prefix` (config/cache.php). */
    public const string CENTRAL_PREFIX = 'central:';

    /** The configured central prefix, captured before any school was made current. */
    private string $centralPrefix;

    public function __construct()
    {
        $prefix = config('cache.prefix');
        $this->centralPrefix = is_string($prefix) && $prefix !== '' ? $prefix : self::CENTRAL_PREFIX;
    }

    public function makeCurrent(IsTenant $tenant): void
    {
        if (! $tenant instanceof School) {
            throw new InvalidArgumentException('Expected a '.School::class.'.');
        }

        $this->setPrefix($tenant->id.':');
    }

    public function forgetCurrent(): void
    {
        $this->setPrefix($this->centralPrefix);
    }

    private function setPrefix(string $prefix): void
    {
        config(['cache.prefix' => $prefix]);

        /** @var CacheManager $manager */
        $manager = resolve('cache');

        foreach ($this->storeNames() as $storeName) {
            $store = $manager->store($storeName)->getStore();

            if (method_exists($store, 'setPrefix')) {
                $store->setPrefix($prefix);

                continue;
            }

            $manager->forgetDriver($storeName);
        }

        app()->forgetInstance('cache.store');
        app()->forgetInstance(Repository::class);
        Cache::clearResolvedInstances();

        if (app()->resolved('session')) {
            resolve('session')->forgetDrivers();
            app()->forgetInstance('session.store');

            // The redirector keeps the store it was made with: give it the new one, or `back()->withErrors()` would
            // flash into the previous school's store, which is never saved.
            if (app()->resolved('redirect')) {
                resolve('redirect')->setSession(resolve('session.store'));
            }
        }
    }

    /**
     * @return list<string>
     */
    private function storeNames(): array
    {
        $default = config('cache.default');
        $names = is_string($default) ? [$default] : [];

        if (is_array(config('cache.stores.redis'))) {
            $names[] = 'redis';
        }

        return array_values(array_unique($names));
    }
}
