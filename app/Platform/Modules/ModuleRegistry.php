<?php

declare(strict_types=1);

namespace App\Platform\Modules;

use App\Platform\Permissions\PermissionRegistry;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Laravel\Pennant\Feature;

/**
 * Every feature module of the application (D-185): the providers tagged ModuleServiceProvider::TAG. Validates them
 * (unique lower-case hyphenated keys, known permissions), defines their Pennant features and loads their routes
 * behind the `module:<key>` middleware (D-147).
 *
 * Holds no school state; a singleton. The core modules are listed here because their providers arrive in later
 * stages; they are always on, whether or not a provider is registered.
 */
final class ModuleRegistry
{
    /** Core modules: always on, cannot be switched off (rewrite plan §7; `pendaftaran` and `berkas` D-240; `langganan` D-230). */
    public const array CORE = ['pengaturan', 'pengguna', 'profil', 'panduan', 'riwayat', 'pendaftaran', 'berkas', 'langganan'];

    public const string KEY_FORMAT = '/^[a-z]+(?:-[a-z]+)*$/';

    /** Route middleware alias that gates a module's routes. */
    public const string MIDDLEWARE = 'module';

    /** @var array<string, true> modules whose features and routes are set up */
    private array $booted = [];

    public function __construct(private readonly PermissionRegistry $permissions) {}

    /**
     * Registered modules by key, sorted by key. Throws when a module is invalid.
     *
     * @return array<string, ModuleServiceProvider>
     */
    public function all(): array
    {
        $modules = [];

        /** @var ModuleServiceProvider $module */
        foreach (app()->tagged(ModuleServiceProvider::TAG) as $module) {
            $key = $module->key();

            if (preg_match(self::KEY_FORMAT, $key) !== 1) {
                throw new InvalidArgumentException("Module key [{$key}] must be lower case words joined by hyphens.");
            }

            if (isset($modules[$key])) {
                throw new InvalidArgumentException("Module key [{$key}] is registered twice.");
            }

            if ($module->isCore() && ! in_array($key, self::CORE, true)) {
                throw new InvalidArgumentException("Module [{$key}] says it is core but is not in ModuleRegistry::CORE.");
            }

            $this->permissions->assertKnown($module->permissions(), $key);
            $modules[$key] = $module;
        }

        ksort($modules);

        return $modules;
    }

    public function has(string $key): bool
    {
        return in_array($key, self::CORE, true) || array_key_exists($key, $this->all());
    }

    public function get(string $key): ?ModuleServiceProvider
    {
        return $this->all()[$key] ?? null;
    }

    public function isCore(string $key): bool
    {
        return in_array($key, self::CORE, true);
    }

    /**
     * Every module key, core ones included, sorted.
     *
     * @return list<string>
     */
    public function keys(): array
    {
        $keys = array_values(array_unique([...self::CORE, ...array_keys($this->all())]));
        sort($keys);

        return $keys;
    }

    /**
     * Keys of the modules a school can switch (registered and not core).
     *
     * @return list<string>
     */
    public function switchable(): array
    {
        return array_values(array_filter(array_keys($this->all()), fn (string $key): bool => ! $this->isCore($key)));
    }

    public function label(string $key): string
    {
        return $this->get($key)?->label() ?? Str::headline($key);
    }

    public static function feature(string $key): string
    {
        return 'module:'.$key;
    }

    /**
     * Defines the Pennant feature and loads the routes of every module not set up yet. Called once at boot by
     * ModulesServiceProvider; calling it again only sets up modules registered since (tests).
     *
     * An unset module feature resolves to on: the stored value is the school's own choice, and the plan caps it
     * when it is read (ModuleManager::isEnabled), so a plan upgrade needs no rewrite of stored values.
     */
    public function boot(Router $router, bool $loadRoutes = true): void
    {
        foreach ($this->all() as $key => $module) {
            if (isset($this->booted[$key])) {
                continue;
            }

            $this->booted[$key] = true;

            if (! $this->isCore($key)) {
                Feature::define(self::feature($key), static fn (): bool => true);
            }

            if ($loadRoutes) {
                $middleware = ['web', 'school'];

                if (! $this->isCore($key)) {
                    $middleware[] = self::MIDDLEWARE.':'.$key;
                }

                $router->middleware($middleware)->group(static function () use ($module): void {
                    $module->routes();
                });
            }
        }

        if ($loadRoutes) {
            $router->getRoutes()->refreshNameLookups();
        }
    }
}
