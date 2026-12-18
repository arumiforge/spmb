<?php

declare(strict_types=1);

namespace App\Platform\Settings\Contracts;

/**
 * One entry of the settings catalogue (rewrite plan §5): key, type, default, scope, the permission that may change it,
 * an optional environment variable that overrides it, and whether it is a secret (stored encrypted, shown masked).
 */
final readonly class SettingDefinition
{
    /**
     * @param  list<string>  $choices  allowed values for SettingType::Choice (and items of SettingType::List when set)
     * @param  list<string>|string|null  $rules  extra Laravel validation rules
     */
    public function __construct(
        public string $key,
        public SettingType $type,
        public SettingScope $scope,
        public mixed $default = null,
        public ?string $permission = null,
        public ?string $env = null,
        public bool $secret = false,
        public array $choices = [],
        public array|string|null $rules = null,
        public ?string $label = null,
    ) {}

    public function isSecret(): bool
    {
        return $this->secret || $this->type === SettingType::Secret;
    }
}
