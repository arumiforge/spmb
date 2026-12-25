<?php

declare(strict_types=1);

namespace App\Modules\Pengumuman\Models;

use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use App\Support\Casts\Translations;
use Database\Factories\ResultOutcomeFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * A result the school can give an applicant (D-156, D-274; data dictionary C.7). Its code and `is_placed` are fixed
 * while a result uses it. Audited.
 *
 * @property int $id
 * @property string $code
 * @property array{id: string, en?: string|null, ar?: string|null} $label
 * @property bool $is_placed the applicant gets a place, so the result needs a class
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Connection('tenant')]
#[Table(name: 'result_outcomes')]
#[Fillable(['code', 'label', 'is_placed', 'sort_order', 'is_active'])]
#[UseFactory(ResultOutcomeFactory::class)]
final class ResultOutcome extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<ResultOutcomeFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    #[Override]
    protected $attributes = ['is_placed' => false, 'sort_order' => 0, 'is_active' => true];

    /**
     * @return HasMany<AdmissionResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(AdmissionResult::class, 'outcome_id');
    }

    public function isUsed(): bool
    {
        return $this->results()->exists();
    }

    public function labelIn(string $locale): string
    {
        return Translations::in($this->label, $locale) ?? '';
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
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'label' => Translations::class,
            'is_placed' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
