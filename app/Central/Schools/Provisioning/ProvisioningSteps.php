<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning;

use App\Central\Schools\Provisioning\Steps\DatabaseStep;
use App\Central\Schools\Provisioning\Steps\DnsStep;
use App\Central\Schools\Provisioning\Steps\DomainsStep;
use App\Central\Schools\Provisioning\Steps\MigrateStep;
use App\Central\Schools\Provisioning\Steps\PlanStep;
use App\Central\Schools\Provisioning\Steps\PresetStep;
use App\Central\Schools\Provisioning\Steps\RolesStep;
use App\Central\Schools\Provisioning\Steps\SuperAdminStep;
use Illuminate\Contracts\Container\Container;

/**
 * The ordered list of provisioning steps (D-219). Adding a step is one line in STEPS (a class implementing
 * ProvisioningStep, resolved from the container); runs that started earlier pick it up when they are retried.
 * `plan` comes before `preset` because a preset is checked against the school's plan.
 */
final readonly class ProvisioningSteps
{
    /** @var list<class-string<ProvisioningStep>> */
    public const array STEPS = [
        DatabaseStep::class,
        MigrateStep::class,
        RolesStep::class,
        PlanStep::class,
        PresetStep::class,
        DomainsStep::class,
        DnsStep::class,
        SuperAdminStep::class,
    ];

    public function __construct(private Container $container) {}

    /**
     * @return list<ProvisioningStep>
     */
    public function all(): array
    {
        return array_map(function (string $class): ProvisioningStep {
            $step = $this->container->make($class);
            assert($step instanceof ProvisioningStep);

            return $step;
        }, self::STEPS);
    }

    /**
     * Step labels by key, in order.
     *
     * @return array<string, string>
     */
    public function labels(): array
    {
        $labels = [];

        foreach ($this->all() as $step) {
            $labels[$step->key()] = $step->label();
        }

        return $labels;
    }
}
