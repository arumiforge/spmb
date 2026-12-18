<?php

declare(strict_types=1);

namespace App\Modules\Pengguna\Support;

use App\Auth\Roles\SchoolRole;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * The roles whose members must use two-step verification (`security.two_factor_required_roles`, D-022, D-207).
 * Super Admin is always one of them. Stored as role names (`super-admin`); older values written as labels
 * ("Super Admin", the catalogue default) are read too.
 */
final readonly class TwoFactorRoles
{
    public const string SETTING = 'security.two_factor_required_roles';

    public function __construct(private SchoolSettings $settings) {}

    /**
     * @return list<SchoolRole> in SchoolRole order, Super Admin included
     */
    public function required(): array
    {
        $stored = $this->settings->get(self::SETTING, []);
        $wanted = [SchoolRole::SuperAdmin->value => true];

        foreach (is_array($stored) ? $stored : [] as $entry) {
            $role = is_string($entry) ? self::parse($entry) : null;

            if ($role instanceof SchoolRole) {
                $wanted[$role->value] = true;
            }
        }

        return array_values(array_filter(SchoolRole::cases(), static fn (SchoolRole $role): bool => isset($wanted[$role->value])));
    }

    /**
     * @param  list<SchoolRole>  $roles
     */
    public function save(array $roles, ?AuditActor $actor = null): void
    {
        $names = array_map(static fn (SchoolRole $role): string => $role->value, $roles);
        $names = array_values(array_filter(
            array_map(static fn (SchoolRole $role): string => $role->value, SchoolRole::cases()),
            static fn (string $name): bool => $name === SchoolRole::SuperAdmin->value || in_array($name, $names, true),
        ));

        $this->settings->set(self::SETTING, $names, $actor);
    }

    private static function parse(string $entry): ?SchoolRole
    {
        $role = SchoolRole::tryFrom($entry);

        if ($role instanceof SchoolRole) {
            return $role;
        }

        foreach (SchoolRole::cases() as $case) {
            if (strcasecmp($case->label(), trim($entry)) === 0) {
                return $case;
            }
        }

        return null;
    }
}
