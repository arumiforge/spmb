<?php

declare(strict_types=1);

namespace App\Platform\Settings\Contracts;

/**
 * A resolved setting: the typed value and where it came from. `masked` is what screens and logs may show.
 */
final readonly class SettingValue
{
    public function __construct(
        public SettingDefinition $definition,
        public mixed $value,
        public SettingSource $source,
        public mixed $masked,
    ) {}

    public function isReadOnly(): bool
    {
        return $this->source === SettingSource::Env;
    }
}
