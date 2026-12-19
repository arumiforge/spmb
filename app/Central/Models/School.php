<?php

declare(strict_types=1);

namespace App\Central\Models;

use App\Central\Billing\Models\Subscription;
use App\Central\Schools\Provisioning\Models\ProvisioningRun;
use App\Enums\SchoolStatus;
use App\Platform\Plans\Models\Plan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Multitenancy\Models\Tenant;

/**
 * A school on the platform (central database, D-165). Making a school current runs the switch tasks in
 * config/multitenancy.php (database, cache prefix, storage prefix, …).
 *
 * @property string $id UUID v7
 * @property string $slug
 * @property string $name
 * @property SchoolStatus $status
 * @property string $database_name
 * @property string|null $plan_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, Domain> $domains
 * @property-read Plan|null $plan
 * @property-read ProvisioningRun|null $provisioningRun
 * @property-read Subscription|null $subscription
 */
#[Connection('central')]
#[Fillable(['slug', 'name', 'status', 'database_name'])]
#[Table(name: 'schools')]
class School extends Tenant
{
    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SchoolStatus::class,
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<Domain, $this>
     */
    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * The school's one subscription (D-230); null before provisioning started it.
     *
     * @return HasOne<Subscription, $this>
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    /**
     * The latest provisioning run (D-219).
     *
     * @return HasOne<ProvisioningRun, $this>
     */
    public function provisioningRun(): HasOne
    {
        return $this->hasOne(ProvisioningRun::class)->latestOfMany();
    }

    public function getDatabaseName(): string
    {
        return $this->database_name;
    }

    public function isActive(): bool
    {
        return $this->status === SchoolStatus::Active;
    }
}
