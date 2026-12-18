<?php

declare(strict_types=1);

namespace App\Platform\Plans;

use App\Central\Billing\Models\Subscription;
use App\Central\Models\School;
use App\Platform\Plans\Exceptions\PlanLimitExceeded;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\Models\PlanLimit;
use App\Tenancy\Exceptions\NoCurrentSchool;
use InvalidArgumentException;

/**
 * The plan limits of the current school (rewrite plan §5.2, D-185). A school without a plan (`schools.plan_id`
 * null) and a plan without a row for a key use the defaults of PlanLimitKey ("Dasar").
 *
 * Bound as a scoped instance: values are remembered per school for one request or job only (Octane safe). Saving
 * a school, a plan or a limit flushes them (ModulesServiceProvider); call flush() after other changes.
 */
final class PlanLimits
{
    /** @var array<string, array<string, mixed>> school id => key => value */
    private array $loaded = [];

    /**
     * The value of `$key` for the school (default: the current school). `null` means no limit.
     */
    public function limit(PlanLimitKey|string $key, ?School $school = null): mixed
    {
        $key = PlanLimitKey::parse($key);
        $values = $this->valuesFor($school ?? $this->currentSchool());

        return array_key_exists($key->value, $values) ? $values[$key->value] : $key->default();
    }

    /**
     * Whether the plan allows `$value`:
     * - a count limit: `$value` is the total after the change (allows('applicants_per_year', 151));
     * - a list limit: `$value` is the code asked for (allows('languages', 'ar'));
     * - a flag: `$value` is ignored (allows('support_access')).
     */
    public function allows(PlanLimitKey|string $key, mixed $value = null, ?School $school = null): bool
    {
        $key = PlanLimitKey::parse($key);
        $limit = $this->limit($key, $school);

        return match ($key->kind()) {
            PlanLimitKind::Count => $limit === null || $this->count($value, $key) <= $this->count($limit, $key),
            PlanLimitKind::List => $limit === null || (is_array($limit) && in_array($value, $limit, true)),
            PlanLimitKind::Flag => $limit === true,
        };
    }

    /**
     * @throws PlanLimitExceeded with a friendly Indonesian message
     */
    public function assertAllows(PlanLimitKey|string $key, mixed $value = null, ?School $school = null): void
    {
        $key = PlanLimitKey::parse($key);

        if (! $this->allows($key, $value, $school)) {
            throw new PlanLimitExceeded($key);
        }
    }

    /**
     * Module keys the plan allows, or null when it allows every module.
     *
     * @return list<string>|null
     */
    public function modules(?School $school = null): ?array
    {
        $modules = $this->limit(PlanLimitKey::Modules, $school);

        if (! is_array($modules)) {
            return null;
        }

        return array_values(array_filter($modules, is_string(...)));
    }

    public function allowsModule(string $module, ?School $school = null): bool
    {
        return $this->allows(PlanLimitKey::Modules, $module, $school);
    }

    /**
     * The school's plan, or null for the default "Dasar" limits.
     */
    public function plan(?School $school = null): ?Plan
    {
        $planId = $this->planIdOf($school ?? $this->currentSchool());

        return $planId === null ? null : Plan::query()->find($planId);
    }

    /**
     * Forgets remembered values (after a plan or a school's plan changed in this request).
     */
    public function flush(): void
    {
        $this->loaded = [];
    }

    /**
     * @return array<string, mixed>
     */
    private function valuesFor(School $school): array
    {
        if (array_key_exists($school->id, $this->loaded)) {
            return $this->loaded[$school->id];
        }

        $planId = $this->planIdOf($school);
        $values = [];

        if ($planId !== null) {
            PlanLimit::query()
                ->where('plan_id', $planId)
                ->get(['key', 'value'])
                ->each(function (PlanLimit $limit) use (&$values): void {
                    $values[$limit->key->value] = $limit->value;
                });
        }

        return $this->loaded[$school->id] = $values;
    }

    /**
     * Read from the database, not the model instance: the instance made current may predate a plan change.
     */
    /**
     * The plan of the school's subscription (D-230); a school without one (still provisioning, or older data) uses
     * `schools.plan_id`, which SubscriptionChanges keeps equal to the subscription's plan.
     */
    private function planIdOf(School $school): ?string
    {
        $planId = Subscription::query()->where('school_id', $school->id)->value('plan_id')
            ?? School::query()->whereKey($school->id)->value('plan_id');

        return is_string($planId) ? $planId : null;
    }

    private function currentSchool(): School
    {
        $school = School::current();

        if (! $school instanceof School) {
            throw new NoCurrentSchool('No school is current: plan limits belong to a school.');
        }

        return $school;
    }

    private function count(mixed $value, PlanLimitKey $key): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        throw new InvalidArgumentException("Plan limit [{$key->value}] needs a number.");
    }
}
