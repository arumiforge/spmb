<?php

declare(strict_types=1);

namespace App\Platform\Plans\Models;

use App\Platform\Plans\PlanLimitKey;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One limit of a plan (central database). `value` is jsonb: a number, a list of codes, a flag or null (no limit).
 *
 * @property int $id
 * @property string $plan_id
 * @property PlanLimitKey $key
 * @property mixed $value
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Plan $plan
 */
#[Connection('central')]
#[Fillable(['plan_id', 'key', 'value'])]
#[Table(name: 'plan_limits')]
class PlanLimit extends Model
{
    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => PlanLimitKey::class,
            'value' => 'json',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
