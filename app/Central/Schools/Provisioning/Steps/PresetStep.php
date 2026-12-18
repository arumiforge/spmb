<?php

declare(strict_types=1);

namespace App\Central\Schools\Provisioning\Steps;

use App\Central\Models\School;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Central\Schools\Provisioning\ProvisioningFailed;
use App\Central\Schools\Provisioning\ProvisioningStep;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Presets\Exceptions\InvalidPreset;
use App\Platform\Presets\PresetApplier;
use App\Platform\Presets\PresetLoader;

/**
 * Applies the chosen preset (D-186) the way `spmb:preset:apply` does, adding missing values only, so a second run
 * changes nothing. The preset is checked against the school's plan (set by the `plan` step before).
 */
final readonly class PresetStep implements ProvisioningStep
{
    public function __construct(
        private PresetLoader $loader,
        private PresetApplier $applier,
        private AuditActorResolver $actors,
    ) {}

    public function key(): string
    {
        return 'preset';
    }

    public function label(): string
    {
        return 'Preset';
    }

    public function run(School $school, ProvisioningRun $run): string
    {
        $name = $run->option('preset');

        if ($name === null) {
            return 'No preset chosen.';
        }

        try {
            $preset = $this->loader->load($name);
            $result = $this->applier->apply($preset, $school, actor: $this->actors->current());
        } catch (InvalidPreset $exception) {
            throw new ProvisioningFailed($exception->getMessage(), previous: $exception);
        }

        return sprintf(
            'Preset [%s] applied: %d added, %d kept; modules %s.',
            $preset->name,
            count($result->added),
            count($result->kept),
            $result->modules,
        );
    }
}
