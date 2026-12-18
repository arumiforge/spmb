<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Models;

use App\Modules\Pengaturan\Models\Concerns\TranslatesColumns;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Database\Factories\ClassStatementFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Override;

/**
 * A statement the applicant ticks (D-116, D-224), for one class or (class_type_id NULL) for every class. `version`
 * goes up whenever `text` changes (App\Modules\Pengaturan\Actions\SaveClassStatement).
 *
 * @property int $id
 * @property int|null $class_type_id
 * @property string $code
 * @property string $text
 * @property string|null $text_en
 * @property string|null $text_ar
 * @property int $version
 * @property bool $is_required
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read ClassType|null $classType
 */
#[Connection('tenant')]
#[Table(name: 'class_statements')]
#[Fillable(['class_type_id', 'code', 'text', 'text_en', 'text_ar', 'version', 'is_required', 'is_active', 'sort_order'])]
#[UseFactory(ClassStatementFactory::class)]
final class ClassStatement extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<ClassStatementFactory> */
    use HasFactory;

    use SoftDeletes;
    use TranslatesColumns;

    /**
     * @return BelongsTo<ClassType, $this>
     */
    public function classType(): BelongsTo
    {
        return $this->belongsTo(ClassType::class);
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
     * Statements an applicant of class `$classTypeId` sees: those of the class and those for every class.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forClass(Builder $query, int $classTypeId): void
    {
        $query->where(static fn (Builder $inner): Builder => $inner->whereNull('class_type_id')->orWhere('class_type_id', $classTypeId));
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
        $query->orderBy('sort_order')->orderBy('id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'class_type_id' => 'integer',
            'version' => 'integer',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
