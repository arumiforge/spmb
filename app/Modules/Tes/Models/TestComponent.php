<?php

declare(strict_types=1);

namespace App\Modules\Tes\Models;

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Tes\Enums\ComponentKind;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Database\Factories\TestComponentFactory;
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
use Override;

/**
 * Something the school scores on the placement test in one academic year (D-123, D-155; data dictionary C.6). Changes
 * go through App\Modules\Tes\Scores\ScoreComponents, which keeps the totals of the year in step. Audited. The decimals
 * are strings with two decimals (Scores\Decimal).
 *
 * @property int $id
 * @property int $academic_year_id
 * @property string $code
 * @property string $name
 * @property ComponentKind $kind
 * @property string|null $min_score
 * @property string|null $max_score
 * @property string|null $weight
 * @property list<string>|null $grade_options
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Connection('tenant')]
#[Table(name: 'test_components')]
#[Fillable(['academic_year_id', 'code', 'name', 'kind', 'min_score', 'max_score', 'weight', 'grade_options', 'sort_order', 'is_active'])]
#[UseFactory(TestComponentFactory::class)]
final class TestComponent extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<TestComponentFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    #[Override]
    protected $attributes = ['kind' => 'score', 'sort_order' => 0, 'is_active' => true];

    /**
     * @return BelongsTo<AcademicYear, $this>
     */
    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    /**
     * @return HasMany<TestResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(TestResult::class, 'component_id');
    }

    /** Whether any applicant has a result here; its kind, range and choices are then fixed. */
    public function isUsed(): bool
    {
        return $this->results()->exists();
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
     * The components of a year in the order staff chose.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofYear(Builder $query, int $academicYearId): void
    {
        $query->where('academic_year_id', $academicYearId)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'academic_year_id' => 'integer',
            'kind' => ComponentKind::class,
            'min_score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'weight' => 'decimal:2',
            'grade_options' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
