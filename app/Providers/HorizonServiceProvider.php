<?php

declare(strict_types=1);

namespace App\Providers;

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Tenancy\DomainSchoolFinder;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use Laravel\Horizon\Horizon;

/**
 * Horizon's dashboard for the platform team (D-221). Registered before Laravel\Horizon\HorizonServiceProvider
 * (package discovery is off for Horizon, bootstrap/providers.php lists both), so `horizon.domain` is set before
 * Horizon registers its routes:
 *
 * - on the FIRST central host only; with no central host configured, on a reserved `.invalid` name that never
 *   resolves, so the dashboard is never served on a school's host;
 * - behind `web`, `central` and `auth:platform` (config/horizon.php) and Horizon::auth: a signed-in Platform Admin.
 */
final class HorizonServiceProvider extends ServiceProvider
{
    /** Host used when no central host is configured: never reachable (RFC 2606). */
    public const string UNREACHABLE_HOST = 'horizon.invalid';

    public function register(): void
    {
        $hosts = $this->app->make(DomainSchoolFinder::class)->centralHosts();

        config(['horizon.domain' => $hosts[0] ?? self::UNREACHABLE_HOST]);
    }

    public function boot(): void
    {
        Horizon::auth(static fn (Request $request): bool => ! School::checkCurrent()
            && $request->user('platform') instanceof PlatformUser);
    }
}
