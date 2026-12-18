<?php

declare(strict_types=1);

namespace App\Modules\Pengaturan\Models;

use App\Modules\Pengaturan\Enums\DocumentDue;
use App\Modules\Pengaturan\Enums\DocumentKind;
use App\Modules\Pengaturan\Models\Concerns\TranslatesColumns;
use App\Platform\Audit\Concerns\AuditsChanges;
use App\Platform\Audit\Contracts\Auditable;
use Database\Factories\DocumentTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Connection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Override;

/**
 * A document the school asks for (D-118, D-224). `extensions` is a comma list (`jpg,jpeg,png,pdf`); `template_path`
 * a file on the school disk under `templates/`. At most one type prints on the card.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $name_en
 * @property string|null $name_ar
 * @property string|null $description
 * @property string|null $description_en
 * @property string|null $description_ar
 * @property bool $is_required
 * @property bool $may_follow
 * @property int $max_size_kb
 * @property string $extensions
 * @property string|null $template_path
 * @property string|null $template_name
 * @property bool $template_enabled
 * @property string|null $template_label
 * @property string|null $template_label_en
 * @property string|null $template_label_ar
 * @property DocumentKind $kind
 * @property bool $in_form
 * @property DocumentDue $due_self
 * @property DocumentDue $due_assisted
 * @property bool $show_on_card
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Connection('tenant')]
#[Table(name: 'document_types')]
#[Fillable([
    'code', 'name', 'name_en', 'name_ar', 'description', 'description_en', 'description_ar', 'is_required',
    'may_follow', 'max_size_kb', 'extensions', 'template_path', 'template_name', 'template_enabled', 'template_label',
    'template_label_en', 'template_label_ar', 'kind', 'in_form', 'due_self', 'due_assisted', 'show_on_card',
    'sort_order', 'is_active',
])]
#[UseFactory(DocumentTypeFactory::class)]
final class DocumentType extends Model implements Auditable
{
    use AuditsChanges;

    /** @use HasFactory<DocumentTypeFactory> */
    use HasFactory;

    use SoftDeletes;
    use TranslatesColumns;

    /** File extensions a document type may accept. */
    public const array ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    /**
     * The accepted extensions as a list.
     *
     * @return list<string>
     */
    public function extensionList(): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', $this->extensions)), static fn (string $value): bool => $value !== ''));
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
        $query->orderBy('sort_order')->orderBy('id');
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'may_follow' => 'boolean',
            'max_size_kb' => 'integer',
            'template_enabled' => 'boolean',
            'kind' => DocumentKind::class,
            'in_form' => 'boolean',
            'due_self' => DocumentDue::class,
            'due_assisted' => DocumentDue::class,
            'show_on_card' => 'boolean',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
