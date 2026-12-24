<?php

declare(strict_types=1);

namespace App\Modules\Tes\Models;

use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Database\Factories\TestRoomFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Override;

/**
 * A room the placement test is held in (D-059; data dictionary C.6). The capacity is the default quota of its
 * sessions; the location is shown to applicants. A room with sessions is switched off, not deleted. Audited.
 *
 * @property int $id
 * @property string $name
 * @property int $capacity
 * @property string|null $location
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Connection('tenant')]
#[Table(name: 'test_rooms')]
#[Fillable(['name', 'capacity', 'location', 'sort_order', 'is_active'])]
#[UseFactory(TestRoomFactory::class)]
final class TestRoom extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<TestRoomFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * @return HasMany<TestSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(TestSession::class, 'room_id');
    }

    public function auditSensitiveAttributes(): array
    {
        return [];
    }

    public function auditExcludedAttributes(): array
    {
        return [];
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name')->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
