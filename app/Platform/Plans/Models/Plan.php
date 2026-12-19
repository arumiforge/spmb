<?php

declare(strict_types=1);

namespace App\Platform\Plans\Models;

use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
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
 * @property bool $active false once retired
 * @property string|null $description shown on the school's subscription page
 * @property int $sort_order
 * @property CarbonImmutable|null $retired_at a retired plan stays on existing subscriptions but cannot be chosen (D-230)
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, PlanLimit> $limits
 */
#[Connection('central')]
#[Fillable(['code', 'name', 'price', 'period', 'active', 'description', 'sort_order', 'retired_at'])]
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
     * Plans that may be chosen for a new school or a plan change (not retired).
     *
     * @return Builder<self>
     */
    public static function choosable(): Builder
    {
        return self::query()->where('active', true)->whereNull('retired_at')->orderBy('sort_order')->orderBy('price')->orderBy('name');
    }

    public function isRetired(): bool
    {
        return $this->retired_at !== null || ! $this->active;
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
            'sort_order' => 'integer',
            'retired_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
