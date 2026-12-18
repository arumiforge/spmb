<?php

declare(strict_types=1);

namespace App\Platform\Plans\Models;

use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A plan schools subscribe to (central database, rewrite plan §5.2, D-185). Its limits are rows of PlanLimit; a
 * key without a row uses the default of PlanLimitKey.
 *
 * @property string $id UUID v7
 * @property string $code
 * @property string $name
 * @property string $price numeric(14,2)
 * @property PlanPeriod $period
 * @property bool $active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, PlanLimit> $limits
 */
#[Connection('central')]
#[Fillable(['code', 'name', 'price', 'period', 'active'])]
#[Table(name: 'plans')]
class Plan extends Model
{
    use HasUuids;

    /**
     * @return HasMany<PlanLimit, $this>
     */
    public function limits(): HasMany
    {
        return $this->hasMany(PlanLimit::class);
    }

    /**
     * Stores the value of one limit (`null` = no limit / every module).
     */
    public function setLimit(PlanLimitKey|string $key, mixed $value): PlanLimit
    {
        return $this->limits()->updateOrCreate(
            ['key' => PlanLimitKey::parse($key)->value],
            ['value' => $value],
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'period' => PlanPeriod::class,
            'active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
