<?php

declare(strict_types=1);

namespace App\Modules\Referensi\Providers;

use App\Modules\Referensi\Console\ImportCommand;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleServiceProvider;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Router;
use Override;

/**
 * Referensi (rewrite plan §6.3, §13 R6; D-057, D-058, D-111, D-211…D-214): the shared reference database (regions,
 * SD/MI from the bundled lists, imported by `php artisan referensi:import`), public lookups for forms (origin school,
 * region) and the school's own list of origin schools.
 *
 * School routes live in Routes/{admin,public}.php and load behind the module gate (ModuleRegistry); the Platform
 * Admin page on the central hosts (Routes/platform.php) is registered in register(), see registerPlatformRoutes().
 */
final class ReferensiServiceProvider extends ModuleServiceProvider
{
    public const string KEY = 'referensi';

    #[Override]
    public function register(): void
    {
        parent::register();

        $this->registerPlatformRoutes();
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return 'Referensi';
    }

    public function permissions(): array
    {
        return ['referensi.kelola' => 'Mengelola daftar sekolah asal dan mengimpor data sekolah'];
    }

    public function menu(): array
    {
        return [
            new MenuItem('referensi', 'Sekolah Asal', 'referensi.sekolah.index', 'referensi.kelola', group: 'pengaturan', order: 60),
        ];
    }

    public function guideSections(): array
    {
        // Pages live in app/Modules/Panduan/Guide/<page>.md (D-263); a permission hides a section from a role without it.
        return [
            new GuideSection('referensi-sekolah-asal', 'Daftar sekolah asal', 'referensi/admin-sekolah', ['super-admin', 'admin-sekolah'], order: 60, permission: 'referensi.kelola'),
        ];
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ImportCommand::class]);
        }
    }

    public function routes(): void
    {
        foreach (['admin', 'public'] as $file) {
            $path = __DIR__.'/../Routes/'.$file.'.php';

            if (is_file($path)) {
                require $path;
            }
        }
    }

    /**
     * Routes/platform.php once per central host, bound to that host (like the central routes of routes/web.php). The
     * registry loads module routes when it boots, so these go in a `booting` callback, which runs before any
     * provider boots: a central host matches them before a school route with the same path.
     */
    private function registerPlatformRoutes(): void
    {
        $this->app->booting(static function (Application $app): void {
            if ($app->routesAreCached()) {
                return;
            }

            $router = $app->make(Router::class);

            foreach ($app->make(DomainSchoolFinder::class)->centralHosts() as $index => $host) {
                $router->domain($host)->middleware(['web', 'central'])->group(static function () use ($index): void {
                    $named = $index === 0;

                    require __DIR__.'/../Routes/platform.php';
                });
            }
        });
    }
}
