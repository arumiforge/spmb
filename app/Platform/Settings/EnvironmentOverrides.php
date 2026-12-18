<?php

declare(strict_types=1);

namespace App\Platform\Settings;

use App\Platform\Settings\Contracts\SettingDefinition;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * Environment variables that win over stored settings (F-005). Values come from `config/spmb-settings.php`, which
 * reads them with `env()` at configuration load, so they keep working when the configuration is cached and never
 * change during a worker's life. Unset and empty variables do not override.
 */
final readonly class EnvironmentOverrides
{
    public function __construct(private Config $config) {}

    public function has(SettingDefinition $definition): bool
    {
        return $this->raw($definition) !== null;
    }

    /**
     * The raw value (string, or bool after `env()`'s conversion of "true"/"false"), or null when not overridden.
     */
    public function raw(SettingDefinition $definition): mixed
    {
        if ($definition->env === null) {
            return null;
        }

        $values = $this->config->get('spmb-settings.env', []);
        $value = is_array($values) ? ($values[$definition->env] ?? null) : null;

        return $value === '' ? null : $value;
    }
}
