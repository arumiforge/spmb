<?php

declare(strict_types=1);

namespace App\Central\Support\Models;

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Database\Factories\SupportGrantFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;

/**
 * Support access a school's Super Admin switched on (D-209): from `starts_at` until `until`, unless ended earlier
 * (`ended_at`). Support gets the permissions of `role`. Changes are written to the central audit log.
 *
 * @property int $id
 * @property string $school_id
 * @property int $granted_by_user_id
 * @property string $granted_by_name
 * @property SchoolRole $role
 * @property Carbon $starts_at
 * @property Carbon $until
 * @property Carbon|null $ended_at
 * @property string|null $ended_by
 * @property-read School $school required foreign key
 */
#[Connection('central')]
#[Table(name: 'support_grants')]
#[Fillable(['school_id', 'granted_by_user_id', 'granted_by_name', 'role', 'starts_at', 'until', 'ended_at', 'ended_by'])]
#[UseFactory(SupportGrantFactory::class)]
class SupportGrant extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<SupportGrantFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'granted_by_user_id' => 'integer',
            'role' => SchoolRole::class,
            'starts_at' => 'datetime',
            'until' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    /**
     * @return HasMany<SupportSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(SupportSession::class);
    }

    public function isActive(?Carbon $at = null): bool
    {
        $at ??= Date::now();

        return $this->ended_at === null && $this->starts_at->lessThanOrEqualTo($at) && $this->until->greaterThan($at);
    }

    /**
     * Grants that are not ended and whose period covers now.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $now = Date::now();

        $query->whereNull('ended_at')->where('starts_at', '<=', $now)->where('until', '>', $now);
    }

    /**
     * @return list<string>
     */
    public function auditSensitiveAttributes(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    public function auditExcludedAttributes(): array
    {
        return [];
    }
}
