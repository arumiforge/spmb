<?php

declare(strict_types=1);

namespace App\Central\Models;

use App\Enums\SchoolStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, Domain> $domains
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

    public function getDatabaseName(): string
    {
        return $this->database_name;
    }

    public function isActive(): bool
    {
        return $this->status === SchoolStatus::Active;
    }
}
