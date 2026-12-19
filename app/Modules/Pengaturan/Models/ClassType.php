<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Models;

use App\Modules\Pengaturan\Models\Concerns\TranslatesColumns;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Database\Factories\ClassTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Override;

/**
 * A class an applicant can choose (D-115, D-224). `code` 0–9 is the `{K}` token of the registration number (D-226).
 * `quota` is optional (D-255): once reached, the public form shows the class as full (Pendaftaran ClassQuota).
 *
 * @property int $id
 * @property int $code
 * @property string $name
 * @property string|null $name_en
 * @property string|null $name_ar
 * @property string|null $description
 * @property string|null $description_en
 * @property string|null $description_ar
 * @property bool $is_active
 * @property int $sort_order
 * @property int|null $quota registrations allowed this academic year; null = no limit (D-255)
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, ClassStatement> $statements
 */
#[Connection('tenant')]
#[Table(name: 'class_types')]
#[Fillable([
    'code', 'name', 'name_en', 'name_ar', 'description', 'description_en', 'description_ar', 'is_active', 'sort_order',
    'quota',
])]
#[UseFactory(ClassTypeFactory::class)]
final class ClassType extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<ClassTypeFactory> */
    use HasFactory;

    use SoftDeletes;
    use TranslatesColumns;

    /**
     * Statements of this class only (not those for every class).
     *
     * @return HasMany<ClassStatement, $this>
     */
    public function statements(): HasMany
    {
        return $this->hasMany(ClassStatement::class);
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
        $query->orderBy('sort_order')->orderBy('code');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'code' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'quota' => 'integer',
        ];
    }
}
