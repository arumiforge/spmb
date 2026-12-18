<?php

declare(strict_types=1);

namespace App\Tenancy\Tasks;

use App\Central\Models\School;
use InvalidArgumentException;
use Laravel\Pennant\FeatureManager;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

/**
 * Scopes Laravel Pennant (modules per school, D-169, D-185) to the current school. Feature values live in the
 * school's own database (`features` on the `tenant` connection, config/pennant.php) with the school's uuid as scope.
 *
 * Pennant's manager is a singleton that keeps resolved values in memory; every switch flushes them, so one Octane
 * worker or queue worker never answers for school B with values read for school A. Without a school the default
 * scope is null (never the signed-in user).
 */
final class ScopePennantTask implements SwitchTenantTask
{
    /**
     * The Pennant scope of a school.
     */
    public static function scope(School $school): string
    {
        return $school->id;
    }

    public function makeCurrent(IsTenant $tenant): void
    {
        if (! $tenant instanceof School) {
            throw new InvalidArgumentException('Expected a '.School::class.'.');
        }

        $scope = self::scope($tenant);

        $this->reset(static fn (): string => $scope);
    }

    public function forgetCurrent(): void
    {
        $this->reset(static fn (): null => null);
    }

    /**
     * @param  callable(string): ?string  $resolver
     */
    private function reset(callable $resolver): void
    {
        /** @var FeatureManager $features */
        $features = resolve(FeatureManager::class);

        $features->resolveScopeUsing($resolver);
        $features->flushCache();
    }
}
