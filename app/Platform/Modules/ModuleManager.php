<?php

declare(strict_types=1);

namespace App\Platform\Modules;

use App\Central\Models\School;
use App\Platform\Audit\Contracts\AuditActor;
use App\Platform\Audit\Contracts\AuditActorResolver;
use App\Platform\Modules\Contracts\GuideSection;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\Exceptions\ModuleException;
use App\Platform\Plans\Exceptions\PlanLimitExceeded;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Settings\Contracts\SettingScope;
use App\Platform\Settings\Events\SettingChanged;
use App\Tenancy\Exceptions\NoCurrentSchool;
use App\Tenancy\Tasks\ScopePennantTask;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Laravel\Pennant\Feature;
use Laravel\Pennant\PendingScopedFeatureInteraction;

/**
 * Which modules are on for the current school (D-169 layer 3, D-185). A module is on when it is core, or when the
 * school's plan allows it (`plan.modules`) and its Pennant feature `module:<key>` is active for the school.
 * Switching a module on or off is recorded as a change of the setting `school.modules` (SettingChanged → audit log).
 *
 * Scoped: one instance per request or job (it holds the scoped PlanLimits).
 */
final readonly class ModuleManager
{
    public const string SETTING = 'school.modules';

    public function __construct(
        private ModuleRegistry $registry,
        private PlanLimits $plans,
    ) {}

    public function isCore(string $key): bool
    {
        return $this->registry->isCore($key);
    }

    public function isEnabled(string $key): bool
    {
        if ($this->registry->isCore($key)) {
            return true;
        }

        $school = School::current();

        if (! $school instanceof School || ! $this->registry->has($key)) {
            return false;
        }

        return $this->plans->allowsModule($key, $school)
            && $this->features($school)->active(ModuleRegistry::feature($key));
    }

    /**
     * Keys of the modules that are on for the current school (core ones included), sorted.
     *
     * @return list<string>
     */
    public function enabled(): array
    {
        $school = $this->school();
        $switchable = array_values(array_filter(
            $this->registry->switchable(),
            fn (string $key): bool => $this->plans->allowsModule($key, $school),
        ));

        $values = $switchable === []
            ? []
            : $this->features($school)->values(array_map(ModuleRegistry::feature(...), $switchable));

        $keys = ModuleRegistry::CORE;

        foreach ($switchable as $key) {
            if (($values[ModuleRegistry::feature($key)] ?? false) !== false) {
                $keys[] = $key;
            }
        }

        $keys = array_values(array_unique($keys));
        sort($keys);

        return $keys;
    }

    /**
     * @throws ModuleException when the module is unknown
     * @throws PlanLimitExceeded when the school's plan does not include the module
     */
    public function enable(string $key): void
    {
        $this->switch([$key], []);
    }

    /**
     * @throws ModuleException when the module is unknown or core
     */
    public function disable(string $key): void
    {
        $this->switch([], [$key]);
    }

    /**
     * Sets the switchable modules of the school to exactly `$keys` (core modules stay on): presets and the
     * Super Admin screen. One audit entry for the whole change.
     *
     * @param  list<string>  $keys
     *
     * @throws ModuleException|PlanLimitExceeded
     */
    public function sync(array $keys): void
    {
        foreach ($keys as $key) {
            $this->assertKnown($key);
        }

        $off = array_values(array_diff($this->registry->switchable(), $keys));

        $this->switch(array_values(array_diff($keys, ModuleRegistry::CORE)), $off);
    }

    /**
     * Menu entries of the modules that are on, without entries the user lacks the permission for (when a user is
     * given), sorted by order.
     *
     * @return list<MenuItem>
     */
    public function menu(?Authorizable $user = null): array
    {
        $items = [];

        foreach ($this->enabledModules() as $module) {
            array_push($items, ...$this->visible($module->menu(), $user));
        }

        return $this->sorted($items);
    }

    /**
     * Guide sections (/panduan) of the modules that are on; with `$role`, only sections written for that role
     * (a section without roles is for everyone).
     *
     * @return list<GuideSection>
     */
    public function guideSections(?string $role = null): array
    {
        $sections = [];

        foreach ($this->enabledModules() as $module) {
            foreach ($module->guideSections() as $section) {
                if ($role === null || $section->roles === [] || in_array($role, $section->roles, true)) {
                    $sections[] = $section;
                }
            }
        }

        usort($sections, static fn (GuideSection $a, GuideSection $b): int => [$a->order, $a->key] <=> [$b->order, $b->key]);

        return $sections;
    }

    /**
     * @param  list<string>  $on
     * @param  list<string>  $off
     */
    private function switch(array $on, array $off): void
    {
        $school = $this->school();

        foreach ($off as $key) {
            $this->assertKnown($key);

            if ($this->registry->isCore($key)) {
                throw ModuleException::coreCannotBeOff($this->registry->label($key));
            }
        }

        $on = array_values(array_filter($on, function (string $key) use ($school): bool {
            $this->assertKnown($key);

            if ($this->registry->isCore($key)) {
                return false;
            }

            if (! $this->plans->allowsModule($key, $school)) {
                throw new PlanLimitExceeded(
                    PlanLimitKey::Modules,
                    "Fitur {$this->registry->label($key)} belum termasuk dalam paket sekolah Anda.",
                );
            }

            return true;
        }));

        $before = $this->enabled();
        $features = $this->features($school);

        foreach ($off as $key) {
            $features->deactivate(ModuleRegistry::feature($key));
        }

        foreach ($on as $key) {
            $features->activate(ModuleRegistry::feature($key));
        }

        $after = $this->enabled();

        if ($before !== $after) {
            event(new SettingChanged(SettingScope::School, self::SETTING, $before, $after, $this->actor(), $school->id));
        }
    }

    private function assertKnown(string $key): void
    {
        if (! $this->registry->has($key)) {
            throw ModuleException::unknown($key);
        }
    }

    /**
     * @return list<ModuleServiceProvider>
     */
    private function enabledModules(): array
    {
        $enabled = School::current() instanceof School ? $this->enabled() : ModuleRegistry::CORE;

        return array_values(array_filter(
            $this->registry->all(),
            static fn (ModuleServiceProvider $module): bool => in_array($module->key(), $enabled, true),
        ));
    }

    /**
     * @param  list<MenuItem>  $items
     * @return list<MenuItem>
     */
    private function visible(array $items, ?Authorizable $user): array
    {
        $visible = [];

        foreach ($items as $item) {
            if ($user instanceof Authorizable && $item->permission !== null && ! $user->can($item->permission)) {
                continue;
            }

            $children = $this->visible($item->children, $user);

            if ($item->children !== [] && $children === [] && $item->route === null) {
                continue;
            }

            $visible[] = $children === $item->children ? $item : new MenuItem(
                $item->key,
                $item->label,
                $item->route,
                $item->permission,
                $item->icon,
                $item->group,
                $item->order,
                $this->sorted($children),
            );
        }

        return $visible;
    }

    /**
     * @param  list<MenuItem>  $items
     * @return list<MenuItem>
     */
    private function sorted(array $items): array
    {
        usort($items, static fn (MenuItem $a, MenuItem $b): int => [$a->order, $a->key] <=> [$b->order, $b->key]);

        return $items;
    }

    private function features(School $school): PendingScopedFeatureInteraction
    {
        return Feature::for(ScopePennantTask::scope($school));
    }

    private function school(): School
    {
        $school = School::current();

        if (! $school instanceof School) {
            throw new NoCurrentSchool('No school is current: modules are switched per school.');
        }

        return $school;
    }

    private function actor(): AuditActor
    {
        return app()->bound(AuditActorResolver::class)
            ? resolve(AuditActorResolver::class)->current()
            : AuditActor::system();
    }
}
