<?php

declare(strict_types=1);

namespace App\Central\Billing\Http\Plans;

use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use App\Platform\Plans\Models\Plan;
use App\Platform\Plans\PlanLimits;
use App\Platform\Plans\PlanPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Writes plans from the "Paket" pages, each change with a central audit row (no school: a plan is shared). Every
 * limit key gets a row, so the form shows exactly what applies. Retiring sets `active` false and `retired_at`;
 * a retired plan stays on the subscriptions that have it but cannot be chosen (D-230). Plans are never deleted.
 */
final readonly class PlanWriter
{
    public function __construct(private AuditLogger $audit, private PlanLimits $limits) {}

    /**
     * @param  array{code: string, name: string, description: string|null, price: string, period: PlanPeriod, sort_order: int}  $fields
     * @param  array<string, mixed>  $limits  keyed by PlanLimitKey value
     */
    public function create(array $fields, array $limits): Plan
    {
        return DB::connection('central')->transaction(function () use ($fields, $limits): Plan {
            $plan = Plan::query()->create([...$fields, 'active' => true]);

            foreach ($limits as $key => $value) {
                $plan->setLimit($key, $value);
            }

            $this->audit->central(AuditEvent::Created, $plan->getMorphClass(), $plan->id, null, $this->snapshot($plan->refresh()));

            return $plan;
        });
    }

    /**
     * @param  array{code: string, name: string, description: string|null, price: string, period: PlanPeriod, sort_order: int}  $fields
     * @param  array<string, mixed>  $limits  keyed by PlanLimitKey value
     */
    public function update(Plan $plan, array $fields, array $limits): void
    {
        DB::connection('central')->transaction(function () use ($plan, $fields, $limits): void {
            $before = $this->snapshot($plan);
            $plan->fill($fields)->save();

            foreach ($limits as $key => $value) {
                $plan->setLimit($key, $value);
            }

            $this->changed($plan, $before);
        });
    }

    public function retire(Plan $plan): void
    {
        $this->setRetired($plan, Date::now()->toImmutable());
    }

    public function restore(Plan $plan): void
    {
        $this->setRetired($plan, null);
    }

    private function setRetired(Plan $plan, ?CarbonImmutable $at): void
    {
        if ($at instanceof CarbonImmutable !== ! $plan->isRetired()) {
            return;
        }

        $before = $this->snapshot($plan);
        $plan->forceFill(['active' => ! $at instanceof CarbonImmutable, 'retired_at' => $at])->save();
        $this->changed($plan, $before);
    }

    /**
     * @param  array<string, mixed>  $before
     */
    private function changed(Plan $plan, array $before): void
    {
        $after = $this->snapshot($plan->refresh());
        $old = [];
        $new = [];

        foreach ($after as $key => $value) {
            if (($before[$key] ?? null) !== $value) {
                $old[$key] = $before[$key] ?? null;
                $new[$key] = $value;
            }
        }

        if ($new !== []) {
            $this->audit->central(AuditEvent::Updated, $plan->getMorphClass(), $plan->id, $old, $new);
        }

        $this->limits->flush();
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Plan $plan): array
    {
        $plan->unsetRelation('limits');
        $limits = [];

        foreach (PlanLimitFields::values($plan) as $field => $value) {
            $limits['limit.'.$field] = $value;
        }

        return [
            'code' => $plan->code,
            'name' => $plan->name,
            'description' => $plan->description,
            'price' => $plan->price,
            'period' => $plan->period->value,
            'sort_order' => $plan->sort_order,
            'active' => $plan->active,
            'retired_at' => $plan->retired_at?->toIso8601String(),
            ...$limits,
        ];
    }
}
