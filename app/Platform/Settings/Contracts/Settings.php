<?php

declare(strict_types=1);

namespace App\Platform\Settings\Contracts;

use App\Platform\Audit\Contracts\AuditActor;

/**
 * Typed settings store for one scope (D-183). Keys must be in the catalogue; an unknown key throws.
 * Order of precedence: environment (read-only) → stored value → catalogue default.
 */
interface Settings
{
    public function scope(): SettingScope;

    public function get(string $key, mixed $default = null): mixed;

    public function value(string $key): SettingValue;

    public function has(string $key): bool;

    /**
     * Validates, casts, stores (encrypted when secret) and dispatches SettingChanged. Refuses a key set by the
     * environment. `$actor` defaults to the resolved current actor.
     */
    public function set(string $key, mixed $value, ?AuditActor $actor = null): void;

    /**
     * Removes the stored value so the default applies again; dispatches SettingChanged.
     */
    public function forget(string $key, ?AuditActor $actor = null): void;

    /**
     * @return array<string, SettingValue>
     */
    public function all(): array;
}
