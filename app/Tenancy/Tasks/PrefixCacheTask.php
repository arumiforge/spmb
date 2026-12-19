<?php

declare(strict_types=1);

namespace App\Tenancy\Tasks;

use App\Central\Models\School;
use Illuminate\Cache\CacheManager;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Session\Session;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

/**
 * Gives every school its own cache key space (D-165, rewrite plan §2.4). The Valkey connection already prefixes
 * every key with `spmb:<env>:` (config/database.php); this task adds `<school uuid>:` for a school and the configured
 * central prefix (`central:`) without one, so a key ends up as `spmb:<env>:<school uuid>:<key>`. Locks and rate limiters use the same stores.
 * Sessions are cache based: their handler is rebuilt so it picks up the new prefix. A session store that was already
 * started when its prefix was left (a central request that runs code for a school through `School::execute()`) is
 * put back when that prefix is current again, so the request saves the store it started with, flash messages
 * included, and not an empty one under a new id.
 */
final readonly class PrefixCacheTask implements SwitchTenantTask
{
    /** Default of `cache.prefix` (config/cache.php). */
    public const string CENTRAL_PREFIX = 'central:';

    /** Container key of the started session stores, per cache prefix, of the current request. */
    public const string STARTED_SESSIONS = 'tenancy.started-sessions';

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
        $left = config('cache.prefix');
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
            $this->switchSession(is_string($left) ? $left : '', $prefix);
        }
    }

    /**
     * Gives the session the store of the new prefix: the store this request started under that prefix when there is
     * one, otherwise a fresh store built with the new prefix. The stores are kept in the container with the request
     * they belong to (a fresh sandbox per request under Octane; tests reuse one app for several requests), never in
     * this task, which is shared between requests.
     */
    private function switchSession(string $left, string $prefix): void
    {
        /** @var SessionManager $manager */
        $manager = resolve('session');
        $driver = $manager->getDefaultDriver();
        $request = app()->bound('request') ? resolve('request') : null;

        /** @var array{request: object|null, stores: array<string, Session>} $started */
        $started = app()->bound(self::STARTED_SESSIONS) ? resolve(self::STARTED_SESSIONS) : ['request' => null, 'stores' => []];

        if ($started['request'] !== $request) {
            $started = ['request' => $request, 'stores' => []];
        }

        $current = $driver === null ? null : $manager->getDrivers()[$driver] ?? null;

        if ($current instanceof Session && $current->isStarted() && $left !== $prefix) {
            $started['stores'][$left] = $current;
        }

        $manager->forgetDrivers();
        app()->forgetInstance('session.store');

        $previous = $started['stores'][$prefix] ?? null;
        unset($started['stores'][$prefix]);
        app()->instance(self::STARTED_SESSIONS, $started);

        if ($previous instanceof Session && $driver !== null) {
            // The manager has no setter for a built driver and `extend()` would replace the driver for good, so the
            // store goes back into its list of built drivers.
            (function (string $name, Session $store): void {
                $this->drivers[$name] = $store;
            })->call($manager, $driver, $previous);
        }

        // The redirector keeps the store it was made with: give it the current one, or `back()->withErrors()` would
        // flash into a store that is never saved.
        if (app()->resolved('redirect')) {
            resolve('redirect')->setSession(resolve('session.store'));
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
